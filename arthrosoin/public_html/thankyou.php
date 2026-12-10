<?php
declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';

security_headers();
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex');

start_session();
$s = settings();
$last = $_SESSION['last_order'] ?? null;
$ref = $last['ref'] ?? null;

// The conversion event is rendered once per saved order: a refresh shows the page but never re-sends it.
$orderEvent = null;
if ($last && empty($last['tracked'])) {
    $orderEvent = [
        'ref' => $ref,
        'value' => $last['value'],
        'currency' => $last['currency'] ?? $s['currency'],
        'qty' => $last['qty'] ?? 1,
        'ph_meta' => $last['ph_meta'] ?? null,
        'ph_tt' => $last['ph_tt'] ?? null,
        'metaName' => $s['meta_order_event'] ?: 'Purchase',
        'tiktokName' => $s['tiktok_order_event'] ?: 'PlaceAnOrder',
    ];
    $_SESSION['last_order']['tracked'] = true;
}

$track = [
    'meta' => preg_replace('/\D/', '', (string)$s['meta_pixel_id']),
    'tiktok' => preg_replace('/[^A-Z0-9]/i', '', (string)$s['tiktok_pixel_id']),
    'consent' => (bool)$s['require_consent'],
    'currency' => $s['currency'],
    'contentId' => 'arthrosoin-pack',
    'contentName' => $s['product_name'],
];
?><!doctype html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<meta name="robots" content="noindex">
<title>شكراً لك – تم تسجيل طلبك | ArthroSoin</title>
<meta name="theme-color" content="#0b2a5b">
<link rel="icon" href="<?= asset('/assets/img/favicon.svg') ?>" type="image/svg+xml">
<link rel="preload" href="/assets/fonts/almarai-arabic-800-normal.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= asset('/assets/css/site.css') ?>">
</head>
<body>
<header class="topbar">
  <div class="wrap topbar__in">
    <span class="brand" dir="ltr">Arthro<b>Soin</b></span>
    <span class="topbar__note">الدفع عند الاستلام</span>
  </div>
</header>
<main class="ty">
  <div class="wrap narrow">
    <?php if ($ref): ?>
    <div class="ty__icon" aria-hidden="true"><svg width="44" height="44" viewBox="0 0 24 24"><path d="M5 12.5l4.5 4.5L19 7.5" fill="none" stroke="#16a34a" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round"/></svg></div>
    <h1>شكراً لك! تم تسجيل طلبك بنجاح</h1>
    <p class="lead">سيتواصل معك فريقنا لتأكيد معلومات الطلب والتوصيل.</p>
    <p class="ty__ref">رقم الطلب: <b dir="ltr"><?= e($ref) ?></b></p>
    <img class="ty__img" src="<?= asset('/assets/img/pack-720.webp') ?>" width="720" height="720" alt="باك ArthroSoin">
    <ol class="ty__steps">
      <li><b>1 · مكالمة التأكيد</b><br>أبقِ هاتفك قريباً منك، سنتصل بك من رقم مغربي.</li>
      <li><b>2 · التوصيل</b><br>يتم إرسال الطرد بعد تأكيد العنوان.</li>
      <li><b>3 · الدفع عند الاستلام</b><br>تدفع نقداً لعامل التوصيل عند استلام الطرد.</li>
    </ol>
    <?php else: ?>
    <h1>لا يوجد طلب حديث على هذا الجهاز</h1>
    <p class="lead">إذا أرسلت طلبك من قبل، فقد تم تسجيله وسيتصل بك فريقنا.</p>
    <?php endif; ?>
    <p style="margin-top:28px"><a class="btn btn--ghost" href="/">العودة إلى الصفحة الرئيسية</a></p>
  </div>
</main>
<footer class="footer" style="padding-bottom:40px">
  <div class="wrap narrow"><p class="copy">© <?= date('Y') ?> <?= e($s['company_name']) ?></p></div>
</footer>
<div class="consent" id="consent" hidden role="dialog" aria-label="ملفات تعريف الارتباط">
  <p>نستعمل ملفات تعريف الارتباط لقياس الإعلانات.</p>
  <div class="consent__btns"><button type="button" class="btn btn--ghost js-consent" data-v="no">رفض</button><button type="button" class="btn btn--primary js-consent" data-v="yes">قبول</button></div>
</div>
<script>
window.ARTHRO = <?= json_encode(['track' => $track], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
window.ARTHRO_ORDER = <?= json_encode($orderEvent, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
</script>
<script src="<?= asset('/assets/js/track.js') ?>"></script>
<script>
(function () {
  var o = window.ARTHRO_ORDER, T = window.ArthroTrack, c = window.ARTHRO.track;
  if (!o || !T) return;
  var meta = { content_ids: [c.contentId], content_type: 'product', num_items: o.qty, currency: o.currency };
  var tt = { contents: [{ content_id: c.contentId, content_type: 'product', quantity: o.qty }], currency: o.currency };
  if (o.value != null) { meta.value = o.value; tt.value = o.value; } else { meta.value = 0; }
  T.event('Order', { meta: meta, tiktok: tt }, { eventID: o.ref, once: 'order_' + o.ref, metaName: o.metaName, tiktokName: o.tiktokName });
})();
</script>
</body>
</html>
