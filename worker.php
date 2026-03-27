<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    echo "This script is CLI only.";
    exit;
}

$campaignStatus = appSetting('campaign_status', 'paused');
if ($campaignStatus !== 'active') {
    echo "Campaign is paused.\n";
    exit;
}

$config = config()['app'];
$dailyLimit = (int) $config['daily_send_limit'];
$batchLimit = max(1, min((int) $config['worker_batch_limit'], 50));
$alreadySentToday = getTodaySentCount();

if ($alreadySentToday >= $dailyLimit) {
    echo "Daily send limit reached ({$dailyLimit}).\n";
    exit;
}

$remainingToday = $dailyLimit - $alreadySentToday;
$limit = min($batchLimit, $remainingToday);

$sql = 'SELECT q.id AS queue_id, q.lead_id, q.step_number, q.scheduled_time, l.name, l.company, l.email, l.city, l.status, l.reply_status,
               s.subject, s.body, s.delay_days
        FROM mail_queue q
        JOIN leads l ON l.id = q.lead_id
        JOIN email_sequences s ON s.step_number = q.step_number
        WHERE q.status = "pending"
          AND q.scheduled_time <= NOW()
        ORDER BY q.scheduled_time ASC
        LIMIT :limit';

$stmt = db()->prepare($sql);
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->execute();
$jobs = $stmt->fetchAll();

if (!$jobs) {
    echo "No pending emails due.\n";
    exit;
}

$processed = 0;
foreach ($jobs as $job) {
    $queueId = (int) $job['queue_id'];
    $leadId = (int) $job['lead_id'];
    $stepNumber = (int) $job['step_number'];

    if (!isValidEmail($job['email']) || in_array($job['status'], ['replied', 'bounced'], true) || $job['reply_status'] !== 'no_reply') {
        $update = db()->prepare('UPDATE mail_queue SET status = "failed", error_message = :error_message WHERE id = :id AND status = "pending"');
        $update->execute(['id' => $queueId, 'error_message' => 'Skipped: invalid email or lead already replied/bounced']);
        continue;
    }

    $variables = $job;
    $variables['from_name'] = config()['smtp']['from_name'];
    $subject = renderTemplate($job['subject'], $variables);
    $body = renderTemplate($job['body'], $variables);

    $send = sendPlainTextEmail($job['email'], $job['name'], $subject, $body);

    if ($send['success']) {
        $qStmt = db()->prepare('UPDATE mail_queue SET status = "sent", sent_at = NOW(), error_message = NULL WHERE id = :id AND status = "pending"');
        $qStmt->execute(['id' => $queueId]);

        $nextStatus = leadStatusFromStep($stepNumber);
        $nextFollowup = null;
        $nextStep = $stepNumber + 1;

        if ($nextStep <= 5) {
            $next = db()->prepare('SELECT delay_days FROM email_sequences WHERE step_number = :step LIMIT 1');
            $next->execute(['step' => $nextStep]);
            $delayDays = (int) ($next->fetchColumn() ?: 0);

            $nextDate = (new DateTimeImmutable('now'))->modify('+' . $delayDays . ' days');
            $nextFollowup = $nextDate->format('Y-m-d H:i:s');
            queueEmail($leadId, $nextStep, $nextFollowup);
        }

        $lStmt = db()->prepare(
            'UPDATE leads SET status = :status, last_sent_date = NOW(), next_followup_date = :next_followup_date WHERE id = :id'
        );
        $lStmt->execute([
            'status' => $nextStatus,
            'next_followup_date' => $nextFollowup,
            'id' => $leadId,
        ]);

        $processed++;
        echo "Sent queue #{$queueId} to {$job['email']} (step {$stepNumber}).\n";

        $delay = random_int((int) $config['min_send_delay_seconds'], (int) $config['max_send_delay_seconds']);
        sleep($delay);
    } else {
        $qStmt = db()->prepare('UPDATE mail_queue SET status = "failed", error_message = :error_message WHERE id = :id AND status = "pending"');
        $qStmt->execute([
            'id' => $queueId,
            'error_message' => mb_substr((string) $send['error'], 0, 250),
        ]);
        echo "Failed queue #{$queueId}: {$send['error']}\n";
    }
}

echo "Worker complete. Sent {$processed} emails.\n";
