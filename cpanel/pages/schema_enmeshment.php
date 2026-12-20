<?php
declare(strict_types=1);
$pageTitle = 'طرح‌وارهٔ ۸ | گرفتاری / خود تحول‌نیافته';
$pageDescription = 'شناخت طرح‌وارهٔ گرفتاری و خود تحول‌نیافته؛ تفاوت درآمیختگی با صمیمیت، و تمرین گفتن یک ترجیح شخصی بدون قطع رابطه.';
$pageKeywords = 'طرح‌واره گرفتاری، خود تحول‌نیافته، طرحواره‌درمانی، کلینیک روانشناسی مانا، سعادت‌آباد';
$pageCanonical = url('/learn/schemas/8');
$pageImage = url('/assets/img/schema-enmeshment-v1.webp');
$pageHead = '<link rel="stylesheet" href="' . e(url('/assets/css/learning.css')) . '?v=20261123views">';
ob_start();
?>
<article class="container-page section mana-learning schema-lesson">
  <nav class="learning-breadcrumb" aria-label="مسیر یادگیری"><a href="<?= e(url('/learn/schemas')) ?>">شناخت طرح‌واره‌ها</a><span> / شمارهٔ ۸ از ۱۸</span></nav>
  <header class="learning-header"><p class="learning-eyebrow">طرح‌وارهٔ ۸ از ۱۸</p><h1>گرفتاری / خود تحول‌نیافته</h1><p lang="en">Enmeshment / Undeveloped Self</p><?= $learningViewBadge ?? '' ?></header>
  <figure class="schema-cover"><img src="<?= e(url($lesson['image'])) ?>" alt="<?= e($lesson['image_alt']) ?>" width="1152" height="864" decoding="async"></figure>
  <aside class="learning-empty"><strong>برای شناخت، نه خودتشخیصی</strong><p>شباهت به چند نشانه، وجود طرح‌واره یا اختلال روانی را ثابت نمی‌کند. صمیمیت و مراقبت خانوادگی به‌خودی‌خود این الگو نیستند.</p></aside>
  <section>
    <h2>گرفتاری / خود تحول‌نیافته چیست؟</h2>
    <p>در مدل طرح‌واره‌درمانی، این الگو یعنی درآمیختگی هیجانی بیش از حد با یک شخص مهم، به قیمت شکل‌نگرفتن حس جداگانه از خود. فرد ممکن است بدون آن شخص احساس پوچی یا گناه کند، حتی برای یک ترجیح ساده. <a href="https://schematherapysociety.org/Schema-Therapy">مفاهیم طرح‌واره‌درمانی در ISST</a></p>
    <p>نزدیک بودن، همفکری، یا زندگی مشترک با این انتظار یکی نیست. در این طرح‌واره، «من چیزی جدا می‌خواهم» خیلی زود معنای «دارم رابطه را خراب می‌کنم» پیدا می‌کند.</p>
  </section>
  <section>
    <h2>چه نشانه‌هایی ممکن است دیده شود؟</h2>
    <ul>
      <li>نداشتن جواب برای «خودت چه می‌خواهی؟»، مگر اینکه اول نظر دیگری معلوم شود.</li>
      <li>احساس گناه یا اضطراب وقتی یک برنامه، عقیده یا وقت تنها مال خودتان است.</li>
      <li>تصمیم‌های هویتی — رشته، شغل، حتی سلیقه — که بیشتر ادامهٔ خواست دیگری‌اند.</li>
      <li>یا بریدن ناگهانی، وقتی نزدیکی تحمل‌ناپذیر شده است.</li>
    </ul>
    <p>این نمونه‌ها معیار تشخیص نیستند. وابستگی عملی به‌خاطر سن، بیماری یا فرهنگ خانواده را نباید فقط با این نام توضیح داد.</p>
  </section>
  <section>
    <h2>چطور ممکن است ادامه پیدا کند؟</h2>
    <p>اگر جدا شدن در خانواده با طرد یا بیماری یکی از مراقبان گره خورده باشد، ممکن است مرز شخصی خطرناک به نظر برسد. این علت قطعی هر فرد نیست. <a href="https://schematherapyassociates.com/clients-guide-to-schema-therapy">راهنمای مراجع طرح‌واره‌درمانی</a></p>
    <p>سبک‌های مقابله می‌توانند تسلیم (یکی شدن کامل)، اجتناب (نپرسیدن از خواستهٔ خود)، یا جبران افراطی (قطع ناگهانی رابطه) باشند. <a href="https://www.apa.org/pubs/books/supplemental/deliberate-practice-schema-therapy/appendix_c.pdf">مرور مفاهیم در APA</a></p>
  </section>
  <section class="learning-empty">
    <h2>تمرین پیشنهادی مانا</h2>
    <ol>
      <li>یک ترجیح کوچک امروز را بنویسید که مال خودتان است، حتی اگر معمولی باشد: غذا، وقت تنها، یا یک نهٔ کوتاه.</li>
      <li>جمله را این‌طور تمرین کنید: «این را می‌خواهم، و این به معنای قطع رابطه‌مان نیست.»</li>
      <li>اگر گفتنش امن است، همان یک ترجیح را بدون شرح طولانی بگویید. اگر گفتنش مجازات می‌شود، تمرین را روی کاغذ نگه دارید.</li>
    </ol>
    <p>اگر تمرین گناه یا ترس از طرد را شدید کرد، متوقفش کنید. جایی که مخالفت با تهدید جواب می‌گیرد، اولویت با امنیت است.</p>
  </section>
  <section>
    <h2>چه زمانی کمک بگیریم؟</h2>
    <p>اگر هویت شخصی مرتب در رابطه گم می‌شود، یا جدایی کوتاه آشفتگی شدید می‌آورد، ارزیابی می‌تواند صمیمیت را از این الگو جدا کند. نتیجه برای همه یکسان نیست. <a href="https://schematherapysociety.org/Techniques">روش‌های طرح‌واره‌درمانی</a></p>
    <p>این صفحه جای ارزیابی فردی را نمی‌گیرد. <a class="learning-link" href="<?= e(url('/doctors')) ?>">آشنایی با درمانگران مانا ←</a></p>
  </section>
  <?= mana_learning_lesson_nav('schemas', 1, 8) ?>
</article>
<?php
$content = ob_get_clean();
require __DIR__ . '/../includes/layout.php';
