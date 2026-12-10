<?php
declare(strict_types=1);
require __DIR__ . '/../app/bootstrap.php';

security_headers();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function out(int $code, array $body): never
{
    http_response_code($code);
    echo json_encode($body, JSON_UNESCAPED_UNICODE);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    out(405, ['ok' => false, 'error' => 'method']);
}

// Same-origin only (the form lives on this site, whatever its domain)
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
$host = $_SERVER['HTTP_HOST'] ?? '';
if ($origin !== '' && parse_url($origin, PHP_URL_HOST) !== preg_replace('/:\d+$/', '', $host)) {
    out(403, ['ok' => false, 'error' => 'origin']);
}

$raw = file_get_contents('php://input', false, null, 0, 20000) ?: '';
$in = json_decode($raw, true);
if (!is_array($in)) $in = $_POST;

start_session();
if (!hash_equals($_SESSION['csrf'] ?? '', (string)($in['csrf'] ?? ''))) {
    out(419, ['ok' => false, 'error' => 'session', 'message' => 'انتهت صلاحية الصفحة، المرجو تحديثها ثم إعادة المحاولة.']);
}

// Spam protection: honeypot + minimum fill time + rate limits
if (trim((string)($in['website'] ?? '')) !== '') {
    out(200, ['ok' => true, 'ref' => 'AS' . strtoupper(bin2hex(random_bytes(3))), 'redirect' => '/thankyou']); // silent drop
}
$age = form_token_age((string)($in['ft'] ?? ''));
if ($age === null || $age < 3) {
    out(422, ['ok' => false, 'error' => 'too_fast', 'message' => 'المرجو التحقق من المعلومات ثم الضغط من جديد.']);
}

try {
    $s = settings();
    if (!throttle_hit('order_min', ip_hash(), 60, 6)) {
        out(429, ['ok' => false, 'error' => 'rate', 'message' => 'محاولات كثيرة، المرجو الانتظار دقيقة ثم إعادة المحاولة.']);
    }

    // ---- validation ----
    $errors = [];
    $name = clean_text((string)($in['name'] ?? ''), 100);
    if (mb_strlen($name) < 3 || !preg_match('/\p{L}/u', $name)) $errors['name'] = 'المرجو كتابة الاسم الكامل.';
    $phone = normalize_ma_phone((string)($in['phone'] ?? ''));
    if (!$phone) $errors['phone'] = 'رقم الهاتف غير صحيح. مثال: 0612345678';
    $city = clean_text((string)($in['city'] ?? ''), 80);
    if (mb_strlen($city) < 2 || !preg_match('/\p{L}/u', $city)) $errors['city'] = 'المرجو كتابة المدينة.';
    $address = clean_text((string)($in['address'] ?? ''), 300);
    if (mb_strlen($address) < 6) $errors['address'] = 'المرجو كتابة العنوان الكامل (الحي، الشارع، رقم المنزل).';
    $offer = offer_by_id((string)($in['offer'] ?? '')) ?? null;
    if (!$offer) $errors['offer'] = 'المرجو اختيار العرض.';
    $idem = preg_replace('/[^a-zA-Z0-9\-]/', '', (string)($in['idem'] ?? ''));
    if (strlen($idem) < 16 || strlen($idem) > 64) $errors['form'] = 'المرجو تحديث الصفحة.';
    if ($errors) out(422, ['ok' => false, 'error' => 'validation', 'fields' => $errors]);

    $pdo = db();

    // ---- idempotency: the same form submission never creates two orders ----
    $st = $pdo->prepare('SELECT ref FROM orders WHERE idempotency_key = ?');
    $st->execute([$idem]);
    if ($ref = $st->fetchColumn()) {
        $_SESSION['last_order'] = $_SESSION['last_order'] ?? ['ref' => $ref, 'tracked' => false];
        out(200, ['ok' => true, 'ref' => $ref, 'redirect' => '/thankyou', 'existing' => true]);
    }

    // ---- same phone already ordered (real order) within the window → recorded as a duplicate, like the other sites ----
    $dupOf = null;
    $win = max(0, (int)$s['duplicate_window_minutes']);
    if ($win > 0) {
        $st = $pdo->prepare("SELECT ref, created_at FROM orders WHERE phone_e164 = ? AND status <> 'fake' AND created_at >= ? ORDER BY id DESC LIMIT 1");
        $st->execute([$phone['e164'], date('Y-m-d H:i:s', time() - $win * 60)]);
        $dupOf = $st->fetch() ?: null;
    }

    if (!throttle_hit('order_hour', ip_hash(), 3600, max(1, (int)$s['max_orders_per_ip_hour']))) {
        out(429, ['ok' => false, 'error' => 'rate', 'message' => 'تم تسجيل عدة طلبات من هذا الجهاز. سيتصل بك فريقنا قريباً.']);
    }

    $price = $offer['price'] === null || $offer['price'] === '' ? null : (float)$offer['price'];
    $fee = $s['delivery_fee'] === null || $s['delivery_fee'] === '' ? null : (float)$s['delivery_fee'];
    $total = $price === null ? null : $price + ($fee ?? 0);

    $att = is_array($in['att'] ?? null) ? $in['att'] : [];
    $a = fn(string $k, int $max) => ($v = clean_text((string)($att[$k] ?? ''), $max)) === '' ? null : $v;
    $attr = [
        'utm_source' => $a('utm_source', 150), 'utm_medium' => $a('utm_medium', 150), 'utm_campaign' => $a('utm_campaign', 200),
        'utm_content' => $a('utm_content', 200), 'utm_term' => $a('utm_term', 200), 'utm_id' => $a('utm_id', 150),
        'fbclid' => $a('fbclid', 300), 'ttclid' => $a('ttclid', 300), 'gclid' => $a('gclid', 300),
        'fbp' => $a('fbp', 200), 'fbc' => $a('fbc', 400), 'ttp' => $a('ttp', 200),
        'landing_url' => $a('landing_url', 1000), 'referrer' => $a('referrer', 1000),
    ];
    // click ids that only exist in the landing URL (same fallback as the other sites)
    if ($attr['landing_url'] && ($qs = parse_url($attr['landing_url'], PHP_URL_QUERY))) {
        parse_str($qs, $qq);
        foreach (['utm_source', 'utm_medium', 'utm_campaign', 'utm_content', 'fbclid', 'ttclid'] as $k) {
            if ($attr[$k] === null && !empty($qq[$k]) && is_string($qq[$k])) $attr[$k] = clean_text($qq[$k], 150);
        }
    }

    $fakeWhy = $dupOf ? 'doublon (deja commande le ' . date('d/m H:i', strtotime($dupOf['created_at'])) . ')' : fake_reason($attr);
    $status = $fakeWhy === '' ? 'new' : 'fake';

    $now = date('Y-m-d H:i:s');
    $ins = $pdo->prepare('INSERT INTO orders
        (ref, idempotency_key, status, created_at, customer_name, phone, phone_e164, city, address, product,
         offer_id, offer_label, quantity, offer_price, delivery_fee, total, currency,
         utm_source, utm_medium, utm_campaign, utm_content, utm_term, utm_id, fbclid, ttclid, gclid, fbp, fbc, ttp,
         landing_url, referrer, ip_hash, user_agent, is_duplicate, duplicate_of, sheet_status, admin_note)
        VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');

    $ref = null;
    for ($i = 0; $i < 5 && $ref === null; $i++) {
        $try = 'AS' . date('ymd') . strtoupper(substr(bin2hex(random_bytes(3)), 0, 4));
        try {
            $ins->execute([
                $try, $idem, $status, $now, $name, $phone['local'], $phone['e164'], $city, $address, $s['product_name'],
                $offer['id'], $offer['label'], (int)($offer['quantity'] ?? 1), $price, $fee, $total, $s['currency'],
                $attr['utm_source'], $attr['utm_medium'], $attr['utm_campaign'], $attr['utm_content'], $attr['utm_term'], $attr['utm_id'],
                $attr['fbclid'], $attr['ttclid'], $attr['gclid'], $attr['fbp'], $attr['fbc'], $attr['ttp'],
                $attr['landing_url'], $attr['referrer'], ip_hash(), clean_text($_SERVER['HTTP_USER_AGENT'] ?? '', 400),
                $dupOf ? 1 : 0, $dupOf['ref'] ?? null, $fakeWhy === '' ? 'pending' : 'skipped', $fakeWhy === '' ? null : $fakeWhy,
            ]);
            $ref = $try;
        } catch (PDOException $e) {
            // unique clash on ref → retry; clash on idempotency key → a parallel request already saved it
            $st = $pdo->prepare('SELECT ref FROM orders WHERE idempotency_key = ?');
            $st->execute([$idem]);
            if ($existing = $st->fetchColumn()) {
                out(200, ['ok' => true, 'ref' => $existing, 'redirect' => '/thankyou', 'existing' => true]);
            }
            if ($i === 4) throw $e;
        }
    }

    session_regenerate_id(true);
    $_SESSION['last_order'] = [
        'ref' => $ref, 'tracked' => $fakeWhy !== '', // the ad conversion is only sent for real ad orders
        'value' => $total, 'currency' => $s['currency'], 'offer' => $offer['id'], 'qty' => (int)($offer['quantity'] ?? 1),
        'ph_meta' => hash('sha256', '212' . substr($phone['local'], 1)), // hashed for advanced matching
        'ph_tt' => hash('sha256', $phone['e164']),
    ];

    // The order is safe in our database. Reply to the customer now, then copy it to the Google Sheet
    // (real orders) or to "Fake orders" (no UTM / duplicate) without making them wait.
    $resp = json_encode(['ok' => true, 'ref' => $ref, 'redirect' => '/thankyou'], JSON_UNESCAPED_UNICODE);
    session_write_close();
    http_response_code(201);
    header('Content-Length: ' . strlen($resp));
    header('Connection: close');
    echo $resp;
    if (function_exists('fastcgi_finish_request')) fastcgi_finish_request();
    elseif (function_exists('litespeed_finish_request')) litespeed_finish_request();
    else { @ob_end_flush(); flush(); }
    ignore_user_abort(true);
    try {
        $o = order_row($ref);
        if ($fakeWhy === '') {
            push_to_sheet($ref);
            sync_pending_to_sheet(3);
        } else {
            push_fake($o, $fakeWhy);
        }
    } catch (Throwable $e) {
        error_log('post-order sync: ' . $e->getMessage());
    }
    exit;
} catch (Throwable $e) {
    error_log('order error: ' . $e->getMessage());
    out(500, ['ok' => false, 'error' => 'server', 'message' => 'وقع خطأ تقني ولم يتم تسجيل الطلب. المرجو إعادة المحاولة بعد لحظات.']);
}
