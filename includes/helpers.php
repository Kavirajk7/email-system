<?php

declare(strict_types=1);

function config(): array
{
    static $config = null;

    if ($config === null) {
        $config = require __DIR__ . '/../config/config.php';
    }

    return $config;
}

function appSetting(string $key, ?string $default = null): ?string
{
    $stmt = db()->prepare('SELECT setting_value FROM app_settings WHERE setting_key = :setting_key LIMIT 1');
    $stmt->execute(['setting_key' => $key]);
    $value = $stmt->fetchColumn();

    return $value === false ? $default : (string) $value;
}

function setAppSetting(string $key, string $value): void
{
    $stmt = db()->prepare(
        'INSERT INTO app_settings (setting_key, setting_value) VALUES (:setting_key, :setting_value)
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = NOW()'
    );
    $stmt->execute([
        'setting_key' => $key,
        'setting_value' => $value,
    ]);
}

function flash(?string $message = null, string $type = 'success'): ?array
{
    if ($message !== null) {
        $_SESSION['flash'] = ['message' => $message, 'type' => $type];
        return null;
    }

    if (!isset($_SESSION['flash'])) {
        return null;
    }

    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);

    return $flash;
}

function renderTemplate(string $text, array $variables): string
{
    $text = expandSpintax($text);

    foreach ($variables as $key => $value) {
        $text = str_replace('{{' . $key . '}}', (string) $value, $text);
    }

    return preg_replace('/{{\s*[a-zA-Z0-9_]+\s*}}/', '', $text) ?? $text;
}

function expandSpintax(string $text): string
{
    return preg_replace_callback('/\{([^{}]+)\}/', static function (array $matches): string {
        $parts = explode('|', $matches[1]);
        return $parts[array_rand($parts)];
    }, $text) ?? $text;
}

function isValidEmail(string $email): bool
{
    return (bool) filter_var($email, FILTER_VALIDATE_EMAIL);
}

function getTodaySentCount(): int
{
    $stmt = db()->query('SELECT COUNT(*) FROM mail_queue WHERE status = "sent" AND DATE(sent_at) = CURDATE()');
    return (int) $stmt->fetchColumn();
}

function queueEmail(int $leadId, int $stepNumber, string $scheduledTime): bool
{
    $stmt = db()->prepare(
        'INSERT IGNORE INTO mail_queue (lead_id, step_number, scheduled_time, status)
         VALUES (:lead_id, :step_number, :scheduled_time, "pending")'
    );

    return $stmt->execute([
        'lead_id' => $leadId,
        'step_number' => $stepNumber,
        'scheduled_time' => $scheduledTime,
    ]);
}

function clearPendingQueueForLead(int $leadId): void
{
    $stmt = db()->prepare('DELETE FROM mail_queue WHERE lead_id = :lead_id AND status = "pending"');
    $stmt->execute(['lead_id' => $leadId]);
}

function leadStatusFromStep(int $step): string
{
    return sprintf('email%d_sent', $step);
}
