<?php
declare(strict_types=1);

$pageTitle = 'زوج‌درمانی در سعادت‌آباد | مانا کلینیک';
$pageDescription = 'زوج‌درمانی در مانا کلینیک سعادت‌آباد: شناخت الگوهای رابطه، بهبود ارتباط و حل تعارض با همراهی متخصص. رزرو نوبت حضوری و آنلاین.';
$pageCanonical = url('/services/couples');
$pageKeywords = 'زوج درمانی, مشاوره زوج, روابط عاطفی, مانا کلینیک سعادت آباد';

$doctorsHref = service_doctors_search_href('زوج درمانی');
$heroImage = url('/assets/img/services/couples-hero-v3.webp');
$domainDoctors = service_doctors_by_domain($pdo, 'couples');

$pageJsonLd = service_detail_json_ld(
    'زوج‌درمانی',
    '/services/couples',
    $pageDescription,
    'زوج‌درمانی و روابط عاطفی',
    '/assets/img/services/couples-hero-v3.webp',
    service_faqs('couples')
);
$pageJsonLd = service_questions_extend_json_ld($pageJsonLd, $pdo, 'couples');

ob_start();
?>
<div class="container-page services-page service-detail-page">
  <nav class="services-breadcrumb" aria-label="مسیر صفحه">
    <a href="<?= e(url('/')) ?>">خانه</a>
    <span class="services-breadcrumb-sep" aria-hidden="true">/</span>
    <a href="<?= e(url('/services')) ?>">خدمات</a>
    <span class="services-breadcrumb-sep" aria-hidden="true">/</span>
    <span>زوج‌درمانی</span>
  </nav>

  <header class="services-hero">
    <figure class="service-detail-hero-media">
      <img
        src="<?= e($heroImage) ?>"
        alt="گفت‌وگوی زوج با درمانگر"
        width="1600"
        height="900"
        loading="eager"
        fetchpriority="high"
        decoding="async"
      >
    </figure>
    <p class="services-kicker"><span>خدمات ما</span></p>
    <h1>زوج‌درمانی</h1>
  </header>

  <div class="service-detail-layout">
    <?php $relatedArticlesHtml = service_related_articles_html($pdo, 'couples'); ?>
    <?= service_jump_nav([
      ['href' => '#about', 'label' => 'معرفی'],
      ['href' => '#programs', 'label' => 'برنامه‌ها'],
      ['href' => '#therapists', 'label' => 'درمانگران'],
      ['href' => '#guide', 'label' => 'راهنمای انتخاب'],
      ['href' => '#faq', 'label' => 'سوالات متداول'],
      ['href' => '#booking', 'label' => 'نوبت'],
      ...($relatedArticlesHtml !== '' ? [['href' => '#service-articles-heading', 'label' => 'مقالات مرتبط']] : []),
    ]) ?>
  <article class="service-detail-body">
    <section id="about">
      <h2>زوج‌درمانی چیست؟</h2>
      <p>هر رابطه‌ای ممکن است دوره‌هایی از نزدیکی، فاصله، اختلاف و سوءتفاهم را تجربه کند. گاهی تلاش برای حل مشکلات به گفت‌وگوهای تکراری، دلخوری‌های بیشتر یا دور شدن دو نفر از یکدیگر منجر می‌شود.</p>
      <p>زوج‌درمانی فضایی تخصصی برای کمک به زوج‌هاست تا آنچه در رابطه میانشان می‌گذرد را بهتر ببینند، الگوهای تکرارشونده رابطه را بشناسند و راه‌های سالم‌تر و مؤثرتری برای ارتباط و حل تعارض پیدا کنند.</p>
    </section>

    <section>
      <h2>چه مسائلی می‌تواند موضوع زوج‌درمانی باشد؟</h2>
      <p>تعارض‌های مکرر، مشکلات ارتباطی، فاصله عاطفی، بی‌اعتمادی، خیانت، اختلاف درباره مسائل مالی یا خانواده‌ها، تفاوت در سبک زندگی، مسائل جنسی، فرزندپروری و تصمیم‌های مهم زندگی مشترک.</p>
    </section>

    <section>
      <h2>در جلسات زوج‌درمانی چه اتفاقی می‌افتد؟</h2>
      <p>درمانگر تلاش می‌کند تنها به این سؤال که «چه کسی مقصر است؟» نپردازد؛ بلکه به زوج کمک می‌کند چرخه‌ای را که میان آنها شکل گرفته بشناسند و بفهمند پشت بسیاری از اختلاف‌ها چه نیازها، احساسات و الگوهایی قرار دارد. هدف، ایجاد فضایی برای گفت‌وگوی مؤثرتر و ساختن رابطه‌ای آگاهانه‌تر است.</p>
    </section>

    <?= service_upcoming_banners_html($pdo, 'couples') ?>

    <section class="service-detail-therapists" id="therapists" aria-labelledby="couples-therapists-heading">
      <h2 id="couples-therapists-heading">متخصصان زوج‌درمانی</h2>
      <p><a href="<?= e($doctorsHref) ?>">معرفی متخصصان کلینیک در حوزه زوج‌درمانی و روابط عاطفی.</a></p>
      <?php if ($domainDoctors): ?>
        <div class="doctors-directory service-detail-doctors">
          <?php foreach ($domainDoctors as $doc): ?>
            <?= doctor_card_html($doc) ?>
          <?php endforeach; ?>
        </div>
        <p class="service-detail-related">
          <a href="<?= e($doctorsHref) ?>">مشاهده همه متخصصان مرتبط</a>
        </p>
      <?php else: ?>
        <p class="muted">
          در حال حاضر درمانگر فعالی با این حوزه ثبت نشده است.
          <a href="<?= e(url('/doctors')) ?>">فهرست همه متخصصان</a>
        </p>
      <?php endif; ?>
    </section>

    <section id="guide">
      <h2>زوج‌درمانی یا مشاوره پیش از ازدواج؟</h2>
      <p>اگر هنوز درباره ازدواج تصمیم می‌گیرید و می‌خواهید انتظاراتتان را از زندگی مشترک روشن کنید، صفحه <a href="<?= e(url('/services/premarital')) ?>">مشاوره پیش از ازدواج</a> را بخوانید. اگر مسئله اصلی نحوه گفت‌وگو و حل اختلاف در رابطه فعلی است، می‌توانید آن را در زوج‌درمانی مطرح کنید. برای شروع بدون حضور شریک عاطفی هم امکان <a href="<?= e(url('/services/individual')) ?>">مشاوره فردی</a> وجود دارد.</p>
    </section>

    <?= service_questions_section_html($pdo, 'couples') ?>

    <?= service_local_booking_html('زوج‌درمانی', $doctorsHref) ?>

    <?= $relatedArticlesHtml ?>
  </article>
  </div>
</div>
<?php
$content = ob_get_clean();
require __DIR__ . '/../includes/layout.php';
