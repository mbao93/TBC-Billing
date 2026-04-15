'use strict';

/** @type {import('sequelize-cli').Migration} */
module.exports = {
  async up(queryInterface, Sequelize) {
    await queryInterface.createTable("billing_profiles", {
      id: {
        allowNull: false,
        autoIncrement: true,
        primaryKey: true,
        type: Sequelize.INTEGER,
      },
      customer_id: {
        type: Sequelize.INTEGER,
        allowNull: false,
        references: {
          model: "customers",
          key: "id",
        },
        onUpdate: "CASCADE",
        onDelete: "CASCADE",
      },
      package_name: {
        type: Sequelize.STRING(100),
        allowNull: false,
      },
      subscription_type: {
        type: Sequelize.STRING(100),
        allowNull: false,
      },
      default_payment_method: {
        type: Sequelize.STRING(50),
        allowNull: false,
      },
      is_active: {
        type: Sequelize.BOOLEAN,
        allowNull: false,
        defaultValue: true,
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
    await queryInterface.addIndex("billing_profiles", ["customer_id"], {
      unique: true,
      name: "billing_profiles_customer_id_unique",
    });
  },

  async down(queryInterface) {
    await queryInterface.dropTable("billing_profiles");
  }
};
