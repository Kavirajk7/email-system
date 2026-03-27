<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $leadId = (int) ($_POST['lead_id'] ?? 0);
    $action = $_POST['action'] ?? '';

    if ($leadId > 0 && in_array($action, ['replied', 'interested', 'not_interested'], true)) {
        if ($action === 'replied') {
            $stmt = db()->prepare('UPDATE leads SET status = "replied", reply_status = "no_reply", next_followup_date = NULL WHERE id = :id');
            $stmt->execute(['id' => $leadId]);
            clearPendingQueueForLead($leadId);
        } else {
            $stmt = db()->prepare('UPDATE leads SET status = "replied", reply_status = :reply_status, next_followup_date = NULL WHERE id = :id');
            $stmt->execute(['id' => $leadId, 'reply_status' => $action]);
            clearPendingQueueForLead($leadId);
        }
        flash('Lead status updated and pending follow-ups stopped.');
    }

    header('Location: leads.php');
    exit;
}

$statusFilter = $_GET['status'] ?? '';
$replyFilter = $_GET['reply_status'] ?? '';
$params = [];
$conditions = [];

if ($statusFilter !== '') {
    $conditions[] = 'status = :status';
    $params['status'] = $statusFilter;
}
if ($replyFilter !== '') {
    $conditions[] = 'reply_status = :reply_status';
    $params['reply_status'] = $replyFilter;
}

$sql = 'SELECT * FROM leads';
if ($conditions) {
    $sql .= ' WHERE ' . implode(' AND ', $conditions);
}
$sql .= ' ORDER BY id DESC LIMIT 500';

$stmt = db()->prepare($sql);
$stmt->execute($params);
$leads = $stmt->fetchAll();

require __DIR__ . '/includes/header.php';
?>
<div class="card mb-3">
    <div class="card-body">
        <form class="row g-2">
            <div class="col-md-3">
                <select name="status" class="form-select">
                    <option value="">All statuses</option>
                    <?php foreach (['new', 'email1_sent', 'email2_sent', 'email3_sent', 'email4_sent', 'email5_sent', 'replied', 'bounced'] as $status): ?>
                        <option value="<?= $status ?>" <?= $statusFilter === $status ? 'selected' : '' ?>><?= $status ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <select name="reply_status" class="form-select">
                    <option value="">All reply statuses</option>
                    <?php foreach (['no_reply', 'interested', 'not_interested'] as $reply): ?>
                        <option value="<?= $reply ?>" <?= $replyFilter === $reply ? 'selected' : '' ?>><?= $reply ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2"><button class="btn btn-outline-primary w-100">Filter</button></div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-body table-responsive">
        <table class="table table-striped table-sm align-middle">
            <thead><tr><th>ID</th><th>Name</th><th>Company</th><th>Email</th><th>City</th><th>Status</th><th>Reply</th><th>Next Follow-up</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($leads as $lead): ?>
                <tr>
                    <td><?= (int) $lead['id'] ?></td>
                    <td><?= htmlspecialchars($lead['name']) ?></td>
                    <td><?= htmlspecialchars($lead['company']) ?></td>
                    <td><?= htmlspecialchars($lead['email']) ?></td>
                    <td><?= htmlspecialchars($lead['city']) ?></td>
                    <td><?= htmlspecialchars($lead['status']) ?></td>
                    <td><?= htmlspecialchars($lead['reply_status']) ?></td>
                    <td><?= htmlspecialchars((string) $lead['next_followup_date']) ?></td>
                    <td>
                        <form method="post" class="d-flex gap-1">
                            <input type="hidden" name="lead_id" value="<?= (int) $lead['id'] ?>">
                            <button name="action" value="replied" class="btn btn-sm btn-secondary">Replied</button>
                            <button name="action" value="interested" class="btn btn-sm btn-success">Interested</button>
                            <button name="action" value="not_interested" class="btn btn-sm btn-danger">Not Interested</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
