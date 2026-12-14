<?php
declare(strict_types=1);

$pageTitle = 'خانواده‌درمانی در سعادت‌آباد | مانا کلینیک';
$pageDescription = 'خانواده‌درمانی در مانا کلینیک سعادت‌آباد: بهبود الگوهای ارتباطی، کاهش تعارض و فضای امن‌تر میان اعضای خانواده با همراهی متخصص.';
$pageCanonical = url('/services/family');
$pageKeywords = 'خانواده درمانی, مشاوره خانواده, تعارض خانوادگی, مانا کلینیک سعادت آباد';

$doctorsHref = service_doctors_search_href('خانواده درمانی');
$domainDoctors = service_doctors_by_domain($pdo, 'family');
$pageJsonLd = service_detail_json_ld(
    'خانواده‌درمانی',
    '/services/family',
    $pageDescription,
    'خانواده‌درمانی',
    null,
    service_faqs('family')
);
$pageJsonLd = service_questions_extend_json_ld($pageJsonLd, $pdo, 'family');

$heroImage = url('/assets/img/services/family-hero-v3.webp');

ob_start();
?>
<div class="container-page services-page service-detail-page">
  <nav class="services-breadcrumb" aria-label="مسیر صفحه">
    <a href="<?= e(url('/')) ?>">خانه</a>
    <span class="services-breadcrumb-sep" aria-hidden="true">/</span>
    <a href="<?= e(url('/services')) ?>">خدمات</a>
    <span class="services-breadcrumb-sep" aria-hidden="true">/</span>
    <span>خانواده‌درمانی</span>
  </nav>

  <header class="services-hero">
    <figure class="service-detail-hero-media">
      <img src="<?= e($heroImage) ?>" alt="گفت‌وگوی خانواده با درمانگر" width="1600" height="900" loading="eager" fetchpriority="high" decoding="async">
    </figure>
    <p class="services-kicker"><span>خدمات ما</span></p>
    <h1>خانواده‌درمانی</h1>
  </header>

  <div class="service-detail-layout">
    <?php $relatedArticlesHtml = service_related_articles_html($pdo, 'family'); ?>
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
      <h2>خانواده‌درمانی چیست؟</h2>
      <p>گاهی مسئله‌ای که یک نفر از اعضای خانواده تجربه می‌کند، فقط به خودش مربوط نیست و در ارتباط او با سایر اعضای خانواده معنا پیدا می‌کند.</p>
      <p>خانواده‌درمانی به جای اینکه فقط روی یک فرد تمرکز کند، به روابط، الگوهای ارتباطی و نقش اعضای خانواده در شکل‌گیری و تداوم مشکلات نیز توجه می‌کند.</p>
    </section>

    <section>
      <h2>خانواده‌درمانی برای چه مسائلی می‌تواند کمک‌کننده باشد؟</h2>
      <p>تعارض میان والدین و فرزندان، مشکلات دوران نوجوانی، اختلاف‌های خانوادگی، تغییراتی مانند طلاق یا ازدواج مجدد، مشکلات ارتباطی، تعارض‌های طولانی‌مدت و موقعیت‌هایی که بر روابط میان اعضای خانواده تأثیر گذاشته‌اند.</p>
    </section>

    <section>
      <h2>در جلسات خانواده‌درمانی چه اتفاقی می‌افتد؟</h2>
      <p>اعضای خانواده فرصتی پیدا می‌کنند تا شیوه ارتباط خود با یکدیگر را از زاویه‌ای تازه ببینند؛ درباره نیازها و احساساتشان صحبت کنند و با کمک درمانگر، الگوهایی را که باعث تکرار تعارض‌ها می‌شوند بهتر بشناسند. هدف، پیدا کردن راه‌هایی برای ارتباط سالم‌تر و رابطه‌ای امن‌تر میان اعضای خانواده است.</p>
    </section>

    <?= service_upcoming_banners_html($pdo, 'family') ?>

    <section class="service-detail-therapists" id="therapists" aria-labelledby="family-therapists-heading">
      <h2 id="family-therapists-heading">متخصصان خانواده‌درمانی</h2>
      <p><a href="<?= e($doctorsHref) ?>">آشنایی با متخصصان کلینیک در حوزه خانواده‌درمانی.</a></p>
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
      <h2>جلسه خانواده یا مشاوره کودک و نوجوان؟</h2>
      <p>برای انتخاب جلسه، به این فکر کنید که می‌خواهید چه چیزی تغییر کند. اگر دغدغه اصلی تجربه فرزندتان در مدرسه یا ارتباط او با همسالان است، <a href="<?= e(url('/services/child')) ?>">مشاوره کودک و نوجوان</a> را بررسی کنید. اگر اختلاف بیشتر میان دو همسر است، درباره <a href="<?= e(url('/services/couples')) ?>">زوج‌درمانی</a> بخوانید.</p>
    </section>

    <?= service_questions_section_html($pdo, 'family') ?>

    <?= service_local_booking_html('خانواده‌درمانی', $doctorsHref) ?>

    <?= $relatedArticlesHtml ?>
  </article>
  </div>
</div>
<?php
$content = ob_get_clean();
require __DIR__ . '/../includes/layout.php';
