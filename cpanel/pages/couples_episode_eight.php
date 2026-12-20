<?php
declare(strict_types=1);
$pageTitle = 'وقتی می‌خواهیم عزیز باشیم';
$pageDescription = 'درس فصل اول، قسمت هشتم Couples Therapy؛ نیاز به عزیز بودن در رابطه، و دفاعی که پیش از شنیده‌شدن جلو می‌آید، جدا از پذیرفتن تمام تقصیر.';
$pageKeywords = 'زوج‌درمانی، احساس ارزشمندی، دفاع در رابطه، کلینیک روانشناسی مانا، سعادت‌آباد';
$pageCanonical = url('/learn/couples-therapy/season-1/episode-8');
$pageImage = url('/assets/img/couples-precious-episode8-v1.webp');
$pageHead = '<link rel="stylesheet" href="' . e(url('/assets/css/learning.css')) . '?v=20261123views">';
ob_start();
?>
<article class="container-page section mana-learning schema-lesson">
  <nav class="learning-breadcrumb" aria-label="مسیر یادگیری"><a href="<?= e(url('/learn/couples-therapy')) ?>">آرشیو Couples Therapy</a><span> / فصل اول / قسمت هشتم</span></nav>
  <header class="learning-header"><p class="learning-eyebrow">فصل اول · قسمت هشتم</p><h1><?= e($pageTitle) ?></h1><?= $learningViewBadge ?? '' ?></header>
  <figure class="schema-cover"><img src="<?= e(url($lesson['image'])) ?>" alt="<?= e($lesson['image_alt']) ?>" width="1152" height="864" decoding="async"></figure>
  <section>
    <h2>نقطهٔ شروع درس</h2>
    <p>در خلاصهٔ رسمی قسمت هشتم، نیاز به عزیز بودن کنار دفاع، و دیدن سهم خود در کشمکش، آمده است. این درس فقط از همین طرح کلی الهام می‌گیرد. مثال و تمرین تألیفی‌اند و نقل‌قول یا بازسازی صحنه نیستند. <a href="https://www.bbc.co.uk/programmes/p0b8ktj4">خلاصهٔ بی‌بی‌سی</a></p>
  </section>
  <section>
    <h2>عزیز بودن، یک امتحان نیست</h2>
    <p>خواستنِ اینکه برای طرف مقابل عزیز باشیم نیاز عجیبی نیست. گاهی این خواسته پیش از اینکه به زبان بیاید، به شکل دفاع دیده می‌شود: توضیح فوری، ضدحمله، شوخی، یا بی‌تفاوتی. دفاع معمولاً می‌خواهد از شرم یا طرد جلوگیری کند، اما همان لحظه جلوی جمله‌ای را می‌گیرد که رابطه به آن نیاز داشت: «می‌خواهم بدانم برای تو عزیزم.»</p>
    <p>دیدن سهم خود در این چرخه به معنای پذیرفتن تمام تقصیر نیست. سهم می‌تواند کوچک باشد: من قبل از شنیدن، سپر را بالا آوردم. سهم طرف مقابل جداست: او آن سپر را تحقیر کرد، یا اصلاً نپرسید پشتش چه نیازی است.</p>
  </section>
  <section>
    <h2>سپر را نام ببریم، پیش از اینکه بحث را ببرد</h2>
    <p>جملهٔ آموزشی نزدیک‌تر این است: «وقتی حس می‌کنم عزیز نیستم، خیلی زود دفاع می‌کنم. آن دفاع همهٔ حرفم نیست. می‌خواهم یک بار بدون اثبات، این نیاز را بگویم و تو هم بگویی چه شنیدی.»</p>
    <p>اگر رابطه جایی است که نیاز گفتن با تحقیر یا تهدید جواب می‌گیرد، پایین آوردن سپر تمرین این صفحه نیست. اولویت با امنیت است.</p>
  </section>
  <section class="learning-empty">
    <h2>تمرین پیشنهادی مانا</h2>
    <ol>
      <li>یک موقعیت اخیر را در دو خط بنویسید: کجا خواستید عزیز باشید، و به‌جای گفتنش چه دفاعی آمد.</li>
      <li>سهم خودتان را در یک خط بنویسید و سهم طرف مقابل را در خط جدا. این دو را در یک برچسب کلی قاطی نکنید.</li>
      <li>اگر امنیت دارید، فقط همان نیاز را بگویید، بدون شرح طولانی برای بی‌نقص نشان‌دادن خودتان.</li>
    </ol>
    <p>اگر تمرین شرم را شدیدتر کرد، متوقفش کنید. این صفحه جای ارزیابی رابطه یا درمان فردی را نمی‌گیرد. <a class="learning-link" href="<?= e(url('/doctors')) ?>">آشنایی با درمانگران مانا ←</a></p>
  </section>
  <?= mana_learning_lesson_nav('couples-therapy', 1, 8) ?>
</article>
<?php
$content = ob_get_clean();
require __DIR__ . '/../includes/layout.php';
