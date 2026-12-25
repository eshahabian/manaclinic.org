<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/appointment_cancel.php';
require_once __DIR__ . '/../includes/appointment_session.php';
require_once __DIR__ . '/../includes/appointment_payment.php';

$user = require_login(['SECRETARY', 'ADMIN']);
csrf_verify();

$action = post('reject_request') === '1' ? 'reject_booking' : post('action');
$next = safe_next_path(post('next')) ?? '/secretary/appointments';

if ($action === 'set_session_mode') {
    $appointmentId = trim((string) post('appointment_id'));
    $mode = appointment_normalize_session_mode(post('session_mode'));
    ensure_appointment_session_schema($pdo);
    if ($appointmentId === '') {
        flash_set('error', 'نوبت مشخص نیست.');
        redirect($next);
    }
    $stmt = $pdo->prepare('UPDATE appointments SET session_mode=? WHERE id=?');
    $stmt->execute([$mode, $appointmentId]);
    if ($stmt->rowCount() < 1) {
        // ممکن است مقدار قبلی همان باشد
        $check = $pdo->prepare('SELECT id FROM appointments WHERE id=? LIMIT 1');
        $check->execute([$appointmentId]);
        if (!$check->fetch()) {
            flash_set('error', 'نوبت یافت نشد.');
            redirect($next);
        }
    }
    flash_set('success', 'نوع جلسه به «' . appointment_session_mode_label($mode) . '» به‌روز شد.');
    redirect($next);
}

if ($action === 'approve_booking') {
    $appointmentId = trim((string) post('appointment_id'));
    try {
        $result = staff_approve_appointment_booking($pdo, $appointmentId, $user, appointment_parse_room_choice(post('room_no')), post('note'));
        if (!str_contains($next, 'tab=')) {
            $next .= (str_contains($next, '?') ? '&' : '?') . (!empty($result['card_pilot']) ? 'tab=reservations' : 'tab=upcoming');
        }
        if (empty($result['card_pilot'])) {
            flash_set('success', 'درخواست «' . (string) $result['patient_name'] . '» بدون پرداخت پذیرفته شد و در حال بررسی ماند. با «پرداخت شده» رزرو می‌شود.');
        } elseif ($result['sms_status'] === 'SENT') {
            flash_set('success', 'پیامک واریز ارسال شد. نوبت هنوز رزرو نشده؛ بعد از فیش، تأیید نهایی را بزنید.');
        } else {
            $detail = match ($result['sms_status']) {
                'PENDING', 'PROCESSING' => 'پیامک هنوز در صف داخلی سایت است.',
                'FAILED', 'SKIPPED' => 'پیامک ارسال نشد.',
                default => 'نتیجهٔ ارسال پیامک نامشخص است.',
            };
            $reason = trim((string) $result['sms_error']);
            $lead = 'پیامک واریز ارسال نشد. نوبت هنوز رزرو نشده و دکمه تأیید اولیه سر جایش می‌ماند.';
            flash_set('error', $lead . ' ' . $detail . ($reason !== '' ? ' ' . $reason : ''));
        }
    } catch (Throwable $e) {
        flash_set('error', $e->getMessage());
        if (!str_contains($next, 'tab=')) {
            $next .= (str_contains($next, '?') ? '&' : '?') . 'tab=upcoming';
        }
    }
    redirect($next);
}

if ($action === 'reject_booking') {
    $appointmentId = trim((string) post('appointment_id'));
    try {
        $result = staff_reject_appointment_booking($pdo, $appointmentId, $user, (string) post('note'));
        if (!str_contains($next, 'tab=')) {
            $next .= (str_contains($next, '?') ? '&' : '?') . 'tab=upcoming';
        }
        flash_set('success', 'درخواست «' . (string) $result['patient_name'] . '» رد شد و ساعت آزاد گردید.');
    } catch (Throwable $e) {
        flash_set('error', $e->getMessage());
        if (!str_contains($next, 'tab=')) {
            $next .= (str_contains($next, '?') ? '&' : '?') . 'tab=upcoming';
        }
    }
    redirect($next);
}

if ($action === 'set_time') {
    $appointmentId = trim((string) post('appointment_id'));
    try {
        $result = appointment_reschedule(
            $pdo,
            $user,
            $appointmentId,
            (int) post('hour'),
            (int) post('minute')
        );
        $when = format_fa_datetime((string) $result['starts_at']);
        if (!empty($result['unchanged'])) {
            flash_set('success', 'ساعت همین است: ' . $when);
        } else {
            flash_set('success', 'ساعت نوبت «' . (string) $result['patient_name'] . '» به ' . $when . ' تغییر کرد.');
        }
    } catch (Throwable $e) {
        flash_set('error', $e->getMessage());
    }
    redirect($next);
}

if ($action === 'save_reservation_details') {
    $appointmentId = trim((string) post('appointment_id'));
    try {
        if ($appointmentId === '') {
            throw new RuntimeException('نوبت مشخص نیست.');
        }
        ensure_appointment_session_schema($pdo);
        ensure_appointment_hold_columns($pdo);
        $stmt = $pdo->prepare('SELECT * FROM appointments WHERE id=? LIMIT 1');
        $stmt->execute([$appointmentId]);
        $row = $stmt->fetch();
        if (!$row) {
            throw new RuntimeException('نوبت یافت نشد.');
        }
        if (!in_array((string) ($row['status'] ?? ''), ['PENDING_APPROVAL', 'PENDING_PAYMENT', 'CONFIRMED'], true)) {
            throw new RuntimeException('این نوبت دیگر قابل ویرایش از این کارت نیست.');
        }

        $hourRaw = post('hour');
        $minuteRaw = post('minute');
        $dayRaw = trim((string) post('appointment_day'));
        $day = '';
        if ($dayRaw !== '') {
            $parsedDay = parse_user_date($dayRaw);
            if ($parsedDay === null) {
                throw new RuntimeException('تاریخ نوبت معتبر نیست.');
            }
            $day = $parsedDay;
        }
        if ($hourRaw !== '' && $minuteRaw !== '') {
            appointment_reschedule($pdo, $user, $appointmentId, (int) $hourRaw, (int) $minuteRaw, $day);
        }

        $mode = appointment_normalize_session_mode(post('session_mode'));
        if ($mode !== appointment_normalize_session_mode((string) ($row['session_mode'] ?? ''))) {
            $pdo->prepare('UPDATE appointments SET session_mode=? WHERE id=?')->execute([$mode, $appointmentId]);
        }

        $stmt->execute([$appointmentId]);
        $row = $stmt->fetch();
        if (!$row) {
            throw new RuntimeException('نوبت یافت نشد.');
        }

        $roomPosted = trim((string) post('room_no'));
        $roomNo = appointment_parse_room_choice($roomPosted);
        $currentRoom = (int) ($row['room_no'] ?? 0);
        $online = appointment_is_online_mode($row);
        if ($online && $roomPosted === '') {
            if ($currentRoom > 0) {
                appointment_ensure_room_schema($pdo);
                $pdo->prepare('DELETE FROM clinic_room_bookings WHERE appointment_id=?')->execute([$appointmentId]);
                $pdo->prepare('UPDATE appointments SET room_no=NULL WHERE id=?')->execute([$appointmentId]);
            }
        } elseif ($roomNo > 0 && $roomNo !== $currentRoom) {
            $roomNo = appointment_assert_room_choice($pdo, $row, $roomNo);
            appointment_save_room($pdo, $user, $row, $roomNo);
        } elseif ($roomPosted !== '' && $roomNo < 1 && !$online) {
            throw new RuntimeException('اتاق را انتخاب کنید.');
        }

        $note = trim((string) post('note'));
        if ((function_exists('mb_strlen') ? mb_strlen($note) : strlen($note)) > 2000) {
            throw new RuntimeException('یادداشت منشی خیلی بلند است.');
        }
        $pdo->prepare('UPDATE appointments SET staff_payment_note=? WHERE id=?')
            ->execute([$note !== '' ? $note : null, $appointmentId]);

        $payStmt = $pdo->prepare("
          SELECT a.*, p.status AS pay_status, p.receipt_path, p.ref_id
          FROM appointments a
          LEFT JOIN payments p ON p.appointment_id = a.id
          WHERE a.id = ?
          LIMIT 1
        ");
        $payStmt->execute([$appointmentId]);
        $row = $payStmt->fetch() ?: $row;
        $payPosted = trim((string) post('reserve_pay'));
        $statusPosted = trim((string) post('reserve_status'));
        $payNow = (string) ($row['pay_status'] ?? '') === 'PAID' ? 'paid' : (
            function_exists('appointment_payment_awaiting_receipt_review') && appointment_payment_awaiting_receipt_review($row) ? 'receipt' : (
                (string) ($row['pay_status'] ?? '') === 'FAILED' ? 'failed' : 'unpaid'
            )
        );
        $statusNow = 'review';
        if (!empty($row['scheduled_hold']) && ($row['status'] ?? '') === 'PENDING_PAYMENT') {
            $statusNow = 'temp';
        } elseif (($row['status'] ?? '') === 'PENDING_APPROVAL') {
            $statusNow = 'request';
        } elseif (($row['status'] ?? '') === 'CONFIRMED') {
            $statusNow = 'reserved';
        }

        if ($payPosted === 'paid' && $payNow !== 'paid') {
            staff_confirm_appointment_payment($pdo, $appointmentId, $user, [], $note, (int) ($row['room_no'] ?? 0));
            flash_set('success', 'تغییرات نوبت ذخیره شد و پرداخت ثبت گردید.');
            if (!str_contains($next, 'tab=')) {
                $next .= (str_contains($next, '?') ? '&' : '?') . 'tab=upcoming';
            }
            redirect($next);
        }
        if ($payPosted === 'failed' && $payNow !== 'paid' && $payNow !== 'failed') {
            $pdo->prepare("UPDATE payments SET status='FAILED' WHERE appointment_id=? AND status<>'PAID'")->execute([$appointmentId]);
        } elseif ($payPosted === 'unpaid' && $payNow === 'paid') {
            throw new RuntimeException('پرداخت ثبت‌شده را از این کارت نمی‌توان به پرداخت‌نشده برگرداند.');
        } elseif ($payPosted === 'receipt' && $payNow !== 'receipt') {
            throw new RuntimeException('برای وضعیت فیش، اول فیش را بارگذاری کنید.');
        }

        if ($statusPosted === 'reserved' && $statusNow !== 'reserved') {
            if ($payPosted === 'paid' || $payNow === 'paid') {
                $pdo->prepare("UPDATE appointments SET status='CONFIRMED' WHERE id=?")->execute([$appointmentId]);
            } else {
                staff_confirm_appointment_unpaid($pdo, $appointmentId, $user, $note, (int) ($row['room_no'] ?? 0));
                flash_set('success', 'تغییرات نوبت ذخیره شد و وقت رزرو گردید.');
                if (!str_contains($next, 'tab=')) {
                    $next .= (str_contains($next, '?') ? '&' : '?') . 'tab=upcoming';
                }
                redirect($next);
            }
        } elseif ($statusPosted === 'temp') {
            $pdo->prepare("UPDATE appointments SET status='PENDING_PAYMENT', scheduled_hold=1 WHERE id=?")->execute([$appointmentId]);
        } elseif ($statusPosted === 'review') {
            $pdo->prepare("UPDATE appointments SET status='PENDING_PAYMENT', scheduled_hold=0 WHERE id=?")->execute([$appointmentId]);
        } elseif ($statusPosted === 'request') {
            $pdo->prepare("UPDATE appointments SET status='PENDING_APPROVAL', scheduled_hold=0 WHERE id=?")->execute([$appointmentId]);
        }

        flash_set('success', 'تغییرات نوبت ذخیره شد.');
    } catch (Throwable $e) {
        flash_set('error', $e->getMessage());
    }
    if (!str_contains($next, 'tab=')) {
        $next .= (str_contains($next, '?') ? '&' : '?') . 'tab=reservations';
    }
    redirect($next);
}

if ($action === 'set_room') {
    $appointmentId = trim((string) post('appointment_id'));
    try {
        if (!function_exists('appointment_assert_room_choice')) {
            require_once __DIR__ . '/../includes/appointment_session.php';
        }
        $stmt = $pdo->prepare('SELECT * FROM appointments WHERE id=? LIMIT 1');
        $stmt->execute([$appointmentId]);
        $row = $stmt->fetch();
        if (!$row) {
            throw new RuntimeException('نوبت یافت نشد.');
        }
        $roomNo = appointment_parse_room_choice((string) post('room_no'));
        $roomNo = appointment_assert_room_choice($pdo, $row, $roomNo);
        if ($roomNo < 1) {
            if (function_exists('appointment_is_online_mode') && appointment_is_online_mode($row)) {
                flash_set('success', 'جلسه آنلاین است و بدون اتاق می‌ماند.');
                redirect($next);
            }
            throw new RuntimeException('اتاق را انتخاب کنید.');
        }
        appointment_save_room($pdo, $user, $row, $roomNo);
        $savedRoom = function_exists('clinic_room_label') ? clinic_room_label($roomNo) : ('اتاق ' . $roomNo);
        flash_set('success', $savedRoom . ' برای این نوبت ثبت شد.');
    } catch (Throwable $e) {
        flash_set('error', $e->getMessage());
    }
    redirect($next);
}

if ($action === 'confirm_receipt') {
    $paymentId = trim((string) post('payment_id'));
    try {
        if (!function_exists('staff_confirm_receipt_payment')) {
            require_once __DIR__ . '/../includes/appointment_payment.php';
        }
        $result = staff_confirm_receipt_payment($pdo, $paymentId, $user);
        flash_set('success', (payment_has_foreign_amount($result))
            ? ('پرداخت ارزی «' . (string) $result['patient_name'] . '» ثبت شد.')
            : ('فیش «' . (string) $result['patient_name'] . '» تأیید شد و وقت به‌عنوان پرداخت‌شده ثبت گردید.'));
    } catch (Throwable $e) {
        flash_set('error', $e->getMessage());
    }
    redirect($next);
}

if ($action === 'mark_unpaid_paid') {
    $appointmentId = trim((string) post('appointment_id'));
    try {
        if ($appointmentId === '') {
            throw new RuntimeException('نوبت مشخص نیست.');
        }
        if (!function_exists('wallet_release_visit_charge')) {
            require_once __DIR__ . '/../includes/wallet.php';
        }
        if (!function_exists('patient_wallet_paused')) {
            require_once __DIR__ . '/../includes/billing_pause.php';
        }
        if (!function_exists('user_referral_stamp_payment')) {
            require_once __DIR__ . '/../includes/user_referral.php';
        }
        if (function_exists('ensure_appointment_session_schema')) {
            ensure_appointment_session_schema($pdo);
        }
        $pdo->beginTransaction();
        $stmt = $pdo->prepare("
          SELECT a.*, p.id AS payment_id, p.status AS pay_status, p.amount,
                 pu.name AS patient_name, pu.id AS patient_user_id
          FROM appointments a
          JOIN users pu ON pu.id = a.patient_id
          LEFT JOIN payments p ON p.appointment_id = a.id
          WHERE a.id = ?
          LIMIT 1 FOR UPDATE
        ");
        $stmt->execute([$appointmentId]);
        $row = $stmt->fetch();
        if (!$row) {
            throw new RuntimeException('نوبت یافت نشد.');
        }
        if (!in_array((string) ($row['status'] ?? ''), ['CONFIRMED', 'COMPLETED'], true)) {
            throw new RuntimeException('فقط نوبت رزرو نهایی یا انجام‌شده از این فهرست پرداخت می‌شود.');
        }
        if ((string) ($row['pay_status'] ?? '') === 'PAID') {
            throw new RuntimeException('پرداخت این نوبت قبلاً ثبت شده است.');
        }
        $paymentId = trim((string) ($row['payment_id'] ?? ''));
        if ($paymentId === '') {
            throw new RuntimeException('پرداخت این نوبت پیدا نشد.');
        }
        $staffUserId = (string) ($user['id'] ?? '');
        $pdo->prepare("UPDATE payments SET status='PAID', ref_id='SECRETARY', recorded_by_user_id=? WHERE id=? AND status<>'PAID'")
            ->execute([$staffUserId, $paymentId]);
        $pdo->prepare('UPDATE appointments SET payment_confirmed_at=NOW() WHERE id=?')->execute([$appointmentId]);
        user_referral_stamp_payment($pdo, $paymentId, (string) ($row['patient_user_id'] ?? ''), (int) ($row['amount'] ?? 0));
        if (!patient_wallet_paused()) {
            wallet_release_visit_charge(
                $pdo,
                (string) ($row['patient_user_id'] ?? ''),
                $appointmentId,
                (int) ($row['amount'] ?? 0),
                'تسویه بدهی نوبت از فهرست پرداخت‌نشده'
            );
        }
        $pdo->commit();
        if (function_exists('staff_log_action')) {
            staff_log_action($pdo, $staffUserId, 'appointment_confirm_payment', 'appointment', $appointmentId, (string) ($row['patient_name'] ?? ''));
        }
        flash_set('success', 'پرداخت «' . (string) ($row['patient_name'] ?? 'مراجعه‌کننده') . '» ثبت شد.');
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        flash_set('error', $e->getMessage());
    }
    if (!str_contains($next, 'tab=')) {
        $next .= (str_contains($next, '?') ? '&' : '?') . 'tab=unpaid';
    }
    redirect($next);
}

if ($action === 'confirm_payment') {
    $appointmentId = trim((string) post('appointment_id'));
    try {
        $roomNo = function_exists('appointment_parse_room_choice')
            ? appointment_parse_room_choice((string) post('room_no'))
            : (int) post('room_no');
        if (post('pay_choice') === 'save_details') {
            staff_confirm_appointment_payment($pdo, $appointmentId, $user, [], (string) post('note'), $roomNo, false);
            flash_set('success', 'اتاق و یادداشت نوبت ذخیره شد.');
            redirect($next);
        }
        if (post('pay_choice') === 'unpaid') {
            $result = staff_confirm_appointment_unpaid($pdo, $appointmentId, $user, (string) post('note'), $roomNo);
            $flash = (payment_has_foreign_amount($result) || (function_exists('patient_wallet_paused') && patient_wallet_paused()))
                ? ('وقت «' . (string) $result['patient_name'] . '» رزرو شد و پرداخت‌نشده ماند.')
                : ('وقت «' . (string) $result['patient_name'] . '» رزرو شد و ' . format_price((int) $result['amount']) . ' از کیف پولش کسر شد.');
        } else {
            $result = staff_confirm_appointment_payment($pdo, $appointmentId, $user, $_FILES['receipt'] ?? [], (string) post('note'), $roomNo);
            $flash = 'پرداخت «' . (string) $result['patient_name'] . '» ثبت شد و وقت رزرو گردید.';
        }
        $next = preg_replace('/([?&]tab=)(?:reservations|reserved)(?=&|#|$)/', '${1}upcoming', $next) ?? $next;
        if (!str_contains($next, 'tab=')) {
            $next .= (str_contains($next, '?') ? '&' : '?') . 'tab=upcoming';
        }
        flash_set('success', $flash);
    } catch (Throwable $e) {
        flash_set('error', $e->getMessage());
        if (!str_contains($next, 'tab=')) {
            $next .= (str_contains($next, '?') ? '&' : '?') . 'tab=upcoming';
        }
    }
    redirect($next);
}

if ($action === 'cancel_patient') {
    $appointmentId = post('appointment_id');
    $note = post('note');
    try {
        $result = secretary_mark_patient_cancelled($pdo, $appointmentId, $user, $note, (string) post('cancel_side'));
        if (!str_contains($next, 'tab=')) {
            $next .= (str_contains($next, '?') ? '&' : '?') . 'tab=cancelled';
        }
        $sideText = ((string) ($result['side'] ?? '')) === 'clinic' ? 'کلینیک' : 'مراجع';
        $refundText = (int) ($result['refundAmount'] ?? 0) > 0
            ? ((function_exists('patient_wallet_paused') && patient_wallet_paused())
                ? (' ' . format_price((int) $result['refundAmount']) . ' قابل بازگشت ثبت شد.')
                : (' ' . format_price((int) $result['refundAmount']) . ' به کیف پول برگشت.'))
            : '';
        flash_set('success', 'کنسلی از سمت ' . $sideText . ' برای «' . (string) $result['patient_name'] . '» ثبت شد.' . $refundText);
    } catch (Throwable $e) {
        flash_set('error', $e->getMessage());
        if (!str_contains($next, 'tab=')) {
            $next .= (str_contains($next, '?') ? '&' : '?') . 'tab=upcoming';
        }
    }
    redirect($next);
}

flash_set('error', 'درخواست نامعتبر است.');
redirect('/secretary/appointments');
