const { DataTypes } = require("sequelize");
const sequelize = require("../config/database");

const Customer = require("./customer")(sequelize, DataTypes);
const BillingProfile = require("./billingProfile")(sequelize, DataTypes);
const BillingTransaction = require("./billingTransaction")(sequelize, DataTypes);
const PaymentStatusHistory = require("./paymentStatusHistory")(sequelize, DataTypes);
const ApiRequestLog = require("./apiRequestLog")(sequelize, DataTypes);
const AuditTrail = require("./auditTrail")(sequelize, DataTypes);
const Reconciliation = require("./reconciliation")(sequelize, DataTypes);

Customer.hasOne(BillingProfile, { foreignKey: "customer_id", as: "billingProfile" });
BillingProfile.belongsTo(Customer, { foreignKey: "customer_id", as: "customer" });

Customer.hasMany(BillingTransaction, { foreignKey: "customer_id", as: "transactions" });
BillingTransaction.belongsTo(Customer, { foreignKey: "customer_id", as: "customer" });

BillingProfile.hasMany(BillingTransaction, {
  foreignKey: "billing_profile_id",
  as: "transactions",
});
BillingTransaction.belongsTo(BillingProfile, {
  foreignKey: "billing_profile_id",
  as: "billingProfile",
});

BillingTransaction.hasMany(PaymentStatusHistory, {
  foreignKey: "transaction_id",
  as: "statusHistory",
});
PaymentStatusHistory.belongsTo(BillingTransaction, {
  foreignKey: "transaction_id",
  as: "transaction",
});

module.exports = {
  sequelize,
  Customer,
  BillingProfile,
  BillingTransaction,
  PaymentStatusHistory,
  ApiRequestLog,
  AuditTrail,
  Reconciliation,
};
