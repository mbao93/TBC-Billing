module.exports = (sequelize, DataTypes) =>
  sequelize.define(
    "Reconciliation",
    {
      period_start: { type: DataTypes.DATE, allowNull: false },
      period_end: { type: DataTypes.DATE, allowNull: false },
      total_expected: { type: DataTypes.DECIMAL(14, 2), allowNull: false },
      total_paid: { type: DataTypes.DECIMAL(14, 2), allowNull: false },
      variance: { type: DataTypes.DECIMAL(14, 2), allowNull: false },
      metadata: { type: DataTypes.JSONB, allowNull: true },
    },
    {
      tableName: "reconciliations",
      underscored: true,
    }
  );
