CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS leads (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    company VARCHAR(150) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    city VARCHAR(100) DEFAULT '',
    status ENUM('new', 'email1_sent', 'email2_sent', 'email3_sent', 'email4_sent', 'email5_sent', 'replied', 'bounced') NOT NULL DEFAULT 'new',
    last_sent_date DATETIME NULL,
    next_followup_date DATETIME NULL,
    reply_status ENUM('interested', 'not_interested', 'no_reply') NOT NULL DEFAULT 'no_reply',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS email_sequences (
    id INT AUTO_INCREMENT PRIMARY KEY,
    step_number TINYINT NOT NULL UNIQUE,
    subject VARCHAR(255) NOT NULL,
    body TEXT NOT NULL,
    delay_days INT NOT NULL DEFAULT 2,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS mail_queue (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    lead_id INT NOT NULL,
    step_number TINYINT NOT NULL,
    scheduled_time DATETIME NOT NULL,
    status ENUM('pending', 'sent', 'failed') NOT NULL DEFAULT 'pending',
    sent_at DATETIME NULL,
    error_message VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_lead_step (lead_id, step_number),
    INDEX idx_status_time (status, scheduled_time),
    CONSTRAINT fk_queue_lead FOREIGN KEY (lead_id) REFERENCES leads(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS app_settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) NOT NULL UNIQUE,
    setting_value VARCHAR(255) NOT NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

INSERT INTO app_settings (setting_key, setting_value)
VALUES ('campaign_status', 'paused')
ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value);

INSERT INTO email_sequences (step_number, subject, body, delay_days) VALUES
(1, '{Hi|Hello|Hey} {{name}}', 'Hi {{name}},\n\nI help {{company}} in {{city}} generate more local leads with automated follow-up.\n\nWould you be open to a quick chat this week?\n\n- {{from_name}}', 0),
(2, 'Quick follow-up, {{name}}', 'Hi {{name}},\n\nJust checking in on my note from earlier this week.\n\nWould it make sense to share a short idea for {{company}}?', 2),
(3, '{{name}}, should I close this out?', 'Hi {{name}},\n\nIf now is not the right time, no problem.\n\nHappy to reconnect later if useful.', 3),
(4, 'Still relevant for {{company}}?', 'Hey {{name}},\n\nWanted to follow up one last time in case this slipped through.', 4),
(5, 'Final follow-up', 'Hi {{name}},\n\nI will close your file for now.\n\nIf you want help later, just reply "interested".', 5)
ON DUPLICATE KEY UPDATE
subject = VALUES(subject),
body = VALUES(body),
delay_days = VALUES(delay_days);

-- Create admin user (replace password immediately after first login).
-- Password below = admin123
INSERT INTO users (username, password)
VALUES ('admin', '$2y$10$2ii6yxM59fJfnh6N69rro.Q6fQxjPvwgwCXWwNOyp5o3jQDx5GWY6')
ON DUPLICATE KEY UPDATE username = VALUES(username);
