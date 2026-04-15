const { body } = require("express-validator");
const { Op } = require("sequelize");
const { BillingTransaction, Reconciliation } = require("../models");
const { logApiRequest } = require("../services/requestLogService");

const reconciliationValidation = [
  body("startDate").isISO8601(),
  body("endDate").isISO8601(),
];

async function runReconciliation(req, res, next) {
  try {
    const start = new Date(req.body.startDate);
    const end = new Date(req.body.endDate);

    const transactions = await BillingTransaction.findAll({
      where: {
        created_at: {
          [Op.between]: [start, end],
        },
      },
    });

    const totalExpected = transactions.reduce((sum, tx) => sum + Number(tx.amount), 0);
    const totalPaid = transactions
      .filter((tx) => tx.status === "paid")
      .reduce((sum, tx) => sum + Number(tx.amount), 0);

    const reconciliation = await Reconciliation.create({
      period_start: start,
      period_end: end,
      total_expected: totalExpected,
      total_paid: totalPaid,
      variance: totalExpected - totalPaid,
      metadata: { totalTransactions: transactions.length },
    });

    await logApiRequest(req, 201);
    return res.status(201).json({ data: reconciliation, correlationId: req.correlationId });
  } catch (error) {
    return next(error);
  }
}

async function listReconciliations(req, res, next) {
  try {
    const records = await Reconciliation.findAll({ order: [["created_at", "DESC"]] });
    await logApiRequest(req, 200);
    return res.status(200).json({ data: records, correlationId: req.correlationId });
  } catch (error) {
    return next(error);
  }
}

module.exports = {
  reconciliationValidation,
  runReconciliation,
  listReconciliations,
};
