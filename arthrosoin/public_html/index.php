<?php
declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';

security_headers();
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: private, no-cache');

$s = settings();
$csrf = csrf_token();
$ft = form_token();
$offers = $s['offers'];
$def = default_offer();
$cur = $s['currency_label'];
$fee = $s['delivery_fee'];
$feeKnown = $fee !== null && $fee !== '';
$scheme = ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')) ? 'https' : 'http';
$base = $scheme . '://' . preg_replace('/[^a-z0-9.\-:]/i', '', $_SERVER['HTTP_HOST'] ?? 'localhost');

$track = [
    'meta' => preg_replace('/\D/', '', (string)$s['meta_pixel_id']),
    'tiktok' => preg_replace('/[^A-Z0-9]/i', '', (string)$s['tiktok_pixel_id']),
    'consent' => (bool)$s['require_consent'],
    'currency' => $s['currency'],
    'contentId' => 'arthrosoin-pack',
    'contentName' => $s['product_name'],
    'value' => $def['price'] === null ? null : (float)$def['price'],
];

$creamIng = array_values(array_filter((array)$s['cream_ingredients'], fn($i) => !empty($i['name'])));
$capsIng = array_values(array_filter((array)$s['capsule_ingredients'], fn($i) => !empty($i['name'])));

$life = [
    ['slot' => 'life-walking', 'title' => 'المشي', 'text' => 'المشي لمسافة طويلة يضغط على الركبتين، وقد يظهر الانزعاج بعد مدة من المشي.'],
    ['slot' => 'life-stairs', 'title' => 'صعود الدرج', 'text' => 'عند صعود الدرج يتحمل مفصل الركبة جزءاً كبيراً من وزن الجسم مع كل خطوة.'],
    ['slot' => 'life-standing', 'title' => 'الوقوف لمدة طويلة', 'text' => 'الوقوف الطويل في المطبخ أو في العمل يُتعب عضلات أسفل الظهر والساقين.'],
    ['slot' => 'life-sitting', 'title' => 'الجلوس لمدة طويلة', 'text' => 'الجلوس لساعات دون حركة قد يسبب تيبّساً في الظهر والركبتين عند القيام.'],
    ['slot' => 'life-carrying', 'title' => 'الأعمال اليومية', 'text' => 'حمل الأكياس، الانحناء وأشغال البيت تضع جهداً إضافياً على الظهر والمفاصل.'],
];
?><!doctype html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<title>ArthroSoin – عناية مزدوجة للركبة والظهر والمفاصل</title>
<meta name="description" content="باك ArthroSoin: كريم أزرق للاستعمال الخارجي 100 غ ومكمل غذائي 30 كبسولة ضمن روتين واحد للعناية بالمفاصل. الدفع عند الاستلام في جميع مدن المغرب.">
<link rel="canonical" href="<?= e($base) ?>/">
<meta name="theme-color" content="#0b2a5b">
<meta property="og:type" content="product">
<meta property="og:locale" content="ar_MA">
<meta property="og:title" content="ArthroSoin – عناية مزدوجة للركبة والظهر والمفاصل">
<meta property="og:description" content="كريم للاستعمال الخارجي ومكمل غذائي ضمن روتين واحد للعناية بالمفاصل. الدفع عند الاستلام.">
<meta property="og:image" content="<?= e($base . '/assets/img/og.jpg') ?>">
<meta property="og:url" content="<?= e($base) ?>/">
<meta name="twitter:card" content="summary_large_image">
<link rel="icon" href="<?= asset('/assets/img/favicon.svg') ?>" type="image/svg+xml">
<link rel="preload" href="/assets/fonts/almarai-arabic-800-normal.woff2" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="/assets/fonts/almarai-arabic-400-normal.woff2" as="font" type="font/woff2" crossorigin>
<link rel="preload" as="image" href="<?= asset('/assets/img/pack-720.webp') ?>" imagesrcset="<?= asset('/assets/img/pack-720.webp') ?> 720w, <?= asset('/assets/img/pack-1200.webp') ?> 1200w" imagesizes="(min-width: 900px) 520px, 92vw">
<link rel="stylesheet" href="<?= asset('/assets/css/site.css') ?>">
<script type="application/ld+json"><?= json_encode([
    '@context' => 'https://schema.org', '@type' => 'Product', 'name' => 'ArthroSoin – Crème 100 g + 30 Gélules',
    'brand' => ['@type' => 'Brand', 'name' => 'ArthroSoin'], 'image' => $base . '/assets/img/pack-1200.webp',
    'description' => 'Pack: crème bleue 100 g pour application externe (genoux, dos) et complément alimentaire 30 gélules.',
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>
</head>
<body class="protect">
<a class="skip" href="#order">انتقل إلى الطلب</a>

<header class="topbar">
  <div class="wrap topbar__in">
    <span class="brand" dir="ltr">Arthro<b>Soin</b></span>
    <span class="topbar__note">الدفع عند الاستلام</span>
  </div>
</header>

<main>

<!-- 01 HERO -->
<section class="hero" id="top">
  <div class="wrap hero__grid">
    <div class="hero__text">
      <p class="eyebrow">روتين العناية بالمفاصل</p>
      <h1>عناية مزدوجة للركبة والظهر والمفاصل</h1>
      <p class="lead">كريم للاستعمال الخارجي ومكمل غذائي ضمن روتين واحد للعناية بالمفاصل.</p>
    </div>
    <figure class="hero__media">
      <img src="<?= asset('/assets/img/pack-720.webp') ?>" srcset="<?= asset('/assets/img/pack-720.webp') ?> 720w, <?= asset('/assets/img/pack-1200.webp') ?> 1200w" sizes="(min-width: 900px) 520px, 92vw"
           width="720" height="720" alt="باك ArthroSoin: أنبوب كريم أزرق 100 غرام وعلبة 30 كبسولة" fetchpriority="high">
    </figure>
    <ul class="duo">
      <li><span class="duo__dot duo__dot--cream" aria-hidden="true"></span><span><b>كريم أزرق</b>100 غرام<small>للاستعمال الخارجي</small></span></li>
      <li><span class="duo__dot duo__dot--caps" aria-hidden="true"></span><span><b>مكمل غذائي</b>30 كبسولة<small>يؤخذ عن طريق الفم</small></span></li>
    </ul>
    <div class="hero__cta">
      <a class="btn btn--primary btn--xl js-order" href="#order" data-cta="hero">اطلب الآن</a>
      <p class="assure">الدفع عند الاستلام · سيتصل بك فريقنا لتأكيد الطلب</p>
    </div>
  </div>
</section>

<?php if ($s['presenter_photo'] !== ''): ?>
<section class="presenter">
  <div class="wrap presenter__in">
    <img src="<?= e($s['presenter_photo']) ?>" width="96" height="96" alt="<?= e($s['presenter_name']) ?>" loading="lazy">
    <p><b><?= e($s['presenter_name']) ?></b><span><?= e($s['presenter_caption']) ?></span></p>
  </div>
</section>
<?php else: ?>
<section class="presenter presenter--text"><div class="wrap"><p><?= e($s['presenter_caption']) ?></p></div></section>
<?php endif; ?>

<!-- 02 KNEE ANATOMY -->
<section class="sec" id="knee">
  <div class="wrap split">
    <header class="sec__head">
      <p class="eyebrow">01 · فهم الركبة</p>
      <h2>كيف تعمل الركبة؟</h2>
      <p>الركبة مفصل يحمل وزن الجسم في كل خطوة. تعمل فيه عدة أجزاء معاً لتسهيل الحركة.</p>
    </header>
    <figure class="plate plate--tall">
      <img src="<?= slot_image('knee-anatomy', '/assets/img/knee-anatomy.svg') ?>" width="600" height="740" loading="lazy" decoding="async"
           alt="رسم تشريحي للركبة يوضح العظام والغضروف والأربطة والعضلات والسائل الزلالي">
    </figure>
    <ol class="legend">
      <li><span class="num">1</span><div><b>الغضروف</b>طبقة ملساء تغطي أطراف العظام وتسهّل انزلاقها.</div></li>
      <li><span class="num">2</span><div><b>العظام</b>عظم الفخذ وعظم الساق يشكّلان هيكل المفصل.</div></li>
      <li><span class="num">3</span><div><b>الأربطة</b>تربط العظام ببعضها وتحافظ على ثبات الركبة.</div></li>
      <li><span class="num">4</span><div><b>العضلات المحيطة</b>تحرّك الركبة وتخفف الضغط عنها.</div></li>
      <li><span class="num">5</span><div><b>السائل الزلالي</b>سائل داخل المفصل يساعد على الحركة بسلاسة.</div></li>
    </ol>
  </div>
  <div class="wrap">
    <div class="causes">
      <h3>انزعاج الركبة له أسباب مختلفة</h3>
      <ul>
        <li><b>تآكل المفصل</b> مع التقدم في السن أو كثرة الاستعمال.</li>
        <li><b>توتر العضلات</b> بعد مجهود أو وضعية غير مريحة.</li>
        <li><b>الإجهاد البدني</b> كالوقوف الطويل وحمل الأثقال.</li>
      </ul>
      <p class="muted">إذا كان الألم قوياً أو مستمراً، استشر طبيباً لمعرفة السبب.</p>
    </div>
  </div>
</section>

<!-- 03 CARTILAGE -->
<section class="sec sec--tint" id="cartilage">
  <div class="wrap">
    <header class="sec__head">
      <p class="eyebrow">02 · الغضروف والحركة</p>
      <h2>دور الغضروف والسائل الزلالي</h2>
      <p>الغضروف الأملس والسائل الزلالي يسمحان للعظام بالتحرك دون احتكاك. مع الوقت قد يصبح الغضروف أرقّ وأقل نعومة.</p>
    </header>
    <div class="compare">
      <figure class="plate">
        <img src="<?= slot_image('cartilage-healthy', '/assets/img/cartilage-healthy.svg') ?>" width="600" height="560" loading="lazy" decoding="async" alt="رسم توضيحي لغضروف سليم أملس مع سائل زلالي">
        <figcaption><b class="tag tag--ok">غضروف سليم</b>سميك وأملس، والسائل الزلالي يملأ المسافة بين العظمين.</figcaption>
      </figure>
      <figure class="plate">
        <img src="<?= slot_image('cartilage-worn', '/assets/img/cartilage-worn.svg') ?>" width="600" height="560" loading="lazy" decoding="async" alt="رسم توضيحي لغضروف متآكل">
        <figcaption><b class="tag tag--warn">غضروف متآكل</b>أرقّ وغير منتظم، والمسافة بين العظمين أضيق، مما قد يسبب انزعاجاً عند الحركة.</figcaption>
      </figure>
    </div>
    <p class="note">رسم تعليمي لشرح تشريح المفصل فقط، وليس صورة «قبل وبعد» لاستعمال المنتج.</p>
  </div>
</section>

<!-- 04 WHY TWO -->
<section class="sec" id="why">
  <div class="wrap">
    <header class="sec__head">
      <p class="eyebrow">03 · لماذا منتجان؟</p>
      <h2>عناية من الخارج وروتين من الداخل</h2>
      <p>كل منتج له طريقة استعمال مختلفة. استعمالهما معاً يجعل العناية بالمفاصل روتيناً يومياً واحداً.</p>
    </header>
    <div class="pair">
      <article class="card">
        <img src="<?= asset('/assets/img/tube.webp') ?>" width="480" height="990" loading="lazy" decoding="async" alt="أنبوب كريم ArthroSoin الأزرق 100 غ" class="card__img card__img--tube">
        <div>
          <p class="kicker">العناية الخارجية</p>
          <h3>الكريم الأزرق</h3>
          <p>يوضع مباشرة على المنطقة المعنية: الركبة أو أسفل الظهر، مع تدليك خفيف.</p>
        </div>
      </article>
      <article class="card">
        <img src="<?= asset('/assets/img/bottle.webp') ?>" width="470" height="800" loading="lazy" decoding="async" alt="علبة كبسولات ArthroSoin 30 كبسولة" class="card__img">
        <div>
          <p class="kicker">العناية الداخلية</p>
          <h3>الكبسولات</h3>
          <p>مكمل غذائي يؤخذ عن طريق الفم ضمن روتين غذائي للعناية بالمفاصل.</p>
        </div>
      </article>
    </div>
    <p class="note">المكمل الغذائي ليس دواءً، ولا يعوّض نظاماً غذائياً متوازناً أو استشارة الطبيب.</p>
  </div>
</section>

<!-- 05 CREAM -->
<section class="sec sec--tint" id="cream">
  <div class="wrap">
    <header class="sec__head">
      <p class="eyebrow">04 · الكريم الأزرق</p>
      <h2>كريم للاستعمال الخارجي</h2>
      <p>أنبوب 100 غرام بقوام أزرق ناعم، مخصص للتدليك على الركبتين وأسفل الظهر.</p>
    </header>
    <figure class="plate plate--product">
      <img src="<?= slot_image('cream-texture', '/assets/img/tube.webp') ?>" width="480" height="990" loading="lazy" decoding="async" alt="أنبوب الكريم الأزرق وقوامه">
    </figure>
    <div class="benefits">
      <h3>ما هو مكتوب على العبوة</h3>
      <ul class="checks">
        <li>يخفف الآلام <span dir="ltr" lang="fr">(Soulage les douleurs)</span></li>
        <li>يريح العضلات <span dir="ltr" lang="fr">(Détend les muscles)</span></li>
        <li>يحسّن راحة المفاصل والظهر <span dir="ltr" lang="fr">(Améliore le confort articulaire et dorsal)</span></li>
      </ul>
    </div>
    <div class="apply">
      <figure class="plate">
        <img src="<?= slot_image('cream-knee', '/assets/img/cream-knee.svg') ?>" width="600" height="720" loading="lazy" decoding="async" alt="وضع الكريم الأزرق على الركبة مع تدليك دائري">
        <figcaption><b>على الركبة</b>دلّك بلطف حول الركبة بحركات دائرية.</figcaption>
      </figure>
      <figure class="plate">
        <img src="<?= slot_image('cream-back', '/assets/img/cream-back.svg') ?>" width="600" height="720" loading="lazy" decoding="async" alt="وضع الكريم الأزرق على أسفل الظهر">
        <figcaption><b>على أسفل الظهر</b>وزّع الكريم على المنطقة ودلّك حتى يمتص.</figcaption>
      </figure>
    </div>
    <div class="howto-box">
      <h3>طريقة الاستعمال</h3>
      <p><?= e($s['cream_directions']) ?></p>
      <p class="muted">للاستعمال الخارجي فقط. لا يوضع على جرح أو جلد متهيج، ويُتجنب ملامسة العينين. اغسل يديك بعد الاستعمال.</p>
      <?php if ($creamIng): ?>
      <h4>المكونات</h4>
      <ul class="ing"><?php foreach ($creamIng as $i): ?><li><b><?= e($i['name']) ?></b><?php if (!empty($i['role'])): ?><span><?= e($i['role']) ?></span><?php endif; ?></li><?php endforeach; ?></ul>
      <?php endif; ?>
    </div>
  </div>
</section>

<!-- 06 CAPSULES -->
<section class="sec" id="capsules">
  <div class="wrap">
    <header class="sec__head">
      <p class="eyebrow">05 · الكبسولات</p>
      <h2>مكمل غذائي: 30 كبسولة</h2>
      <p>الكبسولات جزء داخلي من الروتين: تؤخذ عن طريق الفم مع الماء، حسب الجرعة المطبوعة على العلبة.</p>
    </header>
    <div class="caps">
      <figure class="plate plate--product"><img src="<?= asset('/assets/img/bottle.webp') ?>" width="470" height="800" loading="lazy" decoding="async" alt="علبة كبسولات ArthroSoin"></figure>
      <figure class="plate plate--sq"><img src="<?= slot_image('capsule', '/assets/img/capsule.svg') ?>" width="600" height="600" loading="lazy" decoding="async" alt="رسم كبسولة"></figure>
    </div>
    <div class="versus">
      <h3>ما الفرق بين المنتجين؟</h3>
      <div class="versus__row"><b>الكريم</b><span>منتج موضعي: يوضع على الجلد في مكان الانزعاج ولا يُبلع.</span></div>
      <div class="versus__row"><b>الكبسولات</b><span>مكمل غذائي: يؤخذ عن طريق الفم ويدخل ضمن التغذية اليومية.</span></div>
    </div>
    <div class="benefits">
      <h3>ما هو مكتوب على العلبة</h3>
      <ul class="checks">
        <li>يدعم ليونة المفاصل <span dir="ltr" lang="fr">(Soutient la souplesse des articulations)</span></li>
        <li>يساهم في راحة الظهر <span dir="ltr" lang="fr">(Contribue au confort du dos)</span></li>
        <li>يساعد على الحركة <span dir="ltr" lang="fr">(Aide à la mobilité)</span></li>
      </ul>
    </div>
    <div class="howto-box">
      <h3>المكونات</h3>
      <?php if ($capsIng): ?>
      <ul class="ing"><?php foreach ($capsIng as $i): ?><li><b><?= e($i['name']) ?></b><?php if (!empty($i['role'])): ?><span><?= e($i['role']) ?></span><?php endif; ?></li><?php endforeach; ?></ul>
      <?php else: ?>
      <p>القائمة الكاملة للمكونات والجرعة الموصى بها مطبوعة على علبة الكبسولات. اقرأها قبل الاستعمال.</p>
      <?php endif; ?>
    </div>
    <p class="note">إذا كنت تتناول أدوية، أو لديك مرض مزمن، أو كنتِ حاملاً أو مرضعة، استشر طبيبك أو الصيدلي قبل تناول أي مكمل غذائي. وإذا كان الألم قوياً أو مستمراً أو مصحوباً بانتفاخ أو احمرار، استشر طبيباً.</p>
  </div>
</section>

<!-- 07 EVERYDAY -->
<section class="sec sec--tint" id="daily">
  <div class="wrap">
    <header class="sec__head">
      <p class="eyebrow">06 · الحياة اليومية</p>
      <h2>متى يظهر الانزعاج؟</h2>
      <p>بعد سن الأربعين، قد تصبح بعض الحركات العادية أصعب من قبل.</p>
    </header>
    <div class="life">
      <?php foreach ($life as $i => $l): $photo = is_photo_slot($l['slot']); ?>
      <article class="life__item<?= $photo ? ' life__item--photo' : '' ?>">
        <?php if ($photo): ?><img src="<?= slot_image($l['slot'], '') ?>" width="1500" height="1000" loading="lazy" decoding="async" alt="<?= e($l['title']) ?>"><?php endif; ?>
        <div><span class="life__n"><?= $i + 1 ?></span><h3><?= e($l['title']) ?></h3><p><?= e($l['text']) ?></p></div>
      </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- 08 AREAS -->
<section class="sec" id="areas">
  <div class="wrap split split--rev">
    <header class="sec__head">
      <p class="eyebrow">07 · أماكن الاستعمال</p>
      <h2>أين يوضع الكريم؟</h2>
      <p>حسب العبوة، الكريم مخصص للركبتين والظهر.</p>
    </header>
    <figure class="plate plate--body">
      <img src="<?= slot_image('body-map', '/assets/img/body-map.svg') ?>" width="420" height="860" loading="lazy" decoding="async" alt="رسم للجسم من الخلف يحدد الركبتين وأسفل الظهر">
    </figure>
    <ul class="zones">
      <li><span class="zone-dot" aria-hidden="true"></span><div><b>الركبتان</b>حول الركبة من الأمام والجانبين.</div></li>
      <li><span class="zone-dot" aria-hidden="true"></span><div><b>أسفل الظهر</b>منطقة الفقرات القطنية وما حولها.</div></li>
    </ul>
  </div>
</section>

<!-- 09 HOW TO USE -->
<section class="sec sec--navy" id="use">
  <div class="wrap">
    <header class="sec__head">
      <p class="eyebrow">08 · طريقة استعمال الباك</p>
      <h2>خطوتان بسيطتان</h2>
    </header>
    <ol class="steps">
      <li class="step">
        <span class="step__n">1</span>
        <img src="<?= asset('/assets/img/tube.webp') ?>" width="480" height="990" loading="lazy" decoding="async" alt="" class="step__img">
        <div><h3>ضع الكريم</h3><p>على الركبة أو أسفل الظهر ودلّك بلطف، حسب التعليمات المكتوبة على الأنبوب.</p></div>
      </li>
      <li class="step">
        <span class="step__n">2</span>
        <img src="<?= asset('/assets/img/bottle.webp') ?>" width="470" height="800" loading="lazy" decoding="async" alt="" class="step__img">
        <div><h3>تناول الكبسولات</h3><p><?= e($s['capsule_directions']) ?></p></div>
      </li>
    </ol>
  </div>
</section>

<!-- 10 QUALITY -->
<section class="sec" id="quality">
  <div class="wrap">
    <header class="sec__head">
      <p class="eyebrow">09 · الجودة والشفافية</p>
      <h2>معلومات واضحة قبل الطلب</h2>
    </header>
    <?php if ($s['onssa_text'] !== ''): ?>
    <div class="doc">
      <p class="doc__title">الوثائق التنظيمية</p>
      <p><?= nl2br(e($s['onssa_text'])) ?></p>
      <?php if ($s['onssa_scope'] !== ''): ?><p class="muted"><?= e($s['onssa_scope']) ?></p><?php endif; ?>
      <?php if ($s['onssa_doc_image'] !== ''): ?><img src="<?= e($s['onssa_doc_image']) ?>" loading="lazy" alt="وثيقة تنظيمية" class="doc__img"><?php endif; ?>
    </div>
    <?php endif; ?>
    <ul class="facts">
      <li>التغليف الأصلي باللغة الفرنسية، كما هو في الصور.</li>
      <li>المكونات وطريقة الاستعمال مكتوبة على كل عبوة.</li>
      <li>الوثائق التنظيمية لا تُعتبر دليلاً على فعالية طبية، والمنتج لا يعوّض العلاج الطبي.</li>
      <li>لا دفع عبر الإنترنت: تدفع نقداً عند استلام الطرد.</li>
    </ul>
  </div>
</section>

<!-- 12 CHECKOUT -->
<section class="sec checkout" id="order" aria-labelledby="order-title">
  <div class="wrap narrow">
    <header class="sec__head">
      <p class="eyebrow">اطلب الآن · الدفع عند الاستلام</p>
      <h2 id="order-title">أكمل طلبك في أقل من دقيقة</h2>
    </header>

    <form id="orderForm" class="form" novalidate autocomplete="on">
      <div class="summary">
        <img src="<?= asset('/assets/img/pack-720.webp') ?>" width="720" height="720" loading="lazy" decoding="async" alt="">
        <div>
          <p class="summary__name">باك ArthroSoin</p>
          <p class="summary__desc">كريم أزرق 100 غ + 30 كبسولة</p>
        </div>
      </div>

      <fieldset class="offers"<?= count($offers) < 2 ? ' hidden' : '' ?>>
        <legend>اختر العرض</legend>
        <?php foreach ($offers as $o): ?>
        <label class="offer">
          <input type="radio" name="offer" value="<?= e($o['id']) ?>" data-price="<?= $o['price'] === null ? '' : e($o['price']) ?>" data-qty="<?= (int)($o['quantity'] ?? 1) ?>" <?= $o['id'] === $def['id'] ? 'checked' : '' ?>>
          <span class="offer__body">
            <span class="offer__label"><?= e($o['label']) ?><?php if (!empty($o['badge'])): ?> <em><?= e($o['badge']) ?></em><?php endif; ?></span>
            <span class="offer__price"><?php if ($o['price'] !== null): ?><?php if (!empty($o['compare_at'])): ?><s><?= money($o['compare_at']) ?></s> <?php endif; ?><?= money($o['price']) ?> <?= e($cur) ?><?php else: ?>يُؤكَّد هاتفياً<?php endif; ?></span>
          </span>
        </label>
        <?php endforeach; ?>
      </fieldset>

      <dl class="totals">
        <div><dt>العرض</dt><dd id="tOffer"><?= e($def['label']) ?></dd></div>
        <div><dt>الثمن</dt><dd id="tPrice"><?= $def['price'] === null ? 'يُؤكَّد هاتفياً' : money($def['price']) . ' ' . e($cur) ?></dd></div>
        <div><dt>التوصيل</dt><dd id="tFee"><?= !$feeKnown ? 'يُؤكَّد هاتفياً' : ((float)$fee == 0 ? 'مجاني' : money($fee) . ' ' . e($cur)) ?></dd></div>
        <div class="totals__sum"><dt>المجموع عند الاستلام</dt><dd id="tTotal"><?= $def['price'] === null ? 'يُؤكَّد هاتفياً' : money((float)$def['price'] + ($feeKnown ? (float)$fee : 0)) . ' ' . e($cur) ?></dd></div>
      </dl>

      <div class="field">
        <label for="f-name">الاسم الكامل</label>
        <input id="f-name" name="name" type="text" required minlength="3" maxlength="100" autocomplete="name" placeholder="مثال: محمد العلوي">
        <p class="err" id="e-name" role="alert"></p>
      </div>
      <div class="field">
        <label for="f-phone">رقم الهاتف</label>
        <input id="f-phone" name="phone" type="tel" required inputmode="tel" maxlength="20" autocomplete="tel" placeholder="06 12 34 56 78" dir="ltr">
        <p class="err" id="e-phone" role="alert"></p>
      </div>
      <div class="field">
        <label for="f-city">المدينة</label>
        <input id="f-city" name="city" type="text" required maxlength="80" autocomplete="address-level2" list="cities" placeholder="مثال: الدار البيضاء">
        <datalist id="cities">
          <?php foreach (['الدار البيضاء','الرباط','سلا','تمارة','فاس','مراكش','طنجة','أكادير','مكناس','وجدة','القنيطرة','تطوان','آسفي','المحمدية','الجديدة','بني ملال','خريبكة','الناظور','سطات','العيون','تازة','خنيفرة','برشيد','الخميسات','الرشيدية','ورزازات','العرائش','القصر الكبير','الحسيمة','إنزكان','آيت ملول','تارودانت','الصويرة','كلميم','الداخلة'] as $c): ?><option value="<?= e($c) ?>"><?php endforeach; ?>
        </datalist>
        <p class="err" id="e-city" role="alert"></p>
      </div>
      <div class="field">
        <label for="f-address">العنوان الكامل</label>
        <textarea id="f-address" name="address" required minlength="6" maxlength="300" rows="2" autocomplete="street-address" placeholder="الحي، الشارع، رقم المنزل"></textarea>
        <p class="err" id="e-address" role="alert"></p>
      </div>
      <div class="hp" aria-hidden="true"><label for="f-website">Website</label><input id="f-website" name="website" type="text" tabindex="-1" autocomplete="off"></div>
      <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
      <input type="hidden" name="ft" value="<?= e($ft) ?>">

      <p class="err err--form" id="e-form" role="alert"></p>
      <button type="submit" class="btn btn--primary btn--xl btn--block" id="submitBtn">تأكيد الطلب الآن</button>
      <ul class="trust">
        <li>تدفع نقداً عند استلام الطرد</li>
        <li><?= e($s['delivery_text']) ?></li>
        <li>يتصل بك فريقنا لتأكيد الطلب قبل الإرسال</li>
        <li>معلوماتك تُستعمل فقط لمعالجة طلبك وتوصيله</li>
      </ul>
    </form>
  </div>
</section>

</main>

<footer class="footer">
  <div class="wrap narrow">
    <p class="brand brand--light" dir="ltr">Arthro<b>Soin</b></p>
    <p>المكمل الغذائي ليس دواءً ولا يعوّض نظاماً غذائياً متنوعاً ونمط حياة صحياً. هذا المنتج لا يشخّص ولا يعالج أي مرض. استشر طبيباً عند الألم القوي أو المستمر.</p>
    <details class="privacy" id="privacy">
      <summary>حماية المعطيات الشخصية</summary>
      <p>نجمع الاسم ورقم الهاتف والمدينة والعنوان فقط لمعالجة طلبك والاتصال بك وتوصيله. لا نبيع معطياتك. يتم الاحتفاظ بها طوال المدة اللازمة لتتبع الطلب والالتزامات القانونية، طبقاً للقانون 09-08 المتعلق بحماية الأشخاص الذاتيين تجاه معالجة المعطيات ذات الطابع الشخصي. يمكنك طلب الاطلاع على معطياتك أو تصحيحها أو حذفها بالاتصال بنا<?= $s['contact_phone'] !== '' ? ' على الرقم ' . e($s['contact_phone']) : ' عند مكالمة التأكيد' ?>.</p>
      <p>إذا قبلت ملفات تعريف الارتباط، نستعمل أدوات قياس الإعلانات (Meta وTikTok) لمعرفة أداء إعلاناتنا. يمكنك تغيير اختيارك في أي وقت: <button type="button" class="linkbtn js-consent-reset">إدارة ملفات تعريف الارتباط</button></p>
    </details>
    <p class="copy">© <?= date('Y') ?> <?= e($s['company_name']) ?> · التوصيل في جميع أنحاء المغرب</p>
  </div>
</footer>

<div class="sticky" id="sticky" hidden>
  <a class="btn btn--primary btn--block js-order" href="#order" data-cta="sticky">اطلب الآن</a>
</div>

<div class="consent" id="consent" hidden role="dialog" aria-live="polite" aria-label="ملفات تعريف الارتباط">
  <p>نستعمل ملفات تعريف الارتباط لقياس الإعلانات. <a href="#privacy">المزيد</a></p>
  <div class="consent__btns"><button type="button" class="btn btn--ghost js-consent" data-v="no">رفض</button><button type="button" class="btn btn--primary js-consent" data-v="yes">قبول</button></div>
</div>

<script>window.ARTHRO=<?= json_encode(['track' => $track, 'fee' => $feeKnown ? (float)$fee : null, 'cur' => $cur], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;</script>
<script src="<?= asset('/assets/js/track.js') ?>" defer></script>
<script src="<?= asset('/assets/js/site.js') ?>" defer></script>
</body>
</html>
