const express = require("express");
const validate = require("../middleware/validate");
const {
  statusValidation,
  controlNumberValidation,
  referenceValidation,
  callbackValidation,
  updatePaymentStatus,
  getPaymentDetails,
  getPaymentByReference,
  getAllTransactionHistories,
  paymentCallback,
} = require("../controllers/paymentController");

const router = express.Router();

router.post("/callback", validate(callbackValidation), paymentCallback);
router.get("/history", getAllTransactionHistories);
router.get("/reference/:reference", validate(referenceValidation), getPaymentByReference);
router.patch("/:controlNumber/status", validate(statusValidation), updatePaymentStatus);
router.get("/:controlNumber", validate(controlNumberValidation), getPaymentDetails);

module.exports = router;
