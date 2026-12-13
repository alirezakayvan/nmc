ALTER TABLE people MODIFY party_id BIGINT UNSIGNED NOT NULL, ADD FOREIGN KEY(party_id) REFERENCES parties(id);
ALTER TABLE devices ADD FOREIGN KEY(priority) REFERENCES priorities(priority_value), ADD FOREIGN KEY(status) REFERENCES device_statuses(code);
ALTER TABLE device_stage_progress ADD FOREIGN KEY(status) REFERENCES stage_statuses(code);
