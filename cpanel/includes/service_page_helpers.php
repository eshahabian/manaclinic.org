<?php
declare(strict_types=1);

require_once __DIR__ . '/service_faqs.php';
require_once __DIR__ . '/service_questions.php';

/**
 * Active, approved doctors whose domains_json includes the given domain key.
 *
 * @return list<array<string, mixed>>
 */
function service_doctors_by_domain(PDO $pdo, string $domainKey): array
{
    if (function_exists('clinic_filter_doctors')) {
        return clinic_filter_doctors($pdo, ['domain' => $domainKey]);
    }
    ensure_doctor_profile_schema($pdo);

    $allDoctors = $pdo->query("
      SELECT dp.*, u.name
      FROM doctor_profiles dp
      JOIN users u ON u.id = dp.user_id
      WHERE dp.is_active = 1 AND dp.is_approved = 1
      ORDER BY CASE WHEN u.name LIKE '%گرانمایه%' THEN 0 ELSE 1 END, dp.created_at ASC
    ")->fetchAll();

    $filtered = [];
    foreach ($allDoctors as $doc) {
        $domains = doctor_profile_filter_keys(
            doctor_profile_json_list($doc['domains_json'] ?? ''),
            doctor_domain_options()
        );
        if (in_array($domainKey, $domains, true)) {
            $filtered[] = $doc;
        }
    }

    return $filtered;
}

/**
 * Published articles explicitly tagged for a clinic service page.
 *
 * @return list<array<string, mixed>>
 */
function service_articles_for_key(PDO $pdo, string $serviceKey, int $limit = 6): array
{
    if (!function_exists('article_service_tag_options') || !isset(article_service_tag_options()[$serviceKey])) {
        return [];
    }
    try {
        if (function_exists('ensure_articles_schema')) {
            ensure_articles_schema($pdo);
        }
        $rows = $pdo->query("
          SELECT a.*, u.name AS author_name
          FROM articles a
          JOIN users u ON u.id = a.author_id
          WHERE a.published = 1
          ORDER BY a.published_at DESC
        ")->fetchAll() ?: [];
    } catch (Throwable $e) {
        return [];
    }

    $out = [];
    foreach ($rows as $row) {
        if (!in_array($serviceKey, article_service_tags($row), true)) {
            continue;
        }
        $out[] = $row;
        if (count($out) >= $limit) {
            break;
        }
    }

    return $out;
}

function service_related_articles_html(PDO $pdo, string $serviceKey): string
{
    $articles = service_articles_for_key($pdo, $serviceKey);
    if ($articles === [] || !function_exists('clinic_article_card_html')) {
        return '';
    }
    $label = article_service_tag_options()[$serviceKey] ?? 'این خدمت';
    ob_start();
    ?>
    <section class="service-detail-articles" aria-labelledby="service-articles-heading">
      <h2 id="service-articles-heading">مقالات <?= e($label) ?></h2>
      <p class="muted">نوشته‌های مرتبط با این خدمت</p>
      <div class="articles-showcase service-detail-articles-grid">
        <?php foreach ($articles as $article): ?>
          <?= clinic_article_card_html($article) ?>
        <?php endforeach; ?>
      </div>
      <p class="service-detail-related">
        <a href="<?= e(url('/articles')) ?>">همه مقالات</a>
      </p>
    </section>
    <?php

    return (string) ob_get_clean();
}

function service_local_booking_html(string $title, string $doctorsHref): string
{
    ob_start();
    ?>
    <section class="service-local-booking" id="booking">
      <p><a href="<?= e(url('/guides/first-therapy-session')) ?>">پیش از رزرو: راهنمای جلسه اول روان‌درمانی</a></p>
      <h2><?= e($title) ?> در سعادت‌آباد</h2>
      <p>برای دریافت این خدمت در مانا کلینیک، ابتدا <a href="<?= e($doctorsHref) ?>">متخصصان مرتبط</a> را بررسی کنید. حوزه فعالیت و رویکرد هر درمانگر در پروفایل او معرفی شده است؛ تاریخ، ساعت و نوع جلسه را در همان صفحه انتخاب می‌کنید.</p>
      <p>اگر پیش از انتخاب درمانگر به راهنمایی نیاز دارید، <a href="#consult-request">اینجا کلیک کنید</a> تا فرم ثبت درخواست مشاوره باز شود. نام و شماره تماس را بنویسید تا کلینیک با شما تماس بگیرد.</p>
      <p>محل جلسات حضوری: سعادت‌آباد، خیابان ۳۱ شرقی (جندونی)، روبروی ساختمان پزشکان روزبه، پلاک ۴، واحد ۵، طبقه ۵. امکان جلسه آنلاین به برنامه و نوع خدمت هر درمانگر بستگی دارد.</p>
      <details class="faq-item">
        <summary>چطور برای این خدمت نوبت بگیرم؟</summary>
        <div class="faq-answer"><p>پروفایل متخصص مرتبط را باز کنید، روز و ساعت آزاد را انتخاب کنید و مراحل رزرو را ادامه دهید. برای راهنمایی می‌توانید با <a href="tel:02122065774">۰۲۱۲۲۰۶۵۷۷۴</a> تماس بگیرید.</p></div>
      </details>
      <details class="faq-item">
        <summary>شرایط جلسه و تغییر نوبت را کجا ببینم؟</summary>
        <div class="faq-answer"><p>اطلاعات نوع جلسه در پروفایل درمانگر درج شده است. پیش از رزرو، <a href="<?= e(url('/faq')) ?>">سوالات متداول</a> و <a href="<?= e(url('/rules')) ?>">شرایط رزرو و لغو نوبت</a> را مطالعه کنید.</p></div>
      </details>
      <p><a href="<?= e(url('/contact')) ?>">مشاهده نقشه و راه‌های تماس کلینیک</a></p>
    </section>
    <?php
    return (string) ob_get_clean();
}

function service_doctors_search_href(string $label): string
{
    $map = [
        'مشاوره فردی' => ['domain' => 'individual'],
        'زوج درمانی' => ['domain' => 'couples'],
        'کودک و نوجوان' => ['domain' => 'child'],
        'پیش از ازدواج' => ['domain' => 'premarital'],
        'خانواده درمانی' => ['domain' => 'family'],
    ];
    if (function_exists('clinic_doctors_href') && isset($map[$label])) {
        return clinic_doctors_href($map[$label]);
    }

    return url('/doctors?q=' . rawurlencode($label));
}

/**
 * @return array<string, mixed>
 */
function service_detail_json_ld(
    string $title,
    string $path,
    string $description,
    string $therapyName,
    ?string $imageUrl = null,
    array $faqs = []
): array {
    $pageNode = [
        '@type' => 'MedicalWebPage',
        'name' => $title,
        'description' => $description,
        'url' => seo_absolute_url($path),
        'isPartOf' => ['@type' => 'WebSite', 'name' => 'مانا کلینیک', 'url' => seo_absolute_url('/')],
        'about' => [
            '@type' => 'MedicalTherapy',
            'name' => $therapyName,
        ],
    ];
    if ($imageUrl !== null && $imageUrl !== '') {
        $pageNode['primaryImageOfPage'] = [
            '@type' => 'ImageObject',
            'url' => seo_absolute_url($imageUrl),
        ];
    }

    $graph = [
        [
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'صفحه اصلی', 'item' => seo_absolute_url('/')],
                ['@type' => 'ListItem', 'position' => 2, 'name' => 'خدمات', 'item' => seo_absolute_url('/services')],
                ['@type' => 'ListItem', 'position' => 3, 'name' => $title, 'item' => seo_absolute_url($path)],
            ],
        ],
        $pageNode,
    ];
    $faqNode = service_faq_json_ld($path, $faqs);
    if ($faqNode !== []) {
        $graph[] = $faqNode;
    }

    return [
        '@context' => 'https://schema.org',
        '@graph' => $graph,
    ];
}

/**
 * Published workshops that are still upcoming or in progress (ended ones excluded).
 * Newest registrations first so new workshops appear at the top.
 *
 * @return list<array<string, mixed>>
 */
function service_upcoming_workshops(PDO $pdo): array
{
    try {
        ensure_workshop_schema($pdo);
        if (function_exists('workshop_archive_expired')) {
            workshop_archive_expired($pdo);
        }

        $sql = "
          SELECT w.*, u.name AS doctor_name
          FROM workshops w
          " . workshop_active_doctor_join('w') . "
          JOIN users u ON u.id = dp.user_id
          WHERE " . workshop_patient_list_sql('w') . "
          ORDER BY w.created_at DESC, w.id DESC
        ";
        $stmt = $pdo->query($sql);

        return $stmt ? $stmt->fetchAll() : [];
    } catch (Throwable $e) {
        return [];
    }
}

function service_workshop_when_label(array $workshop): string
{
    if (workshop_is_offline((string) ($workshop['type'] ?? ''))) {
        return 'دوره آفلاین — دسترسی پس از ثبت‌نام';
    }

    return workshop_schedule_label($workshop);
}

function service_upcoming_banners(PDO $pdo, string $serviceKey): array
{
    if (!function_exists('workshop_service_page_options') || !isset(workshop_service_page_options()[$serviceKey])) {
        return [];
    }
    try {
        ensure_workshop_schema($pdo);
        $stmt = $pdo->prepare("
          SELECT w.*, u.name AS doctor_name
          FROM workshops w
          " . workshop_active_doctor_join('w') . "
          JOIN users u ON u.id = dp.user_id
          WHERE w.is_published = 1
            AND w.status IN ('PUBLISHED','COMPLETED')
            AND FIND_IN_SET(?, w.service_page) > 0
          ORDER BY w.created_at DESC, w.id DESC
          LIMIT 12
        ");
        $stmt->execute([$serviceKey]);
        $rows = $stmt->fetchAll() ?: [];
    } catch (Throwable $e) {
        return [];
    }
    $banners = [];
    foreach ($rows as $promo) {
        if (workshop_promo_phase($promo) === 'done'
            || (isset(workshop_phone_notices()[$promo['id']]) && !workshop_can_enroll($promo))) {
            continue;
        }
        $banners[] = $promo;
    }

    return $banners;
}

function service_upcoming_banners_html(PDO $pdo, string $serviceKey): string
{
    $GLOBALS['pageScripts'] = ($GLOBALS['pageScripts'] ?? '') . '<script src="' . e(url('/assets/js/home-workshop-banners.js')) . '?v=20260915a"></script>';
    $workshopBanners = service_upcoming_banners($pdo, $serviceKey);
    $schemaPromo = null;
    if ($serviceKey === 'individual') {
        foreach ($workshopBanners as $index => $promo) {
            if ($promo['id'] === 'schema-group') {
                $schemaPromo = $promo;
                unset($workshopBanners[$index]);
                break;
            }
        }
    }
    ob_start();
    ?>
    <section class="home-workshop-banners service-detail-workshop-banners" id="programs" aria-labelledby="upcoming-workshops-heading">
      <div class="section-head">
        <div>
          <h2 id="upcoming-workshops-heading">برنامه‌های پیش رو</h2>
        </div>
      </div>
      <?php if ($schemaPromo) require __DIR__ . '/schema_group_banner.php'; ?>
      <?php if ($workshopBanners): ?>
        <div class="home-workshop-track">
          <?php foreach ($workshopBanners as $promo): ?>
            <?php
              $phase = workshop_promo_phase($promo);
              $when = workshop_is_offline((string) ($promo['type'] ?? ''))
                  ? 'دوره آفلاین'
                  : workshop_schedule_label($promo);
              $meta = trim(workshop_type_label((string) ($promo['type'] ?? '')) . ' · ' . (string) ($promo['doctor_name'] ?? '') . ' · ' . $when);
              $canApply = workshop_can_enroll($promo) && $phase !== 'done' && (string) ($promo['status'] ?? '') === 'PUBLISHED';
              $bannerSrc = workshop_promo_image_src($promo);
              $phoneNotice = workshop_phone_notices()[$promo['id']] ?? null;
              $applyUrl = $phoneNotice ? 'tel:' . $phoneNotice['phone'] : workshop_apply_url((string) $promo['id']);
              $blurb = $phoneNotice ? '' : workshop_promo_blurb($promo);
              $notes = trim((string) ($promo['description'] ?? ''));
              $typeKey = workshop_tab_from_type((string) ($promo['type'] ?? ''));
            ?>
            <button
              type="button"
              class="home-workshop-banner"
              data-workshop-banner
              data-title="<?= e((string) ($promo['title'] ?? '')) ?>"
              data-description="<?= e($blurb) ?>"
              data-notes="<?= e($notes) ?>"
              data-meta="<?= e($meta) ?>"
              data-image="<?= e($bannerSrc) ?>"
              data-apply="<?= e($applyUrl) ?>"
              data-can-apply="<?= $canApply ? '1' : '0' ?>"
            >
              <img src="<?= e($bannerSrc) ?>" alt="<?= e((string) ($promo['title'] ?? 'بنر دوره')) ?>">
              <span class="home-workshop-caption">
                <strong><?= e((string) ($promo['title'] ?? 'دوره')) ?></strong>
              </span>
              <span class="home-workshop-badges">
                <span class="home-workshop-badge home-workshop-badge--type-<?= e($typeKey) ?>"><?= e(workshop_type_label((string) ($promo['type'] ?? ''))) ?></span>
                <span class="home-workshop-badge home-workshop-badge--<?= e($phase) ?>"><?= $phoneNotice ? 'در حال ثبت‌نام' : e(workshop_promo_phase_label($phase)) ?></span>
              </span>
            </button>
          <?php endforeach; ?>
        </div>
      <?php elseif (!$schemaPromo): ?>
        <p class="muted home-workshop-empty">به‌زودی دوره‌های جدید اینجا اعلام می‌شود.</p>
      <?php endif; ?>
    </section>

    <div id="home-workshop-modal" class="home-workshop-modal" aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="home-workshop-modal-title">
      <div class="home-workshop-modal-backdrop" data-workshop-close tabindex="-1"></div>
      <div class="home-workshop-modal-panel">
        <div class="home-workshop-modal-header">
          <h2 id="home-workshop-modal-title"></h2>
          <button type="button" class="home-workshop-modal-close" data-workshop-close aria-label="بستن">×</button>
        </div>
        <div class="home-workshop-modal-body" id="home-workshop-modal-body"></div>
        <div class="home-workshop-modal-actions">
          <a class="btn btn-primary" id="home-workshop-modal-cta" href="#">ثبت‌نام در دوره</a>
          <button type="button" class="btn btn-outline" data-workshop-close>بستن</button>
        </div>
      </div>
    </div>
    <?php

    return (string) ob_get_clean();
}

/**
 * منوی پرش کنار صفحه خدمت. هر آیتم: href با # و برچسب کوتاه.
 *
 * @param list<array{href:string,label:string}> $links
 */
function service_jump_nav(array $links): string
{
    $items = [];
    foreach ($links as $link) {
        $href = (string) ($link['href'] ?? '');
        $label = trim((string) ($link['label'] ?? ''));
        if ($label === '' || preg_match('/^#[A-Za-z0-9_-]+$/', $href) !== 1) {
            continue;
        }
        $items[] = ['href' => $href, 'label' => $label];
    }
    if ($items === []) {
        return '';
    }

    ob_start();
    ?>
    <nav class="service-jump" aria-label="پرش به بخش‌های صفحه">
      <?php foreach ($items as $item): ?>
        <a href="<?= e($item['href']) ?>"><?= e($item['label']) ?></a>
      <?php endforeach; ?>
    </nav>
    <?php
    $GLOBALS['pageScripts'] = ($GLOBALS['pageScripts'] ?? '') . <<<'HTML'
<script>
document.addEventListener('DOMContentLoaded', function () {
  var nav = document.querySelector('.service-detail-layout > .service-jump');
  if (!nav) return;
  var pairs = [];
  nav.querySelectorAll('a[href^="#"]').forEach(function (link) {
    var el = document.getElementById(link.getAttribute('href').slice(1));
    if (!el) return;
    pairs.push({ link: link, el: el });
    link.addEventListener('click', function (event) {
      event.preventDefault();
      el.scrollIntoView({ behavior: 'smooth', block: 'start' });
      if (history.replaceState) history.replaceState(null, '', link.getAttribute('href'));
    });
  });
  if (!pairs.length) return;
  function mark() {
    var line = window.scrollY + 130;
    var current = pairs[0];
    pairs.forEach(function (pair) {
      if (pair.el.getBoundingClientRect().top + window.scrollY <= line) current = pair;
    });
    pairs.forEach(function (pair) {
      var on = pair === current;
      pair.link.classList.toggle('is-current', on);
      if (on) pair.link.setAttribute('aria-current', 'location');
      else pair.link.removeAttribute('aria-current');
    });
  }
  mark();
  window.addEventListener('scroll', mark, { passive: true });
});
</script>
HTML;

    return (string) ob_get_clean();
}
