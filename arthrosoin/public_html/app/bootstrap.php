<?php
declare(strict_types=1);

if (!defined('ARTHRO_ROOT')) {
    define('ARTHRO_ROOT', dirname(__DIR__)); // public_html
}

/* ---------- configuration (secrets live outside the web root) ---------- */
function app_config(): array
{
    static $cfg = null;
    if ($cfg !== null) return $cfg;
    $candidates = [
        getenv('ARTHRO_CONFIG') ?: '',
        dirname(ARTHRO_ROOT) . '/arthrosoin-private/config.php',
        __DIR__ . '/config.php',
    ];
    foreach ($candidates as $file) {
        if ($file !== '' && is_file($file)) {
            $cfg = require $file;
            return $cfg;
        }
    }
    http_response_code(503);
    exit('Configuration missing.');
}

$__cfg = app_config();
if (!empty($__cfg['debug'])) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
}
date_default_timezone_set('Africa/Casablanca');

/* ---------- database ---------- */
function db(): PDO
{
    static $pdo = null;
    if ($pdo) return $pdo;
    $c = app_config()['db'];
    $opts = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];
    if (($c['driver'] ?? 'mysql') === 'sqlite') {
        $pdo = new PDO('sqlite:' . $c['path'], null, null, $opts);
        $pdo->exec('PRAGMA journal_mode=WAL');
    } else {
        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $c['host'], (int)($c['port'] ?? 3306), $c['name']);
        $pdo = new PDO($dsn, $c['user'], $c['pass'], $opts);
        $pdo->exec("SET time_zone = '+01:00'");
    }
    ensure_schema($pdo);
    return $pdo;
}

function db_driver(): string
{
    return (app_config()['db']['driver'] ?? 'mysql') === 'sqlite' ? 'sqlite' : 'mysql';
}

function ensure_schema(PDO $pdo): void
{
    $lock = ARTHRO_ROOT . '/app/.schema-v1';
    if (is_file($lock)) return;
    $sqlite = db_driver() === 'sqlite';
    $pk = $sqlite ? 'INTEGER PRIMARY KEY AUTOINCREMENT' : 'BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY';
    $tail = $sqlite ? '' : ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
    $pdo->exec("CREATE TABLE IF NOT EXISTS orders (
        id $pk,
        ref VARCHAR(20) NOT NULL UNIQUE,
        idempotency_key VARCHAR(64) NOT NULL UNIQUE,
        status VARCHAR(20) NOT NULL DEFAULT 'new',
        created_at DATETIME NOT NULL,
        updated_at DATETIME NULL,
        customer_name VARCHAR(100) NOT NULL,
        phone VARCHAR(20) NOT NULL,
        phone_e164 VARCHAR(20) NOT NULL,
        city VARCHAR(80) NOT NULL,
        address VARCHAR(300) NOT NULL,
        product VARCHAR(120) NOT NULL,
        offer_id VARCHAR(40) NOT NULL,
        offer_label VARCHAR(160) NOT NULL,
        quantity INT NOT NULL DEFAULT 1,
        offer_price DECIMAL(10,2) NULL,
        delivery_fee DECIMAL(10,2) NULL,
        total DECIMAL(10,2) NULL,
        currency VARCHAR(8) NOT NULL DEFAULT 'MAD',
        is_duplicate TINYINT NOT NULL DEFAULT 0,
        duplicate_of VARCHAR(20) NULL,
        utm_source VARCHAR(150) NULL, utm_medium VARCHAR(150) NULL, utm_campaign VARCHAR(200) NULL,
        utm_content VARCHAR(200) NULL, utm_term VARCHAR(200) NULL, utm_id VARCHAR(150) NULL,
        fbclid VARCHAR(300) NULL, ttclid VARCHAR(300) NULL, gclid VARCHAR(300) NULL,
        fbp VARCHAR(200) NULL, fbc VARCHAR(400) NULL, ttp VARCHAR(200) NULL,
        landing_url VARCHAR(1000) NULL, referrer VARCHAR(1000) NULL,
        ip_hash VARCHAR(64) NULL, user_agent VARCHAR(400) NULL,
        forward_status VARCHAR(200) NULL,
        sheet_status VARCHAR(20) NOT NULL DEFAULT 'pending',
        sheet_error VARCHAR(300) NULL,
        admin_note VARCHAR(1000) NULL
    )$tail");
    $pdo->exec("CREATE TABLE IF NOT EXISTS settings (
        k VARCHAR(64) PRIMARY KEY,
        v TEXT NOT NULL,
        updated_at DATETIME NULL
    )$tail");
    $pdo->exec("CREATE TABLE IF NOT EXISTS throttle (
        id $pk,
        bucket VARCHAR(32) NOT NULL,
        key_hash VARCHAR(64) NOT NULL,
        created_at INT NOT NULL
    )$tail");
    if ($sqlite) {
        $pdo->exec('CREATE INDEX IF NOT EXISTS idx_orders_phone ON orders(phone_e164, created_at)');
        $pdo->exec('CREATE INDEX IF NOT EXISTS idx_orders_status ON orders(status, created_at)');
        $pdo->exec('CREATE INDEX IF NOT EXISTS idx_throttle ON throttle(bucket, key_hash, created_at)');
    } else {
        foreach ([
            'CREATE INDEX idx_orders_phone ON orders(phone_e164, created_at)',
            'CREATE INDEX idx_orders_status ON orders(status, created_at)',
            'CREATE INDEX idx_throttle ON throttle(bucket, key_hash, created_at)',
        ] as $q) {
            try { $pdo->exec($q); } catch (PDOException $e) { /* already exists */ }
        }
    }
    @file_put_contents($lock, date('c'));
}

/* ---------- settings (editable in /admin, no code changes needed) ---------- */
function default_settings(): array
{
    return [
        'currency' => 'MAD',
        'currency_label' => 'درهم',
        'product_name' => 'Pack ArthroSoin',   // product name written in the sheet (must match the product in CallMe)
        // price = null means "not confirmed yet": the page then says the price is confirmed by phone.
        'offers' => [
            ['id' => 'pack1', 'label' => 'باك ArthroSoin: كريم 100 غ + 30 كبسولة', 'quantity' => 1, 'price' => null, 'compare_at' => null, 'badge' => '', 'default' => true],
        ],
        'delivery_fee' => null,            // null = not set (shown as "confirmed by phone"), 0 = free
        'delivery_text' => 'التوصيل لجميع المدن المغربية، والدفع عند الاستلام.',
        'meta_pixel_id' => '',
        'tiktok_pixel_id' => '',
        'require_consent' => true,         // pixels load only after the visitor accepts
        'meta_order_event' => 'Purchase',
        'tiktok_order_event' => 'PlaceAnOrder',
        'presenter_name' => 'فتيحة زعيم',
        'presenter_photo' => '',           // e.g. /assets/img/photos/presenter.jpg (authorised frame only)
        'presenter_caption' => 'تابعت الفيديو؟ هذه الصفحة تكمل الشرح خطوة بخطوة.',
        'cream_ingredients' => [],         // [['name'=>'...','role'=>'...'], ...] from the real label only
        'capsule_ingredients' => [],
        'cream_directions' => 'ضع كمية مناسبة على المنطقة المعنية (الركبة أو أسفل الظهر) على جلد سليم، ثم دلّك بلطف بحركات دائرية حتى يمتص. اتبع التعليمات المكتوبة على العبوة.',
        'capsule_directions' => 'تؤخذ الكبسولات عن طريق الفم مع كأس ماء، حسب الجرعة الموصى بها المطبوعة على العلبة. لا تتجاوز الجرعة الموصى بها.',
        'onssa_text' => '',                // exact wording from the authentic documents only
        'onssa_scope' => '',
        'onssa_doc_image' => '',
        'duplicate_window_minutes' => 4320,  // 3 days, same rule as the other sites
        'max_orders_per_ip_hour' => 5,
        'utm_required' => true,            // like the other sites: an order without UTM/campaign goes to "Fake orders", not the sheet
        'site_label' => 'arthrosoin',      // shown in the Fake orders reason
        'contact_phone' => '',
        'company_name' => 'ArthroSoin',
    ];
}

function settings(): array
{
    static $s = null;
    if ($s !== null) return $s;
    $s = default_settings();
    try {
        foreach (db()->query('SELECT k, v FROM settings') as $row) {
            if (array_key_exists($row['k'], $s)) {
                $s[$row['k']] = json_decode($row['v'], true);
            }
        }
    } catch (Throwable $e) {
        error_log('settings load failed: ' . $e->getMessage());
    }
    return $s;
}

function save_setting(string $k, $v): void
{
    $json = json_encode($v, JSON_UNESCAPED_UNICODE);
    $now = date('Y-m-d H:i:s');
    if (db_driver() === 'sqlite') {
        $st = db()->prepare('INSERT INTO settings(k,v,updated_at) VALUES(?,?,?) ON CONFLICT(k) DO UPDATE SET v=excluded.v, updated_at=excluded.updated_at');
    } else {
        $st = db()->prepare('INSERT INTO settings(k,v,updated_at) VALUES(?,?,?) ON DUPLICATE KEY UPDATE v=VALUES(v), updated_at=VALUES(updated_at)');
    }
    $st->execute([$k, $json, $now]);
}

/* ---------- helpers ---------- */
function e($s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function asset(string $path): string
{
    $file = ARTHRO_ROOT . $path;
    $v = is_file($file) ? substr((string)filemtime($file), -6) : '1';
    return $path . '?v=' . $v;
}

/** A photo uploaded to /assets/img/photos/<slot>.(webp|jpg|png) replaces the built-in illustration. */
function slot_image(string $slot, string $fallback): string
{
    foreach (['webp', 'jpg', 'jpeg', 'png', 'avif'] as $ext) {
        $p = "/assets/img/photos/$slot.$ext";
        if (is_file(ARTHRO_ROOT . $p)) return asset($p);
    }
    return asset($fallback);
}

function is_photo_slot(string $slot): bool
{
    foreach (['webp', 'jpg', 'jpeg', 'png', 'avif'] as $ext) {
        if (is_file(ARTHRO_ROOT . "/assets/img/photos/$slot.$ext")) return true;
    }
    return false;
}

function secret(): string
{
    return (string)app_config()['app_secret'];
}

function client_ip(): string
{
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

function ip_hash(): string
{
    return hash_hmac('sha256', client_ip(), secret());
}

function start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) return;
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    session_name('arthro_sid');
    session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => $secure, 'httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

function csrf_token(): string
{
    start_session();
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}

/** Signed timestamp: lets the API reject bots that post faster than a human can type. */
function form_token(): string
{
    $t = (string)time();
    return $t . '.' . substr(hash_hmac('sha256', 'form|' . $t, secret()), 0, 32);
}

function form_token_age(string $tok): ?int
{
    $parts = explode('.', $tok, 2);
    if (count($parts) !== 2 || !ctype_digit($parts[0])) return null;
    $expect = substr(hash_hmac('sha256', 'form|' . $parts[0], secret()), 0, 32);
    if (!hash_equals($expect, $parts[1])) return null;
    return time() - (int)$parts[0];
}

/** Moroccan phone: 05/06/07 + 8 digits, also +212 / 00212 / 212 forms and Arabic-Indic digits. */
function normalize_ma_phone(string $raw): ?array
{
    $raw = strtr($raw, [
        '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
    ]);
    $d = preg_replace('/[^\d+]/', '', $raw);
    if ($d === null) return null;
    if (str_starts_with($d, '+212')) $d = '0' . substr($d, 4);
    elseif (str_starts_with($d, '00212')) $d = '0' . substr($d, 5);
    elseif (str_starts_with($d, '212') && strlen($d) === 12) $d = '0' . substr($d, 3);
    if (str_starts_with($d, '0') && strlen($d) === 11 && $d[1] === '0') $d = substr($d, 1); // "0+212..." typo guard
    if (!preg_match('/^0[5-7]\d{8}$/', $d)) return null;
    if (preg_match('/^0[5-7](\d)\1{7}$/', $d)) return null; // 0600000000 etc.
    return ['local' => $d, 'e164' => '+212' . substr($d, 1)];
}

function clean_text(string $s, int $max): string
{
    $s = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $s) ?? '';
    $s = trim(preg_replace('/\s+/u', ' ', $s) ?? '');
    return mb_substr($s, 0, $max);
}

function throttle_hit(string $bucket, string $key, int $windowSec, int $max): bool
{
    $pdo = db();
    $now = time();
    $kh = hash('sha256', $key);
    if (random_int(1, 50) === 1) {
        $pdo->prepare('DELETE FROM throttle WHERE created_at < ?')->execute([$now - 86400]);
    }
    $st = $pdo->prepare('SELECT COUNT(*) FROM throttle WHERE bucket=? AND key_hash=? AND created_at > ?');
    $st->execute([$bucket, $kh, $now - $windowSec]);
    if ((int)$st->fetchColumn() >= $max) return false;
    $pdo->prepare('INSERT INTO throttle(bucket,key_hash,created_at) VALUES(?,?,?)')->execute([$bucket, $kh, $now]);
    return true;
}

function offer_by_id(string $id): ?array
{
    foreach (settings()['offers'] as $o) {
        if (($o['id'] ?? '') === $id) return $o;
    }
    return null;
}

function default_offer(): array
{
    $offers = settings()['offers'];
    foreach ($offers as $o) if (!empty($o['default'])) return $o;
    return $offers[0];
}

function money($v): string
{
    if ($v === null || $v === '') return '';
    $f = (float)$v;
    return (floor($f) == $f ? number_format($f, 0, '.', ' ') : number_format($f, 2, '.', ' '));
}

function security_headers(): void
{
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('X-Frame-Options: SAMEORIGIN');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
}

/* ---------- Google Sheet (same contract as the owner's other sites: laylii.fr, gel magnésium) ----------
 * Real order  -> order sheet script   {token, date, country, name, phone, address, city, product, quantity, price, status:"Nouvelle"}
 *              then control script    {k, action:"utm", phone, utm, ip}
 * Fake order  -> control script only  {k, action:"fake", raison, date, name, phone, city, address, product, price, utm, ip, page}
 * URLs and keys live in the private config (sheet_url, sheet_token, cc_url, cc_key), never in the code. */
function gs_post(string $url, array $data): array
{
    if ($url === '' || !function_exists('curl_init')) return ['code' => 0, 'err' => 'not configured', 'body' => ''];
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST => true, CURLOPT_POSTFIELDS => json_encode($data, JSON_UNESCAPED_UNICODE),
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'], CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 12, CURLOPT_CONNECTTIMEOUT => 5,
    ]);
    $body = curl_exec($ch);
    $r = ['code' => (int)curl_getinfo($ch, CURLINFO_HTTP_CODE), 'err' => curl_error($ch), 'errno' => curl_errno($ch), 'body' => (string)$body];
    curl_close($ch);
    return $r;
}

function utm_label(array $o): string
{
    $src = strtolower((string)$o['utm_source']);
    if ($src === '' && !empty($o['fbclid'])) $src = 'facebook (fbclid)';
    if ($src === '' && !empty($o['ttclid'])) $src = 'tiktok (ttclid)';
    if ($src === '') return '';
    return implode(' / ', array_filter([$src, $o['utm_medium'], $o['utm_campaign'], $o['utm_content']], fn($v) => (string)$v !== ''));
}

/** Why an order is not a real ad order ('' = real). Same rule as the other sites. */
function fake_reason(array $o): string
{
    if (!settings()['utm_required']) return '';
    if (utm_label($o) === '') return 'sans UTM';
    if ((string)$o['utm_campaign'] === '' || str_contains(implode(' ', [$o['utm_source'], $o['utm_campaign'], $o['utm_content']]), '{{')) {
        return 'lien sans campagne (Ad Library ?)';
    }
    return '';
}

function order_row(string $ref): ?array
{
    $st = db()->prepare('SELECT * FROM orders WHERE ref=?');
    $st->execute([$ref]);
    return $st->fetch() ?: null;
}

/** Real order -> sheet, then UTM line to the control script. */
function push_to_sheet(string $ref): bool
{
    $c = app_config();
    $o = order_row($ref);
    if (!$o || empty($c['sheet_url']) || empty($c['sheet_token'])) return false;
    $r = gs_post($c['sheet_url'], [
        'token' => $c['sheet_token'], 'date' => $o['created_at'], 'country' => 'Maroc',
        'name' => $o['customer_name'], 'phone' => $o['phone'], 'address' => $o['address'], 'city' => $o['city'],
        'product' => settings()['product_name'], 'quantity' => (int)$o['quantity'],
        'price' => $o['total'] === null ? '' : (float)$o['total'], 'status' => 'Nouvelle',
    ]);
    $ok = $r['body'] !== '' && $r['code'] > 0 && $r['code'] < 400;
    // connect errors are safe to retry; a timeout may already have written the row, so it is not retried automatically
    $status = $ok ? 'sent' : (($r['errno'] ?? 0) === 7 || ($r['errno'] ?? 0) === 6 ? 'retry' : 'failed');
    db()->prepare('UPDATE orders SET sheet_status=?, sheet_error=? WHERE ref=?')
        ->execute([$status, $ok ? null : mb_substr(($r['err'] ?: 'HTTP ' . $r['code']), 0, 300), $ref]);
    if ($ok && !empty($c['cc_url'])) {
        gs_post($c['cc_url'], ['k' => $c['cc_key'] ?? '', 'action' => 'utm', 'phone' => $o['phone'], 'utm' => utm_label($o), 'ip' => client_ip()]);
    }
    return $ok;
}

/** Fake / duplicate -> control script ("Fake orders"), never the order sheet. */
function push_fake(array $o, string $reason): void
{
    $c = app_config();
    if (empty($c['cc_url'])) return;
    gs_post($c['cc_url'], [
        'k' => $c['cc_key'] ?? '', 'action' => 'fake', 'raison' => (settings()['site_label'] ?: 'ArthroSoin') . ' : ' . $reason,
        'date' => $o['created_at'] ?? date('Y-m-d H:i:s'), 'name' => $o['customer_name'], 'phone' => $o['phone'], 'city' => $o['city'],
        'address' => $o['address'], 'product' => settings()['product_name'], 'price' => $o['total'] === null ? '' : (float)$o['total'],
        'utm' => utm_label($o), 'ip' => client_ip(), 'page' => (string)($o['landing_url'] ?? ''),
    ]);
}

/** Orders that could not reach the sheet because it was unreachable (never-attempted or connect error). */
function sync_pending_to_sheet(int $limit = 5): int
{
    if (empty(app_config()['sheet_url'])) return 0;
    $st = db()->prepare("SELECT ref FROM orders WHERE sheet_status IN ('pending','retry') AND status <> 'fake' ORDER BY id ASC LIMIT " . max(1, $limit));
    $st->execute();
    $n = 0;
    foreach ($st->fetchAll(PDO::FETCH_COLUMN) as $ref) if (push_to_sheet($ref)) $n++;
    return $n;
}
