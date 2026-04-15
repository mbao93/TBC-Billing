require("dotenv").config();
const app = require("./app");
const sequelize = require("./config/database");
const { loadGepgConfig } = require("./config/gepg");

const port = Number(process.env.PORT || 3000);

async function startServer() {
  try {
    loadGepgConfig();
    await sequelize.authenticate();
    app.listen(port, () => {
      // eslint-disable-next-line no-console
      console.log(`Billing backend listening on port ${port}`);
    });
  } catch (error) {
    // eslint-disable-next-line no-console
    console.error("Failed to start server:", error.message);
    process.exit(1);
  }
}

startServer();
