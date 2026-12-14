<?php
// Shared backend helpers for the Hostinger PHP endpoints.
// Everything lives on the Hostinger server: MySQL for data, PHP mail() for alerts. No outside services.
//
// Private settings (never in Git) are read from the first of these files that exists:
//   1. <account>/domains/solarrequests.com/solarrequests-config.php   (outside public_html, survives site updates)
//   2. public_html/api/config.local.php                               (blocked from the web by .htaccess)
// Each file is:  <?php return ['DB_HOST'=>'127.0.0.1','DB_NAME'=>'...','DB_USER'=>'...','DB_PASS'=>'...',
//                              'ADMIN_HASH'=>'<password_hash>','HASH_SECRET'=>'...','NOTIFY_EMAIL'=>'you@example.com'];
// Settings changed from the admin page (password, alert email, switches) live in the database and win over the file.

if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === '_db.php') { http_response_code(404); exit; }

const SR_SCHEMA_VERSION = 6;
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

// Each step is [sql, optional]. Optional steps (ALTER ... ADD COLUMN, CREATE INDEX) may fail with "already exists" on a re-run.
function sr_migrations(bool $mysql): array {
    $tail = $mysql ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci' : '';
    $id = $mysql ? 'BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
    $txt = $mysql ? 'TEXT' : 'TEXT';
    return [
        1 => [
            ["CREATE TABLE IF NOT EXISTS sr_meta (k VARCHAR(40) NOT NULL PRIMARY KEY, v VARCHAR(100) NOT NULL)$tail", false],
            ["CREATE TABLE IF NOT EXISTS contact_requests (
                id $id, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL,
                name VARCHAR(80) NOT NULL, company VARCHAR(120) NOT NULL, phone VARCHAR(20) NOT NULL, city VARCHAR(60) NOT NULL,
                team_size VARCHAR(40) NULL, interest VARCHAR(60) NULL, message TEXT NULL,
                consent TINYINT NOT NULL DEFAULT 1, status VARCHAR(12) NOT NULL DEFAULT 'new', note VARCHAR(500) NULL
            )$tail", false],
            ["CREATE TABLE IF NOT EXISTS page_visits (
                day DATE NOT NULL, path VARCHAR(41) NOT NULL, visits INTEGER NOT NULL DEFAULT 0, PRIMARY KEY (day, path)
            )$tail", false],
            ["CREATE TABLE IF NOT EXISTS rate_limits (
                bucket CHAR(64) NOT NULL, kind VARCHAR(12) NOT NULL, hits INTEGER NOT NULL DEFAULT 0, window_start DATETIME NOT NULL,
                PRIMARY KEY (bucket, kind)
            )$tail", false],
            ['CREATE INDEX idx_contact_created ON contact_requests (created_at)', true],
            ['CREATE INDEX idx_contact_status ON contact_requests (status)', true],
        ],
        2 => [
            ["CREATE TABLE IF NOT EXISTS sr_settings (k VARCHAR(40) NOT NULL PRIMARY KEY, v $txt NOT NULL)$tail", false],
            ["CREATE TABLE IF NOT EXISTS pageviews (
                id $id, ts DATETIME NOT NULL, vid CHAR(16) NOT NULL, sid CHAR(16) NOT NULL, path VARCHAR(41) NOT NULL,
                landing VARCHAR(41) NULL, ref_host VARCHAR(80) NULL, source VARCHAR(12) NOT NULL DEFAULT 'direct',
                device VARCHAR(8) NOT NULL DEFAULT 'desktop', browser VARCHAR(20) NULL, os VARCHAR(20) NULL,
                screen_w SMALLINT NULL, lang VARCHAR(10) NULL, tz VARCHAR(40) NULL, country CHAR(2) NULL,
                dur INTEGER NULL, scroll SMALLINT NULL
            )$tail", false],
            ['CREATE UNIQUE INDEX idx_pv_vid ON pageviews (vid)', true],
            ['CREATE INDEX idx_pv_ts ON pageviews (ts)', true],
            ['CREATE INDEX idx_pv_sid ON pageviews (sid, ts)', true],
            ["CREATE TABLE IF NOT EXISTS events (
                id $id, ts DATETIME NOT NULL, vid CHAR(16) NULL, sid CHAR(16) NOT NULL, path VARCHAR(41) NOT NULL,
                name VARCHAR(16) NOT NULL, label VARCHAR(40) NULL
            )$tail", false],
            ['CREATE INDEX idx_ev_ts ON events (ts)', true],
            ["CREATE TABLE IF NOT EXISTS admin_devices (
                id $id, token_hash CHAR(64) NOT NULL, label VARCHAR(80) NOT NULL, ips TEXT NULL,
                created_at DATETIME NOT NULL, last_seen DATETIME NOT NULL, revoked TINYINT NOT NULL DEFAULT 0
            )$tail", false],
            ['CREATE UNIQUE INDEX idx_dev_token ON admin_devices (token_hash)', true],
            ["CREATE TABLE IF NOT EXISTS admin_log (
                id $id, ts DATETIME NOT NULL, event VARCHAR(24) NOT NULL, ok TINYINT NOT NULL DEFAULT 1,
                ip VARCHAR(45) NULL, ua VARCHAR(160) NULL, note VARCHAR(160) NULL
            )$tail", false],
            ["CREATE TABLE IF NOT EXISTS admin_codes (
                id $id, ts DATETIME NOT NULL, code_hash CHAR(64) NOT NULL, expires DATETIME NOT NULL,
                attempts SMALLINT NOT NULL DEFAULT 0, used TINYINT NOT NULL DEFAULT 0, sess CHAR(64) NOT NULL
            )$tail", false],
            ['ALTER TABLE contact_requests ADD COLUMN ip VARCHAR(45) NULL', true],
            ['ALTER TABLE contact_requests ADD COLUMN country CHAR(2) NULL', true],
            ['ALTER TABLE contact_requests ADD COLUMN device VARCHAR(8) NULL', true],
            ['ALTER TABLE contact_requests ADD COLUMN browser VARCHAR(20) NULL', true],
            ['ALTER TABLE contact_requests ADD COLUMN os VARCHAR(20) NULL', true],
            ["ALTER TABLE contact_requests ADD COLUMN source VARCHAR(12) NULL", true],
            ['ALTER TABLE contact_requests ADD COLUMN landing VARCHAR(41) NULL', true],
            ['ALTER TABLE contact_requests ADD COLUMN ref_host VARCHAR(80) NULL', true],
            ['ALTER TABLE contact_requests ADD COLUMN sid CHAR(16) NULL', true],
        ],
        3 => [
            ['ALTER TABLE contact_requests ADD COLUMN follow_up DATE NULL', true],
            ['ALTER TABLE contact_requests ADD COLUMN starred TINYINT NOT NULL DEFAULT 0', true],
        ],
        4 => [
            // Installer app (multi-tenant: every row carries company_id)
            ["CREATE TABLE IF NOT EXISTS ap_companies (
                id $id, created_at DATETIME NOT NULL, name VARCHAR(120) NOT NULL, city VARCHAR(60) NULL,
                status VARCHAR(10) NOT NULL DEFAULT 'trial', trial_ends DATE NULL, note VARCHAR(300) NULL
            )$tail", false],
            ["CREATE TABLE IF NOT EXISTS ap_users (
                id $id, company_id INTEGER NOT NULL, email VARCHAR(120) NOT NULL, name VARCHAR(80) NOT NULL,
                pass_hash VARCHAR(100) NOT NULL, role VARCHAR(8) NOT NULL DEFAULT 'owner', must_change TINYINT NOT NULL DEFAULT 1,
                created_at DATETIME NOT NULL, last_login DATETIME NULL, disabled TINYINT NOT NULL DEFAULT 0
            )$tail", false],
            ['CREATE UNIQUE INDEX idx_apu_email ON ap_users (email)', true],
            ["CREATE TABLE IF NOT EXISTS ap_kv (
                company_id INTEGER NOT NULL, k VARCHAR(40) NOT NULL, v TEXT NOT NULL, PRIMARY KEY (company_id, k)
            )$tail", false],
            ["CREATE TABLE IF NOT EXISTS ap_enquiries (
                id $id, company_id INTEGER NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL,
                name VARCHAR(80) NOT NULL, phone VARCHAR(20) NULL, city VARCHAR(60) NULL, disco VARCHAR(12) NULL,
                monthly_bill INTEGER NULL, sanctioned_kw DECIMAL(6,1) NULL, stage VARCHAR(12) NOT NULL DEFAULT 'new',
                needs_you TINYINT NOT NULL DEFAULT 0, source VARCHAR(20) NULL, note TEXT NULL
            )$tail", false],
            ['CREATE INDEX idx_ape_co ON ap_enquiries (company_id, stage)', true],
            ["CREATE TABLE IF NOT EXISTS ap_messages (
                id $id, company_id INTEGER NOT NULL, enquiry_id INTEGER NOT NULL, ts DATETIME NOT NULL,
                who VARCHAR(8) NOT NULL, body TEXT NOT NULL, state VARCHAR(10) NOT NULL DEFAULT 'logged'
            )$tail", false],
            ['CREATE INDEX idx_apm_enq ON ap_messages (company_id, enquiry_id)', true],
            ["CREATE TABLE IF NOT EXISTS ap_quotes (
                id $id, company_id INTEGER NOT NULL, enquiry_id INTEGER NULL, created_at DATETIME NOT NULL, customer VARCHAR(80) NOT NULL,
                kw DECIMAL(6,2) NOT NULL, battery_kwh DECIMAL(6,2) NOT NULL DEFAULT 0, disco VARCHAR(12) NULL,
                lines_json TEXT NOT NULL, total INTEGER NOT NULL, warnings TEXT NULL, status VARCHAR(10) NOT NULL DEFAULT 'draft', approved_by VARCHAR(80) NULL, approved_at DATETIME NULL
            )$tail", false],
            ["CREATE TABLE IF NOT EXISTS ap_battery (
                id $id, company_id INTEGER NOT NULL, created_at DATETIME NOT NULL, name VARCHAR(80) NOT NULL, phone VARCHAR(20) NULL,
                system_kw DECIMAL(6,2) NULL, inverter VARCHAR(60) NULL, installed_year SMALLINT NULL,
                opted_in TINYINT NOT NULL DEFAULT 0, status VARCHAR(10) NOT NULL DEFAULT 'listed', note VARCHAR(300) NULL, updated_at DATETIME NOT NULL
            )$tail", false],
            ["CREATE TABLE IF NOT EXISTS ap_inverters (
                id $id, brand VARCHAR(40) NOT NULL, model VARCHAR(60) NOT NULL, battery_ready TINYINT NOT NULL DEFAULT 0,
                checked_on DATE NULL, note VARCHAR(200) NULL
            )$tail", false],
            ["CREATE TABLE IF NOT EXISTS ap_files (
                id $id, company_id INTEGER NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, customer VARCHAR(80) NOT NULL,
                disco VARCHAR(12) NULL, stage VARCHAR(12) NOT NULL DEFAULT 'docs', docs_json TEXT NULL, agreement_end DATE NULL, note VARCHAR(300) NULL
            )$tail", false],
            ["CREATE TABLE IF NOT EXISTS ap_systems (
                id $id, company_id INTEGER NOT NULL, created_at DATETIME NOT NULL, customer VARCHAR(80) NOT NULL, phone VARCHAR(20) NULL, site VARCHAR(120) NULL,
                installed_on DATE NOT NULL, warranty_years SMALLINT NOT NULL DEFAULT 10, panels VARCHAR(80) NULL, inverter VARCHAR(80) NULL, serial VARCHAR(80) NULL,
                clean_every SMALLINT NOT NULL DEFAULT 6, last_clean DATE NULL
            )$tail", false],
            ["CREATE TABLE IF NOT EXISTS ap_faults (
                id $id, company_id INTEGER NOT NULL, system_id INTEGER NOT NULL, created_at DATETIME NOT NULL, descr VARCHAR(500) NOT NULL, status VARCHAR(10) NOT NULL DEFAULT 'open'
            )$tail", false],
            ["CREATE TABLE IF NOT EXISTS ap_usage (
                id $id, ts DATETIME NOT NULL, company_id INTEGER NOT NULL, kind VARCHAR(12) NOT NULL, ok TINYINT NOT NULL DEFAULT 1, tokens_in INTEGER NULL, tokens_out INTEGER NULL, note VARCHAR(120) NULL
            )$tail", false],
            ['CREATE INDEX idx_apus_ts ON ap_usage (ts)', true],
        ],
        5 => [
            ["CREATE TABLE IF NOT EXISTS ap_activity (
                id $id, company_id INTEGER NOT NULL, ts DATETIME NOT NULL, kind VARCHAR(12) NOT NULL, text VARCHAR(200) NOT NULL
            )$tail", false],
            ['CREATE INDEX idx_apact_co ON ap_activity (company_id, ts)', true],
        ],
        6 => [
            // WhatsApp: the provider's message id, so a retried webhook never stores a message twice
            ['ALTER TABLE ap_messages ADD COLUMN ext_id VARCHAR(80) NULL', true],
            ['CREATE INDEX idx_apm_ext ON ap_messages (company_id, ext_id)', true],
        ],
    ];
}

function sr_ensure_schema(PDO $db): void {
    $have = 0;
    try {
        $have = (int) $db->query("SELECT v FROM sr_meta WHERE k = 'schema'")->fetchColumn();
        if ($have >= SR_SCHEMA_VERSION) return;
    } catch (Throwable $e) { /* first run: tables do not exist yet */ }

    $mysql = sr_driver($db) === 'mysql';
    foreach (sr_migrations($mysql) as $version => $steps) {
        if ($version <= $have) continue;
        foreach ($steps as [$sql, $optional]) {
            try { $db->exec($sql); } catch (Throwable $e) {
                if (!$optional || !preg_match('/duplicate|already exists/i', $e->getMessage())) throw $e;
            }
        }
        $up = $mysql
            ? "INSERT INTO sr_meta (k, v) VALUES ('schema', ?) ON DUPLICATE KEY UPDATE v = VALUES(v)"
            : "INSERT INTO sr_meta (k, v) VALUES ('schema', ?) ON CONFLICT(k) DO UPDATE SET v = excluded.v";
        $db->prepare($up)->execute([(string) $version]);
    }
}

// ---- settings stored in the database (changed from the admin page)
function sr_setting(string $k, ?string $default = null): ?string {
    static $cache = [];
    if (array_key_exists($k, $cache)) return $cache[$k] ?? $default;
    $db = sr_db();
    if (!$db) return $default;
    try {
        $st = $db->prepare('SELECT v FROM sr_settings WHERE k = ?');
        $st->execute([$k]);
        $v = $st->fetchColumn();
        $cache[$k] = $v === false ? null : (string) $v;
    } catch (Throwable $e) { $cache[$k] = null; }
    return $cache[$k] ?? $default;
}

function sr_set(string $k, string $v): void {
    $db = sr_db();
    if (!$db) return;
    $sql = sr_driver($db) === 'mysql'
        ? 'INSERT INTO sr_settings (k, v) VALUES (?, ?) ON DUPLICATE KEY UPDATE v = VALUES(v)'
        : 'INSERT INTO sr_settings (k, v) VALUES (?, ?) ON CONFLICT(k) DO UPDATE SET v = excluded.v';
    $db->prepare($sql)->execute([$k, $v]);
}

function sr_now(): string { return gmdate('Y-m-d H:i:s'); }

function sr_clean($v, int $max): string {
    if (!is_string($v)) return '';
    $v = preg_replace('/[\x00-\x1F\x7F]/u', ' ', $v) ?? '';
    return mb_substr(trim($v), 0, $max);
}

// ---- who is calling
function sr_client_ip(): string {
    foreach (['HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR'] as $h) {
        if (!empty($_SERVER[$h])) {
            $ip = trim(explode(',', (string) $_SERVER[$h])[0]);
            if (filter_var($ip, FILTER_VALIDATE_IP)) return $ip;
        }
    }
    return '0.0.0.0';
}

function sr_secret(): string { return (string) (sr_config()['HASH_SECRET'] ?? 'solarrequests'); }

function sr_bucket(string $scope = 'ip'): string {
    return hash_hmac('sha256', $scope === 'global' ? 'global' : sr_client_ip(), sr_secret());
}

// Anonymous visitor id: changes every day, cannot be turned back into an IP address, never stored with one.
function sr_sid(): string {
    $ua = substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 300);
    return substr(hash_hmac('sha256', sr_client_ip() . '|' . $ua . '|' . sr_today_pk(), sr_secret()), 0, 16);
}

// Two-letter country code, only when the server or its CDN provides one.
function sr_country(): ?string {
    foreach (['HTTP_CF_IPCOUNTRY', 'HTTP_X_COUNTRY_CODE', 'HTTP_X_GEO_COUNTRY', 'GEOIP_COUNTRY_CODE', 'HTTP_CLOUDFRONT_VIEWER_COUNTRY', 'HTTP_X_VERCEL_IP_COUNTRY'] as $h) {
        $v = strtoupper(trim((string) ($_SERVER[$h] ?? '')));
        if (preg_match('/^[A-Z]{2}$/', $v) && $v !== 'XX' && $v !== 'T1') return $v;
    }
    return null;
}

function sr_ua(string $ua): array {
    $device = preg_match('/iPad|Tablet|PlayBook|Silk/i', $ua) || (preg_match('/Android/i', $ua) && !preg_match('/Mobile/i', $ua)) ? 'tablet'
        : (preg_match('/Mobi|iPhone|iPod|Android/i', $ua) ? 'mobile' : 'desktop');
    $browser = 'Other';
    foreach (['Edg' => 'Edge', 'OPR' => 'Opera', 'SamsungBrowser' => 'Samsung', 'Firefox' => 'Firefox', 'FxiOS' => 'Firefox', 'CriOS' => 'Chrome', 'Chrome' => 'Chrome', 'Safari' => 'Safari'] as $needle => $name) {
        if (stripos($ua, $needle) !== false) { $browser = $name; break; }
    }
    $os = 'Other';
    foreach (['Windows' => 'Windows', 'Android' => 'Android', 'iPhone' => 'iOS', 'iPad' => 'iOS', 'iPod' => 'iOS', 'Mac OS' => 'macOS', 'CrOS' => 'ChromeOS', 'Linux' => 'Linux'] as $needle => $name) {
        if (stripos($ua, $needle) !== false) { $os = $name; break; }
    }
    return ['device' => $device, 'browser' => $browser, 'os' => $os];
}

function sr_source(string $refHost, string $utm = ''): string {
    $s = strtolower($utm ?: $refHost);
    if ($s === '') return 'direct';
    if (preg_match('/whatsapp|wa\.me/', $s)) return 'whatsapp';
    if ($s === 'call') return 'call';
    if (preg_match('/google|bing|duckduckgo|yahoo|yandex|baidu|ecosia|search/', $s)) return 'search';
    if (preg_match('/facebook|fb\.|instagram|twitter|t\.co|^x\.com|linkedin|youtube|tiktok|snapchat|pinterest|reddit|threads/', $s)) return 'social';
    if (preg_match('/mail|gmail|outlook|newsletter/', $s)) return 'email';
    return 'referral';
}

// ---- rate limits (hashed visitor bucket, nothing readable)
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
    if (strlen($d) === 11 && $d[0] === '0') return '92' . substr($d, 1);
    if (strlen($d) === 10 && $d[0] === '3') return '92' . $d;
    return $d;
}

function sr_tz(): DateTimeZone { return new DateTimeZone('Asia/Karachi'); }

function sr_local_time(string $utc, string $fmt = 'd M Y, H:i'): string {
    try { return (new DateTime($utc, new DateTimeZone('UTC')))->setTimezone(sr_tz())->format($fmt); }
    catch (Throwable $e) { return $utc; }
}

function sr_today_pk(): string { return (new DateTime('now', sr_tz()))->format('Y-m-d'); }

function sr_alert_email(): string {
    $e = trim((string) (sr_setting('notify_email') ?? (sr_config()['NOTIFY_EMAIL'] ?? '')));
    return filter_var($e, FILTER_VALIDATE_EMAIL) ? $e : '';
}

// Sends one plain-text email. Defaults to the owner's alert address. Returns false when it cannot be sent.
function sr_notify(string $subject, string $body, ?string $to = null): bool {
    $to = $to ?? sr_alert_email();
    if ($to === '' || !filter_var($to, FILTER_VALIDATE_EMAIL)) return false;
    $subject = preg_replace('/[\r\n]+/', ' ', $subject) ?? '';
    $log = sr_config()['MAIL_LOG'] ?? '';
    if ($log !== '') { // local tests only: write the mail to a file instead of sending it
        return file_put_contents($log, "TO: $to\nSUBJECT: $subject\n$body\n----\n", FILE_APPEND) !== false;
    }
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
