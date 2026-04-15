const { AuditTrail } = require("../models");

async function createAuditEntry({
  actor = "system",
  action,
  entityName,
  entityId,
  beforeData = null,
  afterData = null,
  correlationId = null,
}) {
  await AuditTrail.create({
    actor,
    action,
    entity_name: entityName,
    entity_id: String(entityId),
    before_data: beforeData,
    after_data: afterData,
    correlation_id: correlationId,
  });
}

module.exports = {
  createAuditEntry,
};
