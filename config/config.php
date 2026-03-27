<?php

declare(strict_types=1);

return [
    'db' => [
        'host' => '127.0.0.1',
        'port' => 3306,
        'name' => 'cold_email_system',
        'user' => 'root',
        'pass' => '',
        'charset' => 'utf8mb4',
    ],
    'app' => [
        'base_url' => '',
        'daily_send_limit' => 50,
        'worker_batch_limit' => 20,
        'min_send_delay_seconds' => 30,
        'max_send_delay_seconds' => 120,
    ],
    'smtp' => [
        'host' => 'smtp.example.com',
        'port' => 587,
        'username' => 'you@example.com',
        'password' => 'replace_me',
        'encryption' => 'tls',
        'from_email' => 'you@example.com',
        'from_name' => 'Your Name',
    ],
];
