<?php
declare(strict_types=1);
$pageTitle = 'وقتی گفت‌وگو گره می‌خورد، چطور ادامه بدهیم؟';
$pageDescription = 'درس فصل اول، قسمت سوم Couples Therapy؛ مکث، شنیدن و بازگشت به گفت‌وگو.';
$pageCanonical = url('/learn/couples-therapy/season-1/episode-3');
$pageHead = '<link rel="stylesheet" href="' . e(url('/assets/css/learning.css')) . '?v=20261123views">';
ob_start();
?>
<article class="container-page section mana-learning schema-lesson">
  <nav class="learning-breadcrumb"><a href="<?= e(url('/learn/couples-therapy')) ?>">آرشیو Couples Therapy</a><span> / فصل اول / قسمت سوم</span></nav>
  <header class="learning-header"><p class="learning-eyebrow">فصل اول · قسمت سوم</p><h1><?= e($pageTitle) ?></h1><?= $learningViewBadge ?? '' ?></header>
  <figure class="schema-cover"><img src="<?= e(url($lesson['image'])) ?>" alt="<?= e($lesson['image_alt']) ?>" width="1536" height="1024" decoding="async"></figure>
  <section>
    <h2>نقطهٔ شروع درس</h2>
    <p>در خلاصهٔ رسمی قسمت سوم، اورنا ماو را به چالش می‌کشد و پیش‌بردن گفت‌وگو برایش دشوار می‌شود. این درس از همان موقعیت کلی الهام می‌گیرد و مثال و تمرین آن تألیفی است. <a href="https://www.paramountplus.com/shows/video/_s5hQ6y9eeP3i2ZISFQkFBmqvQ4u2FeJ/">خلاصهٔ رسمی قسمت سوم در Paramount+</a></p>
  </section>
  <section>
    <h2>از تکرار بحث به شنیدن نگرانی برسیم</h2>
    <p>فرض کنید یکی از زوج‌ها از تغییر برنامه ناراحت است و دیگری فقط دلیل تأخیر را توضیح می‌دهد. ممکن است نیاز به خبر داشتن از تغییر برنامه در میان توضیح‌ها گم شود. پرسشی مثل «کدام بخشش برایت سخت بود؟» می‌تواند به روشن‌شدن نگرانی کمک کند.</p>
    <p>شنیدن نگرانی به معنای موافقت با همهٔ برداشت‌های طرف مقابل نیست. می‌توانید ابتدا بگویید چه فهمیده‌اید و بعد تجربهٔ خودتان را توضیح دهید.</p>
  </section>
  <section class="learning-empty">
    <h2>تمرین پیشنهادی مانا</h2>
    <ol>
      <li>در یک گفت‌وگوی کم‌تنش، یکی از شما یک اتفاق و اثری را که بر او گذاشته در دو جمله بیان کند.</li>
      <li>نفر دیگر برداشتش را بازگو کند و بپرسد «درست متوجه شدم؟» سپس جای نقش‌ها را عوض کنید.</li>
      <li>اگر ادامهٔ گفت‌وگو دشوار شد، زمانی مشخص برای برگشتن به موضوع پیشنهاد دهید.</li>
    </ol>
  </section>
  <nav class="learning-lesson-nav"><a href="<?= e(url('/learn/couples-therapy/season-1/episode-2')) ?>">قسمت دوم</a><a href="<?= e(url('/learn/couples-therapy')) ?>">فهرست قسمت‌ها</a><a href="<?= e(url('/learn/couples-therapy/season-1/episode-4')) ?>">قسمت چهارم</a></nav>
</article>
<?php
$content = ob_get_clean();
require __DIR__ . '/../includes/layout.php';
