<?php
declare(strict_types=1);

$pageTitle = 'آزمون و ارزیابی روان‌شناختی در سعادت‌آباد | مانا کلینیک';
$pageDescription = 'آزمون‌ها و ارزیابی‌های روان‌شناختی در مانا کلینیک: شخصیت، توانایی‌های شناختی، توجه، استعداد و وضعیت هیجانی در کنار تفسیر تخصصی. مشاهده آزمون‌های قابل ارائه.';
$pageCanonical = url('/services/assessments');
$pageKeywords = 'آزمون روانشناسی, ارزیابی روانشناختی, پرسشنامه شخصیت, مانا کلینیک';

$testsHref = url('/tests');
$doctorsHref = url('/doctors');
$pageJsonLd = service_detail_json_ld(
    'آزمون‌ها و ارزیابی‌های روان‌شناختی',
    '/services/assessments',
    $pageDescription,
    'آزمون‌ها و ارزیابی‌های روان‌شناختی',
    null,
    service_faqs('assessments')
);
$pageJsonLd = service_questions_extend_json_ld($pageJsonLd, $pdo, 'assessments');

ob_start();
?>
<div class="container-page services-page service-detail-page">
  <nav class="services-breadcrumb" aria-label="مسیر صفحه">
    <a href="<?= e(url('/')) ?>">خانه</a>
    <span class="services-breadcrumb-sep" aria-hidden="true">/</span>
    <a href="<?= e(url('/services')) ?>">خدمات</a>
    <span class="services-breadcrumb-sep" aria-hidden="true">/</span>
    <span>آزمون‌ها و ارزیابی‌ها</span>
  </nav>

  <header class="services-hero">
    <p class="services-kicker"><span>خدمات ما</span></p>
    <h1>آزمون‌ها و ارزیابی‌های روان‌شناختی</h1>
  </header>

  <div class="service-detail-layout">
    <?php $relatedArticlesHtml = service_related_articles_html($pdo, 'assessments'); ?>
    <?= service_jump_nav([
      ['href' => '#about', 'label' => 'معرفی'],
      ['href' => '#programs', 'label' => 'برنامه‌ها'],
      ['href' => '#tests', 'label' => 'آزمون‌ها'],
      ['href' => '#guide', 'label' => 'راهنمای انتخاب'],
      ['href' => '#faq', 'label' => 'سوالات متداول'],
      ...($relatedArticlesHtml !== '' ? [['href' => '#service-articles-heading', 'label' => 'مقالات مرتبط']] : []),
    ]) ?>
  <article class="service-detail-body">
    <section id="about">
      <h2>آزمون روان‌شناختی چه کمکی می‌کند؟</h2>
      <p>گاهی برای شناخت دقیق‌تر یک مسئله، تنها صحبت کردن کافی نیست. آزمون‌های روان‌شناختی استاندارد می‌توانند در کنار مصاحبه تخصصی، اطلاعات بیشتری درباره ویژگی‌ها، توانایی‌ها یا برخی جنبه‌های روان‌شناختی فرد در اختیار متخصص قرار دهند.</p>
    </section>

    <section>
      <h2>چه چیزهایی می‌توان ارزیابی کرد؟</h2>
      <p>بسته به نوع ارزیابی، موضوعاتی مانند ویژگی‌های شخصیتی، توانایی‌های شناختی، توجه، استعدادها، وضعیت هیجانی و برخی مشکلات روان‌شناختی می‌توانند مورد بررسی قرار بگیرند.</p>
    </section>

    <section>
      <h2>نتیجه آزمون چگونه تفسیر می‌شود؟</h2>
      <p>آزمون روان‌شناختی به‌تنهایی قرار نیست درباره یک فرد حکم قطعی صادر کند. نتایج باید در کنار مصاحبه، شرایط زندگی و سایر اطلاعات مرتبط بررسی و توسط متخصص تفسیر شوند تا تصویر دقیق‌تر و قابل‌اعتمادتری به دست آید.</p>
    </section>

    <?= service_upcoming_banners_html($pdo, 'assessments') ?>

    <section id="tests">
      <h2>آزمون‌های قابل ارائه</h2>
      <p><a href="<?= e($testsHref) ?>">معرفی آزمون‌های موجود، کاربرد هر آزمون و متخصصان ارائه‌دهنده خدمات ارزیابی.</a></p>
    </section>

    <div class="service-detail-cta">
      <a class="btn btn-primary" href="<?= e($testsHref) ?>">مشاهده آزمون‌ها</a>
    </div>

    <section id="guide">
      <h2>آزمون روان‌شناختی یا جلسه مشاوره؟</h2>
      <p>برای انتخاب آزمون، ابتدا مشخص کنید از نتیجه چه می‌خواهید بدانید. اگر می‌خواهید درباره تجربه‌های شخصی یا یک تصمیم دشوار گفت‌وگو کنید، <a href="<?= e(url('/services/individual')) ?>">مشاوره فردی</a> را بررسی کنید. برای پرسش‌هایی درباره رفتار فرزندتان در خانه یا مدرسه، صفحه <a href="<?= e(url('/services/child')) ?>">مشاوره کودک و نوجوان</a> را ببینید.</p>
    </section>

    <?= service_questions_section_html($pdo, 'assessments') ?>

    <?= $relatedArticlesHtml ?>
  </article>
  </div>
</div>
<?php
$content = ob_get_clean();
require __DIR__ . '/../includes/layout.php';
