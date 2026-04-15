'use strict';

/** @type {import('sequelize-cli').Migration} */
module.exports = {
  async up(queryInterface, Sequelize) {
    await queryInterface.createTable("billing_transactions", {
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
      billing_profile_id: {
        type: Sequelize.INTEGER,
        allowNull: false,
        references: {
          model: "billing_profiles",
          key: "id",
        },
        onUpdate: "CASCADE",
        onDelete: "CASCADE",
      },
      amount: {
        type: Sequelize.DECIMAL(12, 2),
        allowNull: false,
      },
      payment_method: {
        type: Sequelize.STRING(50),
        allowNull: false,
      },
      package_name: {
        type: Sequelize.STRING(100),
        allowNull: false,
      },
      subscription_type: {
        type: Sequelize.STRING(100),
        allowNull: false,
      },
      control_number: {
        type: Sequelize.STRING(64),
        allowNull: false,
        unique: true,
      },
      status: {
        type: Sequelize.ENUM("pending", "paid", "failed"),
        allowNull: false,
        defaultValue: "pending",
      },
      gepg_reference: {
        type: Sequelize.STRING(120),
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
    await queryInterface.addIndex("billing_transactions", ["created_at"], {
      name: "billing_transactions_created_at_idx",
    });
    await queryInterface.addIndex("billing_transactions", ["status"], {
      name: "billing_transactions_status_idx",
    });
    await queryInterface.addIndex("billing_transactions", ["control_number"], {
      name: "billing_transactions_control_number_idx",
    });
  },

  async down(queryInterface) {
    await queryInterface.dropTable("billing_transactions");
    await queryInterface.sequelize.query(
      'DROP TYPE IF EXISTS "enum_billing_transactions_status";'
    );
  }
};
