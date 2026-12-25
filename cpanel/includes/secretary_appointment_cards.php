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
          $canCancelReserve = function_exists('staff_can_mark_patient_cancelled')
              && staff_can_mark_patient_cancelled((string) ($a['status'] ?? ''));
          $cancelFormId = 'reserve-cancel-' . ($appointmentCardScope ?? '') . $apptId;
          $cancelFieldId = ($appointmentCardScope ?? '') . $apptId;
          $walletPaused = function_exists('patient_wallet_paused') && patient_wallet_paused();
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
                  <select class="input" name="hour" aria-label="ساعت">
                    <?php foreach ($hours as $hour): ?>
                      <?php $hour = (int) $hour; ?>
                      <option value="<?= $hour ?>"<?= $hour === $hourNow ? ' selected' : '' ?>><?= e(sprintf('%02d', $hour)) ?></option>
                    <?php endforeach; ?>
                  </select>
                  <select class="input" name="minute" aria-label="دقیقه">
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
                  <select class="input" name="room_no" aria-label="اتاق">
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
                    <option value="cancelled"<?= !$canCancelReserve ? ' disabled' : '' ?>>لغو نوبت</option>
                  </select>
                </div>
              </div>
              <div class="appt-reserve-fact appt-reserve-meta-fact" data-edit="pay">
                <span class="badge appt-reserve-value"><?= e($payLabel) ?></span>
                <div class="appt-reserve-control">
                  <select class="input" name="reserve_pay" aria-label="وضعیت پرداخت">
                    <option value="unpaid"<?= $payKey === 'unpaid' ? ' selected' : '' ?>>پرداخت نشده</option>
                    <option value="paid"<?= $payKey === 'paid' ? ' selected' : '' ?>>پرداخت شده</option>
                    <option value="receipt"<?= $payKey === 'receipt' ? ' selected' : '' ?>>فیش ارسال شد</option>
                    <option value="failed"<?= $payKey === 'failed' ? ' selected' : '' ?>>ناموفق</option>
                  </select>
                </div>
              </div>
            </div>
          </div>
          <?php if ($bookingNote !== ''): ?>
            <div class="appt-note"><strong>یادداشت نوبت:</strong> <?= e($bookingNote) ?></div>
          <?php endif; ?>
          <div class="appt-reserve-note">
            <span class="muted">یادداشت منشی</span>
            <strong class="appt-reserve-value"><?= $staffNote !== '' ? e($staffNote) : 'ثبت نشده' ?></strong>
            <textarea class="input" name="note" rows="2"><?= e($staffNote) ?></textarea>
          </div>
          <?php if ($canCancelReserve): ?>
          <div class="appt-reserve-cancel-fields">
            <label class="label" for="cancel-side-<?= e($cancelFieldId) ?>">کنسلی از کدام سمت است؟</label>
            <select class="input" id="cancel-side-<?= e($cancelFieldId) ?>" name="cancel_side" form="<?= e($cancelFormId) ?>" required disabled>
              <option value="patient">از سمت مراجع — حداقل ۲۴ ساعت کل مبلغ، کمتر از ۲۴ ساعت بدون استرداد</option>
              <option value="clinic"><?= $walletPaused ? 'از سمت منشی — حتی یک دقیقه مانده باشد کل مبلغ برمی‌گردد' : 'از سمت منشی — حتی یک دقیقه مانده باشد کل مبلغ به کیف پول برمی‌گردد' ?></option>
            </select>
            <label class="label" for="cancel-note-<?= e($cancelFieldId) ?>">یادداشت</label>
            <textarea class="input" id="cancel-note-<?= e($cancelFieldId) ?>" name="note" form="<?= e($cancelFormId) ?>" rows="2" placeholder="یادداشت را بنویسید" data-reserve-cancel-note disabled></textarea>
          </div>
          <?php endif; ?>
          <div class="appt-reserve-end">
            <button type="button" class="btn btn-outline" data-reserve-cancel>لغو شده</button>
            <button type="button" class="btn btn-outline" data-reserve-edit>ویرایش</button>
          </div>
        </form>
        <?php if ($canCancelReserve): ?>
        <form class="appt-reserve-cancel-post" id="<?= e($cancelFormId) ?>" method="post" action="<?= e(url('/secretary/appointments')) ?>">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="cancel_patient">
          <input type="hidden" name="appointment_id" value="<?= e($apptId) ?>">
          <input type="hidden" name="next" value="<?= e($cardNext) ?>">
        </form>
        <?php endif; ?>
        <div class="appt-reserve-extras">
          <?php $pilotActions = appointment_is_card_receipt_pilot($a) && $openHold; ?>
          <?php if (!$pilotActions && $openHold && function_exists('appointment_hold_reject_form_html')): ?>
            <?= appointment_hold_reject_form_html($a, $cardNext) ?>
          <?php endif; ?>
          <?php $pilotUpload = $pilotActions && ($a['status'] ?? '') === 'PENDING_PAYMENT' && (current_user()['role'] ?? '') === 'SECRETARY'; ?>
          <?= staff_receipt_view_html($a['payment_id'] ?? null, $a['receipt_path'] ?? null, !$canConfirmPay || $pilotUpload, ($stayTab !== '' ? $cardNext : $receiptNext), !$canConfirmPay && (string) ($a['pay_status'] ?? '') !== 'PAID', $pilotUpload) ?>
        </div>
        <div class="appt-reserve-cancel">
          <?= admin_appointment_delete_form($apptId, $cardNext) ?>
        </div>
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
.appt-card--reserve.is-editing .appt-reserve-fact{cursor:pointer}
.appt-reserve-fact.is-open .appt-reserve-value{display:none}
.appt-reserve-fact.is-open .appt-reserve-control{display:flex}
.appt-reserve-note{display:flex;flex-direction:column;gap:.12rem;margin-top:.75rem}
.appt-reserve-note .appt-reserve-value{white-space:pre-wrap;font-weight:650}
.appt-reserve-note textarea{display:none}
.appt-card--reserve.is-editing .appt-reserve-note .appt-reserve-value{display:none}
.appt-card--reserve.is-editing .appt-reserve-note textarea{display:block}
.appt-reserve-note .input{width:100%;margin-top:.25rem}
.appt-reserve-cancel-fields{display:grid;gap:.35rem;margin-top:.75rem}
.appt-reserve-cancel-fields .input{width:100%}
.appt-reserve-cancel-fields .input:disabled{background:#ececec;color:#777;cursor:default;opacity:1}
.appt-reserve-cancel-post{display:none}
.appt-reserve-end{display:grid;grid-template-columns:1fr 1fr;gap:.5rem;width:100%;margin-top:.75rem}
.appt-reserve-end .btn{width:100%;min-height:2.6rem;justify-content:center}
.appt-reserve-extras,.appt-reserve-cancel{display:none;margin-top:.65rem;padding-top:.65rem;border-top:1px solid var(--border,#d5ded9)}
.appt-card--reserve.is-editing .appt-reserve-extras{display:block}
.appt-card--reserve.is-cancelling .appt-reserve-cancel{display:block}
@media (max-width:640px){.appt-card--reserve .appt-card-top{flex-wrap:wrap}.appt-card--reserve .appt-reserve-facts{grid-template-columns:1fr;width:100%}}
</style>
<script>
(function () {
  document.querySelectorAll('.appt-card--reserve').forEach(function (card) {
    if (card.getAttribute('data-reserve-bound') === '1') return;
    card.setAttribute('data-reserve-bound', '1');
    var form = card.querySelector('.appt-reserve-save');
    var editBtn = card.querySelector('[data-reserve-edit]');
    var cancelBtn = card.querySelector('[data-reserve-cancel]');
    var note = form ? form.querySelector('textarea[name="note"]') : null;
    var cancelForm = card.querySelector('.appt-reserve-cancel-post');
    var cancelSide = card.querySelector('.appt-reserve-cancel-fields select[name="cancel_side"]');
    var cancelNote = card.querySelector('[data-reserve-cancel-note]');
    var statusSelect = form ? form.querySelector('select[name="reserve_status"]') : null;
    var statusChanged = false;
    if (!form || !editBtn || !cancelBtn) return;
    if (statusSelect) {
      statusSelect.addEventListener('change', function () {
        statusChanged = true;
        if (statusSelect.value === 'cancelled' && cancelForm) {
          if (cancelSide) cancelSide.disabled = false;
          if (cancelNote) cancelNote.disabled = false;
        } else if (!card.classList.contains('is-cancelling')) {
          if (cancelSide) cancelSide.disabled = true;
          if (cancelNote) cancelNote.disabled = true;
        }
      });
    }
    editBtn.addEventListener('click', function () {
      if (!card.classList.contains('is-editing')) {
        card.classList.add('is-editing');
        editBtn.textContent = 'ذخیره';
        if (note) note.disabled = false;
        var statusFact = card.querySelector('.appt-reserve-fact[data-edit="status"]');
        if (statusFact) statusFact.classList.add('is-open');
        return;
      }
      if (statusSelect && statusSelect.value === 'cancelled') {
        if (!cancelForm) return;
        if (cancelSide) cancelSide.disabled = false;
        if (cancelNote) cancelNote.disabled = false;
        if (cancelForm.reportValidity()) cancelForm.requestSubmit();
        return;
      }
      // The old request/review states are displayed under the temporary choice;
      // preserve the underlying status if the secretary edited other fields only.
      if (statusSelect && !statusChanged && ['review', 'request'].includes(statusSelect.dataset.existingStatus)) {
        statusSelect.disabled = true;
      }
      form.submit();
    });
    cancelBtn.addEventListener('click', function () {
      if (!cancelForm) {
        card.classList.toggle('is-cancelling');
        return;
      }
      if (!card.classList.contains('is-cancelling')) {
        card.classList.add('is-cancelling');
        if (cancelSide) cancelSide.disabled = false;
        if (cancelNote) {
          cancelNote.disabled = false;
          cancelNote.focus();
        }
        return;
      }
      if (cancelSide) cancelSide.disabled = false;
      if (cancelNote) cancelNote.disabled = false;
      cancelForm.submit();
    });
    card.querySelectorAll('.appt-reserve-fact[data-edit]').forEach(function (fact) {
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
