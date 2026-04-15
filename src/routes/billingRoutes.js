const express = require("express");
const validate = require("../middleware/validate");
const { billingIntakeValidation, billingIntake } = require("../controllers/billingController");

const router = express.Router();

router.post("/intake", validate(billingIntakeValidation), billingIntake);

module.exports = router;
