<?php
declare(strict_types=1);
require __DIR__ . '/../app/bootstrap.php';

security_headers();
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');
start_session();

const STATUSES = [
    'new' => 'جديد', 'confirmed' => 'مؤكد', 'no_answer' => 'لا يجيب', 'callback' => 'إعادة الاتصال',
    'cancelled' => 'ملغى', 'shipped' => 'تم الشحن', 'delivered' => 'تم التسليم', 'returned' => 'مرتجع', 'fake' => 'وهمي',
];

$cfg = app_config();
$action = $_GET['a'] ?? 'orders';

function admin_csrf_ok(): bool
{
    return hash_equals($_SESSION['csrf'] ?? '', (string)($_POST['csrf'] ?? ''));
}

/* ---------- auth ---------- */
if ($action === 'logout' && $_SERVER['REQUEST_METHOD'] === 'POST' && admin_csrf_ok()) {
    $_SESSION = [];
    session_destroy();
    header('Location: ./');
    exit;
}
if (empty($_SESSION['admin'])) {
    $err = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!throttle_hit('admin_login', ip_hash(), 900, 8)) {
            $err = 'محاولات كثيرة. انتظر 15 دقيقة.';
        } elseif (admin_csrf_ok() && hash_equals((string)$cfg['admin_user'], (string)($_POST['user'] ?? ''))
            && $cfg['admin_password_hash'] !== '' && password_verify((string)($_POST['pass'] ?? ''), $cfg['admin_password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['admin'] = time();
            header('Location: ./');
            exit;
        } else {
            $err = 'اسم المستخدم أو كلمة المرور غير صحيحة.';
        }
    }
    page_head('دخول');
    ?>
    <form method="post" class="box login">
      <h1>ArthroSoin · لوحة الطلبات</h1>
      <?php if ($err): ?><p class="alert"><?= e($err) ?></p><?php endif; ?>
      <label>اسم المستخدم<input name="user" autocomplete="username" required></label>
      <label>كلمة المرور<input name="pass" type="password" autocomplete="current-password" required></label>
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <button>دخول</button>
    </form>
    <?php
    page_foot();
    exit;
}
if (time() - (int)$_SESSION['admin'] > 12 * 3600) { $_SESSION = []; header('Location: ./'); exit; }

$pdo = db();
$flash = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);

/* ---------- actions ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!admin_csrf_ok()) { http_response_code(419); exit('Session expired, go back and reload.'); }
    if ($action === 'status') {
        $st = (string)($_POST['status'] ?? '');
        if (isset(STATUSES[$st])) {
            $pdo->prepare('UPDATE orders SET status=?, admin_note=?, updated_at=? WHERE ref=?')
                ->execute([$st, clean_text((string)($_POST['note'] ?? ''), 1000) ?: null, date('Y-m-d H:i:s'), (string)$_POST['ref']]);
            $_SESSION['flash'] = 'تم تحديث الطلب ' . $_POST['ref'];
        }
        header('Location: ./?' . http_build_query(array_intersect_key($_GET, ['q' => 1, 's' => 1, 'p' => 1])));
        exit;
    }
    if ($action === 'resend') {
        $ok = push_to_sheet((string)($_POST['ref'] ?? ''));
        $_SESSION['flash'] = $ok ? 'تم إرسال الطلب إلى الورقة.' : 'فشل الإرسال. حاول لاحقاً.';
        header('Location: ./');
        exit;
    }
    if ($action === 'settings') {
        $in = $_POST;
        $offers = [];
        foreach ((array)($in['offer_id'] ?? []) as $i => $id) {
            $id = preg_replace('/[^a-z0-9_\-]/i', '', (string)$id);
            $label = clean_text((string)($in['offer_label'][$i] ?? ''), 160);
            if ($id === '' || $label === '') continue;
            $price = trim((string)($in['offer_price'][$i] ?? ''));
            $cmp = trim((string)($in['offer_compare'][$i] ?? ''));
            $offers[] = [
                'id' => $id, 'label' => $label, 'quantity' => max(1, (int)($in['offer_qty'][$i] ?? 1)),
                'price' => $price === '' ? null : round((float)$price, 2),
                'compare_at' => $cmp === '' ? null : round((float)$cmp, 2),
                'badge' => clean_text((string)($in['offer_badge'][$i] ?? ''), 40),
                'default' => ((string)($in['offer_default'] ?? '')) === (string)$i,
            ];
        }
        if (!$offers) { $_SESSION['flash'] = 'يجب إبقاء عرض واحد على الأقل.'; header('Location: ./?a=settings'); exit; }
        if (!array_filter($offers, fn($o) => $o['default'])) $offers[0]['default'] = true;
        save_setting('offers', $offers);
        $fee = trim((string)($in['delivery_fee'] ?? ''));
        save_setting('delivery_fee', $fee === '' ? null : round((float)$fee, 2));
        foreach (['delivery_text' => 300, 'product_name' => 160, 'currency' => 8, 'currency_label' => 20, 'meta_pixel_id' => 30, 'tiktok_pixel_id' => 40,
                  'meta_order_event' => 40, 'tiktok_order_event' => 40, 'presenter_name' => 80, 'presenter_photo' => 300, 'presenter_caption' => 300,
                  'cream_directions' => 1500, 'capsule_directions' => 1500, 'onssa_text' => 2000, 'onssa_scope' => 1000, 'onssa_doc_image' => 300,
                  'site_label' => 40, 'contact_phone' => 30, 'company_name' => 80] as $k => $max) {
            $v = (string)($in[$k] ?? '');
            $v = in_array($k, ['onssa_text', 'cream_directions', 'capsule_directions'], true) ? mb_substr(trim(str_replace("\r", '', $v)), 0, $max) : clean_text($v, $max);
            save_setting($k, $v);
        }
        save_setting('utm_required', !empty($in['utm_required']));
        save_setting('require_consent', !empty($in['require_consent']));
        save_setting('duplicate_window_minutes', max(0, min(1440, (int)($in['duplicate_window_minutes'] ?? 30))));
        save_setting('max_orders_per_ip_hour', max(1, min(100, (int)($in['max_orders_per_ip_hour'] ?? 5))));
        foreach (['cream_ingredients', 'capsule_ingredients'] as $k) {
            $list = [];
            foreach (preg_split('/\R/', (string)($in[$k] ?? '')) as $line) {
                $line = trim($line);
                if ($line === '') continue;
                [$n, $r] = array_pad(array_map('trim', explode('|', $line, 2)), 2, '');
                $list[] = ['name' => clean_text($n, 120), 'role' => clean_text($r, 300)];
            }
            save_setting($k, $list);
        }
        $_SESSION['flash'] = 'تم حفظ الإعدادات.';
        header('Location: ./?a=settings');
        exit;
    }
}

/* ---------- CSV export ---------- */
if ($action === 'export') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="arthrosoin-orders-' . date('Ymd-His') . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    $cols = ['ref', 'created_at', 'status', 'customer_name', 'phone', 'city', 'address', 'offer_label', 'quantity', 'offer_price', 'delivery_fee', 'total', 'currency',
             'utm_source', 'utm_medium', 'utm_campaign', 'utm_content', 'utm_term', 'fbclid', 'ttclid', 'gclid', 'admin_note', 'forward_status'];
    fputcsv($out, $cols);
    foreach ($pdo->query('SELECT ' . implode(',', $cols) . ' FROM orders ORDER BY id DESC') as $r) {
        fputcsv($out, array_map(fn($v) => is_string($v) && preg_match('/^[=+\-@]/', $v) ? "'" . $v : $v, $r));
    }
    exit;
}

/* ---------- settings page ---------- */
if ($action === 'settings') {
    $s = settings();
    page_head('الإعدادات');
    nav('settings');
    if ($flash) echo '<p class="flash">' . e($flash) . '</p>';
    ?>
    <form method="post" action="?a=settings" class="box settings">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <h2>العروض والأسعار</h2>
      <p class="hint">اترك الثمن فارغاً إذا لم يتم تحديده بعد: ستظهر عبارة «يُؤكَّد هاتفياً». لإضافة عرض، املأ السطر الفارغ. لحذف عرض، امسح اسمه.</p>
      <table class="offers">
        <tr><th>افتراضي</th><th>المعرّف</th><th>الاسم الظاهر للزبون</th><th>عدد الباكات</th><th>الثمن</th><th>الثمن قبل التخفيض</th><th>شارة</th></tr>
        <?php foreach (array_merge($s['offers'], [['id' => '', 'label' => '', 'quantity' => 1, 'price' => null, 'compare_at' => null, 'badge' => '', 'default' => false]]) as $i => $o): ?>
        <tr>
          <td><input type="radio" name="offer_default" value="<?= $i ?>" <?= !empty($o['default']) ? 'checked' : '' ?>></td>
          <td><input name="offer_id[]" value="<?= e($o['id']) ?>" placeholder="pack2" size="8" dir="ltr"></td>
          <td><input name="offer_label[]" value="<?= e($o['label']) ?>" size="36"></td>
          <td><input name="offer_qty[]" type="number" min="1" value="<?= (int)$o['quantity'] ?>" style="width:70px"></td>
          <td><input name="offer_price[]" type="number" step="0.01" min="0" value="<?= e($o['price'] ?? '') ?>" style="width:100px"></td>
          <td><input name="offer_compare[]" type="number" step="0.01" min="0" value="<?= e($o['compare_at'] ?? '') ?>" style="width:100px"></td>
          <td><input name="offer_badge[]" value="<?= e($o['badge'] ?? '') ?>" size="12"></td>
        </tr>
        <?php endforeach; ?>
      </table>
      <div class="grid">
        <label>ثمن التوصيل (فارغ = يُؤكَّد هاتفياً، 0 = مجاني)<input name="delivery_fee" type="number" step="0.01" min="0" value="<?= e($s['delivery_fee'] ?? '') ?>"></label>
        <label>نص التوصيل<input name="delivery_text" value="<?= e($s['delivery_text']) ?>"></label>
        <label>اسم المنتج في الطلبات<input name="product_name" value="<?= e($s['product_name']) ?>"></label>
        <label>رمز العملة<input name="currency" value="<?= e($s['currency']) ?>" dir="ltr"></label>
        <label>اسم العملة الظاهر<input name="currency_label" value="<?= e($s['currency_label']) ?>"></label>
        <label>هاتف التواصل (اختياري)<input name="contact_phone" value="<?= e($s['contact_phone']) ?>" dir="ltr"></label>
        <label>اسم الشركة (أسفل الصفحة)<input name="company_name" value="<?= e($s['company_name']) ?>"></label>
      </div>

      <h2>التتبع الإعلاني</h2>
      <div class="grid">
        <label>Meta Pixel ID<input name="meta_pixel_id" value="<?= e($s['meta_pixel_id']) ?>" dir="ltr" placeholder="123456789012345"></label>
        <label>TikTok Pixel ID<input name="tiktok_pixel_id" value="<?= e($s['tiktok_pixel_id']) ?>" dir="ltr" placeholder="CXXXXXXXXXXXXXXXXXXX"></label>
        <label>حدث الطلب في Meta<input name="meta_order_event" value="<?= e($s['meta_order_event']) ?>" dir="ltr"></label>
        <label>حدث الطلب في TikTok<input name="tiktok_order_event" value="<?= e($s['tiktok_order_event']) ?>" dir="ltr"></label>
      </div>
      <label class="check"><input type="checkbox" name="require_consent" value="1" <?= $s['require_consent'] ? 'checked' : '' ?>> طلب موافقة الزائر قبل تشغيل البيكسل (مستحسن)</label>

      <h2>محتوى المنتج</h2>
      <p class="hint">اكتب فقط ما هو مكتوب على العبوات أو في الوثائق الرسمية. المكونات: سطر لكل مكون، بالشكل: <code>الاسم | الدور</code></p>
      <label>طريقة استعمال الكريم<textarea name="cream_directions" rows="3"><?= e($s['cream_directions']) ?></textarea></label>
      <label>طريقة استعمال الكبسولات<textarea name="capsule_directions" rows="3"><?= e($s['capsule_directions']) ?></textarea></label>
      <label>مكونات الكريم<textarea name="cream_ingredients" rows="4"><?= e(implode("\n", array_map(fn($i) => $i['name'] . ($i['role'] ? ' | ' . $i['role'] : ''), (array)$s['cream_ingredients']))) ?></textarea></label>
      <label>مكونات الكبسولات<textarea name="capsule_ingredients" rows="4"><?= e(implode("\n", array_map(fn($i) => $i['name'] . ($i['role'] ? ' | ' . $i['role'] : ''), (array)$s['capsule_ingredients']))) ?></textarea></label>
      <label>نص ONSSA (فارغ = لا يظهر شيء)<textarea name="onssa_text" rows="3"><?= e($s['onssa_text']) ?></textarea></label>
      <div class="grid">
        <label>نطاق الوثيقة (أي منتج يشمل)<input name="onssa_scope" value="<?= e($s['onssa_scope']) ?>"></label>
        <label>رابط صورة الوثيقة (اختياري)<input name="onssa_doc_image" value="<?= e($s['onssa_doc_image']) ?>" dir="ltr" placeholder="/assets/img/photos/onssa.jpg"></label>
      </div>

      <h2>التقديم (فيديو فتيحة زعيم)</h2>
      <div class="grid">
        <label>الاسم<input name="presenter_name" value="<?= e($s['presenter_name']) ?>"></label>
        <label>رابط الصورة المرخّصة (فارغ = بدون صورة)<input name="presenter_photo" value="<?= e($s['presenter_photo']) ?>" dir="ltr" placeholder="/assets/img/photos/presenter.jpg"></label>
        <label>الجملة<input name="presenter_caption" value="<?= e($s['presenter_caption']) ?>"></label>
      </div>

      <h2>الحماية من الطلبات المكررة</h2>
      <div class="grid">
        <label>نفس الهاتف خلال (دقائق) = نفس الطلب<input name="duplicate_window_minutes" type="number" min="0" value="<?= (int)$s['duplicate_window_minutes'] ?>"></label>
        <label>أقصى عدد طلبات لكل جهاز في الساعة<input name="max_orders_per_ip_hour" type="number" min="1" value="<?= (int)$s['max_orders_per_ip_hour'] ?>"></label>
      </div>

      <h2>Google Sheet → CallMe</h2>
      <p class="hint">الطلبات الحقيقية تُرسل إلى ورقة الطلبات (ثم يأخذها CallMe منها). الطلبات بدون UTM أو بدون حملة، والطلبات المكررة، تُرسل إلى «Fake orders» ولا تدخل CallMe. روابط ومفاتيح Apps Script محفوظة في ملف الإعدادات الخاص على الخادم.</p>
      <p class="hint">الحالة: ورقة الطلبات <b><?= empty(app_config()['sheet_url']) ? 'غير مربوطة' : 'مربوطة' ?></b> · سكريبت Fake/UTM <b><?= empty(app_config()['cc_url']) ? 'غير مربوط' : 'مربوط' ?></b></p>
      <label class="check"><input type="checkbox" name="utm_required" value="1" <?= $s['utm_required'] ? 'checked' : '' ?>> الطلب بدون UTM أو بدون حملة = طلب وهمي (Fake orders)</label>
      <div class="grid"><label>اسم الموقع في سبب الطلب الوهمي<input name="site_label" value="<?= e($s['site_label']) ?>" dir="ltr"></label></div>
      <button class="save">حفظ الإعدادات</button>
    </form>
    <?php
    page_foot();
    exit;
}

/* ---------- orders list ---------- */
$q = trim((string)($_GET['q'] ?? ''));
$sf = (string)($_GET['s'] ?? '');
$page = max(1, (int)($_GET['p'] ?? 1));
$per = 50;
$where = [];
$args = [];
if ($q !== '') {
    $where[] = '(ref LIKE ? OR phone LIKE ? OR customer_name LIKE ? OR city LIKE ?)';
    array_push($args, "%$q%", "%$q%", "%$q%", "%$q%");
}
if (isset(STATUSES[$sf])) { $where[] = 'status = ?'; $args[] = $sf; }
$w = $where ? 'WHERE ' . implode(' AND ', $where) : '';
$cnt = $pdo->prepare("SELECT COUNT(*) FROM orders $w");
$cnt->execute($args);
$total = (int)$cnt->fetchColumn();
$st = $pdo->prepare("SELECT * FROM orders $w ORDER BY id DESC LIMIT $per OFFSET " . (($page - 1) * $per));
$st->execute($args);
$rows = $st->fetchAll();
$counts = [];
foreach ($pdo->query('SELECT status, COUNT(*) c FROM orders GROUP BY status') as $r) $counts[$r['status']] = (int)$r['c'];
$today = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE created_at >= '" . date('Y-m-d') . " 00:00:00'")->fetchColumn();

page_head('الطلبات');
nav('orders');
if ($flash) echo '<p class="flash">' . e($flash) . '</p>';
?>
<div class="stats">
  <span>اليوم: <b><?= $today ?></b></span>
  <?php foreach (STATUSES as $k => $l): ?><a href="?s=<?= $k ?>" class="<?= $sf === $k ? 'on' : '' ?>"><?= e($l) ?>: <b><?= $counts[$k] ?? 0 ?></b></a><?php endforeach; ?>
  <a href="./" class="<?= $sf === '' ? 'on' : '' ?>">الكل: <b><?= array_sum($counts) ?></b></a>
</div>
<form class="search" method="get">
  <input name="q" value="<?= e($q) ?>" placeholder="بحث: رقم الطلب، الهاتف، الاسم، المدينة">
  <?php if ($sf): ?><input type="hidden" name="s" value="<?= e($sf) ?>"><?php endif; ?>
  <button>بحث</button>
  <a class="btn2" href="?a=export">تصدير CSV</a>
</form>
<div class="table-wrap">
<table class="orders">
  <tr><th>الطلب</th><th>الزبون</th><th>العنوان</th><th>العرض</th><th>المصدر</th><th>Sheet</th><th>الحالة</th></tr>
  <?php foreach ($rows as $r): $src = $r['utm_source'] ?: ($r['ttclid'] ? 'tiktok' : ($r['fbclid'] ? 'facebook' : '—')); ?>
  <tr>
    <td><b dir="ltr"><?= e($r['ref']) ?></b><br><small><?= e(substr($r['created_at'], 0, 16)) ?></small></td>
    <td><?= e($r['customer_name']) ?><br><a dir="ltr" href="tel:<?= e($r['phone']) ?>"><?= e($r['phone']) ?></a> · <a href="https://wa.me/<?= e(ltrim($r['phone_e164'], '+')) ?>" target="_blank" rel="noopener">WhatsApp</a></td>
    <td><b><?= e($r['city']) ?></b><br><?= e($r['address']) ?></td>
    <td><?= e($r['offer_label']) ?><br><small><?= $r['total'] !== null ? e(money($r['total']) . ' ' . $r['currency']) : 'الثمن غير محدد' ?></small></td>
    <td><small dir="ltr"><?= e($src) ?><?= $r['utm_campaign'] ? '<br>' . e($r['utm_campaign']) : '' ?></small></td>
    <td><small><?= e(['sent' => '✓ أُرسل', 'skipped' => 'Fake orders', 'pending' => 'في الانتظار', 'retry' => 'إعادة تلقائية', 'failed' => '✗ فشل'][$r['sheet_status']] ?? $r['sheet_status']) ?></small>
      <?php if ($r['sheet_status'] === 'failed' || $r['sheet_status'] === 'retry'): ?>
      <form method="post" action="?a=resend"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="ref" value="<?= e($r['ref']) ?>"><button class="mini" onclick="return confirm('تحقق أولاً أن الطلب غير موجود في الورقة. إعادة الإرسال؟')">إعادة الإرسال</button></form>
      <?php endif; ?><?= $r['admin_note'] && $r['status'] === 'fake' ? '<br><small>' . e($r['admin_note']) . '</small>' : '' ?></td>
    <td>
      <form method="post" action="?a=status&<?= e(http_build_query(array_intersect_key($_GET, ['q' => 1, 's' => 1, 'p' => 1]))) ?>" class="st">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="ref" value="<?= e($r['ref']) ?>">
        <select name="status"><?php foreach (STATUSES as $k => $l): ?><option value="<?= $k ?>" <?= $r['status'] === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select>
        <input name="note" value="<?= e($r['admin_note'] ?? '') ?>" placeholder="ملاحظة">
        <button>حفظ</button>
      </form>
    </td>
  </tr>
  <?php endforeach; ?>
   <?php if (!$rows): ?><tr><td colspan="7" class="empty">لا توجد طلبات.</td></tr><?php endif; ?>
</table>
</div>
<?php if ($total > $per): ?><p class="pager"><?php for ($i = 1; $i <= (int)ceil($total / $per); $i++): ?><a class="<?= $i === $page ? 'on' : '' ?>" href="?<?= e(http_build_query(['q' => $q, 's' => $sf, 'p' => $i])) ?>"><?= $i ?></a><?php endfor; ?></p><?php endif; ?>
<?php
page_foot();

/* ---------- layout ---------- */
function page_head(string $title): void
{
    ?><!doctype html><html lang="ar" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow">
<title><?= e($title) ?> · ArthroSoin Admin</title>
<style>
@font-face{font-family:Almarai;font-weight:400;src:url(/assets/fonts/almarai-arabic-400-normal.woff2) format("woff2")}
@font-face{font-family:Almarai;font-weight:800;src:url(/assets/fonts/almarai-arabic-800-normal.woff2) format("woff2")}
body{font-family:Almarai,Tahoma,Arial,sans-serif;margin:0;background:#f3f7fc;color:#10213d;font-size:15px}
.wrap{max-width:1400px;margin:0 auto;padding:16px}
h1,h2{color:#0b2a5b}h2{margin-top:28px;border-top:1px solid #d9e4f1;padding-top:18px;font-size:19px}
.box{background:#fff;border:1px solid #d9e4f1;border-radius:14px;padding:20px}
.login{max-width:380px;margin:10vh auto}
label{display:block;margin:10px 0;font-weight:700;color:#0b2a5b}
input,select,textarea,button{font:inherit}
input,select,textarea{width:100%;padding:9px 10px;border:1px solid #c6d5e8;border-radius:8px;margin-top:4px;box-sizing:border-box;font-weight:400;color:#10213d}
button,.btn2{background:#1565c0;color:#fff;border:0;border-radius:8px;padding:9px 16px;cursor:pointer;text-decoration:none;display:inline-block;font-weight:700}
.btn2{background:#0b2a5b}
nav{display:flex;gap:8px;align-items:center;flex-wrap:wrap;margin-bottom:14px}
nav a{padding:8px 14px;border-radius:8px;text-decoration:none;color:#0b2a5b;background:#fff;border:1px solid #d9e4f1}
nav a.on{background:#0b2a5b;color:#fff}
nav form{margin-inline-start:auto}nav form button{background:#c62828}
.stats{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:12px}
.stats a,.stats span{background:#fff;border:1px solid #d9e4f1;border-radius:20px;padding:5px 12px;text-decoration:none;color:#10213d}
.stats a.on{border-color:#1565c0;background:#e3f0fc}
.search{display:flex;gap:8px;margin-bottom:12px}.search input{margin:0}
.table-wrap{overflow-x:auto;background:#fff;border:1px solid #d9e4f1;border-radius:14px}
table{border-collapse:collapse;width:100%}
th,td{padding:10px;border-bottom:1px solid #e6edf6;text-align:start;vertical-align:top}
th{background:#eaf4fd;color:#0b2a5b;white-space:nowrap}
small{color:#5b6b83}
.st{display:flex;gap:6px;min-width:330px}.st select{width:120px;margin:0}.st input{margin:0}
.flash{background:#e6f6ec;border:1px solid #9bd3ae;padding:10px 14px;border-radius:10px}
.alert{background:#fdecec;border:1px solid #f1b2b2;padding:10px;border-radius:8px}
.grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:4px 16px}
.check{display:flex;gap:8px;align-items:center}.check input{width:auto;margin:0}
.hint{color:#5b6b83;font-size:14px}
.offers input{margin:0}.offers td{padding:6px}
.save{margin-top:24px;padding:12px 28px;font-size:17px}
.pager a{display:inline-block;padding:6px 10px;margin:2px;background:#fff;border:1px solid #d9e4f1;border-radius:6px;text-decoration:none}.pager a.on{background:#0b2a5b;color:#fff}
.mini{padding:3px 8px;font-size:12px;margin-top:4px}
.empty{text-align:center;color:#5b6b83;padding:30px}
code{background:#eaf4fd;padding:1px 6px;border-radius:4px}
</style></head><body><div class="wrap"><?php
}

function nav(string $on): void
{
    ?><nav><a href="./" class="<?= $on === 'orders' ? 'on' : '' ?>">الطلبات</a><a href="?a=settings" class="<?= $on === 'settings' ? 'on' : '' ?>">الإعدادات</a><a href="/" target="_blank">عرض الصفحة</a>
    <form method="post" action="?a=logout"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><button>خروج</button></form></nav><?php
}

function page_foot(): void
{
    echo '</div></body></html>';
}
