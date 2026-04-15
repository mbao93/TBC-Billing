const express = require("express");
const validate = require("../middleware/validate");
const {
  reconciliationValidation,
  runReconciliation,
  listReconciliations,
} = require("../controllers/reconciliationController");

const router = express.Router();

router.post("/run", validate(reconciliationValidation), runReconciliation);
router.get("/", listReconciliations);

module.exports = router;
