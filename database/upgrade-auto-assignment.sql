ALTER TABLE tickets
    ADD COLUMN dispatch_due_at DATETIME NULL,
    ADD INDEX dispatch_waiting (status, assignee_id, dispatch_due_at);
