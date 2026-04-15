const { body, param } = require("express-validator");
const {
  BillingTransaction,
  PaymentStatusHistory,
  BillingProfile,
  Customer,
} = require("../models");
const { createAuditEntry } = require("../services/auditService");
const { logApiRequest } = require("../services/requestLogService");

const statusValidation = [
  param("controlNumber").isString().trim().notEmpty(),
  body("status").isIn(["pending", "paid", "failed"]),
  body("note").optional().isString(),
];

const controlNumberValidation = [param("controlNumber").isString().trim().notEmpty()];
const referenceValidation = [param("reference").isString().trim().notEmpty()];
const callbackValidation = [
  body("controlNumber").optional().isString().trim().notEmpty(),
  body("reference").optional().isString().trim().notEmpty(),
  body("status").isIn(["pending", "paid", "failed"]),
  body("message").optional().isString(),
  body().custom((value) => {
    if (!value.controlNumber && !value.reference) {
      throw new Error("Either controlNumber or reference is required");
    }
    return true;
  }),
];

async function updatePaymentStatus(req, res, next) {
  try {
    const transaction = await BillingTransaction.findOne({
      where: { control_number: req.params.controlNumber },
    });
    if (!transaction) {
      await logApiRequest(req, 404);
      return res.status(404).json({
        code: "NOT_FOUND",
        message: "Transaction not found",
        correlationId: req.correlationId,
      });
    }

    const before = transaction.toJSON();
    await transaction.update({ status: req.body.status });
    await PaymentStatusHistory.create({
      transaction_id: transaction.id,
      status: req.body.status,
      status_note: req.body.note || "Status updated",
    });

    await createAuditEntry({
      action: "payment_status_updated",
      entityName: "billing_transaction",
      entityId: transaction.id,
      beforeData: before,
      afterData: transaction.toJSON(),
      correlationId: req.correlationId,
    });
    await logApiRequest(req, 200);

    return res.status(200).json({
      message: "Payment status updated",
      data: {
        controlNumber: transaction.control_number,
        status: transaction.status,
      },
      correlationId: req.correlationId,
    });
  } catch (error) {
    return next(error);
  }
}

async function getPaymentDetails(req, res, next) {
  try {
    const transaction = await BillingTransaction.findOne({
      where: { control_number: req.params.controlNumber },
      include: [
        { model: PaymentStatusHistory, as: "statusHistory" },
        { model: BillingProfile, as: "billingProfile" },
        { model: Customer, as: "customer" },
      ],
    });
    if (!transaction) {
      await logApiRequest(req, 404);
      return res.status(404).json({
        code: "NOT_FOUND",
        message: "Transaction not found",
        correlationId: req.correlationId,
      });
    }

    await logApiRequest(req, 200);
    return res.status(200).json({
      data: transaction,
      correlationId: req.correlationId,
    });
  } catch (error) {
    return next(error);
  }
}

async function getPaymentByReference(req, res, next) {
  try {
    const transaction = await BillingTransaction.findOne({
      where: { gepg_reference: req.params.reference },
      include: [
        { model: PaymentStatusHistory, as: "statusHistory" },
        { model: BillingProfile, as: "billingProfile" },
        { model: Customer, as: "customer" },
      ],
    });
    if (!transaction) {
      await logApiRequest(req, 404);
      return res.status(404).json({
        code: "NOT_FOUND",
        message: "Transaction not found for reference",
        correlationId: req.correlationId,
      });
    }

    await logApiRequest(req, 200);
    return res.status(200).json({
      data: transaction,
      correlationId: req.correlationId,
    });
  } catch (error) {
    return next(error);
  }
}

async function getAllTransactionHistories(req, res, next) {
  try {
    const transactions = await BillingTransaction.findAll({
      include: [
        { model: PaymentStatusHistory, as: "statusHistory" },
        { model: BillingProfile, as: "billingProfile" },
        { model: Customer, as: "customer" },
      ],
      order: [["created_at", "DESC"]],
    });

    await logApiRequest(req, 200);
    return res.status(200).json({
      data: transactions,
      total: transactions.length,
      correlationId: req.correlationId,
    });
  } catch (error) {
    return next(error);
  }
}

async function paymentCallback(req, res, next) {
  try {
    const { controlNumber, status, reference, message } = req.body;
    let transaction = null;
    if (controlNumber) {
      transaction = await BillingTransaction.findOne({
        where: { control_number: controlNumber },
      });
    }
    if (!transaction && reference) {
      transaction = await BillingTransaction.findOne({
        where: { gepg_reference: reference },
      });
    }

    if (!transaction) {
      await logApiRequest(req, 404);
      return res.status(404).json({
        code: "NOT_FOUND",
        message: "Transaction not found for callback identifier",
        correlationId: req.correlationId,
      });
    }

    const callbackRef = reference || "no_reference";
    const dedupeNote = `callback_ref:${callbackRef}`;
    const duplicate = await PaymentStatusHistory.findOne({
      where: {
        transaction_id: transaction.id,
        status,
        status_note: dedupeNote,
      },
    });

    if (duplicate) {
      await logApiRequest(req, 200);
      return res.status(200).json({
        message: "Duplicate callback ignored",
        data: { controlNumber, status, idempotent: true },
        correlationId: req.correlationId,
      });
    }

    const before = transaction.toJSON();
    await transaction.update({
      status,
      control_number: controlNumber || transaction.control_number,
      gepg_reference: reference || transaction.gepg_reference,
    });
    await PaymentStatusHistory.create({
      transaction_id: transaction.id,
      status,
      status_note: `${dedupeNote}${message ? `|${message}` : ""}`,
    });
    await createAuditEntry({
      action: "payment_callback_processed",
      entityName: "billing_transaction",
      entityId: transaction.id,
      beforeData: before,
      afterData: transaction.toJSON(),
      correlationId: req.correlationId,
    });
    await logApiRequest(req, 200);

    return res.status(200).json({
      message: "Callback processed successfully",
      data: {
        controlNumber: transaction.control_number,
        reference: transaction.gepg_reference,
        status,
        idempotent: false,
      },
      correlationId: req.correlationId,
    });
  } catch (error) {
    return next(error);
  }
}

module.exports = {
  statusValidation,
  controlNumberValidation,
  referenceValidation,
  callbackValidation,
  updatePaymentStatus,
  getPaymentDetails,
  getPaymentByReference,
  getAllTransactionHistories,
  paymentCallback,
};
