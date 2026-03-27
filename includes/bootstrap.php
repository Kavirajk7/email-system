<?php

declare(strict_types=1);

session_start();

date_default_timezone_set('UTC');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/mailer.php';
