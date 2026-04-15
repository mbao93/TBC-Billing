const { validationResult } = require("express-validator");

function validate(rules) {
  return [
    ...rules,
    (req, res, next) => {
      const result = validationResult(req);
      if (result.isEmpty()) {
        return next();
      }

      return res.status(400).json({
        code: "VALIDATION_ERROR",
        message: "Request validation failed",
        details: result.array(),
        correlationId: req.correlationId || null,
      });
    },
  ];
}

module.exports = validate;
