<?php
declare(strict_types=1);
require_once __DIR__ . '/user_cleanup.php';
require_once __DIR__ . '/appointment_cancel.php';
require_once __DIR__ . '/appointment_payment.php';
require_once __DIR__ . '/patient_fee.php';
if (!function_exists('appointment_session_mode_badge_html') && is_file(__DIR__ . '/appointment_session.php')) {
    require_once __DIR__ . '/appointment_session.php';
}

/** @var array $appointmentList */
/** @var string $appointmentEmpty */

$appointmentList = $appointmentList ?? [];
$appointmentEmpty = $appointmentEmpty ?? 'نوبتی نیست.';
$deskNext = $appointmentsDeskNext ?? '/secretary/appointments';
$appointmentDoneView = !empty($appointmentDoneView);
$appointmentReservationView = !empty($appointmentReservationView);
$appointmentCancelledView = !empty($appointmentCancelledView);
if (!function_exists('appointment_reservation_payment_label')) {
    function appointment_reservation_payment_label(array $row): string
    {
        if ((string) ($row['pay_status'] ?? '') === 'PAID') {
            return 'پرداخت شده';
        }
        if (function_exists('appointment_payment_awaiting_receipt_review') && appointment_payment_awaiting_receipt_review($row)) {
            return 'فیش ارسال شد — منتظر تأیید منشی';
        }
        if ((string) ($row['pay_status'] ?? '') === 'FAILED') {
            return 'ناموفق';
        }

        return 'پرداخت نشده';
    }
}
if (!function_exists('appointment_reservation_status_key')) {
    function appointment_reservation_status_key(array $row): string
    {
        $label = appointment_row_status_label($row);
        return match ($label) {
            'رزرو موقت' => 'temp',
            'رزرو شده', 'رزرو نهایی' => 'reserved',
            'ارسال درخواست' => 'request',
            default => 'review',
        };
    }
}
if (!function_exists('appointment_reservation_payment_key')) {
    function appointment_reservation_payment_key(array $row): string
    {
        $label = appointment_reservation_payment_label($row);
        return match ($label) {
            'پرداخت شده' => 'paid',
            'فیش ارسال شد — منتظر تأیید منشی' => 'receipt',
            'ناموفق' => 'failed',
            default => 'unpaid',
        };
    }
}
if (!function_exists('appointment_reservation_room_label')) {
    function appointment_reservation_room_label(array $row): string
    {
        $roomShown = (int) ($row['room_no'] ?? 0);
        if ($roomShown > 0) {
            return function_exists('clinic_room_label') ? clinic_room_label($roomShown) : ('اتاق ' . to_fa_digits((string) $roomShown));
        }
        if (function_exists('appointment_is_online_mode') && appointment_is_online_mode($row)) {
            return 'آنلاین، بدون اتاق';
        }

        return 'ثبت نشده';
    }
}
?>
<?php if (!$appointmentList): ?>
  <p class="muted binder-empty"><?= e($appointmentEmpty) ?></p>
<?php else: ?>
  <div class="stack">
    <?php foreach ($appointmentList as $a): ?>
      <?php
        $canConfirmPay = function_exists('appointment_staff_can_mark_paid')
            ? appointment_staff_can_mark_paid($a)
            : appointment_payment_can_upload_receipt($a);
        $openHold = function_exists('appointment_is_open_hold') && appointment_is_open_hold($a);
        $displayStatus = appointment_row_status_label($a);
        $modeId = 'mode-' . ($appointmentCardScope ?? '') . (string) ($a['id'] ?? '');
        $hideReservedStatus = $appointmentDoneView
            && function_exists('appointment_status_label_is_reserved')
            && appointment_status_label_is_reserved($displayStatus);
        $receiptNext = $deskNext;
        if ($appointmentDoneView && function_exists('secretary_appointment_stay_next')) {
            $receiptNext = secretary_appointment_stay_next($deskNext, 'done', null, (string) ($a['id'] ?? ''));
        }
      ?>
      <?php
        $appointmentTone = '';
      ?>
      <div class="panel appt-card<?= $appointmentReservationView ? ' appt-card--reserve' : '' ?><?= $appointmentTone !== '' ? ' appt-card--tone-' . $appointmentTone : '' ?>" data-appt="<?= e((string) ($a['id'] ?? '')) ?>">
        <?php if ($appointmentReservationView): ?>
        <?php
          $startsAt = (string) ($a['starts_at'] ?? '');
          $dateLabel = $startsAt !== '' ? to_jalali_label(substr($startsAt, 0, 10)) : '—';
          $timeLabel = $startsAt !== '' ? format_fa_time($startsAt) : '—';
          $modeNow = appointment_normalize_session_mode((string) ($a['session_mode'] ?? 'IN_PERSON'));
          $modeLabel = appointment_session_mode_label($modeNow);
          $roomNow = (int) ($a['room_no'] ?? 0);
          $roomLabel = appointment_reservation_room_label($a);
          $statusKey = appointment_reservation_status_key($a);
          $payKey = appointment_reservation_payment_key($a);
          $payLabel = appointment_reservation_payment_label($a);
          $staffNote = trim((string) ($a['staff_payment_note'] ?? ''));
          if ($staffNote === 'پرداخت بعدی؛ تکرار نوبت') {
              $staffNote = '';
          }
          $apptId = (string) ($a['id'] ?? '');
          $ts = $startsAt !== '' ? (strtotime(str_replace('T', ' ', $startsAt)) ?: 0) : 0;
          $dateJalali = '';
          if ($ts > 0) {
              [$jy, $jm, $jd] = gregorian_to_jalali((int) date('Y', $ts), (int) date('n', $ts), (int) date('j', $ts));
              $dateJalali = sprintf('%04d/%02d/%02d', $jy, $jm, $jd);
          }
          $hourNow = $ts > 0 ? (int) date('G', $ts) : 9;
          $minuteNow = $ts > 0 ? ((int) date('i', $ts) - ((int) date('i', $ts) % 5)) : 0;
          $hours = function_exists('appointment_booking_hours') ? appointment_booking_hours() : [9, 10, 11, 12, 13, 14, 15, 16, 17, 18, 19, 20];
          $roomChoices = function_exists('secretary_room_choice_list') ? secretary_room_choice_list() : [];
          $bookingNote = trim((string) ($a['notes'] ?? ''));
          $readOnlyReserve = !empty($appointmentWeekShadowStay) && appointment_is_done($a);
          $canCancelReserve = patient_can_cancel_appointment((string) ($a['status'] ?? ''))
              && !appointment_is_done($a);
          $cardNext = $deskNext;
          $stayTab = '';
          if (!empty($appointmentWeekShadowStay)) {
              $stayTab = 'upcoming';
          } elseif (!empty($appointmentStayTab)) {
              $stayTab = (string) $appointmentStayTab;
          }
          if ($stayTab !== '' && function_exists('secretary_appointment_stay_next')) {
              $stayDoctor = (string) ($appointmentWeekDoctorId ?? $appointmentStayDoctor ?? '');
              $cardNext = secretary_appointment_stay_next($deskNext, $stayTab, $stayDoctor !== '' ? $stayDoctor : null, $apptId);
          }
        ?>
        <form class="appt-reserve-save" method="post" action="<?= e(url('/secretary/appointments')) ?>">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="save_reservation_details">
          <input type="hidden" name="appointment_id" value="<?= e($apptId) ?>">
          <input type="hidden" name="next" value="<?= e($cardNext) ?>">
          <div class="appt-card-top">
            <div class="appt-reserve-facts">
              <div><span class="muted">نام مراجعه‌کننده</span><strong><?= e((string) ($a['patient_name'] ?? '')) ?></strong></div>
              <div><span class="muted">نام درمانگر</span><strong><?= e((string) ($a['doctor_name'] ?? '')) ?></strong></div>
              <div class="appt-reserve-fact" data-edit="date">
                <span class="muted">تاریخ نوبت</span>
                <strong class="appt-reserve-value"><?= e($dateLabel) ?></strong>
                <div class="appt-reserve-control">
                  <input class="input" type="text" name="appointment_day" data-jdp data-jdp-only-date readonly autocomplete="off" value="<?= e($dateJalali) ?>" aria-label="تاریخ نوبت">
                </div>
              </div>
              <div class="appt-reserve-fact" data-edit="time">
                <span class="muted">ساعت نوبت</span>
                <strong class="appt-reserve-value"><?= e($timeLabel) ?></strong>
                <div class="appt-reserve-control">
                  <select class="input" data-latin-digits name="hour" aria-label="ساعت">
                    <?php foreach ($hours as $hour): ?>
                      <?php $hour = (int) $hour; ?>
                      <option value="<?= $hour ?>"<?= $hour === $hourNow ? ' selected' : '' ?>><?= e(sprintf('%02d', $hour)) ?></option>
                    <?php endforeach; ?>
                  </select>
                  <select class="input" data-latin-digits name="minute" aria-label="دقیقه">
                    <?php for ($minute = 0; $minute < 60; $minute += 5): ?>
                      <option value="<?= $minute ?>"<?= $minute === $minuteNow ? ' selected' : '' ?>><?= e(sprintf('%02d', $minute)) ?></option>
                    <?php endfor; ?>
                  </select>
                </div>
              </div>
              <div class="appt-reserve-fact" data-edit="mode">
                <span class="muted">نوع جلسه</span>
                <strong class="appt-reserve-value"><?= e($modeLabel) ?></strong>
                <div class="appt-reserve-control">
                  <select class="input" name="session_mode" aria-label="نوع جلسه">
                    <option value="IN_PERSON"<?= $modeNow === 'IN_PERSON' ? ' selected' : '' ?>>حضوری</option>
                    <option value="ONLINE"<?= $modeNow === 'ONLINE' ? ' selected' : '' ?>>آنلاین</option>
                  </select>
                </div>
              </div>
              <div class="appt-reserve-fact" data-edit="room">
                <span class="muted">شماره اتاق</span>
                <strong class="appt-reserve-value"><?= e($roomLabel) ?></strong>
                <div class="appt-reserve-control">
                  <select class="input" data-latin-digits name="room_no" aria-label="اتاق">
                    <option value=""<?= $roomNow < 1 ? ' selected' : '' ?>>بدون اتاق</option>
                    <?php foreach ($roomChoices as $choice): ?>
                      <?php $choiceValue = (string) ($choice['value'] ?? ''); ?>
                      <?php if ($choiceValue === '') { continue; } ?>
                      <option value="<?= e($choiceValue) ?>"<?= $choiceValue === (string) $roomNow ? ' selected' : '' ?>><?= e((string) ($choice['label'] ?? '')) ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
              </div>
              <?= appointment_booked_by_html($a) ?>
            </div>
            <div class="appt-card-meta">
              <div class="appt-reserve-fact appt-reserve-meta-fact" data-edit="status">
                <span class="badge appt-reserve-value"><?= e($displayStatus) ?></span>
                <div class="appt-reserve-control">
                  <select class="input" name="reserve_status" aria-label="وضعیت نوبت" data-existing-status="<?= e($statusKey) ?>">
                    <option value="temp"<?= $statusKey !== 'reserved' ? ' selected' : '' ?>>رزرو موقت</option>
                    <option value="reserved"<?= $statusKey === 'reserved' ? ' selected' : '' ?>>رزرو نهایی</option>
                    <?php if ($canCancelReserve): ?>
                      <option value="cancel_patient">لغو از سمت مراجعه‌کننده</option>
                      <option value="cancel_clinic">لغو از سمت کلینیک</option>
                    <?php endif; ?>
                  </select>
                </div>
              </div>
              <div class="appt-reserve-fact appt-reserve-meta-fact" data-edit="pay">
                <span class="badge appt-reserve-value"><?= e($payLabel) ?></span>
                <div class="appt-reserve-control">
                  <select class="input" name="reserve_pay" aria-label="وضعیت پرداخت">
                    <option value="paid"<?= $payKey === 'paid' ? ' selected' : '' ?>>پرداخت شده</option>
                    <option value="unpaid"<?= $payKey !== 'paid' ? ' selected' : '' ?>>پرداخت نشده</option>
                  </select>
                </div>
              </div>
            </div>
          </div>
          <?php if ($bookingNote !== ''): ?>
            <div class="appt-note"><strong>یادداشت نوبت:</strong> <?= e($bookingNote) ?></div>
          <?php endif; ?>
          <label class="appt-reserve-note">
            <span class="label">یادداشت</span>
            <textarea class="input" name="note" rows="2" maxlength="2000"<?= $readOnlyReserve ? ' readonly' : ' placeholder="یادداشت را بنویسید"' ?>><?= e($staffNote) ?></textarea>
          </label>
          <?php if (!$readOnlyReserve): ?>
            <div class="appt-reserve-end">
              <button type="button" class="btn btn-outline" data-reserve-edit>ویرایش</button>
            </div>
          <?php endif; ?>
        </form>
        <?php
          $pilotUpload = !$readOnlyReserve && appointment_is_card_receipt_pilot($a) && $openHold
              && ($a['status'] ?? '') === 'PENDING_PAYMENT' && (current_user()['role'] ?? '') === 'SECRETARY';
          $receiptActions = staff_receipt_view_html($a['payment_id'] ?? null, $a['receipt_path'] ?? null, !$readOnlyReserve && (!$canConfirmPay || $pilotUpload), ($stayTab !== '' ? $cardNext : $receiptNext), !$readOnlyReserve && !$canConfirmPay && (string) ($a['pay_status'] ?? '') !== 'PAID', $pilotUpload, showMissingReceipt: false);
        ?>
        <?php if (trim($receiptActions) !== ''): ?>
          <div class="appt-reserve-extras<?= $readOnlyReserve ? ' appt-reserve-extras--view' : '' ?>"><?= $receiptActions ?></div>
        <?php endif; ?>
        <?php else: ?>
        <div class="appt-card-top">
          <div>
            <strong><?= e($a['patient_name']) ?> → <?= e($a['doctor_name']) ?></strong>
            <details class="name-more">
              <summary aria-label="توضیحات بیشتر">⋯</summary>
              <div class="panel" style="margin-top:.4rem;font-size:.82rem;line-height:1.75;font-weight:400">
                <div>تلفن: <?= trim((string) ($a['phone'] ?? '')) !== '' ? e((string) $a['phone']) : 'ثبت نشده' ?></div>
                <?php if (!$hideReservedStatus): ?>
                  <div>وضعیت: <?= e($displayStatus) ?></div>
                <?php endif; ?>
                <?php if ($a['amount'] !== null): ?>
                  <div>مبلغ: <?= e(appointment_payment_amount_label($a)) ?> · <?= e(appointment_pay_status_display($a)) ?></div>
                <?php endif; ?>
                <?php if ((string) ($a['ref_id'] ?? '') === 'LATER'): ?>
                  <div>بدهی: پرداخت بعدی، از نوبت منشی</div>
                <?php endif; ?>
                <?php $roomShown = (int) ($a['room_no'] ?? 0); ?>
                <div>اتاق: <?= $roomShown > 0 ? e(function_exists('clinic_room_label') ? clinic_room_label($roomShown) : ('اتاق ' . $roomShown)) : (((string) ($a['session_mode'] ?? '') === 'ONLINE') ? 'آنلاین، بدون اتاق' : 'هنوز انتخاب نشده') ?></div>
              </div>
            </details>
            <div class="muted" style="font-size:.85rem;margin-top:.35rem;display:flex;flex-wrap:wrap;gap:.4rem;align-items:center">
              <?= e(format_fa_datetime($a['starts_at'])) ?>
              <?php if (!$appointmentCancelledView && !empty($a['_shared_note_unread'])): ?>
                <a class="btn btn-outline btn-sm" href="<?= e(url('/doctor/session-note?appointment=' . rawurlencode((string) $a['id']))) ?>">
                  <?= appointment_shared_note_dot() ?> یادداشت مشترک
                </a>
              <?php endif; ?>
              <?= function_exists('appointment_session_mode_badge_html') ? appointment_session_mode_badge_html((string) ($a['session_mode'] ?? 'IN_PERSON')) : '' ?>
              <?= function_exists('appointment_room_badge_html') ? appointment_room_badge_html($a) : '' ?>
            </div>
            <?= appointment_booked_by_html($a) ?>
          </div>
          <div class="appt-card-meta">
            <?php if (!$hideReservedStatus): ?>
              <span class="badge"><?= e($displayStatus) ?></span>
            <?php endif; ?>
            <?php if ($a['amount'] !== null): ?>
              <div class="appt-pay-status muted"><?= payment_has_foreign_amount($a) ? e(appointment_payment_amount_label($a)) . ' · ' : '' ?><?= e(appointment_pay_status_display($a)) ?></div>
            <?php endif; ?>
          </div>
        </div>
            <?= appointment_notes_html($a) ?>
            <?php if (function_exists('appointment_patient_phase_html')): ?>
              <?= appointment_patient_phase_html($a, $appointmentDoneView) ?>
            <?php endif; ?>
        <?php if ($appointmentCancelledView): ?>
          <?php
            $cancelledStart = strtotime((string) ($a['starts_at'] ?? '')) ?: 0;
            $cancelledEnd = strtotime((string) ($a['ends_at'] ?? '')) ?: 0;
            $cancelledNext = $deskNext . (str_contains($deskNext, '?') ? '&' : '?') . 'tab=cancelled';
          ?>
          <form method="post" action="<?= e(url('/secretary/appointments')) ?>" class="appt-mode-form" style="display:flex;flex-wrap:wrap;gap:.4rem;align-items:center">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="set_cancelled_status">
            <input type="hidden" name="appointment_id" value="<?= e((string) ($a['id'] ?? '')) ?>">
            <input type="hidden" name="next" value="<?= e($cancelledNext) ?>">
            <label class="muted" style="font-size:.8rem" for="cancelled-status-<?= e((string) ($a['id'] ?? '')) ?>">تغییر وضعیت نوبت</label>
            <select class="input" style="width:auto;min-width:9rem;padding:.35rem .55rem;font-size:.85rem" id="cancelled-status-<?= e((string) ($a['id'] ?? '')) ?>" name="appointment_status">
              <option value="CANCELLED" selected>لغو شده</option>
              <?php if ($cancelledStart > time()): ?>
                <option value="PENDING_PAYMENT">رزرو موقت</option>
              <?php endif; ?>
              <option value="CONFIRMED">رزرو نهایی</option>
              <?php if ($cancelledEnd > 0 && $cancelledEnd <= time()): ?>
                <option value="COMPLETED">انجام شده</option>
              <?php endif; ?>
            </select>
            <button type="submit" class="btn btn-outline btn-sm">ذخیره وضعیت</button>
          </form>
        <?php else: ?>
        <?php $oneEdit = !$appointmentDoneView && !empty($appointmentSingleEdit); ?>
        <?php if (!$appointmentDoneView): ?>
        <?php if ($oneEdit): ?><details class="appt-one-edit"><summary class="btn btn-outline btn-sm">ویرایش</summary><div style="margin-top:.55rem"><?php endif; ?>
        <form class="appt-mode-form" method="post" action="<?= e(url('/secretary/appointments')) ?>" style="display:flex;flex-wrap:wrap;gap:.4rem;align-items:center">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="set_session_mode">
          <input type="hidden" name="appointment_id" value="<?= e((string) ($a['id'] ?? '')) ?>">
          <input type="hidden" name="next" value="<?= e($deskNext) ?>">
          <label class="muted" style="font-size:.8rem" for="<?= e($modeId) ?>">تغییر نوع جلسه</label>
          <select class="input" style="width:auto;min-width:7rem;padding:.35rem .55rem;font-size:.85rem" name="session_mode" id="<?= e($modeId) ?>">
            <option value="IN_PERSON"<?= appointment_normalize_session_mode((string) ($a['session_mode'] ?? '')) === 'IN_PERSON' ? ' selected' : '' ?>>حضوری</option>
            <option value="ONLINE"<?= appointment_normalize_session_mode((string) ($a['session_mode'] ?? '')) === 'ONLINE' ? ' selected' : '' ?>>آنلاین</option>
          </select>
          <button type="submit" class="btn btn-outline btn-sm">ذخیره</button>
        </form>
        <?= function_exists('appointment_time_edit_form_html') ? appointment_time_edit_form_html($a, $deskNext) : '' ?>
        <?php
          $needsRoom = in_array((string) ($a['status'] ?? ''), ['CONFIRMED', 'COMPLETED'], true)
              && function_exists('appointment_is_online_mode')
              && !appointment_is_online_mode($a)
              && (int) ($a['room_no'] ?? 0) < 1;
        ?>
        <?php if ($needsRoom): ?>
          <form method="post" action="<?= e(url('/secretary/appointments')) ?>" class="sec-room-form" style="display:flex;flex-wrap:wrap;gap:.4rem;align-items:end;margin:0 0 .6rem">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="set_room">
            <input type="hidden" name="appointment_id" value="<?= e((string) ($a['id'] ?? '')) ?>">
            <input type="hidden" name="next" value="<?= e($deskNext) ?>">
            <div style="margin:0;min-width:12rem;flex:1">
              <span class="label" style="font-size:.75rem">اتاق این نوبت هنوز مشخص نیست</span>
              <?= function_exists('secretary_room_picker_markup') ? secretary_room_picker_markup() : '' ?>
            </div>
            <button type="submit" class="btn btn-primary btn-sm">ثبت اتاق</button>
          </form>
        <?php endif; ?>
        <?php if ($oneEdit): ?></div></details><?php endif; ?>
        <?php endif; ?>
        <?php $pilotActions = appointment_is_card_receipt_pilot($a) && $openHold; ?>
        <div class="appt-card-actions<?= $pilotActions ? ' appt-pilot-actions' : '' ?>">
          <?php if ($pilotActions): ?><div class="appt-pilot-reject"><?php endif; ?>
          <?php if (!$pilotActions && !$appointmentDoneView && $openHold && function_exists('appointment_hold_reject_form_html')): ?>
            <?= appointment_hold_reject_form_html($a, $deskNext) ?>
          <?php endif; ?>
          <?php if ($pilotActions): ?></div><div class="appt-pilot-receipt"><?php endif; ?>
          <?php $pilotUpload = $pilotActions && ($a['status'] ?? '') === 'PENDING_PAYMENT' && (current_user()['role'] ?? '') === 'SECRETARY'; ?>
          <?= staff_receipt_view_html($a['payment_id'] ?? null, $a['receipt_path'] ?? null, !$canConfirmPay || $pilotUpload, $receiptNext, !$appointmentDoneView && !$canConfirmPay && (string) ($a['pay_status'] ?? '') !== 'PAID', $pilotUpload) ?>
          <?php if ($pilotActions): ?></div><?php endif; ?>
          <?php if (appointment_staff_can_record_settled_usd($a)): ?>
            <form method="post" action="<?= e(url('/secretary/appointments')) ?>">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="confirm_receipt">
              <input type="hidden" name="payment_id" value="<?= e((string) $a['payment_id']) ?>">
              <input type="hidden" name="next" value="<?= e($receiptNext) ?>">
              <?php $foreignAmountLabel = appointment_payment_amount_label($a); ?>
              <button type="submit" class="btn btn-primary btn-sm" onclick="return confirm(<?= e(json_encode('دریافت ' . $foreignAmountLabel . ' تأیید شود؟', JSON_UNESCAPED_UNICODE)) ?>);">ثبت دریافت <?= e($foreignAmountLabel) ?></button>
            </form>
          <?php endif; ?>
          <?php if (!$appointmentDoneView && $canConfirmPay && function_exists('appointment_staff_mark_paid_form_html')): ?>
            <?= appointment_staff_mark_paid_form_html($a, $deskNext) ?>
          <?php endif; ?>
          <?php $appointmentFinished = appointment_is_done($a); ?>
          <?php if ($pilotActions && !$appointmentFinished): ?><details class="appt-pilot-other"><summary>گزینه‌های لغو و حذف</summary><?php endif; ?>
          <?php if (!$appointmentFinished): ?>
            <?= secretary_patient_cancel_form((string) ($a['id'] ?? ''), (string) ($a['status'] ?? ''), $deskNext, $pilotActions && !$appointmentDoneView && (current_user()['role'] ?? '') === 'SECRETARY') ?>
          <?php endif; ?>
          <?php if (!$appointmentDoneView && !$appointmentFinished): ?>
            <?= admin_appointment_delete_form((string) ($a['id'] ?? ''), $deskNext) ?>
          <?php endif; ?>
          <?php if ($pilotActions && !$appointmentFinished): ?></details><?php endif; ?>
        </div>
        <?php endif; ?>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
<?php
if (function_exists('secretary_room_picker_script')) {
    echo secretary_room_picker_script();
}
?>
<?php if (!empty($appointmentSingleEdit) && empty($appointmentReservationView) && empty($appointmentDoneView)): ?>
<style>
.appt-card--tone-green{background:#dcfce7;border-color:#86efac}
.appt-card--tone-red{background:#fff1f2;border-color:#fecdd3}
.appt-card--tone-orange{background:#ffedd5;border-color:#fdba74}
</style>
<?php endif; ?>
<?php if (!empty($appointmentReservationView)): ?>
<style>
.appt-card--reserve .appt-card-top{flex-wrap:nowrap;align-items:flex-start}
.appt-card--reserve .appt-reserve-facts{display:grid;grid-template-columns:minmax(8.5rem,1fr) minmax(10.5rem,1fr);gap:.55rem .9rem;width:min(100%,28rem);min-width:0;flex:0 1 auto}
.appt-card--reserve .appt-reserve-facts>div{display:flex;flex-direction:column;gap:.12rem;min-width:0}
.appt-card--reserve .appt-reserve-facts .muted{font-size:.75rem}
.appt-card--reserve .appt-reserve-facts .staff-sign{grid-column:1/-1;margin-top:.2rem}
.appt-card--reserve .appt-card-meta{flex-direction:row;flex-wrap:wrap;align-items:center;justify-content:flex-end;gap:.35rem;text-align:left;flex:0 0 auto}
.appt-reserve-meta-fact{min-width:0}
.appt-reserve-meta-fact .appt-reserve-control .input{min-width:7.5rem}
.appt-reserve-fact .appt-reserve-control{display:none;gap:.35rem;flex-wrap:nowrap;align-items:center}
.appt-reserve-fact .appt-reserve-control .input{width:auto;min-width:6.5rem;padding:.35rem .5rem;font-size:.85rem}
.appt-reserve-fact[data-edit="date"] .appt-reserve-control .input{min-width:8.5rem;cursor:pointer}
.appt-reserve-fact[data-edit="time"]{min-height:3.15rem}
.appt-reserve-fact[data-edit="time"] .appt-reserve-control .input{min-width:4.1rem;width:4.4rem;flex:0 0 4.4rem}
.appt-reserve-choice{position:relative;display:grid;min-width:0}
.appt-reserve-choice select.input,.appt-reserve-choice span{grid-area:1/1}
.appt-reserve-choice select.input{opacity:0;z-index:1;cursor:pointer}
.appt-reserve-choice span{display:flex;align-items:center;justify-content:space-between;gap:.45rem;border:1px solid var(--line);border-radius:.65rem;background:var(--surface);color:var(--fg);padding:.35rem .5rem;font-size:.9rem;white-space:nowrap}
.appt-reserve-choice span::after{content:"⌄"}
.appt-reserve-choice:focus-within{outline:2px solid currentColor;border-radius:.65rem}
.appt-card--reserve.is-editing .appt-reserve-fact:is([data-edit="room"],[data-edit="time"]) .appt-reserve-value{display:none}
.appt-card--reserve.is-editing .appt-reserve-fact:is([data-edit="room"],[data-edit="time"]) .appt-reserve-control{display:flex}
.appt-card--reserve.is-editing .appt-reserve-fact{cursor:pointer}
.appt-reserve-fact.is-open .appt-reserve-value{display:none}
.appt-reserve-fact.is-open .appt-reserve-control{display:flex}
.appt-reserve-note{display:flex;flex-direction:column;gap:.12rem;margin-top:.75rem}
.appt-reserve-note .input{width:100%;margin-top:.25rem}
.appt-reserve-end{width:100%;margin-top:.75rem}
.appt-reserve-end .btn{width:100%;min-height:2.6rem;justify-content:center;background:var(--bg-soft);color:var(--primary-dark)}
.appt-reserve-extras{display:none;margin-top:.65rem;padding-top:.65rem;border-top:1px solid var(--border,#d5ded9)}
.appt-card--reserve.is-editing .appt-reserve-extras,.appt-reserve-extras--view{display:block}
@media (max-width:640px){.appt-card--reserve .appt-card-top{flex-wrap:wrap}.appt-card--reserve .appt-reserve-facts{grid-template-columns:1fr;width:100%}}
</style>
<script>
(function () {
  document.querySelectorAll('.appt-card--reserve').forEach(function (card) {
    if (card.getAttribute('data-reserve-bound') === '1') return;
    card.setAttribute('data-reserve-bound', '1');
    var form = card.querySelector('.appt-reserve-save');
    var editBtn = card.querySelector('[data-reserve-edit]');
    if (!form || !editBtn) return;
    var note = form.elements.namedItem('note');
    var statusSelect = form.elements.namedItem('reserve_status');
    var statusChanged = false;
    statusSelect.addEventListener('change', function () {
      statusChanged = true;
    });
    note.addEventListener('input', function () {
      if (!card.classList.contains('is-editing')) {
        editBtn.textContent = note.value !== note.defaultValue ? 'ذخیره' : 'ویرایش';
      }
    });
    editBtn.addEventListener('click', function () {
      if (!card.classList.contains('is-editing')) {
        if (note.value !== note.defaultValue) {
          form.elements.namedItem('action').value = 'save_reservation_note';
          form.requestSubmit();
          return;
        }
        card.classList.add('is-editing');
        editBtn.textContent = 'ذخیره';
        var statusFact = card.querySelector('.appt-reserve-fact[data-edit="status"]');
        if (statusFact) statusFact.classList.add('is-open');
        return;
      }
      // The old request/review states are displayed under the temporary choice;
      // preserve the underlying status if the secretary edited other fields only.
      statusSelect.disabled = !statusChanged && ['review', 'request'].includes(statusSelect.dataset.existingStatus);
      form.elements.namedItem('action').value = 'save_reservation_details';
      form.requestSubmit();
    });
    card.querySelectorAll('.appt-reserve-fact[data-edit]').forEach(function (fact) {
      if (fact.matches('[data-edit="room"],[data-edit="time"]')) {
        fact.querySelectorAll('select').forEach(function (select) {
          var box = document.createElement('div');
          var label = document.createElement('span');
          box.className = 'appt-reserve-choice';
          label.setAttribute('aria-hidden', 'true');
          select.before(box);
          box.append(select, label);
          function syncChoice() {
            label.textContent = select.selectedOptions[0]?.textContent || '';
          }
          select.addEventListener('input', syncChoice);
          select.addEventListener('change', syncChoice);
          syncChoice();
        });
      }
      fact.addEventListener('click', function (event) {
        if (!card.classList.contains('is-editing')) return;
        if (event.target.closest('.appt-reserve-control')) return;
        fact.classList.add('is-open');
        var first = fact.querySelector('.appt-reserve-control select, .appt-reserve-control input');
        if (first) first.focus();
      });
    });
  });
})();
</script>
<?php endif; ?>
