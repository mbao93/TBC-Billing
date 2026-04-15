const fs = require("fs");
const crypto = require("crypto");
const { DOMParser, XMLSerializer } = require("@xmldom/xmldom");
const xpath = require("xpath");
const { parseStringPromise } = require("xml2js");
const { loadGepgConfig } = require("../config/gepg");

function escapeXml(value) {
  return String(value)
    .replace(/&/g, "&amp;")
    .replace(/</g, "&lt;")
    .replace(/>/g, "&gt;")
    .replace(/"/g, "&quot;")
    .replace(/'/g, "&apos;");
}

function formatDate(date) {
  const y = date.getFullYear();
  const m = String(date.getMonth() + 1).padStart(2, "0");
  const d = String(date.getDate()).padStart(2, "0");
  const hh = String(date.getHours()).padStart(2, "0");
  const mm = String(date.getMinutes()).padStart(2, "0");
  const ss = String(date.getSeconds()).padStart(2, "0");
  return `${y}-${m}-${d}T${hh}:${mm}:${ss}`;
}

function generateReqId() {
  const now = new Date();
  const prefix = `${now.getFullYear()}${String(now.getMonth() + 1).padStart(2, "0")}${String(
    now.getDate()
  ).padStart(2, "0")}${String(now.getHours()).padStart(2, "0")}${String(
    now.getMinutes()
  ).padStart(2, "0")}${String(now.getSeconds()).padStart(2, "0")}`;
  const suffix = crypto.randomBytes(3).toString("hex").toUpperCase();
  return `${prefix}${suffix}`;
}

function buildBillId(payload) {
  return `PAY-${payload.userID}-${Date.now()}`.replace(/[^A-Za-z0-9-]/g, "");
}

function buildPayload(payload, config) {
  const reqId = generateReqId();
  const billId = buildBillId(payload);
  const now = new Date();
  const expiry = payload.billExpiryDate
    ? new Date(payload.billExpiryDate)
    : new Date(now.getTime() + config.bill.billExpiryHours * 60 * 60 * 1000);
  const billAmount = Number(payload.amount).toFixed(2);
  const currency = config.currency || "TZS";

  return {
    reqId,
    billId,
    payload: {
      billSubReq: {
        BillHdr: {
          ReqId: reqId,
          SpGrpCode: config.serviceProvider.spGrpCode,
          SysCode: config.serviceProvider.spSysId,
          BillTyp: "1",
          PayTyp: "2",
          GrpBillId: billId,
        },
        BillDtls: {
          BillDtl: {
            BillId: billId,
            SpCode: config.serviceProvider.spCode,
            CollCentCode: config.serviceProvider.collCentCode,
            BillDesc: payload.billDescription || `Subscription payment for ${payload.package}`,
            CustTin: payload.customerTin || "",
            CustId: payload.userID,
            CustIdTyp: "5",
            CustAccnt: payload.customerAccount || billId,
            CustName: payload.fullName,
            CustCellNum: payload.customerPhone,
            CustEmail: payload.customerEmail || "",
            BillGenDt: formatDate(now),
            BillExprDt: formatDate(expiry),
            BillGenBy: config.bill.billGenBy,
            BillApprBy: config.bill.billGenBy,
            BillAmt: billAmount,
            BillEqvAmt: billAmount,
            MinPayAmt: "0.01",
            Ccy: currency,
            ExchRate: "1.00",
            BillPayOpt: String(config.bill.billPayOpt),
            PayPlan: String(config.bill.payPlan),
            PayLimTyp: "1",
            PayLimAmt: "0.00",
            CollPsp: "",
            BillItems: {
              BillItem: {
                RefBillId: billId,
                SubSpCode: config.serviceProvider.subSpCode,
                GfsCode: config.serviceProvider.gfsCode,
                BillItemRef: billId,
                UseItemRefOnPay: "N",
                BillItemAmt: billAmount,
                BillItemEqvAmt: billAmount,
                CollSp: config.serviceProvider.spCode,
              },
            },
          },
        },
      },
    },
  };
}

function buildBillRequestXml(data) {
  const hdr = data.billSubReq.BillHdr;
  const dtl = data.billSubReq.BillDtls.BillDtl;
  const item = dtl.BillItems.BillItem;

  let xml = "<billSubReq><BillHdr>";
  Object.entries(hdr).forEach(([key, value]) => {
    xml += `<${key}>${escapeXml(value)}</${key}>`;
  });
  xml += "</BillHdr><BillDtls><BillDtl>";
  Object.entries(dtl).forEach(([key, value]) => {
    if (key === "BillItems") return;
    if (value === "") {
      xml += `<${key}/>`;
      return;
    }
    xml += `<${key}>${escapeXml(value)}</${key}>`;
  });
  xml += "<BillItems><BillItem>";
  Object.entries(item).forEach(([key, value]) => {
    xml += `<${key}>${escapeXml(value)}</${key}>`;
  });
  xml += "</BillItem></BillItems></BillDtl></BillDtls></billSubReq>";
  return xml;
}

function canonicalizeBillSubReq(billXml) {
  const parser = new DOMParser();
  const doc = parser.parseFromString(billXml, "application/xml");
  const node = xpath.select1("//billSubReq", doc);
  if (!node) {
    throw new Error("billSubReq not found");
  }
  return new XMLSerializer().serializeToString(node).trim();
}

function signCanonicalXml(canonicalXml, config) {
  if (!fs.existsSync(config.security.privateKeyFile)) {
    throw new Error("Private key file not found");
  }
  const privateKey = fs.readFileSync(config.security.privateKeyFile, "utf8");
  const signer = crypto.createSign("RSA-SHA256");
  signer.update(canonicalXml.trim());
  signer.end();
  return signer.sign({ key: privateKey, passphrase: config.security.certPass }, "base64");
}

async function parseXml(xml) {
  return parseStringPromise(xml, {
    explicitArray: false,
    trim: true,
    explicitRoot: false,
    ignoreAttrs: true,
  });
}

function getNestedValue(obj, path) {
  return path.reduce((acc, key) => (acc && Object.prototype.hasOwnProperty.call(acc, key) ? acc[key] : null), obj);
}

function extractBillDetail(data) {
  const paths = [
    ["Gepg", "gepgBillSubRes", "BillTrxInf"],
    ["Gepg", "billSubRes", "BillDtls", "BillDtl"],
    ["gepgBillSubRes", "BillTrxInf"],
    ["billSubRes", "BillDtls", "BillDtl"],
  ];
  for (const path of paths) {
    const value = getNestedValue(data, path);
    if (!value) continue;
    if (Array.isArray(value)) return value[0] || null;
    return value;
  }
  if (data && (data.BillId || data.BillCntrNum)) return data;
  return null;
}

function mapToGepgStatus(value) {
  const normalized = String(value || "pending").toLowerCase();
  if (normalized.includes("paid") || normalized === "success" || normalized === "assigned") {
    return "paid";
  }
  if (normalized.includes("fail") || normalized === "error") return "failed";
  return "pending";
}

function buildSubmissionError(message, details) {
  const error = new Error(message);
  error.statusCode = 502;
  error.code = "GEPG_SUBMISSION_FAILED";
  error.details = details;
  return error;
}

async function submitBillingRequest(input) {
  const config = loadGepgConfig();
  const endpoint = `${config.baseUrl}${config.controlNumberEndpoint}`;
  const payloadData = buildPayload(input, config);
  const billXml = buildBillRequestXml(payloadData.payload);
  const canonical = canonicalizeBillSubReq(billXml);
  const signature = signCanonicalXml(canonical, config);
  const requestBody = `<Gepg>${canonical}<signature>${signature}</signature></Gepg>`;
  const requestHeaders = {
    "Content-Type": "application/xml",
    Accept: "application/xml",
    "Gepg-Com": config.headers.gepgCom,
    "Gepg-Code": config.headers.gepgCode,
    "Gepg-Alg": config.headers.gepgAlg,
    GepgCom: config.headers.gepgCom,
    GepgCode: config.headers.gepgCode,
    GepgAlg: config.headers.gepgAlg,
  };

  const response = await fetch(endpoint, {
    method: "POST",
    headers: requestHeaders,
    body: requestBody,
  });

  let rawResponse = await response.text();
  let parsed = null;
  try {
    parsed = await parseXml(rawResponse);
  } catch (error) {
    throw buildSubmissionError("Invalid GePG XML response", {
      statusCode: response.status,
      response: rawResponse,
    });
  }

  if (!response.ok) {
    throw buildSubmissionError("GePG submission failed", {
      statusCode: response.status,
      response: parsed,
    });
  }

  let detail = extractBillDetail(parsed);
  let controlNumber = detail?.BillCntrNum || detail?.ControlNumber || detail?.control_number || null;
  let parsedSource = parsed;
  const initialAck = parsed?.billSubReqAck || null;

  if (!controlNumber && parsed?.billSubReqAck?.AckStsCode === "7101") {
    const reuseEndpoint = `${config.baseUrl}${config.reuseEndpoint}`;
    const reuseResponse = await fetch(reuseEndpoint, {
      method: "POST",
      headers: requestHeaders,
      body: requestBody,
    });
    rawResponse = await reuseResponse.text();
    parsed = await parseXml(rawResponse);
    const reuseDetail = extractBillDetail(parsed);
    const reuseControlNumber =
      reuseDetail?.BillCntrNum || reuseDetail?.ControlNumber || reuseDetail?.control_number || null;
    if (reuseControlNumber) {
      detail = reuseDetail;
      controlNumber = reuseControlNumber;
      parsedSource = parsed;
    }
  }

  const gepgReference = detail?.BillId || detail?.TrxId || payloadData.billId;

  if (!controlNumber) {
    if (initialAck?.AckStsCode === "7101") {
      return {
        controlNumber: null,
        gepgReference,
        status: "pending",
        message: "GePG accepted request, waiting for control number callback",
        rawResponse: parsedSource,
        reqId: payloadData.reqId,
        billId: payloadData.billId,
        pendingControl: true,
      };
    }
    const malformedResponseError = new Error("GePG response missing control number");
    malformedResponseError.statusCode = 502;
    malformedResponseError.code = "GEPG_INVALID_RESPONSE";
    malformedResponseError.details = parsedSource;
    throw malformedResponseError;
  }

  return {
    controlNumber,
    gepgReference,
    status: mapToGepgStatus(detail?.Status || detail?.status || "pending"),
    message: "GePG request accepted",
    rawResponse: parsedSource,
    reqId: payloadData.reqId,
    billId: payloadData.billId,
  };
}

module.exports = {
  submitBillingRequest,
};
