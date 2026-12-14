<?php
declare(strict_types=1);

$pageTitle = 'کارگاه‌ها و دوره‌های روانشناسی در سعادت‌آباد | مانا کلینیک';
$pageDescription = 'کارگاه‌ها و دوره‌های آموزشی مانا کلینیک سعادت‌آباد: یادگیری مهارت‌های روان‌شناختی، ارتباطی و رشد فردی. برنامه‌های پیش رو و ثبت‌نام آنلاین.';
$pageCanonical = url('/services/workshops');
$pageKeywords = 'کارگاه روانشناسی, دوره آموزشی, مهارت ارتباطی, مانا کلینیک سعادت آباد';

$pageJsonLd = service_detail_json_ld(
    'کارگاه‌ها و دوره‌های آموزشی',
    '/services/workshops',
    $pageDescription,
    'کارگاه‌ها و دوره‌های آموزشی روان‌شناختی',
    null,
    service_faqs('workshops')
);
$pageJsonLd = service_questions_extend_json_ld($pageJsonLd, $pdo, 'workshops');

$heroImage = url('/assets/img/services/workshops-hero-v3.webp');

ob_start();
?>
<div class="container-page services-page service-detail-page">
  <nav class="services-breadcrumb" aria-label="مسیر صفحه">
    <a href="<?= e(url('/')) ?>">خانه</a>
    <span class="services-breadcrumb-sep" aria-hidden="true">/</span>
    <a href="<?= e(url('/services')) ?>">خدمات</a>
    <span class="services-breadcrumb-sep" aria-hidden="true">/</span>
    <span>کارگاه‌ها و دوره‌ها</span>
  </nav>

  <header class="services-hero">
    <figure class="service-detail-hero-media">
      <img src="<?= e($heroImage) ?>" alt="تمرین گروهی در کارگاه روانشناسی" width="1600" height="900" loading="eager" fetchpriority="high" decoding="async">
    </figure>
    <p class="services-kicker"><span>خدمات ما</span></p>
    <h1>کارگاه‌ها و دوره‌های روانشناسی</h1>
    <p class="services-lead">فرصتی برای یادگیری، تجربه و رشد در کنار دیگران</p>
  </header>

  <div class="service-detail-layout">
    <?php $relatedArticlesHtml = service_related_articles_html($pdo, 'workshops'); ?>
    <?= service_jump_nav([
      ['href' => '#about', 'label' => 'معرفی'],
      ['href' => '#programs', 'label' => 'برنامه‌ها'],
      ['href' => '#guide', 'label' => 'راهنمای انتخاب'],
      ['href' => '#faq', 'label' => 'سوالات متداول'],
      ...($relatedArticlesHtml !== '' ? [['href' => '#service-articles-heading', 'label' => 'مقالات مرتبط']] : []),
    ]) ?>
  <article class="service-detail-body">
    <section id="about">
      <p>روان‌شناسی فقط به اتاق درمان محدود نمی‌شود. گاهی یک دوره آموزشی، یک گفت‌وگوی گروهی یا تجربه‌ای مشترک با افرادی که دغدغه‌ای مشابه دارند، می‌تواند دریچه تازه‌ای برای شناخت خود و روابطمان باز کند.</p>
      <p>کارگاه‌ها و دوره‌های کلینیک مانا با موضوعات متنوع روان‌شناختی و مهارت‌های فردی و بین‌فردی برگزار می‌شوند؛ برنامه‌هایی که می‌توانند فرصتی برای یادگیری، تمرین و تجربه در فضایی تخصصی و تعاملی باشند.</p>
    </section>

    <section>
      <h2>چه موضوعاتی در این برنامه‌ها مطرح می‌شود؟</h2>
      <p>موضوع هر برنامه متناسب با هدف و مخاطبان آن متفاوت است؛ از خودشناسی و رشد فردی و مهارت‌های ارتباطی گرفته تا روابط عاطفی، فرزندپروری، تنظیم هیجان، مهارت‌های زندگی و موضوعات تخصصی‌تر روان‌شناسی.</p>
      <p>برخی برنامه‌ها با رویکرد آموزشی طراحی می‌شوند و برخی دیگر امکان گفت‌وگو، تعامل و تمرین گروهی بیشتری دارند.</p>
    </section>

    <section>
      <h2>در این دوره‌ها چه چیزی تجربه می‌کنیم؟</h2>
      <p>قرار نیست فقط شنونده باشیم. بسته به نوع برنامه، ممکن است با مفاهیم جدید آشنا شویم، درباره تجربه‌های خود گفت‌وگو کنیم، تمرین‌های فردی یا گروهی انجام دهیم و از دیدگاه‌ها و تجربه‌های دیگران نیز استفاده کنیم.</p>
      <p>هدف این است که آنچه در این برنامه‌ها یاد می‌گیریم، تا حد امکان از فضای کلاس فراتر برود و در زندگی روزمره، روابط و تصمیم‌های ما قابل استفاده باشد.</p>
    </section>

    <?= service_upcoming_banners_html($pdo, 'workshops') ?>

    <section id="guide">
      <h2>کارگاه گروهی یا جلسه خصوصی؟</h2>
      <p>در کارگاه، موضوع از پیش مشخص است و شرکت‌کنندگان روی یک مهارت مشترک کار می‌کنند. اگر می‌خواهید زمان جلسه به شرایط شخصی شما اختصاص پیدا کند، <a href="<?= e(url('/services/individual')) ?>">مشاوره فردی</a> را بررسی کنید. برای گفت‌وگوی مشترک درباره رابطه خودتان، با روند <a href="<?= e(url('/services/couples')) ?>">زوج‌درمانی</a> آشنا شوید.</p>
    </section>

    <?= service_questions_section_html($pdo, 'workshops') ?>

    <?= $relatedArticlesHtml ?>
  </article>
  </div>
</div>
<?php
$content = ob_get_clean();
require __DIR__ . '/../includes/layout.php';
