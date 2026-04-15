const { ApiRequestLog } = require("../models");

async function logApiRequest(req, responseCode) {
  await ApiRequestLog.create({
    endpoint: req.originalUrl,
    method: req.method,
    request_payload: req.body || null,
    response_code: responseCode,
    correlation_id: req.correlationId || "unknown",
  });
}

module.exports = {
  logApiRequest,
};
