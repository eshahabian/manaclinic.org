<?php
declare(strict_types=1);
$pageTitle = 'اعتماد با اصرار برنمی‌گردد';
$pageDescription = 'درس فصل اول، اپیزود دوم Couples Therapy؛ اعتماد، نیاز و مرزهای رابطه.';
$pageCanonical = url('/learn/couples-therapy/season-1/episode-2');
$pageHead = '<link rel="stylesheet" href="'.e(url('/assets/css/learning.css')).'?v=20261123views">';
ob_start(); ?>
<article class="container-page section mana-learning schema-lesson">
<nav class="learning-breadcrumb"><a href="<?= e(url('/learn/couples-therapy')) ?>">آرشیو Couples Therapy</a><span> / فصل اول / قسمت دوم</span></nav>
<header class="learning-header"><p class="learning-eyebrow">فصل اول · اپیزود دوم</p><h1>اعتماد با اصرار برنمی‌گردد</h1><?= $learningViewBadge ?? '' ?></header>
<figure class="schema-cover"><img src="<?= e(url('/assets/img/couples-trust-episode2-v1.webp')) ?>" alt="ساختن تدریجی اعتماد در رابطه" width="1536" height="1024" decoding="async"></figure>
<aside class="learning-empty">مبنای این درس خلاصهٔ رسمی قسمت است؛ ویدئو یا زیرنویس کامل بررسی نشده است. برداشت‌ها و تمرین‌های زیر آموزشی‌اند، نه نقل‌قول یا تحلیل جزئی صحنه‌ها.</aside>
<section><h2>در خلاصهٔ این قسمت چه می‌خوانیم؟</h2><p>در خلاصهٔ رسمی، اولین از آلن احساس خیانت و بی‌اعتمادی دارد؛ ماو نیاز روزانه به رابطهٔ جنسی را مطرح می‌کند و الین میان تجربهٔ آسیب در کودکی و ازدواجش ارتباطی پیدا می‌کند. از این خلاصه نمی‌توان دربارهٔ تشخیص افراد یا جزئیات رفتارشان نتیجه گرفت.</p><a href="https://www.paramountplus.com/shows/video/KQB_U3vZj5AXONOtc_oC4Z7oH0H4awfX/">منبع: Paramount+، فصل اول، قسمت دوم</a></section>
<section><h2>پرسش آموزشی: چه چیزی اعتماد را ممکن می‌کند؟</h2><p>به‌جای درخواست کلیِ «بهم اعتماد کن»، می‌توان دربارهٔ رفتارهای مشخص و قابل‌مشاهده گفت‌وگو کرد: چه اتفاقی آسیب زده، چه مسئولیتی پذیرفته می‌شود و چه توافقی برای ادامه لازم است؟ این پرسش‌ها پیشنهاد آموزشی ماناست و به درمانگر سریال نسبت داده نمی‌شود.</p><p>اعتمادکردن اجباری نیست. بخشیدن، ادامه‌دادن رابطه و دوباره اعتمادکردن هم لزوماً یک تصمیم نیستند.</p></section>
<section><h2>خواستن، حق تحمیل ایجاد نمی‌کند</h2><p>بیان نیاز جنسی می‌تواند آغاز گفت‌وگو باشد؛ رضایت آزادانهٔ هر دو نفر در هر بار رابطه لازم است. اختلاف در میل، مجوز فشار، تهدید یا نادیده‌گرفتن مرز دیگری نیست. این اصل عمومی، قضاوت دربارهٔ رفتار افراد این قسمت نیست.</p></section>
<section class="learning-empty"><h2>تمرین پیشنهادی مانا</h2><ol><li>یک رفتار مشخص بنویسید که به احساس امنیت کمک می‌کند.</li><li>خواسته‌تان را به درخواست قابل‌گفت‌وگو تبدیل کنید؛ مثلاً دربارهٔ خبر دادن هنگام تغییر برنامه توافق کنید.</li><li>از طرف مقابل بپرسید چه چیزی برای او شدنی و محترمانه است.</li><li>بعداً بررسی کنید توافق در عمل چگونه پیش رفته است.</li></ol><p>اگر گفت‌وگو با ترس، تهدید یا خشونت همراه است، اولویت با امنیت و حمایت حرفه‌ای است.</p></section>
<nav class="learning-lesson-nav"><a href="<?= e(url('/learn/couples-therapy/season-1/episode-1')) ?>">قسمت اول</a><a href="<?= e(url('/learn/couples-therapy')) ?>">فهرست قسمت‌ها</a><a href="<?= e(url('/learn/couples-therapy/season-1/episode-3')) ?>">قسمت سوم</a></nav>
</article><?php $content=ob_get_clean();require __DIR__.'/../includes/layout.php';
