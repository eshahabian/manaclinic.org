<?php
declare(strict_types=1);

$pageTitle = 'کارگاه‌ها و دوره‌های آموزشی | مانا کلینیک';
$pageDescription = 'کارگاه‌ها و دوره‌های آموزشی مانا کلینیک سعادت‌آباد: یادگیری مهارت‌های روان‌شناختی، ارتباطی و رشد فردی. برنامه‌های پیش رو و ثبت‌نام آنلاین.';
$pageCanonical = url('/services/workshops');
$pageKeywords = 'کارگاه روانشناسی, دوره آموزشی, مهارت ارتباطی, مانا کلینیک سعادت آباد';

$upcomingWorkshops = service_upcoming_workshops($pdo);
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
    <h1>کارگاه‌ها و دوره‌های آموزشی</h1>
    <p class="services-lead">فرصتی برای یادگیری، تجربه و رشد در کنار دیگران</p>
  </header>

  <div class="service-detail-layout">
    <?= service_jump_nav([
      ['href' => '#about', 'label' => 'معرفی'],
      ['href' => '#programs', 'label' => 'برنامه‌ها'],
      ['href' => '#faq', 'label' => 'سوالات متداول'],
      ['href' => '#questions', 'label' => 'پرسش شما'],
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

    <section class="service-detail-upcoming-workshops" id="programs" aria-labelledby="upcoming-workshops-heading">
      <h2 id="upcoming-workshops-heading">برنامه‌های پیش رو</h2>
      <?php if ($upcomingWorkshops): ?>
        <ul class="service-workshop-list">
          <?php foreach ($upcomingWorkshops as $workshop): ?>
            <?php
              $phase = workshop_promo_phase($workshop);
              $phaseLabel = workshop_promo_phase_label($phase);
              $when = service_workshop_when_label($workshop);
              $applyHref = workshop_apply_url((string) ($workshop['id'] ?? ''));
              $openForSignup = workshop_can_enroll($workshop)
                  && $phase !== 'done'
                  && (string) ($workshop['status'] ?? '') === 'PUBLISHED';
            ?>
            <li class="service-workshop-item">
              <div class="service-workshop-item-main">
                <a class="service-workshop-title" href="<?= e($applyHref) ?>"><?= e((string) ($workshop['title'] ?? '')) ?></a>
                <div class="service-workshop-meta">
                  <span class="badge"><?= e(workshop_type_label((string) ($workshop['type'] ?? ''))) ?></span>
                  <span class="badge"><?= e($phaseLabel) ?></span>
                  <?php if (!empty($workshop['doctor_name'])): ?>
                    <span class="muted"><?= e((string) $workshop['doctor_name']) ?></span>
                  <?php endif; ?>
                </div>
                <p class="service-workshop-when muted"><?= e($when) ?></p>
              </div>
              <?php if ($openForSignup): ?>
                <a class="btn btn-outline btn-sm" href="<?= e($applyHref) ?>">جزئیات و ثبت‌نام</a>
              <?php else: ?>
                <span class="badge">به پایان رسیده</span>
              <?php endif; ?>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php else: ?>
        <p class="muted">در حال حاضر کارگاه یا دوره فعالی برای نمایش نیست؛ به‌زودی برنامه‌های جدید اینجا اعلام می‌شود.</p>
      <?php endif; ?>
      <p class="service-detail-related">
        <a href="<?= e(url('/#home-workshop-banners')) ?>">مشاهده کارگاه‌ها در صفحه اصلی</a>
      </p>
    </section>

    <?= service_faq_html('workshops') ?>

    <?= service_questions_section_html($pdo, 'workshops') ?>

    <?= service_related_articles_html($pdo, 'workshops') ?>
  </article>
  </div>
</div>
<?php
$content = ob_get_clean();
require __DIR__ . '/../includes/layout.php';
