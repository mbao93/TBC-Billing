module.exports = (sequelize, DataTypes) =>
  sequelize.define(
    "ApiRequestLog",
    {
      endpoint: { type: DataTypes.STRING(200), allowNull: false },
      method: { type: DataTypes.STRING(10), allowNull: false },
      request_payload: { type: DataTypes.JSONB, allowNull: true },
      response_code: { type: DataTypes.INTEGER, allowNull: false },
      correlation_id: { type: DataTypes.STRING(100), allowNull: false },
    },
    {
      tableName: "api_request_logs",
      underscored: true,
    }
  );
