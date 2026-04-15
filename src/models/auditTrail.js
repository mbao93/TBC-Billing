module.exports = (sequelize, DataTypes) =>
  sequelize.define(
    "AuditTrail",
    {
      actor: { type: DataTypes.STRING(100), allowNull: false, defaultValue: "system" },
      action: { type: DataTypes.STRING(100), allowNull: false },
      entity_name: { type: DataTypes.STRING(100), allowNull: false },
      entity_id: { type: DataTypes.STRING(100), allowNull: false },
      before_data: { type: DataTypes.JSONB, allowNull: true },
      after_data: { type: DataTypes.JSONB, allowNull: true },
      correlation_id: { type: DataTypes.STRING(100), allowNull: true },
    },
    {
      tableName: "audit_trails",
      underscored: true,
    }
  );
