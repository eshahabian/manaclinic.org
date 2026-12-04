<?php
declare(strict_types=1);
$pageTitle = 'طرح‌وارهٔ ۳ | محرومیت هیجانی';
$pageDescription = 'آشنایی با طرح‌وارهٔ محرومیت هیجانی و تمرینی برای بیان نیاز به محبت، همدلی یا حمایت.';
$pageCanonical = url('/learn/schemas/3');
$pageHead = '<link rel="stylesheet" href="' . e(url('/assets/css/learning.css')) . '?v=20261123views">';
ob_start();
?>
<article class="container-page section mana-learning schema-lesson">
  <nav class="learning-breadcrumb"><a href="<?= e(url('/learn/schemas')) ?>">شناخت طرح‌واره‌ها</a><span> / شمارهٔ ۳ از ۱۸</span></nav>
  <header class="learning-header"><p class="learning-eyebrow">طرح‌وارهٔ ۳ از ۱۸</p><h1>محرومیت هیجانی</h1><p lang="en">Emotional Deprivation</p><?= $learningViewBadge ?? '' ?></header>
  <figure class="schema-cover"><img src="<?= e(url($lesson['image'])) ?>" alt="<?= e($lesson['image_alt']) ?>" width="1536" height="1024" decoding="async"></figure>
  <section>
    <h2>محرومیت هیجانی چیست؟</h2>
    <p>در مدل طرح‌واره‌درمانی، محرومیت هیجانی یعنی انتظار تکرارشونده‌ای که دیگران به اندازهٔ کافی به نیازهای هیجانی ما پاسخ نخواهند داد. انجمن بین‌المللی طرح‌واره‌درمانی سه شکل آن را توضیح می‌دهد. <a href="https://www.schematherapysociety.org/Schema-Therapy">مفاهیم طرح‌واره‌درمانی در ISST</a></p>
    <ul>
      <li><strong>کمبود محبت و توجه</strong>، مثل انتظار نداشتن گرمی یا همراهی.</li>
      <li><strong>کمبود همدلی</strong>، مثل انتظار نداشتن اینکه کسی با دقت گوش کند و احساس ما را بفهمد.</li>
      <li><strong>کمبود حمایت</strong>، مثل انتظار نداشتن راهنمایی یا پشتیبانی در موقعیت دشوار.</li>
    </ul>
  </section>
  <section>
    <h2>این انتظار در زندگی روزمره چطور دیده می‌شود؟</h2>
    <p>ممکن است بعد از روزی سخت دلتان بخواهد کسی به شما گوش کند، اما چون انتظار دارید وقت یا حوصله نداشته باشد، چیزی نگویید. برای فهمیدن موقعیت، هم به سابقهٔ پاسخ‌های آن فرد توجه کنید و هم به نیازهایی که هنوز فرصتی برای بیانشان نداشته‌اید.</p>
  </section>
  <section class="learning-empty">
    <h2>تمرین پیشنهادی مانا</h2>
    <ol>
      <li>موقعیتی را به یاد بیاورید که در آن احساس کردید تنها مانده‌اید و بنویسید چه حمایتی می‌خواستید.</li>
      <li>در صورت احساس امنیت، نیازتان را با یک درخواست روشن بیان کنید. مثلاً «می‌تونی چند دقیقه فقط به حرفم گوش بدی؟ فعلاً راه‌حل نمی‌خوام.»</li>
      <li>پاسخی را که واقعاً دریافت کردید کنار پیش‌بینی‌تان بنویسید.</li>
    </ol>
    <p>شناختن خود در این مثال‌ها برای تشخیص کافی نیست. اگر احساس محرومیت در رابطه‌های مختلف تکرار می‌شود و برایتان آزاردهنده است، می‌توانید آن را با روان‌شناس در میان بگذارید.</p>
  </section>
  <nav class="learning-lesson-nav"><a href="<?= e(url('/learn/schemas/2')) ?>">طرح‌وارهٔ ۲</a><a href="<?= e(url('/learn/schemas')) ?>">فهرست ۱۸ طرح‌واره</a><a href="<?= e(url('/learn/schemas/4')) ?>">طرح‌وارهٔ ۴</a></nav>
</article>
<?php
$content = ob_get_clean();
require __DIR__ . '/../includes/layout.php';
