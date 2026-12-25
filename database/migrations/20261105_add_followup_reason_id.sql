ALTER TABLE followup
    ADD COLUMN followup_reason_id INT(11) DEFAULT NULL AFTER followup_action;
