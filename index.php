<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
requireLogin();

$leadCounts = db()->query('SELECT status, COUNT(*) AS total FROM leads GROUP BY status')->fetchAll();
$statusTotals = [];
foreach ($leadCounts as $row) {
    $statusTotals[$row['status']] = (int) $row['total'];
}

$sentToday = getTodaySentCount();
$replyCount = (int) db()->query("SELECT COUNT(*) FROM leads WHERE status = 'replied'")->fetchColumn();
$pendingQueue = (int) db()->query("SELECT COUNT(*) FROM mail_queue WHERE status = 'pending'")->fetchColumn();
$campaignStatus = appSetting('campaign_status', 'paused');

require __DIR__ . '/includes/header.php';
?>
<div class="row g-3 mb-4">
    <div class="col-md-3"><div class="card"><div class="card-body"><h6>Campaign Status</h6><strong><?= htmlspecialchars($campaignStatus) ?></strong></div></div></div>
    <div class="col-md-3"><div class="card"><div class="card-body"><h6>Sent Today</h6><strong><?= $sentToday ?></strong></div></div></div>
    <div class="col-md-3"><div class="card"><div class="card-body"><h6>Replies</h6><strong><?= $replyCount ?></strong></div></div></div>
    <div class="col-md-3"><div class="card"><div class="card-body"><h6>Queue Pending</h6><strong><?= $pendingQueue ?></strong></div></div></div>
</div>

<div class="card">
    <div class="card-header">Lead Status Breakdown</div>
    <div class="card-body">
        <ul class="list-group">
            <?php foreach ($statusTotals as $status => $count): ?>
                <li class="list-group-item d-flex justify-content-between">
                    <span><?= htmlspecialchars($status) ?></span>
                    <span><?= $count ?></span>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
