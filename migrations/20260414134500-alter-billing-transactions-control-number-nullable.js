'use strict';

/** @type {import('sequelize-cli').Migration} */
module.exports = {
  async up(queryInterface, Sequelize) {
    await queryInterface.changeColumn("billing_transactions", "control_number", {
      type: Sequelize.STRING(64),
      allowNull: true,
      unique: true,
    });
  },

  async down(queryInterface, Sequelize) {
    await queryInterface.changeColumn("billing_transactions", "control_number", {
      type: Sequelize.STRING(64),
      allowNull: false,
      unique: true,
    });
  },
};
