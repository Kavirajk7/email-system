<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
requireLogin();

$rows = db()->query(
    'SELECT q.*, l.email, l.name
     FROM mail_queue q
     JOIN leads l ON l.id = q.lead_id
     ORDER BY q.scheduled_time ASC, q.id DESC
     LIMIT 500'
)->fetchAll();

require __DIR__ . '/includes/header.php';
?>
<div class="card">
    <div class="card-body table-responsive">
        <h5>Queue Monitor</h5>
        <table class="table table-sm table-striped">
            <thead><tr><th>ID</th><th>Lead</th><th>Email</th><th>Step</th><th>Scheduled</th><th>Status</th><th>Sent At</th><th>Error</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $row): ?>
                <tr>
                    <td><?= (int) $row['id'] ?></td>
                    <td><?= htmlspecialchars($row['name']) ?></td>
                    <td><?= htmlspecialchars($row['email']) ?></td>
                    <td><?= (int) $row['step_number'] ?></td>
                    <td><?= htmlspecialchars($row['scheduled_time']) ?></td>
                    <td><?= htmlspecialchars($row['status']) ?></td>
                    <td><?= htmlspecialchars((string) $row['sent_at']) ?></td>
                    <td><?= htmlspecialchars((string) $row['error_message']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
