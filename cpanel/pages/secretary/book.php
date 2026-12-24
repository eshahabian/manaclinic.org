<?php
declare(strict_types=1);
if (empty($secretaryBookEmbedded)) {
    require_once __DIR__ . '/../../includes/secretary_panel.php';
    require_login(['SECRETARY']);
    redirect('/secretary/appointments?tab=new');
}

$patients = secretary_patient_directory($pdo);
if (!function_exists('patient_fee_ensure_schema')) {
    require_once __DIR__ . '/../../includes/patient_fee.php';
}
patient_fee_ensure_schema($pdo);
$walletMap = [];
try {
    require_once __DIR__ . '/../../includes/wallet.php';
    wallet_ensure_patient_wallets($pdo);
    $walletMap = wallet_balance_map($pdo);
} catch (Throwable $e) {
    $walletMap = [];
}
$doctors = secretary_active_doctors($pdo);
// Prefer the saved assignment; infer only from multiple confirmed sessions with one active therapist.
$bookingDoctors = array_column($doctors, null, 'id');
try {
    $stableDoctors = $pdo->query("SELECT patient_id, MIN(doctor_id) AS doctor_id FROM appointments
        WHERE status IN ('CONFIRMED','COMPLETED') GROUP BY patient_id
        HAVING COUNT(DISTINCT doctor_id)=1 AND COUNT(*)>=2")->fetchAll() ?: [];
    $stableByPatient = array_column($stableDoctors, 'doctor_id', 'patient_id');
    foreach ($patients as &$bookingPatient) {
        if (trim((string) ($bookingPatient['preferred_doctor_id'] ?? '')) !== '') continue;
        $stableId = (string) ($stableByPatient[(string) ($bookingPatient['id'] ?? '')] ?? '');
        if ($stableId !== '' && isset($bookingDoctors[$stableId])) {
            $bookingPatient['preferred_doctor_id'] = $stableId;
            $bookingPatient['doctor_name'] = (string) $bookingDoctors[$stableId]['name'];
        }
    }
    unset($bookingPatient);
} catch (Throwable $e) {
    error_log('booking therapist suggestion: ' . $e->getMessage());
}
$preDoctorId = trim((string) ($_GET['doctor_id'] ?? ''));
$preDate = trim((string) ($_GET['date'] ?? ''));
$preTime = trim((string) ($_GET['time'] ?? ''));
if ($preDoctorId !== '' && !array_filter($doctors, static fn(array $d): bool => (string) ($d['id'] ?? '') === $preDoctorId)) {
    $preDoctorId = '';
}
if ($preDate !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $preDate)) {
    $preDate = '';
}
if (preg_match('/^(\d{1,2}):(\d{2})/', $preTime, $timeMatch)) {
    $preTime = sprintf('%02d:%02d', (int) $timeMatch[1], (int) $timeMatch[2]);
} else {
    $preTime = '';
}
$preDateJalali = '';
if ($preDate !== '') {
    [$gy, $gm, $gd] = array_map('intval', explode('-', $preDate));
    if ($gy > 0 && $gm > 0 && $gd > 0) {
        [$jy, $jm, $jd] = gregorian_to_jalali($gy, $gm, $gd);
        $preDateJalali = $jy . '/' . sprintf('%02d', $jm) . '/' . sprintf('%02d', $jd);
    }
}
$slotPrefillActive = $preDoctorId !== '' && ($preDate !== '' || $preTime !== '');

require_once __DIR__ . '/../../includes/availability.php';
ensure_availability_schema($pdo);

$availByDoctor = [];
$stmt = $pdo->prepare("
  SELECT doctor_id, DATE_FORMAT(`date`, '%Y-%m-%d') AS d, available_hours
  FROM availabilities
  WHERE `date` >= CURDATE() AND `date` <= ?
  ORDER BY `date` ASC
");
$stmt->execute([appointment_booking_horizon_end()]);
foreach ($stmt->fetchAll() as $row) {
    $d = (string) ($row['d'] ?? '');
    if ($d === '') {
        continue;
    }
    if (appointment_hours_decode((string) ($row['available_hours'] ?? '')) === []) {
        continue;
    }
    if (!function_exists('therapist_date_is_closed')) {
        require_once __DIR__ . '/../../includes/therapist_presence.php';
    }
    if (therapist_date_is_closed($pdo, (string) $row['doctor_id'], $d)) {
        continue;
    }
    $availByDoctor[(string) $row['doctor_id']][] = $d;
}

ob_start();
?>
<p class="muted" style="margin:0 0 1rem">ابتدا درمانگر را انتخاب کنید؛ فقط روزهایی که درمانگر وقت خالی گذاشته قابل انتخاب هستند.</p>

<form class="panel form-stack" method="post" action="<?= e(url((!empty($secretaryBookNext) && is_string($secretaryBookNext) && str_starts_with($secretaryBookNext, '/app')) ? $secretaryBookNext : '/secretary/book')) ?>" id="secretary-book-form" style="margin-top:0" enctype="multipart/form-data" data-secretary-validation>
  <?= csrf_field() ?>
  <?php if (!empty($secretaryBookNext) && is_string($secretaryBookNext) && str_starts_with($secretaryBookNext, '/app')): ?>
    <input type="hidden" name="next" value="<?= e($secretaryBookNext) ?>">
  <?php endif; ?>
  <?php if ($slotPrefillActive): ?>
    <p class="muted" style="margin:0 0 1rem;font-size:.9rem">
      از جدول هفت‌روزه انتخاب شد<?= $preDateJalali !== '' ? ' · تاریخ ' . e(to_fa_digits($preDateJalali)) : '' ?><?= $preTime !== '' ? ' · ساعت ' . e(to_fa_digits($preTime)) : '' ?>.
      مراجعه‌کننده یا درمانگر (برای نوبت تراپی شخصی) را انتخاب کنید.
    </p>
  <?php endif; ?>
  <div>
    <label class="label" for="patient_id">مراجعه‌کننده</label>
    <select class="input" name="patient_id" id="patient_id" required>
      <option value="">— انتخاب مراجعه‌کننده —</option>
      <?php foreach ($patients as $p): ?>
        <?php
          $phone = trim((string) ($p['phone'] ?? ''));
          $pname = trim((string) ($p['name'] ?? ''));
          $doc = trim((string) ($p['doctor_name'] ?? ''));
          $label = $pname;
          if ($phone !== '') {
              $label .= ' · ' . $phone;
          }
          if ($doc !== '') {
              $label .= ' — ' . $doc;
          }
          $searchBits = trim($pname . ' ' . $phone . ' ' . $doc);
          $savedReferral = function_exists('user_referral_normalize')
              ? (user_referral_normalize((string) ($p['referral_source'] ?? '')) ?? '')
              : '';
          $bookKey = (string) ($p['book_id'] ?? $p['id'] ?? '');
          $walletAttr = array_key_exists($bookKey, $walletMap) ? (string) (int) $walletMap[$bookKey] : '';
          [$feeResidence, $feeAmount] = patient_fee_booking_details($p);
          $inactive = function_exists('secretary_patient_is_inactive') && secretary_patient_is_inactive($p);
          $needsSetup = !$inactive && function_exists('secretary_patient_needs_setup') && secretary_patient_needs_setup($p);
          if ($inactive) {
              $label .= ' — غیرفعال';
          } elseif ($needsSetup) {
              $label .= ' — تکمیل پروفایل لازم است';
          }
        ?>
        <option value="<?= e((string) ($p['book_id'] ?? $p['id'])) ?>" data-search="<?= e($searchBits) ?>" data-referral="<?= e($savedReferral) ?>" data-needs-setup="<?= $needsSetup ? '1' : '0' ?>" data-inactive="<?= $inactive ? '1' : '0' ?>" data-muted="<?= $inactive ? '1' : '0' ?>" data-phone="<?= e($phone) ?>" data-doctor="<?= e((string) ($p['preferred_doctor_id'] ?? '')) ?>" data-wallet="<?= e($walletAttr) ?>" data-fee-residence="<?= e($feeResidence) ?>" data-fee-amount="<?= e($feeAmount) ?>"><?= e($label) ?></option>
      <?php endforeach; ?>
    </select>
    <p class="muted" style="margin:.35rem 0 0;font-size:.8rem">در باکس بالا نام یا شماره موبایل را تایپ کنید.</p>
    <fieldset id="sec-visit-fee-fields" hidden disabled style="margin:.75rem 0 0;padding:0;border:0">
      <?php require __DIR__ . '/../../includes/secretary_visit_fee_fields.php'; ?>
    </fieldset>
    <label id="sec-visit-fee-check" hidden>
      <input type="checkbox" name="fee_confirmation" value="1" disabled required autocomplete="off">
      <span>محل اقامت و مبلغ ویزیت این نوبت را تأیید می‌کنم.</span>
    </label>
    <div id="legacy-patient-setup" class="panel" hidden style="margin-top:.75rem;background:#fff8e8;border-color:#e6c56a">
      <p style="margin:0 0 .7rem;font-weight:700">این کاربر قدیمی و غیرفعال است یا پروفایل کامل ندارد. تا فعال نشود و این موارد پر نشود، نوبت ثبت نمی‌شود.</p>
      <label>
        <span class="label">موبایل</span>
        <input class="input" name="legacy_phone" id="legacy-phone" dir="ltr" inputmode="tel" autocomplete="tel">
      </label>
      <label style="display:block;margin-top:.6rem">
        <span class="label">درمانگر</span>
        <select class="input" name="legacy_doctor_id" id="legacy-doctor">
          <option value="">انتخاب درمانگر</option>
          <?php foreach ($doctors as $d):
            $docName = trim((string) ($d['name'] ?? ''));
            $docSpec = trim((string) ($d['specialty'] ?? ''));
            $docLabel = $docName !== '' ? $docName : ('درمانگر ' . (string) ($d['id'] ?? ''));
            if ($docSpec !== '') {
                $docLabel .= ' — ' . $docSpec;
            }
          ?>
            <option value="<?= e((string) $d['id']) ?>" data-search="<?= e($docName . ' ' . $docSpec) ?>"><?= e($docLabel) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label style="display:block;margin-top:.6rem">
        <span class="label">معرف</span>
        <?php
          if (!function_exists('user_referral_options_html')) {
              require_once __DIR__ . '/../../includes/user_referral.php';
          }
          echo user_referral_options_html('legacy_referral', 'legacy-referral', '', false);
        ?>
      </label>
    </div>
  </div>

  <div>
    <label class="label" for="doctor_id">درمانگر</label>
    <div style="display:grid;grid-template-columns:minmax(0,1fr) 2.75rem;gap:.5rem;align-items:start">
    <select class="input" name="doctor_id" id="doctor_id" required>
      <option value="">انتخاب کنید</option>
      <?php foreach ($doctors as $d): ?>
        <option value="<?= e($d['id']) ?>"<?= $preDoctorId === (string) $d['id'] ? ' selected' : '' ?>><?= e($d['name']) ?> — <?= e($d['specialty']) ?></option>
      <?php endforeach; ?>
    </select>
    <button type="button" class="btn btn-outline" id="sec-doctor-clear" aria-label="پاک کردن درمانگر" title="پاک کردن درمانگر" style="padding:0;min-height:2.75rem;font-size:1.4rem">×</button>
    </div>
  </div>

  <div>
    <label class="label" for="sec-date-view">انتخاب از روی تقویم</label>
    <input class="input" type="text" id="sec-date-view" data-jdp data-jdp-only-date autocomplete="off" readonly placeholder="<?= $preDoctorId !== '' ? 'تاریخ شمسی خالی' : 'ابتدا درمانگر را انتخاب کنید' ?>"<?= $preDoctorId !== '' ? '' : ' disabled' ?> value="<?= e($preDateJalali) ?>">
    <input type="hidden" name="date" id="sec-date" required value="<?= e($preDate) ?>">
  </div>

  <div>
    <label class="label">ساعت</label>
    <div class="slots" id="sec-slots" tabindex="-1"><span class="muted">ابتدا تاریخ را انتخاب کنید</span></div>
    <?php
      $preMinute = '00';
      if (preg_match('/^\d{2}:(\d{2})$/', $preTime, $minuteMatch) && ((int) $minuteMatch[1]) % 5 === 0) {
          $preMinute = $minuteMatch[1];
      }
      echo appointment_minute_select_html('sec-minute', $preMinute);
    ?>
    <input type="hidden" name="time" id="sec-time" required value="<?= e($preTime) ?>">
  </div>

  <?php
    if (!function_exists('appointment_session_mode_pick_html') && is_file(__DIR__ . '/../../includes/appointment_session.php')) {
        require_once __DIR__ . '/../../includes/appointment_session.php';
    }
    echo function_exists('appointment_session_mode_pick_html')
        ? appointment_session_mode_pick_html('session_mode', 'IN_PERSON', 'sec-sm')
        : '';
    echo function_exists('appointment_room_pick_html')
        ? appointment_room_pick_html('room_no', 'sec-room')
        : '';
  ?>

  <section class="panel" id="sec-room-availability" aria-label="ساعت‌های آزاد و پر اتاق" style="margin:0" aria-live="polite">
    <strong>ساعت‌های آزاد و پر اتاق</strong>
    <p class="muted" data-room-status>ابتدا تاریخ و اتاق را انتخاب کنید.</p>
    <div class="stack" data-room-segments></div>
  </section>

  <style>
    #secretary-book-form .sec-booking-row {
      display:grid;
      gap:.65rem;
      align-items:end;
    }
    #secretary-book-form .sec-booking-row--repeat { grid-template-columns:repeat(4,minmax(0,1fr)); }
    #secretary-book-form .sec-booking-row--payment { grid-template-columns:repeat(3,minmax(0,1fr)); }
    #secretary-book-form .sec-booking-row > div { min-width:0; }
    #secretary-book-form .sec-booking-row .input { width:100%; min-width:0; }
    #secretary-book-form .sec-booking-row .input:disabled {
      background-color:#f0f1f3;
      border-color:#d6d9de;
      color:#737983;
      opacity:1;
      cursor:not-allowed;
      -webkit-text-fill-color:#737983;
    }
    #secretary-book-form .sec-booking-row > [hidden] { display:none !important; }
    #secretary-book-form .sec-booking-row .sec-booking-row-hint { grid-column:1 / -1; margin:0; }
    #secretary-book-form .sec-repeat-toggle-cell { min-height:2.75rem; display:flex; align-items:center; }
    #secretary-book-form .sec-repeat-toggle-cell label { display:flex; align-items:center; gap:.4rem; margin:0; }
    @media (max-width:760px) {
      #secretary-book-form .sec-booking-row--repeat,
      #secretary-book-form .sec-booking-row--payment { grid-template-columns:repeat(2,minmax(0,1fr)); }
    }
    @media (max-width:420px) {
      #secretary-book-form .sec-booking-row--repeat,
      #secretary-book-form .sec-booking-row--payment { grid-template-columns:minmax(0,1fr); }
    }
  </style>

  <div class="sec-booking-row sec-booking-row--repeat">
    <div>
      <label class="label" for="sec-appointment-status">وضعیت نوبت</label>
      <select class="input" name="appointment_status" id="sec-appointment-status" required>
        <option value="PENDING_PAYMENT">رزرو موقت</option>
        <option value="CONFIRMED" selected>رزرو نهایی</option>
        <option value="CANCELLED">لغو نوبت</option>
      </select>
    </div>
    <div class="sec-repeat-toggle-cell">
      <label><input type="checkbox" id="sec-repeat-toggle"> تکرار نوبت</label>
    </div>
    <div id="sec-repeat-interval">
      <label class="label" for="sec-repeat">فاصلهٔ تکرار</label>
      <select class="input" name="repeat_every" id="sec-repeat" disabled>
        <option value="week">هر هفته</option>
        <option value="biweek">هر دو هفته</option>
        <option value="month">هر ماه شمسی</option>
      </select>
    </div>
    <div id="sec-repeat-count">
      <label class="label" for="sec-repeat-n">تعداد کل جلسات در همین ساعت</label>
      <input class="input" id="sec-repeat-n" name="repeat_count" type="text" inputmode="numeric" autocomplete="off" value="4" disabled>
    </div>
    <p class="muted sec-booking-row-hint" id="sec-repeat-hint" hidden style="font-size:.82rem;line-height:1.7">در صورت انتخاب رزرو نهایی، فقط نوبت اول نهایی است و نوبت‌های بعدی رزرو موقت می‌مانند. اگر در یکی از روزها درمانگر نباشد یا اتاق پر باشد، همان نوبت رد می‌شود و بقیه ثبت می‌شوند.</p>
  </div>

  <div class="sec-booking-row sec-booking-row--payment">
    <div>
      <label class="label" for="sec-pay-method">وضعیت پرداخت</label>
      <select class="input" name="pay_method" id="sec-pay-method" required>
        <?php if (function_exists('patient_wallet_paused') && patient_wallet_paused()): ?>
        <option value="paid">پرداخت شده</option>
        <option value="unpaid">پرداخت نشده</option>
        <?php else: ?>
        <option value="paid" data-foreign-currency hidden disabled>پرداخت شده</option>
        <option value="unpaid" data-foreign-currency hidden disabled>پرداخت نشده</option>
        <option value="wallet">از کیف پول مراجع</option>
        <option value="card">کارت به کارت، با آپلود فیش</option>
        <option value="later">بعداً پرداخت می‌کند</option>
        <?php endif; ?>
      </select>
    </div>
    <div id="sec-repeat-payment">
      <label class="label" for="sec-paid-scope">جلسات پرداخت شده</label>
      <select class="input" id="sec-paid-scope" name="paid_scope" disabled>
        <option value="first">فقط نوبت اول</option>
        <option value="all">همه جلسات</option>
        <option value="count">تعداد مشخص</option>
      </select>
    </div>
    <div id="sec-paid-count-box">
      <label class="label" for="sec-paid-count">تعداد جلسات پرداخت شده (با احتساب نوبت اول)</label>
      <input class="input" id="sec-paid-count" name="paid_count" type="number" inputmode="numeric" min="1" max="4" step="1" value="1" disabled>
    </div>
    <p class="muted sec-booking-row-hint" id="sec-pay-hint" style="font-size:.8rem"><?= (function_exists('patient_wallet_paused') && patient_wallet_paused()) ? 'نوبت ثبت می‌شود و پرداخت‌شده به حساب می‌آید.' : 'مبلغ حق جلسه از کیف پول مراجع کم می‌شود.' ?></p>
    <p class="muted sec-booking-row-hint" id="sec-repeat-payment-hint" hidden style="font-size:.82rem">پرداخت از نوبت اول به ترتیب تاریخ جلسات ثبت می‌شود.</p>
  </div>

  <div>
    <label class="label">یادداشت (اختیاری)</label>
    <textarea class="input" name="notes" id="notes" rows="3" data-emoji-field></textarea>
  </div>

  <?php if (!function_exists('receipt_upload_paused') || !receipt_upload_paused()): ?>
  <div id="sec-receipt-box">
    <label class="label" for="receipt">فیش کارت به کارت</label>
    <input class="input" type="file" name="receipt" id="receipt" accept="image/jpeg,image/png,image/webp,application/pdf">
    <p class="muted" style="margin:.4rem 0 0;font-size:.8rem">برای کارت به کارت، تصویر یا PDF فیش لازم است.</p>
  </div>
  <?php endif; ?>

  <p id="sec-error" style="color:var(--danger);display:none;font-size:.9rem"></p>
  <?php if (!function_exists('patient_wallet_paused') || !patient_wallet_paused()): ?>
  <p id="sec-wallet-line" style="display:none;margin:0 0 .75rem;font-weight:800;line-height:1.7"></p>
  <?php endif; ?>
  <button class="btn btn-primary" type="submit">ثبت نوبت</button>
</form>
<div class="patient-more-modal" id="inactive-patient-modal" hidden>
  <div class="patient-more-backdrop" data-inactive-close></div>
  <div class="patient-more-panel" role="dialog" aria-modal="true" aria-labelledby="inactive-patient-title">
    <div class="patient-more-head">
      <h2 id="inactive-patient-title">اول کاربر را فعال کنید</h2>
      <button type="button" class="patient-more-close" data-inactive-close aria-label="بستن">×</button>
    </div>
    <p style="margin:.8rem 0 0;line-height:1.8">این مراجعه‌کننده غیرفعال است. تا از فهرست مراجعه‌کنندگان دکمه فعال زده شود و پروفایلش ساخته شود، نوبت ثبت نمی‌شود.</p>
    <p style="margin:1rem 0 0"><a class="btn btn-primary btn-sm" href="<?= e(url('/secretary/patients')) ?>">رفتن به مراجعه‌کنندگان</a></p>
  </div>
</div>
<?php
$secretaryBookFormHtml = ob_get_clean();

$secretaryBookScripts = '
<script src="' . e(url('/assets/js/secretary-validation.js')) . '?v=20261128"></script>
<script src="' . e(url('/assets/js/money-words.js')) . '?v=20261203eur"></script>
<script src="' . e(url('/assets/js/search-select.js')) . '?v=20261013pat"></script>
<script src="/assets/vendor/jalali/jalaali.min.js"></script>
<script src="/assets/vendor/jalali/jalalidatepicker.min.js"></script>
<script>
(function(){
  var availByDoctor = ' . json_encode($availByDoctor, JSON_UNESCAPED_UNICODE) . ';

  var form = document.getElementById("secretary-book-form");
  var doctorEl = document.getElementById("doctor_id");
  var patientEl = document.getElementById("patient_id");

  var doctorSearchApi = null;
  var legacyDoctorApi = null;
  if (window.enhanceSearchSelect) {
    enhanceSearchSelect(patientEl, { placeholder: "جستجو با نام یا موبایل…" });
    doctorSearchApi = enhanceSearchSelect(doctorEl, { placeholder: "جستجو یا انتخاب درمانگر" });
  }

  var legacyBox = document.getElementById("legacy-patient-setup");
  var legacyPhone = document.getElementById("legacy-phone");
  var legacyDoctor = document.getElementById("legacy-doctor");
  var legacyReferral = document.getElementById("legacy-referral");
  if (window.enhanceSearchSelect && legacyDoctor) {
    legacyDoctorApi = enhanceSearchSelect(legacyDoctor, { placeholder: "جستجو یا انتخاب درمانگر" });
  }
  function setLegacyFieldEnabled(el, on) {
    if (!el) return;
    el.required = on;
    el.disabled = !on;
    var wrap = el.closest(".search-select");
    var inp = wrap ? wrap.querySelector(".search-select-input") : null;
    if (inp) {
      inp.disabled = !on;
      if (!on) inp.value = "";
    }
  }
  function syncLegacySetup() {
    if (!legacyBox || !patientEl) return;
    var opt = patientEl.options[patientEl.selectedIndex];
    var needs = !!(opt && opt.getAttribute("data-needs-setup") === "1");
    legacyBox.hidden = !needs;
    setLegacyFieldEnabled(legacyPhone, needs);
    setLegacyFieldEnabled(legacyDoctor, needs);
    setLegacyFieldEnabled(legacyReferral, needs);
    if (needs && opt) {
      if (legacyPhone && !legacyPhone.value) legacyPhone.value = opt.getAttribute("data-phone") || "";
      if (legacyDoctor) {
        var docId = opt.getAttribute("data-doctor") || "";
        var hasDoc = false;
        if (docId) {
          hasDoc = Array.prototype.some.call(legacyDoctor.options, function (o) {
            return o.value === docId;
          });
        }
        legacyDoctor.value = hasDoc ? docId : "";
        if (legacyDoctorApi) legacyDoctorApi.sync();
      }
      if (legacyReferral && opt.getAttribute("data-referral")) {
        legacyReferral.value = opt.getAttribute("data-referral");
      }
    } else if (legacyDoctorApi) {
      legacyDoctorApi.sync();
    }
  }
  if (legacyDoctor) {
    legacyDoctor.addEventListener("change", function () {
      if (!doctorEl || !legacyDoctor.value) return;
      doctorEl.value = legacyDoctor.value;
      if (doctorSearchApi) doctorSearchApi.sync();
      doctorEl.dispatchEvent(new Event("change", { bubbles: true }));
    });
  }
  var inactiveModal = document.getElementById("inactive-patient-modal");
  function selectedPatientInactive() {
    if (!patientEl || !patientEl.value) return false;
    var opt = patientEl.options[patientEl.selectedIndex];
    return !!(opt && (opt.getAttribute("data-inactive") === "1" || String(patientEl.value).indexOf("outreach:") === 0));
  }
  function closeInactiveModal() {
    if (!inactiveModal) return;
    inactiveModal.hidden = true;
    inactiveModal.classList.remove("is-open");
    document.body.classList.remove("patient-more-locked");
  }
  function openInactiveModal() {
    if (!inactiveModal) return;
    inactiveModal.hidden = false;
    inactiveModal.classList.add("is-open");
    document.body.classList.add("patient-more-locked");
  }
  if (inactiveModal) {
    inactiveModal.querySelectorAll("[data-inactive-close]").forEach(function (el) {
      el.addEventListener("click", closeInactiveModal);
    });
    document.addEventListener("keydown", function (e) {
      if (e.key === "Escape" && !inactiveModal.hidden) closeInactiveModal();
    });
  }
  var walletLine = document.getElementById("sec-wallet-line");
  var feeFields = document.getElementById("sec-visit-fee-fields");
  var feeResidence = feeFields.querySelector("[name=fee_residence]");
  var feeAmount = feeFields.querySelector("[name=fee_amount]");
  var feeCheck = document.getElementById("sec-visit-fee-check");
  var feeConfirmation = feeCheck.querySelector("input");
  var previousFeeCurrency = "";
  var doctorEl = document.getElementById("doctor_id");
  function faMoney(n) {
    var s = String(Math.abs(n));
    var grouped = "";
    var count = 0;
    var i;
    for (i = s.length - 1; i >= 0; i--) {
      grouped = s.charAt(i) + grouped;
      count++;
      if (count === 3 && i > 0) {
        grouped = "," + grouped;
        count = 0;
      }
    }
    var map = "۰۱۲۳۴۵۶۷۸۹";
    var out = "";
    for (i = 0; i < grouped.length; i++) {
      var ch = grouped.charAt(i);
      out += (ch >= "0" && ch <= "9") ? map.charAt(parseInt(ch, 10)) : ch;
    }
    return out;
  }
  function syncVisitFee() {
    var opt = patientEl.options[patientEl.selectedIndex];
    var selected = opt && opt.value && !selectedPatientInactive();
    feeFields.hidden = feeFields.disabled = !selected;
    feeResidence.value = selected ? opt.getAttribute("data-fee-residence") : "";
    previousFeeCurrency = visitFeeCurrency();
    feeAmount.value = selected ? opt.getAttribute("data-fee-amount") : "";
    window.manaRefreshMoney(feeAmount);
    feeCheck.hidden = feeConfirmation.disabled = !selected;
    feeConfirmation.checked = false;
  }
  function visitFeeCurrency() {
    if (feeResidence.value === "abroad") return "usd";
    if (feeResidence.value === "abroad_gbp") return "gbp";
    if (feeResidence.value === "abroad_eur") return "eur";
    return "toman";
  }
  function visitFeeIsForeignCurrency() {
    return visitFeeCurrency() !== "toman";
  }
  function syncWalletLine() {
    if (!walletLine || !patientEl) return;
    var opt = patientEl.options[patientEl.selectedIndex];
    var raw = opt && !visitFeeIsForeignCurrency() ? opt.getAttribute("data-wallet") : "";
    if (!opt || !opt.value || raw === null || raw === "") {
      walletLine.style.setProperty("display", "none", "important");
      walletLine.textContent = "";
      return;
    }
    var amount = parseInt(raw, 10);
    if (isNaN(amount)) amount = 0;
    var state = amount < 0 ? "بدهکار" : (amount > 0 ? "بستانکار" : "تسویه");
    var sign = amount < 0 ? "−" : "";
    walletLine.textContent = "کیف پول: " + sign + faMoney(amount) + " تومان (" + state + ")";
    walletLine.style.color = amount < 0 ? "#a33b3b" : (amount > 0 ? "#1a7a45" : "");
    walletLine.style.setProperty("display", "block", "important");
  }
  patientEl.addEventListener("change", function(){
    if (selectedPatientInactive()) {
      openInactiveModal();
      patientEl.value = "";
    }
    syncLegacySetup();
    syncVisitFee();
    syncWalletLine();
  });
  feeResidence.addEventListener("change", function(){
    var currency = visitFeeCurrency();
    if (previousFeeCurrency !== currency) {
      feeAmount.value = "";
    }
    previousFeeCurrency = currency;
    feeConfirmation.checked = false;
    window.manaRefreshMoney(feeAmount);
    syncWalletLine();
  });
  feeAmount.addEventListener("input", function(){
    feeConfirmation.checked = false;
  });
  syncVisitFee();
  syncWalletLine();

  var dateView = document.getElementById("sec-date-view");
  var dateEl = document.getElementById("sec-date");
  var timeEl = document.getElementById("sec-time");
  var minuteEl = document.getElementById("sec-minute");
  var slotsEl = document.getElementById("sec-slots");
  var errEl = document.getElementById("sec-error");
  var slotsUrl = ' . json_encode(url('/api/slots')) . ';
  var daysUrl = ' . json_encode(url('/api/availability-days')) . ';
  var selectedTime = (timeEl && timeEl.value) ? timeEl.value : "";
  var pickedHour = hourFromTime(selectedTime);
  if (minuteEl) {
    minuteEl.addEventListener("click", function(e){
      var btn = e.target.closest("[data-minute]");
      if (!btn || btn.hidden || btn.classList.contains("is-blocked")) return;
      Array.prototype.forEach.call(minuteEl.querySelectorAll("[data-minute]"), function(el){
        el.classList.toggle("is-on", el === btn);
      });
      if (pickedHour) applyBookedTime(pickedHour);
    });
  }
  var applyingPrefill = false;
  var refreshTimer = null;

  function pad(n){ return (n < 10 ? "0" : "") + n; }
  function toFa(n){
    return String(n).replace(/[0-9]/g, function(d){ return "۰۱۲۳۴۵۶۷۸۹"[d]; })
      .replace(/[٠-٩]/g, function(d){ return "۰۱۲۳۴۵۶۷۸۹"["٠١٢٣٤٥٦٧٨٩".indexOf(d)]; });
  }
  function faToEn(str){
    var s = (window.manaFaToEn || function(x){ return String(x); })(str);
    return String(s).replace(/[۰-۹]/g, function(d){ return "۰۱۲۳۴۵۶۷۸۹".indexOf(d); })
      .replace(/[٠-٩]/g, function(d){ return "٠١٢٣٤٥٦٧٨٩".indexOf(d); });
  }
  function jalaliToGregorian(text){
    var t = faToEn(text).replace(/-/g,"/").trim();
    var p = t.split("/");
    if (p.length !== 3) return "";
    var jy = parseInt(p[0],10), jm = parseInt(p[1],10), jd = parseInt(p[2],10);
    if (!jy || !jm || !jd) return "";
    var g = jalaali.toGregorian(jy, jm, jd);
    return g.gy + "-" + pad(g.gm) + "-" + pad(g.gd);
  }
  function gregorianToJalaliText(ymd){
    var p = String(ymd).substring(0,10).split("-");
    if (p.length !== 3) return toFa(ymd);
    var j = jalaali.toJalaali(parseInt(p[0],10), parseInt(p[1],10), parseInt(p[2],10));
    return toFa(j.jy + "/" + pad(j.jm) + "/" + pad(j.jd));
  }
  function escHtml(s){
    return String(s).replace(/[&<>"]/g, function(c){
      return { "&": "&amp;", "<": "&lt;", ">": "&gt;", "\"": "&quot;" }[c];
    });
  }
  function availableList(){
    return (availByDoctor[doctorEl.value] || []).map(function(d){ return String(d).substring(0,10); });
  }
  function availableSet(){
    var set = {};
    availableList().forEach(function(d){ set[d] = true; });
    return set;
  }

  function minuteKey(value){
    var match = String(value || "").match(/^(\d{2}):(\d{2})$/);
    return match ? match[2] : "00";
  }
  function hourFromTime(value){
    var match = String(value || "").match(/^(\d{2}):(\d{2})$/);
    return match ? match[1] + ":00" : "";
  }
  function hourPart(value){
    var match = String(value || "").match(/^(\d{2}):(\d{2})$/);
    return match ? match[1] : "";
  }
  function sameHour(a, b){
    var hour = hourPart(a);
    return hour !== "" && hour === hourPart(b);
  }
  function currentMinute(){
    var on = minuteEl && minuteEl.querySelector(".book-minute-btn.is-on");
    var minute = on ? String(on.getAttribute("data-minute") || "") : "00";
    return /^\d{2}$/.test(minute) ? minute : "00";
  }
  function fillMinutes(minutes, prefer){
    if (!minuteEl) return;
    var allowed = null;
    if (minutes && minutes.length) {
      allowed = {};
      minutes.forEach(function(raw){
        var text = String(raw);
        if (/^\d$/.test(text)) text = "0" + text;
        if (/^\d{2}$/.test(text)) allowed[text] = true;
      });
      if (!Object.keys(allowed).length) allowed = null;
    }
    var buttons = minuteEl.querySelectorAll("[data-minute]");
    var any = false;
    Array.prototype.forEach.call(buttons, function(btn){
      var minute = btn.getAttribute("data-minute") || "";
      var ok = !allowed || !!allowed[minute];
      btn.hidden = false;
      btn.classList.toggle("is-blocked", !ok);
      if (ok) {
        any = true;
        btn.removeAttribute("data-note");
        btn.removeAttribute("aria-disabled");
      } else {
        btn.setAttribute("data-note", "غیرقابل انتخاب");
        btn.setAttribute("aria-disabled", "true");
      }
    });
    if (!any) {
      Array.prototype.forEach.call(buttons, function(btn){
        btn.classList.remove("is-blocked");
        btn.removeAttribute("data-note");
        btn.removeAttribute("aria-disabled");
      });
    }
    var keep = prefer && (!allowed || allowed[prefer]) ? prefer : "";
    if (!keep) {
      Array.prototype.forEach.call(buttons, function(btn){
        if (!keep && !btn.classList.contains("is-blocked")) keep = btn.getAttribute("data-minute") || "";
      });
    }
    Array.prototype.forEach.call(buttons, function(btn){
      var minute = btn.getAttribute("data-minute") || "";
      btn.classList.toggle("is-on", minute === keep && !btn.classList.contains("is-blocked"));
    });
  }
  function hourKey(value){
    return hourFromTime(value);
  }
  function paintChosenTime(){
    var readout = document.getElementById("sec-minute-readout");
    var match = String(pickedHour || "").match(/^(\d{2})/);
    if (!match) {
      if (readout) { readout.hidden = true; readout.textContent = ""; }
      return;
    }
    var clock = toFa(match[1] + ":" + currentMinute());
    if (readout) {
      readout.hidden = false;
      readout.textContent = "زمان نوبت: " + clock;
    }
    Array.prototype.forEach.call(slotsEl.querySelectorAll(".slot-btn"), function(btn){
      var chip = btn.querySelector(".hour-chip-time");
      var base = btn.getAttribute("data-base-label") || "";
      if (btn.classList.contains("active")) {
        if (chip) chip.textContent = clock;
        else if (!btn.querySelector(".hour-chip-date")) btn.textContent = clock;
      } else if (base) {
        if (chip) chip.textContent = base;
        else if (!btn.querySelector(".hour-chip-date")) btn.textContent = base;
      }
    });
  }
  function applyBookedTime(hourValue){
    var hour = hourKey(hourValue);
    if (!hour) {
      pickedHour = "";
      timeEl.value = "";
      selectedTime = "";
      paintChosenTime();
      return;
    }
    pickedHour = hour;
    timeEl.value = hour.slice(0, 2) + ":" + currentMinute();
    selectedTime = timeEl.value;
    paintChosenTime();
  }
  function renderSlotButtons(slots, keepTime, emptyMsg, booked){
    booked = booked || [];
    var prev = keepTime ? (timeEl.value || selectedTime) : "";
    if (!keepTime) timeEl.value = "";
    slotsEl.innerHTML = "";
    if (!slots.length && !booked.length) {
      slotsEl.innerHTML = "<span class=\\"muted\\">" + escHtml(emptyMsg || "در این تاریخ درمانگر وقت خالی ندارد") + "</span>";
      return;
    }
    if (!slots.length) {
      var note = document.createElement("span");
      note.className = "muted";
      note.style.flexBasis = "100%";
      note.textContent = emptyMsg || "ساعت خالی در این تاریخ باقی نمانده است";
      slotsEl.appendChild(note);
    }
    function slotRank(value){
      var match = String(value || "").match(/^(\d{2}):(\d{2})$/);
      if (!match) return 9999;
      var hour = parseInt(match[1], 10);
      var minute = parseInt(match[2], 10);
      var rank = hour >= 6 ? hour : hour + 24;
      return rank * 60 + minute;
    }
    var rows = [];
    slots.forEach(function(s){
      var value = typeof s === "string" ? s : (s.value || "");
      rows.push({ kind: "free", slot: s, rank: slotRank(value) });
    });
    booked.forEach(function(item){
      rows.push({ kind: "taken", slot: item, rank: slotRank(item.clock || item.value || "") });
    });
    rows.sort(function(a, b){ return a.rank - b.rank; });
    rows.forEach(function(row){
      if (row.kind === "taken") {
        var item = row.slot;
        var clock = toFa(item.clock || item.label || "");
        var who = item.patient ? String(item.patient) : "";
        var taken = document.createElement("button");
        taken.type = "button";
        taken.className = "slot-btn is-taken" + (item.continuation ? " is-continuation" : "");
        taken.textContent = who ? (clock + " · " + who) : (clock || "پر");
        if (item.continuation) {
          taken.setAttribute("aria-disabled", "true");
          taken.tabIndex = -1;
          taken.setAttribute("data-note", "غیرقابل انتخاب");
          taken.setAttribute("aria-label", (clock || "این ساعت") + "، غیرقابل انتخاب");
          taken.addEventListener("click", function(e){ e.preventDefault(); });
        } else {
          taken.disabled = true;
          taken.title = who ? ("رزرو شده برای " + who) : "این ساعت پر است";
        }
        slotsEl.appendChild(taken);
        return;
      }
      var s = row.slot;
      var value = typeof s === "string" ? s : (s.value || "");
      var label = toFa(typeof s === "string" ? value : (s.label || value));
      var dateLabel = toFa(typeof s === "object" && s.date_label ? s.date_label : "");
      var minutes = (typeof s === "object" && s.minutes && s.minutes.length) ? s.minutes : null;
      var b = document.createElement("button");
      b.type = "button";
      b.className = "slot-btn" + (sameHour(prev, value) ? " active" : "");
      b.setAttribute("data-base-label", label);
      if (minutes) b.setAttribute("data-minutes", minutes.join(","));
      if (dateLabel) {
        var timeElChip = document.createElement("span");
        timeElChip.className = "hour-chip-time";
        timeElChip.textContent = label;
        var dateElChip = document.createElement("span");
        dateElChip.className = "hour-chip-date";
        dateElChip.textContent = dateLabel;
        b.appendChild(timeElChip);
        b.appendChild(dateElChip);
      } else {
        b.textContent = label;
      }
      if (sameHour(prev, value)) {
        fillMinutes(minutes, minuteKey(prev));
        applyBookedTime(value);
      }
      b.onclick = function(){
        Array.prototype.forEach.call(slotsEl.querySelectorAll(".slot-btn"), function(x){ x.classList.remove("active"); });
        b.classList.add("active");
        fillMinutes((b.getAttribute("data-minutes") || "").split(",").filter(Boolean), minuteKey(value));
        applyBookedTime(value);
        errEl.style.display = "none";
      };
      slotsEl.appendChild(b);
    });
  }

  function loadSlots(opts){
    if (window.manaBookingRoomRefresh) window.manaBookingRoomRefresh();
    opts = opts || {};
    if (!opts.keepTime) {
      timeEl.value = "";
      selectedTime = "";
      pickedHour = "";
      paintChosenTime();
    }
    if (!doctorEl.value || !dateEl.value) {
      slotsEl.innerHTML = "<span class=\\"muted\\">ابتدا تاریخ را انتخاب کنید</span>";
      return;
    }
    if (!opts.silent) slotsEl.innerHTML = "در حال بارگذاری...";
    fetch(slotsUrl + "?doctorId=" + encodeURIComponent(doctorEl.value) + "&date=" + encodeURIComponent(dateEl.value) + "&include_past=1")
      .then(function(r){ return r.json(); })
      .then(function(data){
        renderSlotButtons(data.slots || [], !!opts.keepTime, data.message || "", data.booked || []);
      })
      .catch(function(){
        if (!opts.silent) slotsEl.innerHTML = "<span class=\\"muted\\">خطا در دریافت ساعت‌ها</span>";
      });
  }

  function refreshAvailability(opts){
    opts = opts || {};
    if (!doctorEl.value) return Promise.resolve();
    return fetch(daysUrl + "?doctorId=" + encodeURIComponent(doctorEl.value))
      .then(function(r){ return r.json(); })
      .then(function(data){
        availByDoctor[doctorEl.value] = data.days || [];
        if (dateEl.value) loadSlots({ keepTime: true, silent: !!opts.silent });
      })
      .catch(function(){});
  }

  function selectDate(gDate, opts){
    opts = opts || {};
    errEl.style.display = "none";
    var g = String(gDate).substring(0,10);
    if (!doctorEl.value) {
      errEl.textContent = "ابتدا درمانگر را انتخاب کنید.";
      errEl.style.display = "block";
      return;
    }
    var finish = function(){
      var set = availableSet();
      if (!set[g] && !opts.force) {
        dateEl.value = "";
        dateView.value = "";
        errEl.textContent = "این تاریخ برای درمانگر انتخاب‌شده خالی نیست.";
        errEl.style.display = "block";
        loadSlots();
        return;
      }
      dateEl.value = g;
      dateView.value = gregorianToJalaliText(g);
      loadSlots({ keepTime: !!selectedTime || !!timeEl.value || !!opts.keepTime });
    };
    if (!availableSet()[g]) {
      refreshAvailability().then(finish);
      return;
    }
    finish();
  }


  document.addEventListener("focusin", function(ev){
    if (ev.target && ev.target.getAttribute && ev.target.getAttribute("data-jdp") !== null) {
      window.__manaJdpInput = ev.target;
    }
  });
  jalaliDatepicker.startWatch({
    selector: "[data-jdp]",
    time: false,
    hideAfterChange: true,
    showTodayBtn: true,
    showEmptyBtn: true,
    autoReadOnlyInput: true,
    persianDigits: true,
    zIndex: 100000,
    container: "body",
    dayRendering: function(dayOptions, input){
      var field = (input && input.id) ? input : window.__manaJdpInput;
      if (!field || field.id !== "sec-date-view") {
        return {};
      }
      if (!doctorEl.value) {
        return { isValid: false };
      }
      var g = jalaali.toGregorian(dayOptions.year, dayOptions.month, dayOptions.day);
      var key = g.gy + "-" + pad(g.gm) + "-" + pad(g.gd);
      return { isValid: !!availableSet()[key] };
    }
  });

  function applyCalendarValue(){
    var g = jalaliToGregorian(dateView.value);
    if (g) {
      selectDate(g);
      return;
    }
    dateEl.value = "";
    loadSlots();
  }
  dateView.addEventListener("jdp:change", applyCalendarValue);
  dateView.addEventListener("change", applyCalendarValue);

  doctorEl.addEventListener("change", function(){
    if (applyingPrefill) return;
    dateView.value = "";
    dateEl.value = "";
    timeEl.value = "";
    selectedTime = "";
    errEl.style.display = "none";
    var hasDoctor = !!doctorEl.value;
    dateView.disabled = !hasDoctor;
    dateView.placeholder = hasDoctor ? "تاریخ شمسی خالی" : "ابتدا درمانگر را انتخاب کنید";
    loadSlots();
    refreshAvailability();
  });

  document.addEventListener("visibilitychange", function(){
    if (!document.hidden && doctorEl.value) refreshAvailability({ silent: true });
  });
  refreshTimer = setInterval(function(){
    if (document.hidden || !doctorEl.value) return;
    refreshAvailability({ silent: true });
  }, 20000);

  form.addEventListener("submit", function(e){
    function fail(text, field) {
      e.preventDefault();
      window.manaSecretaryFieldError(text, field);
    }
    var patientId = patientEl.value;
    if (selectedPatientInactive() || String(patientId || "").indexOf("outreach:") === 0) {
      e.preventDefault();
      openInactiveModal();
      patientEl.value = "";
      return;
    }
    if (!dateEl.value) return fail("تاریخ نوبت را انتخاب کنید.", dateView);
    if (!timeEl.value) return fail("ساعت نوبت را انتخاب کنید.", slotsEl.querySelector(".slot-btn:not(:disabled)") || slotsEl);
    var roomPick = document.getElementById("sec-room");
    var modePick = form.querySelector("input[name=session_mode]:checked");
    var roomOnline = !!(modePick && modePick.value === "ONLINE");
    if (!roomOnline && roomPick && !roomPick.value) {
      fail("برای جلسه حضوری اتاق را انتخاب کنید.", document.getElementById("sec-room-btn"));
    }
  });

  var repeatEl = document.getElementById("sec-repeat");
  var repeatToggle = document.getElementById("sec-repeat-toggle");
  var repeatInterval = document.getElementById("sec-repeat-interval");
  var repeatBox = document.getElementById("sec-repeat-count");
  var repeatCountEl = document.getElementById("sec-repeat-n");
  var repeatPayment = document.getElementById("sec-repeat-payment");
  var paidScope = document.getElementById("sec-paid-scope");
  var paidCountBox = document.getElementById("sec-paid-count-box");
  var paidCountEl = document.getElementById("sec-paid-count");
  function syncRepeatPayment(){
    if (!repeatPayment || !paidScope || !paidCountBox || !paidCountEl) return;
    var methodEl = document.getElementById("sec-pay-method");
    var enabled = !!(repeatToggle && repeatToggle.checked && methodEl && methodEl.value === "paid");
    var repeatPaymentHint = document.getElementById("sec-repeat-payment-hint");
    if (repeatPaymentHint) repeatPaymentHint.hidden = !enabled;
    paidScope.disabled = !enabled;
    if (!enabled) paidScope.value = "first";
    var digits = String(repeatCountEl ? repeatCountEl.value : "").replace(/[۰-۹]/g, function(d){return String(d.charCodeAt(0) - 1776);}).replace(/[^0-9]/g, "");
    var total = Math.max(2, Math.min(12, Number(digits) || 2));
    paidCountEl.max = String(total);
    var specified = enabled && paidScope.value === "count";
    paidCountEl.disabled = !specified;
    paidCountEl.required = specified;
  }
  function syncRepeat(){
    if (!repeatToggle || !repeatEl || !repeatInterval || !repeatBox) return;
    repeatEl.disabled = !repeatToggle.checked;
    if (repeatCountEl) repeatCountEl.disabled = !repeatToggle.checked;
    var repeatHint = document.getElementById("sec-repeat-hint");
    if (repeatHint) repeatHint.hidden = !repeatToggle.checked;
    syncRepeatPayment();
  }
  if (repeatToggle) repeatToggle.addEventListener("change", syncRepeat);
  if (repeatCountEl) repeatCountEl.addEventListener("input", syncRepeatPayment);
  if (paidScope) paidScope.addEventListener("change", syncRepeatPayment);
  syncRepeat();

  if (doctorEl.value) {
    dateView.disabled = false;
    dateView.placeholder = "تاریخ شمسی خالی";
    if (dateEl.value) dateView.value = gregorianToJalaliText(dateEl.value);
  }

  // پیش‌پر کردن از کلیک روی ساعت آزاد جدول هفت‌روزه: ?tab=new&doctor_id=&date=&time=
  (function applySlotPrefill(){
    var params = new URLSearchParams(window.location.search);
    var preDoctor = (params.get("doctor_id") || doctorEl.value || "").trim();
    var preDate = (params.get("date") || dateEl.value || "").trim();
    var preTime = (params.get("time") || timeEl.value || "").trim();
    if (preTime && preTime.length === 4) preTime = "0" + preTime;
    if (!preDoctor && !preDate && !preTime) {
      if (doctorEl.value) refreshAvailability();
      return;
    }
    applyingPrefill = true;
    if (preDoctor && Array.prototype.some.call(doctorEl.options, function(o){ return o.value === preDoctor; })) {
      if (doctorSearchApi && typeof doctorSearchApi.setValue === "function") {
        doctorSearchApi.setValue(preDoctor, false);
      } else {
        doctorEl.value = preDoctor;
      }
    }
    if (preTime) {
      selectedTime = preTime;
      timeEl.value = preTime;
    }
    if (doctorEl.value) {
      dateView.disabled = false;
      dateView.placeholder = "تاریخ شمسی خالی";
    }
    function finishDate(){
      if (preDate && doctorEl.value) {
        if (preTime) {
          selectedTime = preTime;
          timeEl.value = preTime;
        }
        selectDate(preDate, { force: true, keepTime: true });
        if (preTime) {
          selectedTime = preTime;
          timeEl.value = preTime;
          loadSlots({ keepTime: true });
        }
      } else {
        if (dateEl.value) loadSlots({ keepTime: true });
      }
      applyingPrefill = false;
    }
    if (doctorEl.value) {
      refreshAvailability().then(finishDate);
    } else {
      applyingPrefill = false;
    }
  })();

  var roomEl = document.getElementById("sec-room");
  var roomHint = document.getElementById("sec-room-hint");
  var roomBox = roomEl ? roomEl.closest("[data-appt-room-pick]") : null;
  function syncRoomRule() {
    if (!roomEl) return;
    var picked = form.querySelector("input[name=session_mode]:checked");
    var online = !!(picked && picked.value === "ONLINE");
    roomEl.required = false;
    roomEl.disabled = false;
    roomEl.dispatchEvent(new Event("change", { bubbles: true }));
    if (roomBox) roomBox.hidden = false;
    if (roomHint) {
      roomHint.textContent = online
        ? "برای جلسه آنلاین می‌توانید اتاق یا خارج از کلینیک را انتخاب کنید."
        : "اتاق یا خارج از کلینیک را انتخاب کنید.";
    }
  }
  var payEl = document.getElementById("sec-pay-method");
  var payHint = document.getElementById("sec-pay-hint");
  var receiptBox = document.getElementById("sec-receipt-box");
  var receiptEl = document.getElementById("receipt");
  function syncPayRule() {
    var foreignCurrency = visitFeeIsForeignCurrency();
    if (payEl && payEl.querySelector("[data-foreign-currency]")) {
      Array.prototype.forEach.call(payEl.options, function (option) {
        var foreignOnly = option.hasAttribute("data-foreign-currency");
        option.disabled = option.hidden = foreignOnly !== foreignCurrency;
      });
      if (payEl.selectedIndex < 0 || payEl.options[payEl.selectedIndex].disabled) {
        payEl.value = foreignCurrency ? "unpaid" : "wallet";
      }
    }
    var method = payEl ? payEl.value : "wallet";
    var card = method === "card";
    if (receiptBox) receiptBox.hidden = !card;
    if (receiptEl) {
      receiptEl.required = card;
      receiptEl.disabled = !card;
    }
    syncRepeatPayment();
    if (!payHint) return;
    if (method === "paid") payHint.textContent = "نوبت ثبت می‌شود و پرداخت‌شده به حساب می‌آید.";
    else if (method === "unpaid") payHint.textContent = "نوبت ثبت می‌شود و پرداخت‌نشده می‌ماند.";
    else if (method === "card") payHint.textContent = "فیش کارت به کارت را همین‌جا بارگذاری کنید.";
    else if (method === "later") payHint.textContent = "نوبت ثبت می‌شود و به اندازه مبلغ ویزیت این نوبت از کیف پول کم می‌شود. موجودی می‌تواند منفی شود تا فیش تأیید گردد.";
    else payHint.textContent = "مبلغ حق جلسه از کیف پول مراجع کم می‌شود. اگر موجودی کافی نباشد، نوبت ثبت نمی‌شود.";
  }
  if (payEl) payEl.addEventListener("change", syncPayRule);
  if (patientEl) patientEl.addEventListener("change", syncPayRule);
  feeResidence.addEventListener("change", syncPayRule);
  syncPayRule();
  form.querySelectorAll("input[name=session_mode]").forEach(function (el) {
    el.addEventListener("change", syncRoomRule);
  });
  syncRoomRule();
  syncLegacySetup();
})();
</script>
';

$secretaryBookScripts .= '<script src="' . e(url('/assets/js/booking-assist.js')) . '?v=20261029a"></script>';
