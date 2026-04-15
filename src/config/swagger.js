const path = require("path");
const YAML = require("yamljs");

const openapiPath = path.resolve(__dirname, "..", "docs", "openapi.yaml");
const swaggerDocument = YAML.load(openapiPath);

module.exports = swaggerDocument;
