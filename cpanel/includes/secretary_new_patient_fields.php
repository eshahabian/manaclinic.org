<?php
declare(strict_types=1);

$doctors = $doctors ?? [];
$secretaryPatientHint = $secretaryPatientHint ?? 'مراجعه‌کننده با نام کاربری و رمز زیر می‌تواند بعداً وارد شود. با تایپ نام فارسی، معادل انگلیسی پیشنهاد می‌شود.';
?>
    <?php if (!empty($secretaryPatientKindSwitch)): ?>
    <p style="margin:0 0 .35rem;font-weight:600">اول مشخص کنید این مراجعه‌کننده فعال است یا غیرفعال.</p>
    <div class="secretary-kind-switch" role="tablist" style="margin:0 0 .9rem">
      <button type="button" class="btn btn-outline" data-entry-kind="active" aria-selected="false">فعال</button>
      <button type="button" class="btn btn-outline" data-entry-kind="inactive" aria-selected="false">غیرفعال</button>
    </div>
    <fieldset id="patient-entry-active" hidden style="border:0;margin:0;padding:0;min-width:0">
    <?php endif; ?>
    <p class="muted" style="margin:0 0 .75rem;font-size:.85rem;line-height:1.7"><?= e($secretaryPatientHint) ?></p>
    <p class="muted form-draft-hint" data-form-draft-status style="margin:0 0 .75rem;font-size:.8rem;line-height:1.6" hidden></p>
    <div class="grid-2">
      <div>
        <label class="label" for="new_first_name">نام</label>
        <input class="input input-rtl" name="new_first_name" id="new_first_name" required dir="rtl" autocomplete="given-name" placeholder="نام">
      </div>
      <div>
        <label class="label" for="new_last_name">نام خانوادگی</label>
        <input class="input input-rtl" name="new_last_name" id="new_last_name" required dir="rtl" autocomplete="family-name" placeholder="نام خانوادگی">
      </div>
    </div>
    <div class="grid-2" style="margin-top:.75rem">
      <div>
        <label class="label label-ltr" for="new_name_en">name</label>
        <input class="input" name="new_name_en" id="new_name_en" required dir="ltr" lang="en" autocomplete="off" placeholder="name">
        <p class="muted" style="font-size:.75rem;margin:.35rem 0 0">از دیتابیس نام‌ها و جستجوی آنلاین پیشنهاد می‌شود؛ در صورت نیاز ویرایش کنید.</p>
      </div>
      <div>
        <label class="label label-ltr" for="new_surname">surname</label>
        <input class="input" name="new_surname" id="new_surname" required dir="ltr" lang="en" autocomplete="off" placeholder="surname">
        <p class="muted" style="font-size:.75rem;margin:.35rem 0 0">از دیتابیس نام‌ها و جستجوی آنلاین پیشنهاد می‌شود؛ در صورت نیاز ویرایش کنید.</p>
      </div>
      <div style="grid-column:1/-1">
        <label class="label" for="new_preferred_doctor_id">درمانگر مربوط به مراجعه‌کننده</label>
        <select class="input" name="new_preferred_doctor_id" id="new_preferred_doctor_id" required>
          <option value="">انتخاب درمانگر</option>
          <?php foreach ($doctors as $d): ?>
            <option value="<?= e($d['id']) ?>" data-visit-price="<?= e((string) $d['session_price']) ?>"><?= e($d['name']) ?> — <?= e($d['specialty']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div style="grid-column:1/-1">
        <label class="label" for="new_referral_source">معرف</label>
        <?php
          if (!function_exists('user_referral_options_html')) {
              require_once __DIR__ . '/user_referral.php';
          }
          echo user_referral_options_html('new_referral_source', 'new_referral_source', '', true);
        ?>
        <p class="muted" id="new-referral-hint" style="margin:.35rem 0 0;font-size:.8rem;line-height:1.6" hidden></p>
      </div>
      <div style="grid-column:1/-1">
        <label class="label" for="new_phone">موبایل</label>
        <input class="input" name="new_phone" id="new_phone" dir="ltr" inputmode="tel" autocomplete="tel" placeholder="مثلاً 0912... یا +1..." title="شماره ایران یا بین‌المللی" required>
      </div>
      <div>
        <label class="label" for="new_gender">جنسیت</label>
        <select class="input" name="new_gender" id="new_gender"><?= user_gender_options_html() ?></select>
      </div>
      <div style="grid-column:1/-1">
        <label class="label" for="new_username">نام کاربری</label>
        <div style="display:flex;gap:.5rem;align-items:stretch">
          <input class="input" name="new_username" id="new_username" required dir="ltr" pattern="[A-Za-z0-9._-]{3,32}" placeholder="حروف انگلیسی، عدد و ._- " style="flex:1">
          <button type="button" class="btn btn-outline" id="suggest-username" title="پیشنهاد از روی name و surname">پیشنهاد</button>
        </div>
        <p class="muted" id="username-hint" style="margin:.4rem 0 0;font-size:.8rem;line-height:1.6"></p>
      </div>
      <div>
        <label class="label" for="new_password">رمز عبور</label>
        <div style="display:flex;gap:.5rem;align-items:stretch">
          <input class="input" name="new_password" id="new_password" required type="password" dir="ltr" minlength="6" autocomplete="new-password" placeholder="حداقل ۶ کاراکتر" style="flex:1">
          <button type="button" class="btn btn-outline" data-password-suggest data-password-target="new_password" data-password-confirm-target="new_password_confirm">پیشنهاد</button>
        </div>
      </div>
      <div>
        <label class="label" for="new_password_confirm">تکرار رمز عبور</label>
        <input class="input" name="new_password_confirm" id="new_password_confirm" required type="password" dir="ltr" minlength="6" autocomplete="new-password" placeholder="تکرار رمز">
      </div>
    </div>
