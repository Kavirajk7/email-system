<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $step = (int) ($_POST['step_number'] ?? 0);
    $subject = trim($_POST['subject'] ?? '');
    $body = trim($_POST['body'] ?? '');
    $delayDays = (int) ($_POST['delay_days'] ?? 0);

    if ($step >= 1 && $step <= 5) {
        $stmt = db()->prepare(
            'INSERT INTO email_sequences (step_number, subject, body, delay_days)
             VALUES (:step_number, :subject, :body, :delay_days)
             ON DUPLICATE KEY UPDATE subject = VALUES(subject), body = VALUES(body), delay_days = VALUES(delay_days)'
        );
        $stmt->execute([
            'step_number' => $step,
            'subject' => $subject,
            'body' => $body,
            'delay_days' => $delayDays,
        ]);
        flash('Email sequence step saved.');
    }

    header('Location: sequences.php');
    exit;
}

$steps = db()->query('SELECT * FROM email_sequences ORDER BY step_number ASC')->fetchAll();
$byStep = [];
foreach ($steps as $step) {
    $byStep[(int) $step['step_number']] = $step;
}

require __DIR__ . '/includes/header.php';
?>
<div class="alert alert-info">Use variables like <code>{{name}}</code>, <code>{{company}}</code>, <code>{{city}}</code>. Spintax supported: <code>{Hi|Hello|Hey}</code>.</div>
<?php for ($i = 1; $i <= 5; $i++):
    $row = $byStep[$i] ?? ['subject' => '', 'body' => '', 'delay_days' => ($i === 1 ? 0 : 2)];
?>
    <div class="card mb-3">
        <div class="card-body">
            <h5>Step <?= $i ?></h5>
            <form method="post">
                <input type="hidden" name="step_number" value="<?= $i ?>">
                <div class="mb-2">
                    <label class="form-label">Subject</label>
                    <input class="form-control" name="subject" value="<?= htmlspecialchars($row['subject']) ?>" required>
                </div>
                <div class="mb-2">
                    <label class="form-label">Body (Plain Text)</label>
                    <textarea class="form-control" name="body" rows="4" required><?= htmlspecialchars($row['body']) ?></textarea>
                </div>
                <div class="mb-2">
                    <label class="form-label">Delay days after previous email</label>
                    <input type="number" class="form-control" name="delay_days" min="0" max="30" value="<?= (int) $row['delay_days'] ?>" required>
                </div>
                <button class="btn btn-primary">Save Step <?= $i ?></button>
            </form>
        </div>
    </div>
<?php endfor; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
