module.exports = (sequelize, DataTypes) =>
  sequelize.define(
    "Customer",
    {
      user_id: { type: DataTypes.STRING(100), allowNull: false, unique: true },
      full_name: { type: DataTypes.STRING(200), allowNull: false },
      status: { type: DataTypes.STRING(30), allowNull: false, defaultValue: "active" },
    },
    {
      tableName: "customers",
      underscored: true,
    }
  );
