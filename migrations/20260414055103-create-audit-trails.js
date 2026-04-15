'use strict';

/** @type {import('sequelize-cli').Migration} */
module.exports = {
  async up(queryInterface, Sequelize) {
    await queryInterface.createTable("audit_trails", {
      id: {
        allowNull: false,
        autoIncrement: true,
        primaryKey: true,
        type: Sequelize.INTEGER,
      },
      actor: {
        type: Sequelize.STRING(100),
        allowNull: false,
        defaultValue: "system",
      },
      action: {
        type: Sequelize.STRING(100),
        allowNull: false,
      },
      entity_name: {
        type: Sequelize.STRING(100),
        allowNull: false,
      },
      entity_id: {
        type: Sequelize.STRING(100),
        allowNull: false,
      },
      before_data: {
        type: Sequelize.JSONB,
        allowNull: true,
      },
      after_data: {
        type: Sequelize.JSONB,
        allowNull: true,
      },
      correlation_id: {
        type: Sequelize.STRING(100),
        allowNull: true,
      },
      created_at: {
        allowNull: false,
        type: Sequelize.DATE,
      },
      updated_at: {
        allowNull: false,
        type: Sequelize.DATE,
      },
    });
  },

  async down(queryInterface) {
    await queryInterface.dropTable("audit_trails");
  }
};
