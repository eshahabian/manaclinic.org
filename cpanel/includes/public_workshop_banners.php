<?php
declare(strict_types=1);
require_once __DIR__.'/workshop_presenters.php';
$phoneNotices = workshop_phone_notices();
?>
      <section class="home-workshop-banners" id="home-workshop-banners" aria-labelledby="home-workshop-heading" style="margin-top:0">
        <div class="section-head">
          <div>
            <h2 id="home-workshop-heading">دوره‌ها و کارگاه‌ها</h2>
          </div>
        </div>
        <?php if (empty($workshopArchive)): ?>
          <div class="therapists-all-link">
            <a class="articles-all-link" href="<?= e(url('/workshops')) ?>">مشاهده همه کارگاه‌ها ←</a>
          </div>
        <?php endif; ?>
        <div class="home-workshop-track">
          <?php foreach (workshop_phone_notice_banners($pdo) as $promo): ?>
            <?php
              $notice = $phoneNotices[$promo['id']];
              $bannerSrc = workshop_promo_image_src($promo);
              $contact = to_fa_digits(implode(' یا ', array_filter([$notice['phone'], $notice['alternate_phone']])));
              $title = $promo['title'] . ' با ' . $promo['doctor_name'];
              $type = (string) $promo['type'];
              $typeKey = workshop_tab_from_type($type);
            ?>
            <button type="button" class="home-workshop-banner" id="<?= e($promo['id']) ?>" data-workshop-banner
                    data-title="<?= e($title) ?>" data-notes="<?= e((string) $promo['description']) ?>"
                    data-meta="<?= e('ثبت‌نام تلفنی ' . $contact) ?>"
                    data-image="<?= e($bannerSrc) ?>" data-apply="<?= e('tel:' . $notice['phone']) ?>" data-can-apply="1">
              <img src="<?= e($bannerSrc) ?>" alt=""<?= $promo['id'] === 'schema-group' ? ' style="object-position:90% center"' : '' ?>>
              <span class="home-workshop-caption"><strong><?= e($title) ?></strong></span>
              <span class="home-workshop-badges">
                <span class="home-workshop-badge home-workshop-badge--type-<?= e($typeKey) ?>"><?= e(workshop_type_label($type)) ?></span>
                <span class="home-workshop-badge">در حال ثبت‌نام</span>
              </span>
            </button>
          <?php endforeach; ?>
          <?php foreach ($workshopBanners as $promo): ?>
            <?php
              $phase = workshop_promo_phase($promo);
              $when = workshop_is_offline((string) ($promo['type'] ?? ''))
                  ? 'دوره آفلاین'
                  : workshop_schedule_label($promo);
              $presenterNames=workshop_presenter_names($pdo,(string)$promo['id']);
              $presenterLabel=$presenterNames?'اجراکنندگان: '.implode('، ',$presenterNames):(string)($promo['doctor_name']??'');
              $meta = trim(workshop_type_label((string) ($promo['type'] ?? '')) . ' · ' . $presenterLabel . ' · ' . $when);
              $canApply = workshop_can_enroll($promo) && $phase !== 'done' && (string) ($promo['status'] ?? '') === 'PUBLISHED';
              $bannerSrc = function_exists('workshop_promo_image_src')
                  ? workshop_promo_image_src($promo)
                  : '';
              $blurb = function_exists('workshop_promo_blurb')
                  ? workshop_promo_blurb($promo)
                  : '';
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
              data-apply="<?= e(workshop_apply_url((string) ($promo['id'] ?? ''))) ?>"
              data-can-apply="<?= $canApply ? '1' : '0' ?>"
            >
              <img src="<?= e($bannerSrc) ?>" alt="<?= e((string) ($promo['title'] ?? 'بنر دوره')) ?>">
              <span class="home-workshop-caption">
                <strong><?= e((string) ($promo['title'] ?? 'دوره')) ?></strong>
              </span>
              <span class="home-workshop-badges">
                <span class="home-workshop-badge home-workshop-badge--type-<?= e($typeKey) ?>"><?= e(workshop_type_label((string) ($promo['type'] ?? ''))) ?></span>
                <span class="home-workshop-badge home-workshop-badge--<?= e($phase) ?>"><?= e(workshop_promo_phase_label($phase)) ?></span>
              </span>
            </button>
          <?php endforeach; ?>
        </div>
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
