<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'start') {
        setAppSetting('campaign_status', 'active');

        $leads = db()->query(
            "SELECT id, email FROM leads
             WHERE status = 'new' AND reply_status = 'no_reply'"
        )->fetchAll();

        $scheduledAt = (new DateTimeImmutable('now'))->format('Y-m-d H:i:s');
        $queued = 0;
        foreach ($leads as $lead) {
            if (!isValidEmail($lead['email'])) {
                continue;
            }

            if (queueEmail((int) $lead['id'], 1, $scheduledAt)) {
                $queued++;
            }
        }

        flash("Campaign started. Queued {$queued} first-touch emails.");
    }

    if ($action === 'pause') {
        setAppSetting('campaign_status', 'paused');
        flash('Campaign paused. Worker will skip sending while paused.', 'warning');
    }

    header('Location: campaign.php');
    exit;
}

$status = appSetting('campaign_status', 'paused');
$pending = (int) db()->query("SELECT COUNT(*) FROM mail_queue WHERE status = 'pending'")->fetchColumn();
$failed = (int) db()->query("SELECT COUNT(*) FROM mail_queue WHERE status = 'failed'")->fetchColumn();
$sent = (int) db()->query("SELECT COUNT(*) FROM mail_queue WHERE status = 'sent'")->fetchColumn();

require __DIR__ . '/includes/header.php';
?>
<div class="card mb-3">
    <div class="card-body">
        <h5>Campaign Control</h5>
        <p>Status: <strong><?= htmlspecialchars($status) ?></strong></p>
        <form method="post" class="d-inline">
            <button name="action" value="start" class="btn btn-success">Start Campaign</button>
        </form>
        <form method="post" class="d-inline">
            <button name="action" value="pause" class="btn btn-warning">Pause Campaign</button>
        </form>
    </div>
</div>
<div class="row g-3">
    <div class="col-md-4"><div class="card"><div class="card-body"><h6>Pending Queue</h6><strong><?= $pending ?></strong></div></div></div>
    <div class="col-md-4"><div class="card"><div class="card-body"><h6>Sent Total</h6><strong><?= $sent ?></strong></div></div></div>
    <div class="col-md-4"><div class="card"><div class="card-body"><h6>Failed Total</h6><strong><?= $failed ?></strong></div></div></div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
