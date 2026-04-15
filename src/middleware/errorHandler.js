function errorHandler(error, req, res, next) {
  if (res.headersSent) {
    return next(error);
  }

  const status = error.statusCode || 500;
  return res.status(status).json({
    code: error.code || "INTERNAL_SERVER_ERROR",
    message: error.message || "Unexpected server error",
    details: error.details || null,
    correlationId: req.correlationId || null,
  });
}

module.exports = errorHandler;
