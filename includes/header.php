<?php
$flash = flash();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Cold Email System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4">
    <div class="container-fluid">
        <a class="navbar-brand" href="index.php">Cold Email System</a>
        <?php if (isLoggedIn()): ?>
            <div class="navbar-nav">
                <a class="nav-link" href="upload_leads.php">Upload Leads</a>
                <a class="nav-link" href="leads.php">Leads</a>
                <a class="nav-link" href="campaign.php">Campaign</a>
                <a class="nav-link" href="queue.php">Queue</a>
                <a class="nav-link" href="sequences.php">Sequences</a>
                <a class="nav-link" href="logout.php">Logout</a>
            </div>
        <?php endif; ?>
    </div>
</nav>
<div class="container pb-5">
    <?php if ($flash): ?>
        <div class="alert alert-<?= htmlspecialchars($flash['type'], ENT_QUOTES) ?>">
            <?= htmlspecialchars($flash['message'], ENT_QUOTES) ?>
        </div>
    <?php endif; ?>
