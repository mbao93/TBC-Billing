const { body } = require("express-validator");
const sequelize = require("../config/database");
const {
  Customer,
  BillingProfile,
  BillingTransaction,
  PaymentStatusHistory,
} = require("../models");
const { submitBillingRequest } = require("../services/gepgService");
const { createAuditEntry } = require("../services/auditService");
const { logApiRequest } = require("../services/requestLogService");

const billingIntakeValidation = [
  body("userID").isString().trim().notEmpty(),
  body("fullName").isString().trim().notEmpty(),
  body("customerPhone").isString().trim().notEmpty(),
  body("customerEmail").optional().isEmail(),
  body("customerTin").optional().isString().trim(),
  body("customerAccount").optional().isString().trim(),
  body("billDescription").optional().isString().trim(),
  body("billExpiryDate").optional().isISO8601(),
  body("package").isString().trim().notEmpty(),
  body("subscription").isString().trim().notEmpty(),
  body("amount").isFloat({ gt: 0 }),
  body("paymentMethod").isString().trim().notEmpty(),
];

async function createOrUpdateCustomerAndProfile(payload, txn) {
  const [customer, created] = await Customer.findOrCreate({
    where: { user_id: payload.userID },
    defaults: { full_name: payload.fullName, status: "active" },
    transaction: txn,
  });

  if (!created && customer.full_name !== payload.fullName) {
    await customer.update({ full_name: payload.fullName }, { transaction: txn });
  }

  const [profile] = await BillingProfile.findOrCreate({
    where: { customer_id: customer.id },
    defaults: {
      package_name: payload.package,
      subscription_type: payload.subscription,
      default_payment_method: payload.paymentMethod,
      is_active: true,
    },
    transaction: txn,
  });

  await profile.update(
    {
      package_name: payload.package,
      subscription_type: payload.subscription,
      default_payment_method: payload.paymentMethod,
    },
    { transaction: txn }
  );

  return { customer, profile };
}

async function billingIntake(req, res, next) {
  const dbTransaction = await sequelize.transaction();
  try {
    const { customer, profile } = await createOrUpdateCustomerAndProfile(req.body, dbTransaction);
    const gepgResponse = await submitBillingRequest(req.body);

    const transaction = await BillingTransaction.create(
      {
        customer_id: customer.id,
        billing_profile_id: profile.id,
        amount: req.body.amount,
        payment_method: req.body.paymentMethod,
        package_name: req.body.package,
        subscription_type: req.body.subscription,
        control_number: gepgResponse.controlNumber,
        status: gepgResponse.status,
        gepg_reference: gepgResponse.gepgReference,
      },
      { transaction: dbTransaction }
    );

    await PaymentStatusHistory.create(
      {
        transaction_id: transaction.id,
        status: gepgResponse.status,
        status_note: gepgResponse.pendingControl
          ? "GePG accepted request; pending control number callback"
          : "Initial status from GePG",
      },
      { transaction: dbTransaction }
    );

    await createAuditEntry({
      action: "billing_intake_created",
      entityName: "billing_transaction",
      entityId: transaction.id,
      afterData: {
        ...transaction.toJSON(),
        gepgSubmission: gepgResponse.rawResponse || null,
      },
      correlationId: req.correlationId,
    });

    await dbTransaction.commit();
    const responseStatus = gepgResponse.pendingControl ? 202 : 201;
    await logApiRequest(req, responseStatus);

    return res.status(responseStatus).json({
      message: gepgResponse.pendingControl
        ? "Billing intake accepted; waiting for GePG control number callback"
        : "Billing intake processed successfully",
      data: {
        transactionId: transaction.id,
        customerId: customer.id,
        controlNumber: transaction.control_number,
        status: transaction.status,
        gepgReference: transaction.gepg_reference,
        reqId: gepgResponse.reqId || null,
        billId: gepgResponse.billId || null,
        pendingControl: Boolean(gepgResponse.pendingControl),
      },
      correlationId: req.correlationId,
    });
  } catch (error) {
    if (!dbTransaction.finished) {
      await dbTransaction.rollback();
    }
    try {
      await logApiRequest(req, error.statusCode || 500);
    } catch (logError) {
      // no-op: logging failure should not mask the original integration error
    }
    return next(error);
  }
}

module.exports = {
  billingIntakeValidation,
  billingIntake,
};
