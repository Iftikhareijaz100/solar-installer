<?php
// Shared backend helpers for the Hostinger PHP endpoints.
// Everything lives on the Hostinger server: MySQL for data, PHP mail() for alerts. No outside services.
//
// Private settings (never in Git) are read from the first of these files that exists:
//   1. <account>/domains/solarrequests.com/solarrequests-config.php   (outside public_html, best)
//   2. public_html/api/config.local.php                               (blocked from the web by .htaccess)
// Each file is:  <?php return ['DB_HOST'=>'127.0.0.1','DB_NAME'=>'...','DB_USER'=>'...','DB_PASS'=>'...',
//                              'ADMIN_HASH'=>'<password_hash>','HASH_SECRET'=>'...','NOTIFY_EMAIL'=>'you@example.com'];

if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === '_db.php') { http_response_code(404); exit; }

const SR_SCHEMA_VERSION = 1;
const SR_STATUSES = ['new' => 'New', 'contacted' => 'Contacted', 'in_talks' => 'In talks', 'customer' => 'Customer', 'not_now' => 'Not now'];

function sr_config(): array {
    static $cfg = null;
    if ($cfg !== null) return $cfg;
    $cfg = [];
    foreach ([dirname(__DIR__, 2) . '/solarrequests-config.php', __DIR__ . '/config.local.php'] as $file) {
        if (is_file($file)) {
            $c = include $file;
            if (is_array($c)) { $cfg = $c; break; }
        }
    }
    return $cfg;
}

function sr_db(): ?PDO {
    static $pdo = false;
    if ($pdo !== false) return $pdo;
    $c = sr_config();
    $opts = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_TIMEOUT => 5,
    ];
    try {
        if (!empty($c['DB_DSN'])) { // used for local tests only
            $pdo = new PDO($c['DB_DSN'], $c['DB_USER'] ?? null, $c['DB_PASS'] ?? null, $opts);
        } elseif (!empty($c['DB_NAME']) && !empty($c['DB_USER'])) {
            $dsn = 'mysql:host=' . ($c['DB_HOST'] ?? '127.0.0.1') . ';dbname=' . $c['DB_NAME'] . ';charset=utf8mb4';
            $pdo = new PDO($dsn, $c['DB_USER'], $c['DB_PASS'] ?? '', $opts);
        } else {
            return $pdo = null;
        }
        sr_ensure_schema($pdo);
    } catch (Throwable $e) {
        error_log('solarrequests db: ' . $e->getMessage());
        $pdo = null;
    }
    return $pdo;
}

function sr_driver(PDO $db): string { return $db->getAttribute(PDO::ATTR_DRIVER_NAME); }

function sr_ensure_schema(PDO $db): void {
    try {
        $v = $db->query("SELECT v FROM sr_meta WHERE k = 'schema'")->fetchColumn();
        if ((int) $v >= SR_SCHEMA_VERSION) return;
    } catch (Throwable $e) { /* first run: tables do not exist yet */ }

    $mysql = sr_driver($db) === 'mysql';
    $tail = $mysql ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci' : '';
    $id = $mysql ? 'BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
    $stmts = [
        "CREATE TABLE IF NOT EXISTS sr_meta (k VARCHAR(40) NOT NULL PRIMARY KEY, v VARCHAR(100) NOT NULL)$tail",
        "CREATE TABLE IF NOT EXISTS contact_requests (
            id $id,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL,
            name VARCHAR(80) NOT NULL,
            company VARCHAR(120) NOT NULL,
            phone VARCHAR(20) NOT NULL,
            city VARCHAR(60) NOT NULL,
            team_size VARCHAR(40) NULL,
            interest VARCHAR(60) NULL,
            message TEXT NULL,
            consent TINYINT NOT NULL DEFAULT 1,
            status VARCHAR(12) NOT NULL DEFAULT 'new',
            note VARCHAR(500) NULL
        )$tail",
        "CREATE TABLE IF NOT EXISTS page_visits (
            day DATE NOT NULL,
            path VARCHAR(41) NOT NULL,
            visits INTEGER NOT NULL DEFAULT 0,
            PRIMARY KEY (day, path)
        )$tail",
        "CREATE TABLE IF NOT EXISTS rate_limits (
            bucket CHAR(64) NOT NULL,
            kind VARCHAR(12) NOT NULL,
            hits INTEGER NOT NULL DEFAULT 0,
            window_start DATETIME NOT NULL,
            PRIMARY KEY (bucket, kind)
        )$tail",
        'CREATE INDEX idx_contact_created ON contact_requests (created_at)',
        'CREATE INDEX idx_contact_status ON contact_requests (status)',
    ];
    foreach ($stmts as $sql) {
        try { $db->exec($sql); } catch (Throwable $e) {
            // CREATE INDEX has no IF NOT EXISTS in MySQL: ignore "already exists" on a re-run
            if (stripos($sql, 'CREATE INDEX') !== 0) throw $e;
        }
    }
    $up = $mysql
        ? "INSERT INTO sr_meta (k, v) VALUES ('schema', ?) ON DUPLICATE KEY UPDATE v = VALUES(v)"
        : "INSERT INTO sr_meta (k, v) VALUES ('schema', ?) ON CONFLICT(k) DO UPDATE SET v = excluded.v";
    $db->prepare($up)->execute([(string) SR_SCHEMA_VERSION]);
}

function sr_now(): string { return gmdate('Y-m-d H:i:s'); }

function sr_clean($v, int $max): string {
    if (!is_string($v)) return '';
    $v = preg_replace('/[\x00-\x1F\x7F]/u', ' ', $v) ?? '';
    return mb_substr(trim($v), 0, $max);
}

// ---- who is calling (only used as a hashed bucket for rate limits, never stored in readable form)
function sr_client_ip(): string {
    foreach (['HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR'] as $h) {
        if (!empty($_SERVER[$h])) {
            $ip = trim(explode(',', (string) $_SERVER[$h])[0]);
            if (filter_var($ip, FILTER_VALIDATE_IP)) return $ip;
        }
    }
    return '0.0.0.0';
}

function sr_bucket(string $scope = 'ip'): string {
    $secret = (string) (sr_config()['HASH_SECRET'] ?? 'solarrequests');
    return hash_hmac('sha256', $scope === 'global' ? 'global' : sr_client_ip(), $secret);
}

// True when this caller already used up its allowance for $kind inside the time window.
function sr_rate_blocked(PDO $db, string $kind, int $max, int $window, string $scope = 'ip'): bool {
    $st = $db->prepare('SELECT hits, window_start FROM rate_limits WHERE bucket = ? AND kind = ?');
    $st->execute([sr_bucket($scope), $kind]);
    $row = $st->fetch();
    if (!$row) return false;
    if (strtotime($row['window_start'] . ' UTC') < time() - $window) return false;
    return (int) $row['hits'] >= $max;
}

function sr_rate_add(PDO $db, string $kind, int $window, string $scope = 'ip'): void {
    $bucket = sr_bucket($scope);
    $st = $db->prepare('SELECT window_start FROM rate_limits WHERE bucket = ? AND kind = ?');
    $st->execute([$bucket, $kind]);
    $row = $st->fetch();
    if ($row && strtotime($row['window_start'] . ' UTC') >= time() - $window) {
        $db->prepare('UPDATE rate_limits SET hits = hits + 1 WHERE bucket = ? AND kind = ?')->execute([$bucket, $kind]);
        return;
    }
    $db->prepare('DELETE FROM rate_limits WHERE bucket = ? AND kind = ?')->execute([$bucket, $kind]);
    $db->prepare('INSERT INTO rate_limits (bucket, kind, hits, window_start) VALUES (?, ?, 1, ?)')->execute([$bucket, $kind, sr_now()]);
}

// ---- helpers shared by the endpoints, the admin page and the daily job
function sr_wa_number(string $phone): string {
    $d = preg_replace('/\D/', '', $phone) ?? '';
    if (strlen($d) === 11 && $d[0] === '0') return '92' . substr($d, 1); // 0300 1234567 -> 92300...
    if (strlen($d) === 10 && $d[0] === '3') return '92' . $d;           // 300 1234567  -> 92300...
    return $d;
}

function sr_local_time(string $utc, string $fmt = 'd M Y, H:i'): string {
    try {
        return (new DateTime($utc, new DateTimeZone('UTC')))->setTimezone(new DateTimeZone('Asia/Karachi'))->format($fmt);
    } catch (Throwable $e) { return $utc; }
}

function sr_today_pk(): string { return (new DateTime('now', new DateTimeZone('Asia/Karachi')))->format('Y-m-d'); }

// Sends one plain-text email to the owner. Returns false when no address is set or the server refuses.
function sr_notify(string $subject, string $body): bool {
    $to = trim((string) (sr_config()['NOTIFY_EMAIL'] ?? ''));
    if ($to === '' || !filter_var($to, FILTER_VALIDATE_EMAIL)) return false;
    $subject = preg_replace('/[\r\n]+/', ' ', $subject) ?? '';
    $headers = [
        'From: SolarRequests <noreply@solarrequests.com>',
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
        'X-Mailer: SolarRequests',
    ];
    try {
        return @mail($to, mb_encode_mimeheader($subject, 'UTF-8', 'B'), $body, implode("\r\n", $headers), '-fnoreply@solarrequests.com');
    } catch (Throwable $e) { return false; }
}
