const express = require("express");
const healthRoutes = require("./healthRoutes");
const billingRoutes = require("./billingRoutes");
const paymentRoutes = require("./paymentRoutes");
const reconciliationRoutes = require("./reconciliationRoutes");
const reportRoutes = require("./reportRoutes");
const apiKeyAuth = require("../middleware/apiKeyAuth");

const router = express.Router();

router.use("/health", healthRoutes);
router.use(apiKeyAuth);
router.use("/billing", billingRoutes);
router.use("/payments", paymentRoutes);
router.use("/reconciliation", reconciliationRoutes);
router.use("/reports", reportRoutes);

module.exports = router;
