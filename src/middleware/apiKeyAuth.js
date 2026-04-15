function apiKeyAuth(req, res, next) {
  const expectedApiKey = process.env.API_KEY;
  const providedApiKey = req.headers["x-api-key"];

  if (!expectedApiKey) {
    return res.status(500).json({
      code: "AUTH_CONFIGURATION_ERROR",
      message: "API key authentication is not configured",
      correlationId: req.correlationId || null,
    });
  }

  if (!providedApiKey || providedApiKey !== expectedApiKey) {
    return res.status(401).json({
      code: "UNAUTHORIZED",
      message: "Invalid API key",
      correlationId: req.correlationId || null,
    });
  }

  return next();
}

module.exports = apiKeyAuth;
