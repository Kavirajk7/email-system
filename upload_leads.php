<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['csv_file'])) {
    $file = $_FILES['csv_file']['tmp_name'] ?? '';

    if (!$file || !is_uploaded_file($file)) {
        flash('Please upload a valid CSV file.', 'danger');
        header('Location: upload_leads.php');
        exit;
    }

    $handle = fopen($file, 'rb');
    if ($handle === false) {
        flash('Could not open CSV file.', 'danger');
        header('Location: upload_leads.php');
        exit;
    }

    $header = fgetcsv($handle);
    $inserted = 0;
    $skipped = 0;

    $stmt = db()->prepare(
        'INSERT INTO leads (name, company, email, city, status, reply_status)
         VALUES (:name, :company, :email, :city, "new", "no_reply")
         ON DUPLICATE KEY UPDATE name = VALUES(name), company = VALUES(company), city = VALUES(city)'
    );

    while (($row = fgetcsv($handle)) !== false) {
        $data = array_combine($header ?: [], $row);
        if (!$data) {
            $skipped++;
            continue;
        }

        $email = trim($data['email'] ?? '');
        if (!isValidEmail($email)) {
            $skipped++;
            continue;
        }

        $stmt->execute([
            'name' => trim($data['name'] ?? ''),
            'company' => trim($data['company'] ?? ''),
            'email' => $email,
            'city' => trim($data['city'] ?? ''),
        ]);
        $inserted++;
    }
    fclose($handle);

    flash("Upload complete. Added/updated: {$inserted}. Skipped invalid rows: {$skipped}", 'success');
    header('Location: upload_leads.php');
    exit;
}

require __DIR__ . '/includes/header.php';
?>
<div class="card">
    <div class="card-body">
        <h5>Upload Leads CSV</h5>
        <p class="text-muted">Expected headers: name, company, email, city</p>
        <form method="post" enctype="multipart/form-data">
            <input type="file" name="csv_file" accept=".csv" class="form-control mb-3" required>
            <button class="btn btn-primary">Upload</button>
        </form>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
