<?php
declare(strict_types=1);

$pageTitle = 'مشاوره کودک و نوجوان در سعادت‌آباد | مانا کلینیک';
$pageDescription = 'مشاوره و روان‌درمانی کودک و نوجوان در مانا کلینیک سعادت‌آباد: اضطراب، رفتار، تحصیل و رشد هیجانی با همراهی متخصص. رزرو نوبت.';
$pageCanonical = url('/services/child');
$pageKeywords = 'مشاوره کودک, روانشناس نوجوان, پرخاشگری کودک, بیش فعالی, مانا کلینیک سعادت آباد';

$doctorsHref = service_doctors_search_href('کودک و نوجوان');
$domainDoctors = service_doctors_by_domain($pdo, 'child');
$pageJsonLd = service_detail_json_ld(
    'کودک و نوجوان',
    '/services/child',
    $pageDescription,
    'مشاوره و روان‌درمانی کودک و نوجوان',
    null,
    service_faqs('child')
);
$pageJsonLd = service_questions_extend_json_ld($pageJsonLd, $pdo, 'child');

$heroImage = url('/assets/img/services/child-hero-v3.webp');

ob_start();
?>
<div class="container-page services-page service-detail-page">
  <nav class="services-breadcrumb" aria-label="مسیر صفحه">
    <a href="<?= e(url('/')) ?>">خانه</a>
    <span class="services-breadcrumb-sep" aria-hidden="true">/</span>
    <a href="<?= e(url('/services')) ?>">خدمات</a>
    <span class="services-breadcrumb-sep" aria-hidden="true">/</span>
    <span>کودک و نوجوان</span>
  </nav>

  <header class="services-hero">
    <figure class="service-detail-hero-media">
      <img src="<?= e($heroImage) ?>" alt="گفت‌وگو و بازی کودک با درمانگر خانم" width="1600" height="900" loading="eager" fetchpriority="high" decoding="async">
    </figure>
    <p class="services-kicker"><span>خدمات ما</span></p>
    <h1>مشاوره کودک و نوجوان</h1>
  </header>

  <div class="service-detail-layout">
    <?php $relatedArticlesHtml = service_related_articles_html($pdo, 'child'); ?>
    <?= service_jump_nav([
      ['href' => '#about', 'label' => 'معرفی'],
      ['href' => '#programs', 'label' => 'برنامه‌ها'],
      ['href' => '#therapists', 'label' => 'درمانگران'],
      ['href' => '#guide', 'label' => 'پیش از جلسه'],
      ['href' => '#faq', 'label' => 'سوالات متداول'],
      ['href' => '#booking', 'label' => 'نوبت'],
      ...($relatedArticlesHtml !== '' ? [['href' => '#service-articles-heading', 'label' => 'مقالات مرتبط']] : []),
    ]) ?>
  <article class="service-detail-body">
    <section id="about">
      <h2>مشاوره کودک و نوجوان چیست؟</h2>
      <p>کودکان و نوجوانان همیشه نمی‌توانند آنچه در درونشان می‌گذرد را با کلمات بیان کنند. گاهی یک تغییر در رفتار، افت تحصیلی، پرخاشگری، گوشه‌گیری یا حتی تغییر در خواب و روابطشان می‌تواند نشانه‌ای از مسئله‌ای باشد که نیاز به توجه دارد.</p>
      <p>مشاوره و روان‌درمانی کودک و نوجوان به آنها کمک می‌کند متناسب با سن و شرایطشان، احساسات و تجربه‌های خود را بهتر بشناسند و مهارت‌های لازم برای مواجهه با چالش‌هایشان را یاد بگیرند.</p>
    </section>

    <section>
      <h2>چه موضوعاتی ممکن است نیاز به کمک تخصصی داشته باشد؟</h2>
      <p>اضطراب و ترس، پرخاشگری، مشکلات رفتاری، افت تحصیلی، مشکلات ارتباط با همسالان، کاهش اعتمادبه‌نفس، مشکلات خواب، جدایی والدین، تغییرات خانوادگی، مشکلات دوران نوجوانی و سایر مسائل هیجانی و رفتاری.</p>
    </section>

    <section>
      <h2>جلسات کودک و نوجوان چگونه پیش می‌رود؟</h2>
      <p>شیوه کار به سن، شرایط و مسئله کودک یا نوجوان بستگی دارد. ممکن است بخشی از جلسات با والدین و بخشی با خود کودک یا نوجوان برگزار شود. متخصص ابتدا تلاش می‌کند تصویری کامل‌تر از شرایط فردی، خانوادگی، تحصیلی و ارتباطی کودک به دست آورد و سپس مناسب‌ترین مسیر را پیشنهاد می‌دهد.</p>
    </section>

    <?= service_upcoming_banners_html($pdo, 'child') ?>

    <section class="service-detail-therapists" id="therapists" aria-labelledby="child-therapists-heading">
      <h2 id="child-therapists-heading">متخصصان کودک و نوجوان</h2>
      <p><a href="<?= e($doctorsHref) ?>">آشنایی با متخصصان حوزه کودک و نوجوان کلینیک.</a></p>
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
      <h2>برای گفت‌وگو با روان‌شناس کودک چه آماده کنیم؟</h2>
      <p>یک نمونه از موقعیتی را که نگرانتان کرده یادداشت کنید. چه اتفاقی افتاد، کودک چه گفت و بزرگ‌ترها چگونه پاسخ دادند؟ اگر پرسش شما درباره سنجش توجه یا توانایی‌های شناختی است، راهنمای <a href="<?= e(url('/services/assessments')) ?>">ارزیابی روان‌شناختی</a> را ببینید. برای بررسی تعامل چند عضو خانواده هم می‌توانید با <a href="<?= e(url('/services/family')) ?>">خانواده‌درمانی</a> آشنا شوید.</p>
    </section>

    <?= service_questions_section_html($pdo, 'child') ?>

    <?= service_local_booking_html('مشاوره کودک و نوجوان', $doctorsHref) ?>

    <?= $relatedArticlesHtml ?>
  </article>
  </div>
</div>
<?php
$content = ob_get_clean();
require __DIR__ . '/../includes/layout.php';
