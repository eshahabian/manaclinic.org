<?php
declare(strict_types=1);

require_once __DIR__ . '/appointment_list_helpers.php';
require_once __DIR__ . '/secretary_week_grid.php';
require_once __DIR__ . '/secretary_patient.php';
require_once __DIR__ . '/availability.php';
require_once __DIR__ . '/appointment_session.php';
require_once __DIR__ . '/appointment_cancel.php';

$rows = appointment_list_rows($pdo);
$deskUser = current_user();
$unreadSharedAppointments = [];
if (($deskUser['role'] ?? '') === 'ADMIN' && strtolower((string) ($deskUser['username'] ?? '')) === 'eshahabian') {
    $rows = appointment_shared_notes_annotate($pdo, $rows, (string) $deskUser['id']);
    $unreadSharedAppointments = array_column($rows, '_shared_note_unread', 'id');
}

$searchQ = trim((string) ($_GET['q'] ?? ''));
$searchDay = trim((string) ($_GET['day'] ?? ''));
if ($searchDay !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $searchDay)) {
    $searchDay = '';
}
$searchJalali = '';
if ($searchDay !== '') {
    [$gy, $gm, $gd] = array_map('intval', explode('-', $searchDay));
    if ($gy > 0 && $gm > 0 && $gd > 0) {
        [$jy, $jm, $jd] = gregorian_to_jalali($gy, $gm, $gd);
        $searchJalali = $jy . '/' . $jm . '/' . $jd;
    }
}
$filterActive = $searchQ !== '' || $searchDay !== '';
$filterHintParts = [];
if ($searchQ !== '') {
    $filterHintParts[] = 'نام «' . $searchQ . '»';
}
if ($searchDay !== '') {
    $filterHintParts[] = 'تاریخ ' . to_jalali_label($searchDay);
}
$filterHint = implode(' · ', $filterHintParts);

$upcoming = [];
$reservations = [];
$done = [];
$cancelled = [];
$unpaid = [];
$unpaidSince = jalali_ymd(1405, 10, 1);
$now = time();
foreach ($rows as $row) {
    $status = (string) ($row['status'] ?? '');
    $start = strtotime((string) ($row['starts_at'] ?? '')) ?: 0;
    if ($status === 'CONFIRMED' && $start > 0 && $start < $now) {
        // Desk status follows the appointment time; the database is finalized
        // after the session ends so the online call is not interrupted.
        $status = 'COMPLETED';
        $row['status'] = $status;
    }
    if ($status === 'CANCELLED') {
        $cancelled[] = $row;
    } elseif (in_array($status, ['PENDING_APPROVAL', 'PENDING_PAYMENT'], true)) {
        $reservations[] = $row;
    } elseif ($status === 'COMPLETED') {
        $done[] = $row;
    } else {
        $upcoming[] = $row;
    }
    if (in_array($status, ['CONFIRMED', 'COMPLETED'], true)
        && (string) ($row['pay_status'] ?? '') !== 'PAID'
        && substr((string) ($row['starts_at'] ?? ''), 0, 10) >= $unpaidSince) {
        $unpaid[] = $row;
    }
}
$currentMonth = jalali_current_month_meta();
$monthCount = static fn(array $appointments): int => count(
    appointments_in_jalali_month($appointments, $currentMonth['year'], $currentMonth['month'])
);
$countTitle = 'تعداد نوبت‌ها در ' . $currentMonth['label'];
usort($reservations, static fn(array $a, array $b): int => strcmp((string) ($a['starts_at'] ?? ''), (string) ($b['starts_at'] ?? '')));
usort($upcoming, static fn(array $a, array $b): int => strcmp((string) $a['starts_at'], (string) $b['starts_at']));
usort($done, static fn(array $a, array $b): int => strcmp((string) $b['starts_at'], (string) $a['starts_at']));
usort($cancelled, static fn(array $a, array $b): int => strcmp((string) $b['starts_at'], (string) $a['starts_at']));
usort($unpaid, static fn(array $a, array $b): int => strcmp((string) ($a['starts_at'] ?? ''), (string) ($b['starts_at'] ?? '')));

$reservationsFiltered = appointment_list_apply_search($reservations, $searchQ, $searchDay);
$upcomingFiltered = appointment_list_apply_search($upcoming, $searchQ, $searchDay);
$doneFiltered = appointment_list_apply_search($done, $searchQ, $searchDay);
$cancelledFiltered = appointment_list_apply_search($cancelled, $searchQ, $searchDay);
$unpaidFiltered = appointment_list_apply_search($unpaid, $searchQ, $searchDay);

$tabParam = trim((string) ($_GET['tab'] ?? ''));
if ($tabParam === 'reserved') {
    $tabParam = 'reservations';
}
$binderInitial = in_array($tabParam, ['new', 'reservations', 'upcoming', 'unpaid', 'done', 'cancelled'], true) ? $tabParam : 'upcoming';

$doctors = secretary_active_doctors($pdo);
$weekDoctorId = trim((string) ($_GET['doctor_id'] ?? ''));
$doctorIds = [];
foreach ($doctors as $d) {
    $id = trim((string) ($d['id'] ?? ''));
    if ($id !== '') {
        $doctorIds[$id] = true;
    }
}
if ($weekDoctorId === '' || !isset($doctorIds[$weekDoctorId])) {
    // اگر از قبل درمانگری در نشست مانده، همان را نگه دار؛ وگرنه اول فهرست.
    $sessionDoctor = trim((string) ($_SESSION['appointments_week_doctor_id'] ?? ''));
    if ($sessionDoctor !== '' && isset($doctorIds[$sessionDoctor])) {
        $weekDoctorId = $sessionDoctor;
    } else {
        $weekDoctorId = (string) (($doctors[0]['id'] ?? '') ?: '');
    }
}
if ($weekDoctorId !== '') {
    $_SESSION['appointments_week_doctor_id'] = $weekDoctorId;
}
$weekSchedule = $weekDoctorId !== '' ? secretary_week_schedule($pdo, $weekDoctorId, $rows, 7) : [];

$secretaryBookEmbedded = true;
require __DIR__ . '/../pages/secretary/book.php';

$appointmentsDeskNext = $appointmentsDeskNext ?? '/secretary/appointments';
$deskAction = url($appointmentsDeskNext);

ob_start();
?>
<link rel="stylesheet" href="/assets/vendor/jalali/jalalidatepicker.min.css">
<div class="appt-desk">
<h1 class="appt-desk-title">نوبت‌ها</h1>
<?php
require_once __DIR__ . '/clinic_excel_reports.php';
$showExcelReport = clinic_excel_reports_allowed($deskUser);
$showDeleteAll = !empty($appointmentsDeskAdminTools);
?>
<?php if ($showExcelReport || $showDeleteAll): ?>
  <div class="appt-toolbar appt-desk-tools">
    <?php if ($showExcelReport): ?>
      <a class="btn btn-outline" href="<?= e(url('/staff/excel-reports?type=doctor')) ?>" data-excel-report="context" aria-haspopup="dialog">خروجی اکسل نوبت‌ها</a>
    <?php endif; ?>
    <?php if ($showDeleteAll): ?>
      <button type="button" class="btn btn-outline appt-delete-trigger" id="open-delete-all-appointments" aria-haspopup="dialog">حذف همه نوبت‌ها</button>
    <?php endif; ?>
  </div>
<?php endif; ?>
<p class="muted appt-desk-lead" style="margin-top:.35rem;font-size:.9rem">نوبت جدید را از تب صورتی ثبت کنید. رزروهای موقت در «لیست رزرو» و نوبت‌های قطعی در «نوبت‌های پیش‌رو» هستند.</p>
<?php if ($showDeleteAll): ?>
  <dialog class="secretary-validation-dialog appt-delete-dialog" id="delete-all-appointments-dialog" dir="rtl" aria-labelledby="delete-all-appointments-title" aria-describedby="delete-all-appointments-warning">
    <h2 id="delete-all-appointments-title">حذف همه نوبت‌ها</h2>
    <p id="delete-all-appointments-warning">همه نوبت‌ها و پرداخت‌های مربوط به آن‌ها برای همیشه حذف می‌شوند.</p>
    <form method="post" action="<?= e(url('/admin/appointments')) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="delete_all">
      <input type="hidden" name="confirmation" value="">
      <div data-delete-captcha hidden>
        <label class="label" for="appointments-delete-captcha">پاسخ کپچا <bdi dir="ltr" data-delete-question></bdi></label>
        <input id="appointments-delete-captcha" name="captcha" class="input" type="text" inputmode="numeric" maxlength="2" autocomplete="off" disabled>
      </div>
      <p data-delete-status role="status"></p>
      <p data-delete-timer hidden>زمان باقی‌مانده برای انصراف <bdi></bdi> ثانیه</p>
      <div class="appt-delete-actions">
        <button type="button" class="btn btn-outline" data-delete-cancel autofocus>انصراف</button>
        <button type="submit" class="btn btn-danger" data-delete-arm disabled>شروع شمارش معکوس</button>
      </div>
    </form>
  </dialog>
  <script>
  (() => {
    const trigger = document.getElementById("open-delete-all-appointments");
    const dialog = document.getElementById("delete-all-appointments-dialog");
    if (typeof dialog.showModal !== "function") return;
    const form = dialog.querySelector("form");
    const captcha = form.elements.namedItem("captcha");
    const confirmation = form.elements.namedItem("confirmation");
    const captchaGroup = dialog.querySelector("[data-delete-captcha]");
    const question = dialog.querySelector("[data-delete-question]");
    const status = dialog.querySelector("[data-delete-status]");
    const timer = dialog.querySelector("[data-delete-timer]");
    const seconds = timer.querySelector("bdi");
    const arm = dialog.querySelector("[data-delete-arm]");
    const cancel = dialog.querySelector("[data-delete-cancel]");
    const format = new Intl.NumberFormat("fa-IR");
    let generation = 0;
    let ticking;
    let submitting = false;

    async function request(action) {
      const body = new URLSearchParams(new FormData(form));
      body.set("action", action);
      if (action !== "arm_delete_all") body.delete("captcha");
      const response = await fetch(form.getAttribute("action"), {
        method: "POST",
        headers: { Accept: "application/json" },
        body,
        keepalive: action === "cancel_delete_all"
      });
      if (!response.headers.get("content-type")?.includes("application/json")) {
        throw new Error("پاسخ سرور دریافت نشد. صفحه را تازه کنید.");
      }
      return response.json();
    }

    trigger.addEventListener("click", async () => {
      const attempt = ++generation;
      form.reset();
      confirmation.value = "";
      captcha.disabled = true;
      captchaGroup.hidden = timer.hidden = arm.hidden = true;
      arm.disabled = true;
      status.textContent = "در حال دریافت کپچا…";
      dialog.showModal();
      try {
        const result = await request("prepare_delete_all");
        if (attempt !== generation || !dialog.open) return;
        if (!result.ok) throw new Error(result.error);
        confirmation.value = result.confirmation;
        question.textContent = result.question;
        captchaGroup.hidden = arm.hidden = false;
        arm.disabled = captcha.disabled = false;
        captcha.required = true;
        status.textContent = "";
        captcha.focus();
      } catch (error) {
        if (attempt === generation && dialog.open) {
          status.textContent = error.message || "کپچا دریافت نشد. دوباره تلاش کنید.";
        }
      }
    });

    form.addEventListener("submit", async (event) => {
      event.preventDefault();
      if (arm.disabled || captcha.disabled || !confirmation.value) return;
      const attempt = generation;
      arm.disabled = true;
      try {
        const result = await request("arm_delete_all");
        if (attempt !== generation || !dialog.open) return;
        if (!result.ok) {
          status.textContent = result.error;
          captcha.select();
          arm.disabled = false;
          return;
        }
        captcha.disabled = captchaGroup.hidden = arm.hidden = true;
        status.textContent = "برای توقف حذف، «انصراف» را بزنید.";
        timer.hidden = false;
        cancel.focus();
        const deadline = performance.now() + result.delay_seconds * 1000;
        function tick() {
          if (!dialog.open || attempt !== generation) return;
          const remaining = Math.ceil((deadline - performance.now()) / 1000);
          if (remaining > 0) {
            seconds.textContent = format.format(remaining);
            ticking = setTimeout(tick, 100);
            return;
          }
          submitting = true;
          cancel.disabled = true;
          timer.hidden = true;
          status.textContent = "در حال حذف نوبت‌ها…";
          form.submit();
        }
        tick();
      } catch {
        if (attempt !== generation || !dialog.open) return;
        status.textContent = "ارتباط برقرار نشد. پنجره را ببندید و دوباره باز کنید.";
      }
    });

    cancel.addEventListener("click", () => dialog.close());
    dialog.addEventListener("cancel", (event) => { if (submitting) event.preventDefault(); });
    dialog.addEventListener("click", (event) => {
      if (event.target === dialog && !submitting) dialog.close();
    });
    dialog.addEventListener("close", () => {
      generation++;
      clearTimeout(ticking);
      if (confirmation.value && !submitting) request("cancel_delete_all").catch(() => {});
    });
  })();
  </script>
<?php endif; ?>

<style>
.appt-desk-tools { justify-content: space-between; }
.appt-delete-trigger { color: var(--danger); }
.appt-delete-actions { display: flex; flex-wrap: wrap; gap: .5rem; justify-content: space-between; }
.appt-delete-dialog [data-delete-captcha]:not([hidden]) ~ .appt-delete-actions { margin-top: .5rem; }
.appt-delete-dialog [data-delete-status]:empty { display: none; }
.binder-tab-unpaid { background-color: #f3c4c4; color: #6a1f1f; }
.binder-tab-unpaid.is-active { color: #b33a3a; }
.appt-desk > .binder-tile > .binder-tabs { flex-wrap: wrap; }
.appt-desk > .binder-tile > .binder-tabs > .binder-tab {
  font-size: .96rem;
  height: 42.4px;
  padding: 6.2px 8.2px;
}
.appt-desk > .binder-tile > .binder-tabs > .binder-tab.is-active {
  height: calc(42.4px + 4mm);
}
.appt-desk > .binder-tile > .binder-tabs > .binder-tab .binder-tab-count {
  min-width: 1.2rem;
  margin-right: .2rem;
  padding: 0 .264rem;
  font-size: .855rem;
}
.appt-unpaid-row { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .75rem; padding: .85rem 1rem; }
.appt-unpaid-summary { display: flex; flex-wrap: wrap; align-items: center; gap: .45rem .7rem; min-width: 0; }
.appt-unpaid-row form { margin: 0; }
@media (max-width: 767px) {
  .appt-desk > .binder-tile > .binder-tabs { flex-wrap: wrap; }
}
</style>
<div class="binder-tile" data-binder-tabs data-binder-hash="0" data-binder-initial="<?= e($binderInitial) ?>" data-binder-tone="<?= e($binderInitial) ?>" data-room-choices="<?= e(secretary_room_choices_json()) ?>" style="margin-top:1.5rem">
  <div class="binder-tabs" role="tablist" aria-label="دسته‌بندی نوبت‌ها">
    <button type="button" class="binder-tab binder-tab-new<?= $binderInitial === 'new' ? ' is-active' : '' ?>" role="tab" data-binder-tab="new" data-binder-tone="new" aria-selected="<?= $binderInitial === 'new' ? 'true' : 'false' ?>">
      نوبت جدید
    </button>
    <button type="button" class="binder-tab binder-tab-reservations<?= $binderInitial === 'reservations' ? ' is-active' : '' ?>" role="tab" data-binder-tab="reservations" data-binder-tone="reservations" aria-selected="<?= $binderInitial === 'reservations' ? 'true' : 'false' ?>">
      لیست رزرو <span class="binder-tab-count" title="<?= e($countTitle) ?>"><?= $monthCount($reservations) ?></span>
      <?= in_array(true, array_column($reservationsFiltered, '_shared_note_unread'), true) ? appointment_shared_note_dot() : '' ?>
    </button>
    <button type="button" class="binder-tab binder-tab-appts<?= $binderInitial === 'upcoming' ? ' is-active' : '' ?>" role="tab" data-binder-tab="upcoming" data-binder-tone="appts" aria-selected="<?= $binderInitial === 'upcoming' ? 'true' : 'false' ?>">
      نوبت‌های پیش‌رو <span class="binder-tab-count" title="<?= e($countTitle) ?>"><?= $monthCount($upcoming) ?></span>
      <?= in_array(true, array_column($upcomingFiltered, '_shared_note_unread'), true) ? appointment_shared_note_dot() : '' ?>
    </button>
    <button type="button" class="binder-tab binder-tab-archive<?= $binderInitial === 'done' ? ' is-active' : '' ?>" role="tab" data-binder-tab="done" data-binder-tone="archive" aria-selected="<?= $binderInitial === 'done' ? 'true' : 'false' ?>">
      نوبت‌های انجام‌شده <span class="binder-tab-count" title="<?= e($countTitle) ?>"><?= $monthCount($done) ?></span>
      <?= in_array(true, array_column($doneFiltered, '_shared_note_unread'), true) ? appointment_shared_note_dot() : '' ?>
    </button>
    <button type="button" class="binder-tab binder-tab-cancelled<?= $binderInitial === 'cancelled' ? ' is-active' : '' ?>" role="tab" data-binder-tab="cancelled" data-binder-tone="cancelled" aria-selected="<?= $binderInitial === 'cancelled' ? 'true' : 'false' ?>">
      نوبت‌های لغو شده <span class="binder-tab-count" title="<?= e($countTitle) ?>"><?= $monthCount($cancelled) ?></span>
      <?= in_array(true, array_column($cancelledFiltered, '_shared_note_unread'), true) ? appointment_shared_note_dot() : '' ?>
    </button>
    <button type="button" class="binder-tab binder-tab-unpaid<?= $binderInitial === 'unpaid' ? ' is-active' : '' ?>" role="tab" data-binder-tab="unpaid" data-binder-tone="unpaid" aria-selected="<?= $binderInitial === 'unpaid' ? 'true' : 'false' ?>">
      نوبت‌های پرداخت‌نشده <span class="binder-tab-count" title="<?= e($countTitle) ?>"><?= $monthCount($unpaid) ?></span>
    </button>
  </div>
  <div class="binder-body">
    <section class="binder-panel<?= $binderInitial === 'new' ? ' is-active' : '' ?>" data-binder-panel="new" role="tabpanel"<?= $binderInitial === 'new' ? '' : ' hidden' ?>>
      <?= $secretaryBookFormHtml ?? '' ?>
    </section>
    <section class="binder-panel<?= $binderInitial === 'reservations' ? ' is-active' : '' ?>" data-binder-panel="reservations" role="tabpanel"<?= $binderInitial === 'reservations' ? '' : ' hidden' ?>>
      <p class="muted" style="margin:0 0 .85rem;font-size:.9rem">رزروهای زمان‌بندی‌شده تا زمان شروع جلسه موقت می‌مانند. با «پرداخت شد»، همان جلسه قطعی و پیامک تأیید برای مراجعه‌کننده ارسال می‌شود.</p>
      <?= appointment_search_form_html($deskAction, 'reservations', $searchQ, $searchDay, $searchJalali, $filterActive, 'rs', 'نام مراجعه‌کننده یا درمانگر…', appointment_search_name_choices($reservations)) ?>
      <?php
        $appointmentList = $filterActive ? $reservationsFiltered : $reservations;
        $appointmentEmpty = 'درخواست رزروی در انتظار نیست.';
        $appointmentsDeskNext = ($appointmentsDeskNext ?? '/secretary/appointments');
        $holdNext = $appointmentsDeskNext . (str_contains($appointmentsDeskNext, '?') ? '&' : '?') . 'tab=reservations';
        $savedDeskNext = $appointmentsDeskNext;
        $appointmentsDeskNext = $holdNext;
        $appointmentReservationView = true;
        $appointmentCardScope = 'reserve-';
        require __DIR__ . '/secretary_appointment_cards.php';
        $appointmentReservationView = false;
        unset($appointmentCardScope);
        $appointmentsDeskNext = $savedDeskNext;
      ?>
    </section>
    <section class="binder-panel<?= $binderInitial === 'upcoming' ? ' is-active' : '' ?>" data-binder-panel="upcoming" role="tabpanel"<?= $binderInitial === 'upcoming' ? '' : ' hidden' ?>>
      <?= appointment_search_form_html($deskAction, 'upcoming', $searchQ, $searchDay, $searchJalali, $filterActive, 'up', 'نام مراجعه‌کننده یا درمانگر…', appointment_search_name_choices($upcoming)) ?>
      <?php if ($filterActive): ?>
        <p class="muted" style="margin:0 0 .85rem;font-size:.85rem">
          نتیجه: <?= e($filterHint) ?> — <?= to_fa_digits((string) count($upcomingFiltered)) ?> نوبت
        </p>
      <?php else: ?>
        <form method="get" action="<?= e($deskAction) ?>" class="sec-week-doctor-pick" id="sec-week-doctor-form" style="display:flex;flex-wrap:wrap;gap:.55rem;align-items:end;margin:1.25rem 0 1rem">
          <input type="hidden" name="tab" value="upcoming">
          <div style="flex:1;min-width:12rem">
            <label class="label" for="week_doctor_id">درمانگر (جدول هفت‌روزه)</label>
            <select class="input" name="doctor_id" id="week_doctor_id" data-week-doctor-pick>
              <?php foreach ($doctors as $d): ?>
                <option value="<?= e((string) $d['id']) ?>"<?= $weekDoctorId === (string) $d['id'] ? ' selected' : '' ?>>
                  <?= e((string) ($d['name'] ?? '')) ?><?= !empty($d['specialty']) ? ' — ' . e((string) $d['specialty']) : '' ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
        </form>
        <p class="muted" style="margin:0 0 .85rem;font-size:.85rem">هفت روز آینده · سبز پررنگ = نوبت پرداخت‌شده · قرمز = نوبت قطعی با پرداخت باز · نارنجی = رزرو موقت · ساعت آزاد = کلیک برای رزرو</p>
        <?php if ($weekDoctorId === ''): ?>
          <p class="muted">درمانگری برای نمایش یافت نشد.</p>
        <?php else: ?>
          <?= secretary_week_grid_html($weekSchedule, $weekDoctorId, $deskAction, $appointmentsDeskNext, $unreadSharedAppointments) ?>
        <?php endif; ?>
        <h2 class="binder-sub">نوبت‌های قطعی آینده</h2>
      <?php endif; ?>
      <?php if ($upcomingFiltered === []): ?>
        <p class="muted binder-empty">نوبت قطعی برای آینده پیدا نشد.</p>
      <?php else: ?>
        <?php
          $appointmentReservationView = true;
          $appointmentCardScope = 'upcoming-';
          $appointmentStayTab = 'upcoming';
          $appointmentEmpty = 'نوبت قطعی برای آینده پیدا نشد.';
        ?>
        <?php foreach (group_appointments_by_jalali_month($upcomingFiltered, false)['months'] as $month): ?>
          <?php if ($month['items'] === []) { continue; } ?>
          <h2 class="binder-sub"><?= e($month['label']) ?></h2>
          <?php $appointmentList = $month['items']; require __DIR__ . '/secretary_appointment_cards.php'; ?>
        <?php endforeach; ?>
        <?php
          $appointmentReservationView = false;
          unset($appointmentCardScope, $appointmentStayTab);
        ?>
      <?php endif; ?>
    </section>
    <section class="binder-panel<?= $binderInitial === 'unpaid' ? ' is-active' : '' ?>" data-binder-panel="unpaid" role="tabpanel"<?= $binderInitial === 'unpaid' ? '' : ' hidden' ?>>
      <p class="muted" style="margin:0 0 .85rem;font-size:.9rem">نوبت‌های رزرو نهایی یا انجام‌شده از <?= e(to_jalali_label($unpaidSince)) ?> به بعد که هنوز پرداخت نشده‌اند.</p>
      <?= appointment_search_form_html($deskAction, 'unpaid', $searchQ, $searchDay, $searchJalali, $filterActive, 'un', 'نام مراجعه‌کننده یا درمانگر…', appointment_search_name_choices($unpaid)) ?>
      <?php if ($filterActive): ?>
        <p class="muted" style="margin:0 0 .85rem;font-size:.85rem">
          نتیجه: <?= e($filterHint) ?> — <?= to_fa_digits((string) count($unpaidFiltered)) ?> نوبت
        </p>
      <?php endif; ?>
      <?php if ($unpaidFiltered === []): ?>
        <p class="muted binder-empty"><?= $filterActive ? 'با این جستجو نوبت پرداخت‌نشده‌ای پیدا نشد.' : 'نوبت پرداخت‌نشده‌ای نیست.' ?></p>
      <?php else: ?>
        <?php
          $unpaidNext = $appointmentsDeskNext . (str_contains($appointmentsDeskNext, '?') ? '&' : '?') . 'tab=unpaid';
        ?>
        <div class="stack">
          <?php foreach ($unpaidFiltered as $unpaidRow): ?>
            <?php
              $unpaidStatus = appointment_row_status_label($unpaidRow);
              if (function_exists('appointment_is_done') && appointment_is_done($unpaidRow) && in_array($unpaidStatus, ['رزرو شده', 'رزرو نهایی'], true)) {
                  $unpaidStatus = 'انجام شده';
              } elseif ($unpaidStatus === 'رزرو شده') {
                  $unpaidStatus = 'رزرو نهایی';
              }
              $unpaidPay = function_exists('appointment_reservation_payment_label')
                  ? appointment_reservation_payment_label($unpaidRow)
                  : 'پرداخت نشده';
              if ($unpaidPay === '' || $unpaidPay === 'در انتظار') {
                  $unpaidPay = 'پرداخت نشده';
              }
            ?>
            <div class="panel appt-unpaid-row">
              <div class="appt-unpaid-summary">
                <strong><?= e((string) ($unpaidRow['patient_name'] ?? '')) ?></strong>
                <span class="muted"><?= e((string) ($unpaidRow['doctor_name'] ?? '')) ?></span>
                <span><?= e(format_fa_datetime((string) ($unpaidRow['starts_at'] ?? ''))) ?></span>
                <span class="badge"><?= e($unpaidStatus) ?></span>
                <span class="badge"><?= e($unpaidPay) ?></span>
              </div>
              <form method="post" action="<?= e(url('/secretary/appointments')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="mark_unpaid_paid">
                <input type="hidden" name="appointment_id" value="<?= e((string) ($unpaidRow['id'] ?? '')) ?>">
                <input type="hidden" name="next" value="<?= e($unpaidNext) ?>">
                <button type="submit" class="btn btn-primary btn-sm">پرداخت شد</button>
              </form>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>
    <section class="binder-panel<?= $binderInitial === 'done' ? ' is-active' : '' ?>" data-binder-panel="done" role="tabpanel"<?= $binderInitial === 'done' ? '' : ' hidden' ?>>
      <p class="muted" style="margin:0 0 .85rem;font-size:.9rem">نوبت‌های برگزارشده یا گذشته.</p>
      <?= appointment_search_form_html($deskAction, 'done', $searchQ, $searchDay, $searchJalali, $filterActive, 'dn', 'نام مراجعه‌کننده یا درمانگر…', appointment_search_name_choices($done)) ?>
      <?php if ($filterActive): ?>
        <p class="muted" style="margin:0 0 .85rem;font-size:.85rem">
          نتیجه: <?= e($filterHint) ?> — <?= to_fa_digits((string) count($doneFiltered)) ?> نوبت
        </p>
      <?php endif; ?>
      <?php
        $appointmentList = $doneFiltered;
        $appointmentEmpty = $filterActive ? 'با این جستجو نوبت انجام‌شده‌ای پیدا نشد.' : 'نوبت انجام‌شده‌ای نیست.';
        $appointmentDoneView = true;
        require __DIR__ . '/secretary_appointment_cards.php';
        $appointmentDoneView = false;
      ?>
    </section>
    <section class="binder-panel<?= $binderInitial === 'cancelled' ? ' is-active' : '' ?>" data-binder-panel="cancelled" role="tabpanel"<?= $binderInitial === 'cancelled' ? '' : ' hidden' ?>>
      <p class="muted" style="margin:0 0 .85rem;font-size:.9rem">نوبت‌هایی که لغو شده‌اند.</p>
      <?= appointment_search_form_html($deskAction, 'cancelled', $searchQ, $searchDay, $searchJalali, $filterActive, 'cn', 'نام مراجعه‌کننده یا درمانگر…', appointment_search_name_choices($cancelled)) ?>
      <?php if ($filterActive): ?>
        <p class="muted" style="margin:0 0 .85rem;font-size:.85rem">
          نتیجه: <?= e($filterHint) ?> — <?= to_fa_digits((string) count($cancelledFiltered)) ?> نوبت
        </p>
      <?php endif; ?>
      <?php
        $appointmentList = $cancelledFiltered;
        $appointmentEmpty = $filterActive ? 'با این جستجو نوبت لغوشده‌ای پیدا نشد.' : 'نوبت لغوشده‌ای نیست.';
        $appointmentCancelledView = true;
        require __DIR__ . '/secretary_appointment_cards.php';
        $appointmentCancelledView = false;
      ?>
    </section>
  </div>
</div>
</div>
<?php
$appointmentsDeskHtml = ob_get_clean();
$appointmentsDeskScripts = '<script src="' . e(url('/assets/js/binder-tabs.js')) . '?v=20260920a"></script>'
    . appointment_search_datepicker_script(['rs', 'up', 'un', 'dn', 'cn'])
    . ($secretaryBookScripts ?? '')
    . '<script>
(function(){
  var sel = document.getElementById("week_doctor_id");
  var form = document.getElementById("sec-week-doctor-form");
  if (!sel || !form) return;
  var base = form.getAttribute("action") || "";
  function goDoctor(id){
    id = String(id || "").trim();
    if (!id || !base) return;
    var url = base + (base.indexOf("?") >= 0 ? "&" : "?") + "tab=upcoming&doctor_id=" + encodeURIComponent(id);
    if (window.location.href.split("#")[0] === url) return;
    window.location.assign(url);
  }
  if (window.enhanceSearchSelect) {
    enhanceSearchSelect(sel, { placeholder: "جستجو یا انتخاب درمانگر" });
  }
  sel.addEventListener("change", function(){
    goDoctor(sel.value);
  });
})();
</script>';
