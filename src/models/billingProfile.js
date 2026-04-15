module.exports = (sequelize, DataTypes) =>
  sequelize.define(
    "BillingProfile",
    {
      customer_id: { type: DataTypes.INTEGER, allowNull: false, unique: true },
      package_name: { type: DataTypes.STRING(100), allowNull: false },
      subscription_type: { type: DataTypes.STRING(100), allowNull: false },
      default_payment_method: { type: DataTypes.STRING(50), allowNull: false },
      is_active: { type: DataTypes.BOOLEAN, allowNull: false, defaultValue: true },
    },
    {
      tableName: "billing_profiles",
      underscored: true,
    }
  );
