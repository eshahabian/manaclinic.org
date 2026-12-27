<?php $schemaNotice = workshop_phone_notices()['schema-group']; ?>
<article class="mbsr-course-banner" id="schema-group" dir="rtl">
  <h3><?= e($schemaPromo['title'] . ' با ' . $schemaPromo['doctor_name']) ?></h3>
  <a class="mbsr-course-link" href="<?= e('tel:' . $schemaNotice['phone']) ?>">
    <img src="<?= e(workshop_promo_image_src($schemaPromo)) ?>"
         alt="<?= e($schemaPromo['title']) ?>"
         width="1280" height="720" loading="lazy" decoding="async">
  </a>
  <p><strong>در حال ثبت‌نام</strong><?php if (!empty($schemaPromo['description'])): ?> · <?= e($schemaPromo['description']) ?><?php endif; ?></p>
  <p>تماس برای ثبت‌نام
    <a dir="ltr" href="<?= e('tel:' . $schemaNotice['alternate_phone']) ?>"><?= e(to_fa_digits($schemaNotice['alternate_phone'])) ?></a> یا
    <a dir="ltr" href="<?= e('tel:' . $schemaNotice['phone']) ?>"><?= e(to_fa_digits($schemaNotice['phone'])) ?></a>
  </p>
</article>
