# Cold Email Automation System (PHP + MySQL)

A lightweight cold outreach platform for small business lead lists with queued sending and automated follow-ups.

## Features

- CSV lead upload (`name, company, email, city`)
- Lead lifecycle statuses (`new`, `email1_sent` ... `replied`, `bounced`)
- 5-step plain text email sequence with variables
- Spintax support (`{Hi|Hello|Hey}`)
- Queue-first architecture (`mail_queue`)
- Background worker (`worker.php`) for cron
- Daily send cap (default 50/day)
- Per-run batch cap (default 20/run)
- Random send delay (30–120 seconds)
- Duplicate prevention with unique queue key
- Manual reply handling that stops future follow-ups
- Simple session-based admin login

## Tech Stack

- PHP 8+
- MySQL 5.7+/8+
- PHPMailer over SMTP
- Bootstrap 5 UI

## Setup

1. Create database and import schema:

```bash
mysql -u root -p cold_email_system < sql/schema.sql
```

2. Install PHPMailer:

```bash
composer install
```

3. Configure credentials in `config/config.php`:
   - MySQL connection
   - SMTP host/username/password
   - sender identity

4. Serve the project with Apache/Nginx + PHP.

5. Login with default user:
   - username: `admin`
   - password: `admin123`
   - Change immediately in DB.

## Cron

Run the queue worker every 10 minutes:

```cron
*/10 * * * * php /path/to/email-system/worker.php >> /path/to/email-system/worker.log 2>&1
```

## Deliverability defaults in this build

- Plain text emails only
- First email template includes no links
- Daily cap set to 50 (editable in `config/config.php`)
- Randomized timing between sends

## Main Pages

- `login.php` - admin authentication
- `index.php` - analytics snapshot
- `upload_leads.php` - CSV importer
- `leads.php` - filters + reply status controls
- `campaign.php` - start/pause campaign
- `queue.php` - queue monitoring
- `sequences.php` - 5-step sequence editor

## Notes

- `worker.php` is CLI-only and respects campaign pause.
- Follow-up scheduling happens after successful send.
- If a lead is marked replied/interested/not_interested, pending queue entries are removed.
