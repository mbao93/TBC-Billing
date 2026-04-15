const { Op, fn, col, literal } = require("sequelize");
const { BillingTransaction, Customer } = require("../models");
const { logApiRequest } = require("../services/requestLogService");

function buildTransactionWhere(query) {
  const where = {};
  if (query.startDate && query.endDate) {
    where.created_at = { [Op.between]: [new Date(query.startDate), new Date(query.endDate)] };
  }
  if (query.package) where.package_name = query.package;
  if (query.status) where.status = query.status;
  return where;
}

function customerInclude(customerName) {
  if (!customerName) return [];
  return [
    {
      model: Customer,
      as: "customer",
      where: { full_name: { [Op.iLike]: `%${customerName}%` } },
    },
  ];
}

async function subscriptionsReport(req, res, next) {
  try {
    const rows = await BillingTransaction.findAll({
      attributes: ["package_name", "subscription_type", [fn("COUNT", col("id")), "count"]],
      where: buildTransactionWhere(req.query),
      include: customerInclude(req.query.customer),
      group: ["package_name", "subscription_type"],
    });
    await logApiRequest(req, 200);
    return res.status(200).json({ data: rows, correlationId: req.correlationId });
  } catch (error) {
    return next(error);
  }
}

async function paymentsReport(req, res, next) {
  try {
    const rows = await BillingTransaction.findAll({
      attributes: ["status", [fn("COUNT", col("id")), "count"], [fn("SUM", col("amount")), "total"]],
      where: buildTransactionWhere(req.query),
      include: customerInclude(req.query.customer),
      group: ["status"],
    });
    await logApiRequest(req, 200);
    return res.status(200).json({ data: rows, correlationId: req.correlationId });
  } catch (error) {
    return next(error);
  }
}

async function revenueReport(req, res, next) {
  try {
    const rows = await BillingTransaction.findAll({
      attributes: [
        [fn("DATE_TRUNC", "day", col("created_at")), "day"],
        [fn("SUM", col("amount")), "totalRevenue"],
        [fn("SUM", literal(`CASE WHEN status = 'paid' THEN amount ELSE 0 END`)), "paidRevenue"],
      ],
      where: buildTransactionWhere(req.query),
      include: customerInclude(req.query.customer),
      group: [literal("DATE_TRUNC('day', created_at)")],
      order: [[literal("DATE_TRUNC('day', created_at)"), "ASC"]],
    });
    await logApiRequest(req, 200);
    return res.status(200).json({ data: rows, correlationId: req.correlationId });
  } catch (error) {
    return next(error);
  }
}

module.exports = {
  subscriptionsReport,
  paymentsReport,
  revenueReport,
};
