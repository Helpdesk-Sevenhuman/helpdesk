CREATE TABLE IF NOT EXISTS dispatch_settings (
    id TINYINT UNSIGNED PRIMARY KEY,
    enabled TINYINT(1) NOT NULL DEFAULT 1,
    CHECK (id = 1)
) ENGINE=InnoDB;

INSERT INTO dispatch_settings (id,enabled) VALUES (1,1)
    ON DUPLICATE KEY UPDATE id=1;
