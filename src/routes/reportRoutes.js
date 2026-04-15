const express = require("express");
const {
  subscriptionsReport,
  paymentsReport,
  revenueReport,
} = require("../controllers/reportController");

const router = express.Router();

router.get("/subscriptions", subscriptionsReport);
router.get("/payments", paymentsReport);
router.get("/revenue", revenueReport);

module.exports = router;
