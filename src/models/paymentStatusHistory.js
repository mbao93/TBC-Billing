module.exports = (sequelize, DataTypes) =>
  sequelize.define(
    "PaymentStatusHistory",
    {
      transaction_id: { type: DataTypes.INTEGER, allowNull: false },
      status: {
        type: DataTypes.ENUM("pending", "paid", "failed"),
        allowNull: false,
      },
      status_note: { type: DataTypes.STRING(255), allowNull: true },
    },
    {
      tableName: "payment_status_history",
      underscored: true,
    }
  );
