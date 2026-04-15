function required(name) {
  const value = process.env[name];
  if (!value || !String(value).trim()) {
    throw new Error(`Missing required GePG environment variable: ${name}`);
  }
  return value;
}

function loadGepgConfig() {
  return {
    baseUrl: required("GEPG_BASE_URL"),
    controlNumberEndpoint: required("GEPG_CONTROL_NUMBER_ENDPOINT"),
    cancelEndpoint: required("GEPG_CANCEL_ENDPOINT"),
    reconEndpoint: required("GEPG_RECON_ENDPOINT"),
    reuseEndpoint: required("GEPG_REUSE_ENDPOINT"),
    changeEndpoint: required("GEPG_CHANGE_ENDPOINT"),
    callbackUrl: required("GEPG_CALLBACK_URL"),
    currency: process.env.GEPG_CURRENCY || "TZS",
    mode: process.env.GEPG_MODE || "live",
    serviceProvider: {
      spCode: required("SpCode"),
      spGrpCode: required("SpGrpCode"),
      spSysId: required("SpSysId"),
      subSpCode: required("SubSpCode"),
      collCentCode: required("CollCentCode"),
      gfsCode: required("GfsCode"),
    },
    headers: {
      gepgCode: required("GepgCode"),
      gepgCom: required("GepgCom"),
      gepgAlg: required("GepgAlg"),
    },
    bill: {
      billGenBy: required("BillGenBy"),
      billPayOpt: required("BillPayOpt"),
      payPlan: required("PayPlan"),
      billExpiryHours: Number(process.env.BillExpiryHours || 24),
    },
    security: {
      certPass: required("CertPass"),
      hashAlg: required("hashALG"),
      publicKeyFile: required("publicKeyFile"),
      privateKeyFile: required("privateKeyFile"),
    },
  };
}

module.exports = {
  loadGepgConfig,
};
