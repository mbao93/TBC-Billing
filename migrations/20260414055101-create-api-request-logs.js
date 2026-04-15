'use strict';

/** @type {import('sequelize-cli').Migration} */
module.exports = {
  async up(queryInterface, Sequelize) {
    await queryInterface.createTable("api_request_logs", {
      id: {
        allowNull: false,
        autoIncrement: true,
        primaryKey: true,
        type: Sequelize.INTEGER,
      },
      endpoint: {
        type: Sequelize.STRING(200),
        allowNull: false,
      },
      method: {
        type: Sequelize.STRING(10),
        allowNull: false,
      },
      request_payload: {
        type: Sequelize.JSONB,
        allowNull: true,
      },
      response_code: {
        type: Sequelize.INTEGER,
        allowNull: false,
      },
      correlation_id: {
        type: Sequelize.STRING(100),
        allowNull: false,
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
    await queryInterface.addIndex("api_request_logs", ["correlation_id"], {
      name: "api_request_logs_correlation_id_idx",
    });
  },

  async down(queryInterface) {
    await queryInterface.dropTable("api_request_logs");
  }
};
