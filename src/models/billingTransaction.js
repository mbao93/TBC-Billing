module.exports = (sequelize, DataTypes) =>
  sequelize.define(
    "BillingTransaction",
    {
      customer_id: { type: DataTypes.INTEGER, allowNull: false },
      billing_profile_id: { type: DataTypes.INTEGER, allowNull: false },
      amount: { type: DataTypes.DECIMAL(12, 2), allowNull: false },
      payment_method: { type: DataTypes.STRING(50), allowNull: false },
      package_name: { type: DataTypes.STRING(100), allowNull: false },
      subscription_type: { type: DataTypes.STRING(100), allowNull: false },
      control_number: { type: DataTypes.STRING(64), allowNull: true, unique: true },
      status: {
        type: DataTypes.ENUM("pending", "paid", "failed"),
        allowNull: false,
        defaultValue: "pending",
      },
      gepg_reference: { type: DataTypes.STRING(120), allowNull: true },
    },
    {
      tableName: "billing_transactions",
      underscored: true,
    }
  );
