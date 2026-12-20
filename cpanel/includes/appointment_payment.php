<?php
declare(strict_types=1);

function appointment_notify_saved_note(PDO $pdo, array $before, string $note, array $actor): void
{
    if (!in_array($actor['role'] ?? '', ['ADMIN','SECRETARY'],true) || trim($note)===''
        || trim($note)===trim((string)($before['staff_payment_note'] ?? ''))) {
        return;
    }
    try {
        require_once __DIR__ . '/staff_app.php';
        require_once __DIR__ . '/follow_up.php';
        follow_up_notify_staff_note($pdo,$before,$note,'sms_send_immediate');
    } catch (Throwable $e) {
        error_log('Staff note SMS unavailable after appointment update');
    }
}

require_once __DIR__ . '/notifications.php';
require_once __DIR__ . '/staff_desk.php';
require_once __DIR__ . '/patient_fee.php';

function appointment_is_card_receipt_pilot(array $row): bool
{
    return ($row['ref_id'] ?? $row['pay_ref'] ?? '') === 'CARD_PILOT';
}

/**
 * بیمار فیش را آپلود می‌کند؛ نوبت هنوز PENDING می‌ماند تا منشی تأیید کند.
 * @return array{payment_id:string,receipt_path:string}
 */
function patient_upload_appointment_receipt(PDO $pdo, string $appointmentId, string $patientId, array $file): array
{
    $stmt = $pdo->prepare("
      SELECT a.*, p.id AS payment_id, p.status AS pay_status, p.receipt_path, p.amount, p.ref_id,
             du.name AS doctor_name
      FROM appointments a
      JOIN payments p ON p.appointment_id = a.id
      JOIN doctor_profiles dp ON dp.id = a.doctor_id
      JOIN users du ON du.id = dp.user_id
      WHERE a.id = ? AND a.patient_id = ?
      LIMIT 1
    ");
    $stmt->execute([$appointmentId, $patientId]);
    $row = $stmt->fetch();
    if (!$row) {
        throw new RuntimeException('نوبت یافت نشد.');
    }
    $cardPilotUpload = appointment_is_card_receipt_pilot($row);
    $uploadStatus = (string) ($row['status'] ?? '');
    $uploadOpen = $uploadStatus === 'PENDING_PAYMENT' || ($cardPilotUpload && $uploadStatus === 'CONFIRMED');
    if (!$uploadOpen || (string) ($row['pay_status'] ?? '') !== 'PENDING') {
        throw new RuntimeException('برای این نوبت دیگر نمی‌توان فیش بارگذاری کرد.');
    }
    if (function_exists('receipt_upload_paused') && receipt_upload_paused() && !appointment_is_card_receipt_pilot($row)) {
        throw new RuntimeException('آپلود فیش فعلاً غیرفعال است.');
    }
    if (appointment_is_card_receipt_pilot($row) && strtotime((string) $row['starts_at']) <= time()) {
        throw new RuntimeException('مهلت بارگذاری فیش این نوبت گذشته است.');
    }

    $paymentId = (string) $row['payment_id'];
    $relative = staff_save_receipt($file, $paymentId);
    try {
        $saved = $pdo->prepare("
          UPDATE payments p JOIN appointments a ON a.id=p.appointment_id
          SET p.receipt_path=?, p.ref_id=COALESCE(NULLIF(p.ref_id,''),'RECEIPT')
          WHERE p.id=? AND p.status='PENDING' AND p.receipt_path <=> ?
            AND (a.status='PENDING_PAYMENT' OR (a.status='CONFIRMED' AND p.ref_id='CARD_PILOT'))
        ");
        $saved->execute([$relative, $paymentId, $row['receipt_path']]);
        if ($saved->rowCount() !== 1) {
            throw new RuntimeException('وضعیت نوبت تغییر کرده است. صفحه را تازه کنید.');
        }
    } catch (Throwable $e) {
        @unlink(staff_receipt_abs($relative));
        throw $e;
    }
    if (!empty($row['receipt_path'])) {
        $old = staff_receipt_abs((string) $row['receipt_path']);
        if (is_file($old)) {
            @unlink($old);
        }
    }

    $patient = $pdo->prepare('SELECT name FROM users WHERE id=? LIMIT 1');
    $patient->execute([$patientId]);
    $patientName = (string) ($patient->fetchColumn() ?: 'مراجعه‌کننده');
    $when = format_fa_datetime((string) ($row['starts_at'] ?? ''));

    notify_role(
        $pdo,
        'SECRETARY',
        'فیش پرداخت نوبت',
        "مراجعه‌کننده «{$patientName}» برای نوبت {$when} (درمانگر: {$row['doctor_name']}) فیش آپلود کرد. پس از بررسی، پرداخت را تأیید کنید.",
        '/secretary/appointments?tab=reservations',
        'appointment',
        $patientId
    );
    notify_role(
        $pdo,
        'ADMIN',
        'فیش پرداخت نوبت',
        "مراجعه‌کننده «{$patientName}» برای نوبت {$when} (درمانگر: {$row['doctor_name']}) فیش آپلود کرد.",
        '/admin/appointments?tab=upcoming',
        'appointment',
        $patientId
    );
    notify_doctor_profile(
        $pdo,
        (string) $row['doctor_id'],
        'فیش پرداخت نوبت',
        "مراجعه‌کننده «{$patientName}» برای نوبت {$when} فیش ارسال کرد — در انتظار تأیید منشی.",
        '/doctor/appointments?tab=upcoming',
        'appointment'
    );

    return ['payment_id' => $paymentId, 'receipt_path' => $relative];
}

/**
 * منشی/ادمین پرداخت را تأیید و نوبت را ثبت می‌کند.
 * اگر فیش جداگانه روی موبایل آمده باشد، بدون فایل هم قابل تأیید است.
 * @return array{appointment_id:string,patient_name:string,starts_at:string}
 */
function staff_confirm_appointment_payment(
    PDO $pdo,
    string $appointmentId,
    array $actor,
    array $file = [],
    string $note = '',
    int $roomNo = 0,
    bool $recordPayment = true
): array {
    require_once __DIR__ . '/appointment_session.php';
    require_once __DIR__ . '/wallet.php';
    require_once __DIR__ . '/user_referral.php';
    ensure_appointment_hold_columns($pdo);
    appointment_ensure_room_schema($pdo);
    ensure_wallet_schema($pdo);
    ensure_user_referral_schema($pdo);
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare("
          SELECT a.*, p.id AS payment_id, p.status AS pay_status, p.receipt_path, p.amount, p.amount_usd, p.amount_gbp, p.amount_eur, p.ref_id,
                 pu.name AS patient_name, pu.id AS patient_user_id
          FROM appointments a
          JOIN payments p ON p.appointment_id = a.id
          JOIN users pu ON pu.id = a.patient_id
          WHERE a.id = ?
          LIMIT 1 FOR UPDATE
        ");
        $stmt->execute([$appointmentId]);
        $row = $stmt->fetch();
        if (!$row) {
            throw new RuntimeException('نوبت یافت نشد.');
        }
        $holdStatus = (string) ($row['status'] ?? '');
        if (!in_array($holdStatus, ['PENDING_APPROVAL', 'PENDING_PAYMENT'], true)
            && !($holdStatus === 'CONFIRMED' && (!$recordPayment || ($row['pay_status'] ?? '') === 'PENDING'))) {
            throw new RuntimeException('این نوبت قابل تأیید پرداخت نیست.');
        }
        if (!empty($row['scheduled_hold']) && strtotime((string) $row['starts_at']) <= time()) {
            throw new RuntimeException('مهلت تأیید پرداخت این رزرو موقت به پایان رسیده است.');
        }
        if ($recordPayment && appointment_is_card_receipt_pilot($row)
            && (($actor['role'] ?? '') !== 'SECRETARY' || $holdStatus !== 'PENDING_PAYMENT'
                || strtotime((string) $row['starts_at']) <= time()
                || (trim((string) ($row['receipt_path'] ?? '')) === '')
                || (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE))) {
            throw new RuntimeException('ابتدا درخواست را تأیید و سپس رسید پنل یا واتساپ را بررسی کنید.');
        }
        $roomNo = appointment_assert_room_choice($pdo, $row, $roomNo > 0 ? $roomNo : (int) ($row['room_no'] ?? 0));
        $alreadyPaid = (string) ($row['pay_status'] ?? '') === 'PAID';

        if (!$recordPayment) {
            appointment_save_room($pdo, $actor, $row, $roomNo);
            $pdo->prepare('UPDATE appointments SET staff_payment_note=? WHERE id=?')->execute([trim($note), $appointmentId]);
            $pdo->commit();
            appointment_notify_saved_note($pdo,$row,$note,$actor);
            return ['appointment_id' => $appointmentId, 'patient_name' => (string) $row['patient_name'], 'starts_at' => (string) $row['starts_at']];
        }

        $paymentId = (string) $row['payment_id'];
        $staffUserId = (string) ($actor['id'] ?? '');
        $hasFile = (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE);
        $hasReceipt = $hasFile || trim((string) ($row['receipt_path'] ?? '')) !== '';
        $receiptPaused = function_exists('receipt_upload_paused') && receipt_upload_paused();
        if (!$alreadyPaid && !$hasReceipt && !$receiptPaused && !(payment_has_foreign_amount($row))) {
            throw new RuntimeException('برای تأیید پرداخت شده، فیش بانکی را بارگذاری کنید.');
        }

        if ($alreadyPaid && !$hasFile) {
            $pdo->prepare('UPDATE payments SET recorded_by_user_id=? WHERE id=?')
                ->execute([$staffUserId, $paymentId]);
        } elseif ($hasFile) {
            $relative = staff_save_receipt($file, $paymentId);
            if (!empty($row['receipt_path'])) {
                $old = staff_receipt_abs((string) $row['receipt_path']);
                if (is_file($old)) {
                    @unlink($old);
                }
            }
            if ($alreadyPaid) {
                $pdo->prepare('UPDATE payments SET receipt_path=?, recorded_by_user_id=? WHERE id=?')
                    ->execute([$relative, $staffUserId, $paymentId]);
            } else {
                $pdo->prepare('UPDATE payments SET receipt_path=?, status=?, ref_id=?, recorded_by_user_id=? WHERE id=?')
                    ->execute([$relative, 'PAID', 'SECRETARY', $staffUserId, $paymentId]);
            }
        } else {
            $pdo->prepare("UPDATE payments SET status=?, ref_id='SECRETARY', recorded_by_user_id=? WHERE id=?")
                ->execute(['PAID', $staffUserId, $paymentId]);
        }
        user_referral_stamp_payment($pdo, $paymentId, (string) ($row['patient_user_id'] ?? ''), (int) ($row['amount'] ?? 0));
        if (!$alreadyPaid) {
            $settledAmount = (int) ($row['amount'] ?? 0);
            wallet_release_visit_charge(
                $pdo,
                (string) ($row['patient_user_id'] ?? ''),
                $appointmentId,
                $settledAmount,
                'تسویه بدهی نوبت با فیش بانکی'
            );
        }

        $note = trim($note);
        if ($note !== '') {
            $pdo->prepare("
              UPDATE appointments
              SET status='CONFIRMED',
                  payment_confirmed_at=NOW(),
                  reviewed_at=COALESCE(reviewed_at, NOW()),
                  requested_at=COALESCE(requested_at, created_at),
                  staff_payment_note=?
              WHERE id=?
            ")->execute([$note, $appointmentId]);
        } else {
            $pdo->prepare("
              UPDATE appointments
              SET status='CONFIRMED',
                  payment_confirmed_at=NOW(),
                  reviewed_at=COALESCE(reviewed_at, NOW()),
                  requested_at=COALESCE(requested_at, created_at)
              WHERE id=?
            ")->execute([$appointmentId]);
        }
        appointment_save_room($pdo, $actor, $row, $roomNo);
        $pdo->commit();
        appointment_notify_saved_note($pdo,$row,$note,$actor);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }

    $patientName = (string) ($row['patient_name'] ?? 'مراجعه‌کننده');
    $when = format_fa_datetime((string) ($row['starts_at'] ?? ''));
    $roomBit = $roomNo > 0 && function_exists('clinic_room_label') ? ' در ' . clinic_room_label($roomNo) : '';
    $actorLabel = function_exists('staff_actor_label') ? staff_actor_label($actor) : (string) ($actor['name'] ?? 'منشی');

    if (function_exists('staff_log_action')) {
        staff_log_action($pdo, $staffUserId, 'appointment_confirm_payment', 'appointment', $appointmentId, $patientName);
    }

    if (!function_exists('therapy_self_appointments_path_for_id')) {
        require_once __DIR__ . '/booking_terms.php';
    }
    notify_user(
        $pdo,
        (string) ($row['patient_user_id'] ?? ''),
        'نوبت رزرو شد',
        "پرداخت نوبت {$when}{$roomBit} تأیید شد و وقت شما رزرو گردید.",
        therapy_self_appointments_path_for_id($pdo, (string) ($row['patient_user_id'] ?? '')),
        'appointment',
        $staffUserId !== '' ? $staffUserId : null
    );
    notify_doctor_profile(
        $pdo,
        (string) $row['doctor_id'],
        'نوبت تأیید شد',
        "پرداخت نوبت «{$patientName}» ({$when}{$roomBit}) توسط {$actorLabel} تأیید شد و وقت رزرو گردید.",
        '/doctor/appointments?tab=upcoming',
        'appointment'
    );
    if (function_exists('sms_notify_appointment_now')) {
        try {
            sms_notify_appointment_now($pdo, $appointmentId, 'booked');
        } catch (Throwable $ignored) {
        }
    }

    return [
        'appointment_id' => $appointmentId,
        'patient_name' => $patientName,
        'starts_at' => (string) ($row['starts_at'] ?? ''),
    ];
}

/**
 * منشی وقت را رزرو می‌کند ولی پرداخت نقدی/فیش نشده است.
 * حق مشاوره از کیف پول مراجع کم می‌شود و موجودی می‌تواند منفی شود.
 * @return array{appointment_id:string,patient_name:string,starts_at:string,amount:int,balance_after:int}
 */
function staff_confirm_appointment_unpaid(
    PDO $pdo,
    string $appointmentId,
    array $actor,
    string $note = '',
    int $roomNo = 0
): array {
    if (!function_exists('wallet_debit_balance_allow_negative')) {
        require_once __DIR__ . '/wallet.php';
    }
    if (function_exists('ensure_appointment_hold_columns')) {
        ensure_appointment_hold_columns($pdo);
    }
    ensure_wallet_schema($pdo);

    $stmt = $pdo->prepare("
      SELECT a.*, p.id AS payment_id, p.status AS pay_status, p.amount, p.amount_usd, p.amount_gbp, p.amount_eur, p.ref_id,
             pu.name AS patient_name, pu.id AS patient_user_id,
             dp.session_price
      FROM appointments a
      JOIN payments p ON p.appointment_id = a.id
      JOIN users pu ON pu.id = a.patient_id
      JOIN doctor_profiles dp ON dp.id = a.doctor_id
      WHERE a.id = ?
      LIMIT 1
    ");
    $stmt->execute([$appointmentId]);
    $row = $stmt->fetch();
    if (!$row) {
        throw new RuntimeException('نوبت یافت نشد.');
    }
    if (appointment_is_card_receipt_pilot($row) || !empty($row['scheduled_hold']) || !in_array((string) ($row['status'] ?? ''), ['PENDING_APPROVAL', 'PENDING_PAYMENT'], true)) {
        throw new RuntimeException('این رزرو موقت فقط پس از تأیید پرداخت قطعی می‌شود.');
    }
    if (!function_exists('appointment_assert_room_choice')) {
        require_once __DIR__ . '/appointment_session.php';
    }
    $roomNo = appointment_assert_room_choice($pdo, $row, $roomNo);
    if ((string) ($row['pay_status'] ?? '') === 'PAID') {
        throw new RuntimeException('پرداخت این نوبت قبلاً ثبت شده است.');
    }

    $amount = (int) ($row['amount'] ?? 0);
    if ($amount <= 0 && !(payment_has_foreign_amount($row))) {
        $amount = (int) ($row['session_price'] ?? 0);
        if (!function_exists('patient_fee_resolve_toman')) {
            require_once __DIR__ . '/patient_fee.php';
        }
        $patientUserIdForFee = (string) ($row['patient_user_id'] ?? '');
        if ($patientUserIdForFee !== '') {
            $amount = patient_fee_resolve_toman(patient_fee_load($pdo, $patientUserIdForFee), $amount);
        }
    }
    if ($amount <= 0 && !(payment_has_foreign_amount($row))) {
        throw new RuntimeException('حق مشاوره این درمانگر مشخص نیست.');
    }

    $patientUserId = (string) ($row['patient_user_id'] ?? '');
    $patientName = (string) ($row['patient_name'] ?? 'مراجعه‌کننده');
    $when = format_fa_datetime((string) ($row['starts_at'] ?? ''));
    $staffUserId = (string) ($actor['id'] ?? '');
    $note = trim($note);
    $paymentId = (string) $row['payment_id'];
    $walletPaused = (payment_has_foreign_amount($row)) || (function_exists('patient_wallet_paused') && patient_wallet_paused());
    if (!$walletPaused) {
        ensure_wallet($pdo, $patientUserId);
    }

    $pdo->beginTransaction();
    try {
        $balanceAfter = 0;
        if (!$walletPaused) {
            $balanceAfter = wallet_charge_visit(
                $pdo,
                $patientUserId,
                $appointmentId,
                $amount,
                'حق مشاوره پرداخت‌نشده — نوبت ' . $when
            );
        }
        $payUpdated = $pdo->prepare("
          UPDATE payments
          SET ref_id=?,
              recorded_by_user_id=?
          WHERE id=? AND status='PENDING'
        ");
        $payUpdated->execute([$walletPaused ? 'UNPAID' : 'WALLET_DEBT', $staffUserId, $paymentId]);
        if ($payUpdated->rowCount() < 1) {
            throw new RuntimeException('ثبت پرداخت‌نشده انجام نشد.');
        }
        if ($note !== '') {
            $updated = $pdo->prepare("
              UPDATE appointments
              SET status='CONFIRMED',
                  payment_confirmed_at=NOW(),
                  reviewed_at=COALESCE(reviewed_at, NOW()),
                  requested_at=COALESCE(requested_at, created_at),
                  staff_payment_note=?
              WHERE id=? AND status IN ('PENDING_APPROVAL','PENDING_PAYMENT')
            ");
            $updated->execute([$note, $appointmentId]);
        } else {
            $updated = $pdo->prepare("
              UPDATE appointments
              SET status='CONFIRMED',
                  payment_confirmed_at=NOW(),
                  reviewed_at=COALESCE(reviewed_at, NOW()),
                  requested_at=COALESCE(requested_at, created_at)
              WHERE id=? AND status IN ('PENDING_APPROVAL','PENDING_PAYMENT')
            ");
            $updated->execute([$appointmentId]);
        }
        if ($updated->rowCount() < 1) {
            throw new RuntimeException('رزرو نوبت انجام نشد.');
        }
        appointment_save_room($pdo, $actor, $row, $roomNo);
        $pdo->commit();
        appointment_notify_saved_note($pdo,$row,$note,$actor);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }

    $actorLabel = function_exists('staff_actor_label') ? staff_actor_label($actor) : (string) ($actor['name'] ?? 'منشی');
    if (function_exists('staff_log_action')) {
        staff_log_action($pdo, $staffUserId, 'appointment_confirm_unpaid', 'appointment', $appointmentId, $patientName);
    }

    $roomBit = $roomNo > 0 && function_exists('clinic_room_label') ? ' در ' . clinic_room_label($roomNo) : '';
    notify_user(
        $pdo,
        $patientUserId,
        'نوبت رزرو شد — پرداخت نشده',
        $walletPaused
            ? ('وقت ' . $when . $roomBit . ' رزرو شد و پرداخت‌نشده ثبت گردید.')
            : ('وقت ' . $when . $roomBit . ' رزرو شد. ' . format_price($amount) . ' حق مشاوره از کیف پول شما کسر شد. موجودی می‌تواند منفی باشد.'),
        $walletPaused ? '/dashboard/appointments' : '/dashboard/wallet',
        'appointment',
        $staffUserId !== '' ? $staffUserId : null
    );
    notify_doctor_profile(
        $pdo,
        (string) $row['doctor_id'],
        'نوبت رزرو شد',
        $walletPaused
            ? ('نوبت «' . $patientName . '» (' . $when . $roomBit . ') توسط ' . $actorLabel . ' رزرو شد و پرداخت‌نشده ماند.')
            : ('نوبت «' . $patientName . '» (' . $when . $roomBit . ') توسط ' . $actorLabel . ' رزرو شد. پرداخت نشده و حق مشاوره از کیف پول مراجع کسر شده است.'),
        '/doctor/appointments?tab=upcoming',
        'appointment'
    );
    if (function_exists('sms_notify_appointment_now')) {
        try {
            sms_notify_appointment_now($pdo, $appointmentId, 'booked');
        } catch (Throwable $ignored) {
        }
    }

    return [
        'appointment_id' => $appointmentId,
        'patient_name' => $patientName,
        'starts_at' => (string) ($row['starts_at'] ?? ''),
        'amount' => $amount,
        'balance_after' => $balanceAfter,
        'amount_usd' => $row['amount_usd'],
        'amount_gbp' => $row['amount_gbp'],
        'amount_eur' => $row['amount_eur'],
    ];
}

function appointment_awaiting_secretary_approval(array $row): bool
{
    return (string) ($row['status'] ?? '') === 'PENDING_APPROVAL';
}

/**
 * منشی درخواست رزرو سایت را تأیید می‌کند تا مراجع بتواند پرداخت کند.
 * @return array{appointment_id:string,patient_name:string,starts_at:string,card_pilot:bool,sms_status:?string,sms_error:?string}
 */
function staff_approve_appointment_booking(PDO $pdo, string $appointmentId, array $actor, int $roomNo = 0, string $note = ''): array
{
    if (function_exists('ensure_appointment_approval_status')) {
        ensure_appointment_approval_status($pdo);
    }

    $stmt = $pdo->prepare("
      SELECT a.*, pu.name AS patient_name, pu.id AS patient_user_id, pu.phone AS patient_phone,
             pu.username, p.ref_id, p.amount, p.amount_usd, p.amount_gbp, p.amount_eur,
             du.name AS doctor_name, dp.session_price, p.receipt_path
      FROM appointments a
      JOIN users pu ON pu.id = a.patient_id
      JOIN doctor_profiles dp ON dp.id = a.doctor_id
      JOIN users du ON du.id = dp.user_id
      LEFT JOIN payments p ON p.appointment_id = a.id
      WHERE a.id = ?
      LIMIT 1
    ");
    $stmt->execute([$appointmentId]);
    $row = $stmt->fetch();
    if (!$row) {
        throw new RuntimeException('نوبت یافت نشد.');
    }
    $cardPilot = appointment_is_card_receipt_pilot($row);
    $statusNow = (string) ($row['status'] ?? '');
    $resendPaySms = $cardPilot
        && $statusNow === 'PENDING_PAYMENT'
        && trim((string) ($row['receipt_path'] ?? '')) === '';
    if ($statusNow !== 'PENDING_APPROVAL' && !$resendPaySms) {
        throw new RuntimeException('این درخواست دیگر در انتظار تأیید اولیه نیست.');
    }

    if (function_exists('ensure_appointment_hold_columns')) {
        ensure_appointment_hold_columns($pdo);
    }
    $smsStatus = null;
    $smsError = null;
    if ($cardPilot) {
        $smsKey = '';
        require_once __DIR__ . '/booking_terms.php';
        require_once __DIR__ . '/outreach.php';
        if (($actor['role'] ?? '') !== 'SECRETARY' || !user_uses_card_receipt_pilot($row)) {
            throw new RuntimeException('این درخواست آزمایشی فقط توسط منشی قابل تأیید است.');
        }
        if (strtotime((string) $row['starts_at']) <= time()) {
            throw new RuntimeException('زمان این نوبت گذشته است.');
        }
        if (sms_iran_mobile((string) $row['patient_phone']) === null) {
            throw new RuntimeException('شماره موبایل ایرانی معتبر برای مراجع ثبت کنید.');
        }
        if ((int) ($row['session_price'] ?? 0) <= 0 && (int) ($row['amount'] ?? 0) <= 0) {
            throw new RuntimeException('مبلغ جلسه در پنل این درمانگر ثبت نشده است.');
        }
        ensure_outreach_schema($pdo);
        require_once __DIR__ . '/appointment_session.php';
        appointment_ensure_room_schema($pdo);
        $pdo->beginTransaction();
    }
    try {
        if ($cardPilot && $resendPaySms) {
            $updated = null;
        } elseif ($cardPilot) {
            $updated = $pdo->prepare("
              UPDATE appointments
              SET status='PENDING_PAYMENT',
                  reviewed_at=NOW(),
                  requested_at=COALESCE(requested_at, created_at),
                  scheduled_hold=1
              WHERE id=? AND status='PENDING_APPROVAL' AND starts_at>NOW()
            ");
            $updated->execute([$appointmentId]);
        } else {
            $updated = $pdo->prepare("
              UPDATE appointments
              SET status='PENDING_PAYMENT',
                  reviewed_at=NOW(),
                  requested_at=COALESCE(requested_at, created_at)
              WHERE id=? AND status='PENDING_APPROVAL'
            ");
            $updated->execute([$appointmentId]);
        }
        if ($updated !== null && $updated->rowCount() < 1) {
            throw new RuntimeException('تأیید درخواست انجام نشد.');
        }
        if ($cardPilot) {
            $roomNo = appointment_assert_room_choice($pdo, $row, $roomNo ?: (int) ($row['room_no'] ?? 0));
            appointment_save_room($pdo, $actor, $row, $roomNo);
            $pdo->prepare('UPDATE appointments SET staff_payment_note=? WHERE id=?')->execute([trim($note), $appointmentId]);
            $smsKey = 'appointment-card-pilot:pay:' . $appointmentId . ':' . date('YmdHis');
            $queued = sms_queue_extended(
                $pdo,
                (string) $row['patient_phone'],
                appointment_card_pilot_sms_body($row),
                'appointment_card_pilot',
                $smsKey,
                null,
                (string) $row['starts_at'],
                ['entity' => 'appointment_card_pilot', 'appointment_id' => $appointmentId]
            );
            if (!$queued) {
                throw new RuntimeException('شماره کارت وارد صف پیامک نشد. دوباره تلاش کنید.');
            }
            $pdo->commit();
            appointment_notify_saved_note($pdo,$row,$note,$actor);
        }
    } catch (Throwable $e) {
        if ($cardPilot && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }

    if ($cardPilot) {
        try {
            $smsReady = sms_connection_ready($pdo);
            if ($smsReady) {
                sms_send_immediate(
                    $pdo, (string) $row['patient_phone'], appointment_card_pilot_sms_body($row),
                    'appointment_card_pilot', $smsKey, (string) $row['starts_at']
                );
            }
            $sms = $pdo->prepare('SELECT status,last_error FROM sms_outbox WHERE dedup_key=? LIMIT 1');
            $sms->execute([hash('sha256', $smsKey)]);
            $delivery = $sms->fetch() ?: [];
            $smsStatus = (string) ($delivery['status'] ?? 'UNKNOWN');
            $smsError = !$smsReady && $smsStatus === 'PENDING'
                ? 'اتصال سرویس پیامک فعال نیست.'
                : ($delivery['last_error'] ?? null);
        } catch (Throwable $e) {
            error_log('Appointment card pilot SMS dispatch failed: ' . $appointmentId);
            $smsStatus = 'UNKNOWN';
        }
    }

    if ($cardPilot && in_array($smsStatus, ['FAILED', 'SKIPPED'], true)) {
        $pdo->prepare("
          UPDATE appointments a JOIN payments p ON p.appointment_id=a.id
          SET a.status='PENDING_APPROVAL'
          WHERE a.id=? AND a.status='PENDING_PAYMENT' AND p.ref_id='CARD_PILOT'
            AND p.status='PENDING' AND COALESCE(p.receipt_path,'')=''
        ")->execute([$appointmentId]);
    }

    $patientName = (string) ($row['patient_name'] ?? 'مراجعه‌کننده');
    $when = format_fa_datetime((string) ($row['starts_at'] ?? ''));
    $staffUserId = (string) ($actor['id'] ?? '');
    $actorLabel = function_exists('staff_actor_label') ? staff_actor_label($actor) : (string) ($actor['name'] ?? 'منشی');

    if (function_exists('staff_log_action')) {
        staff_log_action($pdo, $staffUserId, 'appointment_approve_booking', 'appointment', $appointmentId, $patientName);
    }

    if (!function_exists('therapy_self_appointments_path_for_id')) {
        require_once __DIR__ . '/booking_terms.php';
    }
    notify_user(
        $pdo,
        (string) ($row['patient_user_id'] ?? ''),
        $cardPilot && $smsStatus === 'SENT' ? 'پیامک واریز ارسال شد' : 'درخواست نوبت در حال بررسی است',
        $cardPilot ? "درخواست نوبت {$when} پذیرفته شد. پس از دریافت پیامک واریز، رسید را در «نوبت‌های من» یا واتساپ برای منشی بفرستید. نوبت با تأیید نهایی منشی قطعی می‌شود."
            : "درخواست نوبت {$when} بدون پرداخت آنلاین پذیرفته شد و در حال بررسی است. تا تأیید پرداخت توسط منشی، رزرو نهایی نمی‌شود.",
        therapy_self_appointments_path_for_id($pdo, (string) ($row['patient_user_id'] ?? '')),
        'appointment',
        $staffUserId !== '' ? $staffUserId : null
    );
    notify_doctor_profile(
        $pdo,
        (string) $row['doctor_id'],
        'درخواست نوبت تأیید شد',
        $cardPilot ? "درخواست نوبت «{$patientName}» ({$when}) توسط {$actorLabel} پذیرفته شد. تا تأیید فیش، رزرو نهایی نیست."
            : "درخواست نوبت «{$patientName}» ({$when}) توسط {$actorLabel} بدون پرداخت پذیرفته شد و در حال بررسی است.",
        '/doctor/appointments?tab=upcoming',
        'appointment'
    );

    if (!$cardPilot && function_exists('sms_notify_kind_enabled') && sms_notify_kind_enabled($pdo, 'approval') && function_exists('sms_queue')) {
        sms_queue(
            $pdo,
            (string) ($row['patient_phone'] ?? ''),
            'مانا کلینیک: درخواست نوبت شما تأیید شد. برای پرداخت وارد سایت شوید.',
            'approval'
        );
    }

    return [
        'appointment_id' => $appointmentId,
        'patient_name' => $patientName,
        'starts_at' => (string) ($row['starts_at'] ?? ''),
        'card_pilot' => $cardPilot,
        'sms_status' => $smsStatus,
        'sms_error' => $smsError,
    ];
}

/**
 * منشی درخواست رزرو سایت را رد می‌کند و ساعت را آزاد می‌کند.
 * @return array{appointment_id:string,patient_name:string,starts_at:string}
 */
function staff_reject_appointment_booking(PDO $pdo, string $appointmentId, array $actor, string $note = ''): array
{
    if (function_exists('ensure_appointment_approval_status')) {
        ensure_appointment_approval_status($pdo);
    }

    $note = trim($note);
    if ($note === '') {
        $note = 'درخواست نوبت توسط منشی تأیید نشد.';
    }

    $stmt = $pdo->prepare("
      SELECT a.*, pu.name AS patient_name, pu.id AS patient_user_id
      FROM appointments a
      JOIN users pu ON pu.id = a.patient_id
      WHERE a.id = ?
      LIMIT 1
    ");
    $stmt->execute([$appointmentId]);
    $row = $stmt->fetch();
    if (!$row) {
        throw new RuntimeException('نوبت یافت نشد.');
    }
    if (!in_array((string) ($row['status'] ?? ''), ['PENDING_APPROVAL', 'PENDING_PAYMENT'], true)) {
        throw new RuntimeException('این درخواست دیگر در انتظار بررسی نیست.');
    }

    if (!function_exists('wallet_release_open_visit')) {
        require_once __DIR__ . '/wallet.php';
    }
    wallet_release_open_visit($pdo, $appointmentId, 'برگشت بدهی؛ درخواست نوبت رد شد');
    $pdo->prepare("UPDATE payments SET status='FAILED' WHERE appointment_id=? AND status='PENDING'")
        ->execute([$appointmentId]);
    $updated = $pdo->prepare("
      UPDATE appointments
      SET status='CANCELLED',
          cancel_reason='rejected',
          cancellation_note=?,
          cancelled_by_user_id=?,
          cancelled_at=NOW()
      WHERE id=? AND status IN ('PENDING_APPROVAL','PENDING_PAYMENT')
    ");
    $updated->execute([$note, (string) ($actor['id'] ?? ''), $appointmentId]);
    if ($updated->rowCount() < 1) {
        throw new RuntimeException('رد درخواست انجام نشد.');
    }

    $patientName = (string) ($row['patient_name'] ?? 'مراجعه‌کننده');
    $when = format_fa_datetime((string) ($row['starts_at'] ?? ''));
    $staffUserId = (string) ($actor['id'] ?? '');
    $actorLabel = function_exists('staff_actor_label') ? staff_actor_label($actor) : (string) ($actor['name'] ?? 'منشی');

    if (function_exists('staff_log_action')) {
        staff_log_action($pdo, $staffUserId, 'appointment_reject_booking', 'appointment', $appointmentId, $patientName);
    }
    if (function_exists('sms_notify_appointment_now')) {
        try {
            sms_notify_appointment_now($pdo, $appointmentId, 'cancelled');
        } catch (Throwable $ignored) {
        }
    }

    if (!function_exists('therapy_self_appointments_path_for_id')) {
        require_once __DIR__ . '/booking_terms.php';
    }
    notify_user(
        $pdo,
        (string) ($row['patient_user_id'] ?? ''),
        'درخواست نوبت تأیید نشد',
        "درخواست نوبت {$when} توسط منشی تأیید نشد. در صورت نیاز ساعت دیگری انتخاب کنید.",
        therapy_self_appointments_path_for_id($pdo, (string) ($row['patient_user_id'] ?? '')),
        'appointment',
        $staffUserId !== '' ? $staffUserId : null
    );
    notify_doctor_profile(
        $pdo,
        (string) $row['doctor_id'],
        'درخواست نوبت رد شد',
        "درخواست نوبت «{$patientName}» ({$when}) توسط {$actorLabel} رد شد و ساعت آزاد گردید.",
        '/doctor/appointments?tab=cancelled',
        'appointment'
    );

    return [
        'appointment_id' => $appointmentId,
        'patient_name' => $patientName,
        'starts_at' => (string) ($row['starts_at'] ?? ''),
    ];
}

function appointment_approval_actions_html(array $row, string $next): string
{
    if (!appointment_awaiting_secretary_approval($row)) {
        return '';
    }
    $id = (string) ($row['id'] ?? '');
    ob_start();
    ?>
    <?php if (!function_exists('patient_wallet_paused') || !patient_wallet_paused()): ?>
    <form method="post" action="<?= e(url('/secretary/appointments')) ?>" style="display:flex;flex-wrap:wrap;gap:.4rem;align-items:center;margin:0">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="approve_booking">
      <input type="hidden" name="appointment_id" value="<?= e($id) ?>">
      <input type="hidden" name="next" value="<?= e($next) ?>">
      <button type="submit" class="btn btn-outline btn-sm" onclick="return confirm('درخواست بدون پرداخت پذیرفته شود و در حال بررسی بماند؟');">تأیید بدون پرداخت</button>
    </form>
    <?php endif; ?>
    <?= appointment_hold_reject_form_html($row, $next) ?>
    <?php if (!function_exists('patient_wallet_paused') || !patient_wallet_paused()): ?>
    <p class="muted" style="font-size:.75rem;margin:0;flex-basis:100%">تأیید بدون پرداخت فقط درخواست را در حال بررسی نگه می‌دارد. رزرو وقتی است که «پرداخت شده» را بزنید.</p>
    <?php endif; ?>
    <?php
    return (string) ob_get_clean();
}

function appointment_payment_awaiting_receipt_review(array $row): bool
{
    return (string) ($row['status'] ?? '') === 'PENDING_PAYMENT'
        && (string) ($row['pay_status'] ?? '') === 'PENDING'
        && trim((string) ($row['receipt_path'] ?? '')) !== '';
}

function appointment_payment_can_upload_receipt(array $row): bool
{
    if ((string) ($row['pay_status'] ?? '') !== 'PENDING') {
        return false;
    }
    $status = (string) ($row['status'] ?? '');

    return $status === 'PENDING_PAYMENT'
        || ($status === 'CONFIRMED' && appointment_is_card_receipt_pilot($row));
}

function appointment_pay_status_display(array $row): string
{
    if (appointment_payment_awaiting_receipt_review($row)) {
        return 'فیش ارسال شد — منتظر تأیید منشی';
    }
    if (appointment_awaiting_secretary_approval($row)) {
        return 'ارسال درخواست — پرداخت هنوز تأیید نشده';
    }
    if ((string) ($row['status'] ?? '') === 'PENDING_PAYMENT' && (string) ($row['pay_status'] ?? '') !== 'PAID') {
        return 'در حال بررسی — پرداخت هنوز تأیید نشده';
    }
    if ((string) ($row['ref_id'] ?? '') === 'UNPAID' && (string) ($row['pay_status'] ?? '') !== 'PAID') {
        return 'پرداخت نشده';
    }
    if ((string) ($row['ref_id'] ?? '') === 'WALLET_DEBT' && (string) ($row['pay_status'] ?? '') !== 'PAID') {
        return 'پرداخت نشده — کسر از کیف پول';
    }

    return payment_status_label((string) ($row['pay_status'] ?? ''));
}

function appointment_staff_can_mark_paid(array $row): bool
{
    return in_array((string) ($row['status'] ?? ''), ['PENDING_APPROVAL', 'PENDING_PAYMENT'], true);
}

function appointment_staff_can_record_settled_usd(array $row): bool
{
    return (payment_has_foreign_amount($row))
        && ($row['pay_status'] ?? '') === 'PENDING'
        && in_array($row['status'] ?? '', ['CONFIRMED', 'COMPLETED'], true);
}

/** فیش بارگذاری شده و هنوز تأیید نشده؛ روی نوبت قطعی هم دکمه تأیید دیده می‌شود. */
function appointment_staff_can_confirm_receipt(array $row): bool
{
    if (in_array((string) ($row['status'] ?? ''), ['CANCELLED', 'COMPLETED'], true)) {
        return false;
    }
    if ((string) ($row['pay_status'] ?? '') === 'PAID') {
        return false;
    }

    return trim((string) ($row['receipt_path'] ?? '')) !== '';
}

/**
 * منشی فیش را تأیید می‌کند: وقت ثبت می‌شود و پرداخت‌شده به حساب می‌آید.
 * بدهی قبلی کیف پول صفر می‌شود، چون پول با فیش پرداخت شده است.
 */
function staff_confirm_receipt_payment(PDO $pdo, string $paymentId, array $actor): array
{
    if (!function_exists('wallet_release_visit_charge')) {
        require_once __DIR__ . '/wallet.php';
    }
    $stmt = $pdo->prepare("
      SELECT a.*, p.id AS payment_id, p.status AS pay_status, p.receipt_path, p.amount, p.amount_usd, p.amount_gbp, p.amount_eur,
             pu.name AS patient_name, pu.id AS patient_user_id
      FROM payments p
      JOIN appointments a ON a.id = p.appointment_id
      JOIN users pu ON pu.id = a.patient_id
      WHERE p.id = ?
      LIMIT 1
    ");
    $stmt->execute([$paymentId]);
    $row = $stmt->fetch();
    if (!$row) {
        throw new RuntimeException('پرداخت یافت نشد.');
    }
    if (appointment_staff_can_record_settled_usd($row)) {
        $stmt = $pdo->prepare("
          UPDATE payments p JOIN appointments a ON a.id=p.appointment_id
          SET p.status='PAID', p.ref_id='SECRETARY', p.recorded_by_user_id=?
          WHERE p.id=? AND p.status='PENDING' AND (p.amount_usd IS NOT NULL OR p.amount_gbp IS NOT NULL OR p.amount_eur IS NOT NULL)
            AND a.status IN ('CONFIRMED','COMPLETED')
        ");
        $stmt->execute([(string) ($actor['id'] ?? ''), $paymentId]);
        if ($stmt->rowCount() !== 1) {
            throw new RuntimeException('وضعیت پرداخت تغییر کرده است.');
        }
        if (function_exists('staff_log_action')) {
            staff_log_action($pdo, (string) ($actor['id'] ?? ''), 'appointment_confirm_payment', 'appointment', (string) $row['id'], (string) $row['patient_name']);
        }

        return ['appointment_id' => (string) $row['id'], 'patient_name' => (string) $row['patient_name'], 'amount_usd' => $row['amount_usd'], 'amount_gbp' => $row['amount_gbp'], 'amount_eur' => $row['amount_eur']];
    }
    if (in_array((string) ($row['status'] ?? ''), ['CANCELLED', 'COMPLETED'], true)) {
        throw new RuntimeException('این نوبت دیگر قابل تأیید فیش نیست.');
    }
    if ((string) ($row['pay_status'] ?? '') === 'PAID') {
        throw new RuntimeException('فیش این نوبت قبلاً تأیید شده است.');
    }
    if (trim((string) ($row['receipt_path'] ?? '')) === '') {
        throw new RuntimeException('اول فیش پرداختی را بارگذاری کنید، بعد تأیید فیش را بزنید.');
    }

    $appointmentId = (string) $row['id'];
    if (appointment_staff_can_mark_paid($row)) {
        return staff_confirm_appointment_payment($pdo, $appointmentId, $actor);
    }
    $staffUserId = (string) ($actor['id'] ?? '');
    $amount = (int) ($row['amount'] ?? 0);
    $pdo->prepare("UPDATE payments SET status='PAID', ref_id='SECRETARY', recorded_by_user_id=? WHERE id=? AND status<>'PAID'")
        ->execute([$staffUserId, $paymentId]);
    $pdo->prepare("
      UPDATE appointments
      SET status='CONFIRMED',
          payment_confirmed_at=NOW(),
          reviewed_at=COALESCE(reviewed_at, NOW())
      WHERE id=? AND status<>'CANCELLED'
    ")->execute([$appointmentId]);
    wallet_release_visit_charge(
        $pdo,
        (string) ($row['patient_user_id'] ?? ''),
        $appointmentId,
        $amount,
        'تسویه بدهی؛ تأیید فیش بانکی'
    );
    if (!function_exists('user_referral_stamp_payment')) {
        require_once __DIR__ . '/user_referral.php';
    }
    user_referral_stamp_payment($pdo, $paymentId, (string) ($row['patient_user_id'] ?? ''), $amount);
    if (function_exists('staff_log_action')) {
        staff_log_action($pdo, $staffUserId, 'appointment_confirm_payment', 'appointment', $appointmentId, (string) ($row['patient_name'] ?? ''));
    }

    $patientName = (string) ($row['patient_name'] ?? 'مراجعه‌کننده');
    $when = format_fa_datetime((string) ($row['starts_at'] ?? ''));
    if (function_exists('notify_user')) {
        if (!function_exists('therapy_self_appointments_path_for_id')) {
            require_once __DIR__ . '/booking_terms.php';
        }
        notify_user(
            $pdo,
            (string) ($row['patient_user_id'] ?? ''),
            'پرداخت نوبت تأیید شد',
            "فیش نوبت {$when} تأیید شد و وقت شما ثبت گردید.",
            therapy_self_appointments_path_for_id($pdo, (string) ($row['patient_user_id'] ?? '')),
            'appointment',
            $staffUserId !== '' ? $staffUserId : null
        );
    }
    if (function_exists('sms_notify_appointment_now')) {
        try {
            sms_notify_appointment_now($pdo, $appointmentId, 'booked');
        } catch (Throwable $ignored) {
        }
    }

    return [
        'appointment_id' => $appointmentId,
        'patient_name' => $patientName,
        'starts_at' => (string) ($row['starts_at'] ?? ''),
    ];
}

function appointment_hold_requested_at(array $row): string
{
    $requested = trim((string) ($row['requested_at'] ?? ''));
    if ($requested !== '') {
        return $requested;
    }

    return trim((string) ($row['created_at'] ?? ''));
}

function appointment_hold_times_html(array $row): string
{
    $requested = trim((string) ($row['requested_at'] ?? ''));
    $confirmed = trim((string) ($row['payment_confirmed_at'] ?? ''));
    $reviewed = trim((string) ($row['reviewed_at'] ?? ''));
    if ($requested === '' && $confirmed === '' && $reviewed === '') {
        return '';
    }
    $parts = [];
    if ($requested !== '') {
        $parts[] = 'درخواست: ' . format_fa_datetime($requested);
    }
    if ($reviewed !== '' && $confirmed === '') {
        $parts[] = 'بررسی منشی: ' . format_fa_datetime($reviewed);
    }
    if ($confirmed !== '') {
        $parts[] = 'تأیید پرداخت: ' . format_fa_datetime($confirmed);
    }

    return '<div class="appt-hold-times muted" style="font-size:.8rem;margin-top:.35rem">' . e(implode(' · ', $parts)) . '</div>';
}

function appointment_patient_phase_html(array $row, bool $omitReservedLabel = false): string
{
    $status = (string) ($row['status'] ?? '');
    $requestedRaw = trim((string) ($row['requested_at'] ?? ''));
    $confirmed = trim((string) ($row['payment_confirmed_at'] ?? ''));
    $reserved = in_array($status, ['CONFIRMED', 'COMPLETED'], true);
    $isHold = in_array($status, ['PENDING_APPROVAL', 'PENDING_PAYMENT'], true);
    if (!$isHold && !($reserved && ($requestedRaw !== '' || $confirmed !== ''))) {
        return '';
    }
    $requested = $requestedRaw !== '' ? $requestedRaw : appointment_hold_requested_at($row);
    $reviewing = $status === 'PENDING_PAYMENT' || $reserved;
    $sent = $requested !== '' || $status === 'PENDING_APPROVAL' || $reviewing;
    $items = [
        [$sent, $status === 'PENDING_APPROVAL' && !$reviewing, 'ارسال درخواست', $requested !== '' ? format_fa_time($requested) : ''],
        [$reviewing, $status === 'PENDING_PAYMENT', 'در حال بررسی', ''],
        [$reserved, false, 'رزرو شده', $confirmed !== '' ? format_fa_time($confirmed) : ''],
    ];
    $html = '';
    foreach ($items as [$done, $current, $label, $time]) {
        if ($omitReservedLabel && $label === 'رزرو شده') {
            continue;
        }
        $cls = $done ? 'is-done' : ($current ? 'is-current' : '');
        if (!$done && $current) {
            $cls = 'is-current';
        } elseif ($done && $current) {
            $cls = 'is-current';
        } elseif ($done) {
            $cls = 'is-done';
        }
        $text = $label . ($time !== '' ? ' · ' . $time : '');
        $html .= '<li class="' . e($cls) . '">' . e($text) . '</li>';
    }
    if ($html === '') {
        return '';
    }

    return '<ol class="appt-phases">' . $html . '</ol>';
}

function appointment_hold_reject_form_html(array $row, string $next): string
{
    if (!appointment_staff_can_mark_paid($row) && !appointment_awaiting_secretary_approval($row)) {
        return '';
    }
    if (!in_array((string) ($row['status'] ?? ''), ['PENDING_APPROVAL', 'PENDING_PAYMENT'], true)) {
        return '';
    }
    $id = (string) ($row['id'] ?? '');
    ob_start();
    ?>
    <form method="post" action="<?= e(url('/secretary/appointments')) ?>" style="display:flex;flex-wrap:wrap;gap:.4rem;align-items:center;margin:0">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="reject_booking">
      <input type="hidden" name="appointment_id" value="<?= e($id) ?>">
      <input type="hidden" name="next" value="<?= e($next) ?>">
      <button type="submit" class="btn btn-outline btn-sm" onclick="return confirm('این درخواست رد شود و ساعت دوباره آزاد گردد؟');">رد درخواست</button>
    </form>
    <?php
    return (string) ob_get_clean();
}

function appointment_staff_mark_paid_form_html(array $row, string $next, string $action = '/secretary/appointments', bool $calendar = false): string
{
    if (!appointment_staff_can_mark_paid($row) && !($calendar && ($row['status'] ?? '') === 'CONFIRMED')) {
        return '';
    }
    $id = (string) ($row['id'] ?? '');
    $cardPilot = appointment_is_card_receipt_pilot($row);
    if (!function_exists('secretary_room_choice_list')) {
        require_once __DIR__ . '/secretary_week_grid.php';
    }
    if ($cardPilot) {
        if ((current_user()['role'] ?? '') !== 'SECRETARY') {
            return '';
        }
        $initial = ($row['status'] ?? '') === 'PENDING_APPROVAL';
        $ready = appointment_payment_awaiting_receipt_review($row);
        $online = appointment_is_online_mode($row);
        ob_start();
        ?>
        <form class="appt-pilot-stage" method="post" action="<?= e(url($initial ? '/secretary/appointments' : $action)) ?>">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="<?= $initial ? 'approve_booking' : 'confirm_payment' ?>">
          <input type="hidden" name="appointment_id" value="<?= e($id) ?>">
          <input type="hidden" name="next" value="<?= e($next) ?>">
          <div class="appt-pilot-stage-row">
            <fieldset>
              <legend class="label">اتاق جلسه</legend>
              <div class="sec-room-picks">
                <?php if ($online): ?>
                  <label class="sec-room-pick"><input type="radio" name="room_no" value=""<?= empty($row['room_no']) ? ' checked' : '' ?>><span>بدون اتاق</span></label>
                <?php endif; ?>
                <?php foreach (secretary_room_choice_list() as $choice): ?>
                  <label class="sec-room-pick">
                    <input type="radio" name="room_no" value="<?= e($choice['value']) ?>"<?= (string) ($row['room_no'] ?? '') === $choice['value'] ? ' checked' : '' ?><?= $online ? '' : ' required' ?>>
                    <span><?= e($choice['label']) ?></span>
                  </label>
                <?php endforeach; ?>
              </div>
            </fieldset>
            <div class="appt-pilot-stage-buttons">
            <?php if ($initial || $ready): ?>
              <button class="btn btn-primary btn-sm" type="submit" name="pay_choice" value="paid"><?= $initial ? 'تأیید اولیه' : 'تأیید نهایی' ?></button>
            <?php else: ?>
              <button class="btn btn-outline btn-sm" type="button" disabled>در انتظار پرداخت</button>
            <?php endif; ?>
              <button class="btn btn-outline btn-sm" type="submit" name="reject_request" value="1" formaction="<?= e(url('/secretary/appointments')) ?>" formnovalidate onclick="return confirm('درخواست رد شود؟')">رد درخواست</button>
            </div>
          </div>
          <label>
            <span class="label">یادداشت منشی</span>
            <textarea class="input" id="pilot-note-<?= e($id) ?>" name="note" rows="2"><?= e(trim((string) ($row['staff_payment_note'] ?? ''))) ?></textarea>
          </label>
        </form>
        <?php
        return (string) ob_get_clean();
    }
    $fee = (int) ($row['amount'] ?? 0);
    if ($fee <= 0) {
        $fee = (int) ($row['session_price'] ?? 0);
    }
    $isForeign = (payment_has_foreign_amount($row));
    $receiptRequired = !$isForeign
        && ($row['pay_status'] ?? '') !== 'PAID'
        && trim((string) ($row['receipt_path'] ?? '')) === ''
        && (!function_exists('receipt_upload_paused') || !receipt_upload_paused());
    $online = function_exists('appointment_is_online_mode') && appointment_is_online_mode($row);
    ob_start();
    ?>
    <form method="post" action="<?= e(url($action)) ?>" enctype="multipart/form-data" class="appt-confirm-pay-form sec-room-form<?= $cardPilot ? ' appt-pilot-final' : '' ?>" style="display:flex;flex-wrap:wrap;gap:.45rem;align-items:end;margin:0;flex-basis:100%">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="confirm_payment">
      <input type="hidden" name="appointment_id" value="<?= e($id) ?>">
      <input type="hidden" name="next" value="<?= e($next) ?>">
      <?php if ($cardPilot && ($online || !empty($row['room_no']))): ?>
        <input type="hidden" name="room_no" value="<?= e((string) ($row['room_no'] ?? '')) ?>">
      <?php else: ?>
      <fieldset style="flex:1 1 12rem;min-inline-size:0;margin:0;padding:0;border:0">
        <legend class="label" style="padding:0;font-size:.75rem">اتاق جلسه<?= $online ? ' (اختیاری)' : ' (الزامی)' ?></legend>
        <div class="sec-room-picks" style="margin:0;min-height:2.75rem;align-items:center">
          <?php $selectedRoom = (int) ($row['room_no'] ?? 0); ?>
          <?php if ($online): ?>
            <label class="sec-room-pick">
              <input type="radio" name="room_no" value=""<?= $selectedRoom === 0 ? ' checked' : '' ?>>
              <span>بدون اتاق</span>
            </label>
          <?php endif; ?>
          <?php foreach (secretary_room_choice_list() as $choice): ?>
            <label class="sec-room-pick">
              <input type="radio" name="room_no" value="<?= e($choice['value']) ?>"<?= $selectedRoom === (int) $choice['value'] ? ' checked' : '' ?><?= $online ? '' : ' required' ?>>
              <span><?= e($choice['label']) ?></span>
            </label>
          <?php endforeach; ?>
        </div>
      </fieldset>
      <?php endif; ?>
      <label style="flex:1 1 12rem;min-width:0;margin:0">
        <span class="label" style="font-size:.75rem">یادداشت منشی</span>
        <textarea class="input" name="note" rows="1" style="display:block;width:100%;height:2.75rem;min-height:2.75rem;box-sizing:border-box;resize:none" placeholder="مثلاً کارت‌به‌کارت شد، یا پرداخت نقدی در کلینیک"><?= e(trim((string) ($row['staff_payment_note'] ?? ''))) ?></textarea>
      </label>
      <?php if ($receiptRequired): ?>
      <label class="btn btn-outline btn-sm staff-receipt-pick" title="برای پرداخت شده لازم است">
        فیش بانکی
        <input type="file" name="receipt" accept="image/jpeg,image/png,image/webp,application/pdf">
      </label>
      <?php endif; ?>
      <?php if (!$calendar || ($row['status'] ?? '') !== 'CONFIRMED' || ($row['pay_status'] ?? '') !== 'PAID'): ?>
        <button type="submit" class="btn btn-primary btn-sm" name="pay_choice" value="paid"<?= !$cardPilot && $receiptRequired ? ' onclick="var f=this.form.querySelector(&quot;input[name=receipt]&quot;); if(!f||!f.value){ alert(&quot;فیش بانکی را در همین فرم انتخاب کنید.&quot;); return false; }"' : '' ?>><?= $cardPilot ? 'تأیید نهایی' : 'تایید اولیه برای پرداخت' ?></button>
      <?php endif; ?>
      <?php if (!$cardPilot && $calendar): ?>
        <button type="submit" class="btn btn-outline btn-sm" name="pay_choice" value="save_details"><?= ($row['pay_status'] ?? '') === 'PAID' ? 'ذخیره اتاق و یادداشت' : 'پرداخت نشد' ?></button>
      <?php elseif (!$cardPilot && empty($row['scheduled_hold'])): ?>
      <button type="submit" class="btn btn-outline btn-sm" name="pay_choice" value="unpaid" onclick="return confirm(<?= json_encode(($isForeign || (function_exists('patient_wallet_paused') && patient_wallet_paused())) ? 'پرداخت نشده ثبت شود و این وقت رزرو گردد؟' : ('پرداخت نشده: ' . format_price($fee) . ' حق مشاوره از کیف پول مراجع کم شود؟ موجودی می‌تواند منفی شود و وقت رزرو می‌گردد.'), JSON_UNESCAPED_UNICODE) ?>);">پرداخت نشد</button>
      <?php endif; ?>
    </form>
    <?php if (!$calendar): ?>
    <p class="muted" style="font-size:.75rem;margin:0;flex-basis:100%"><?php if ($cardPilot): ?>فیش را ببینید. «تأیید نهایی» این وقت را رزرو می‌کند.<?php elseif (!empty($row['scheduled_hold'])): ?>رزرو موقت پس از ثبت پرداخت قطعی می‌شود.<?php elseif ($isForeign || (function_exists('patient_wallet_paused') && patient_wallet_paused())): ?><?= $online ? 'جلسه آنلاین است و اتاق اجباری نیست. ' : 'برای جلسه حضوری قبل از تأیید، اتاق را انتخاب کنید. ' ?>«تایید اولیه برای پرداخت» وقت را رزرو و پرداخت‌شده می‌کند. «پرداخت نشد» وقت را رزرو می‌کند و پرداخت را باز می‌گذارد.<?php else: ?><?= $online ? 'جلسه آنلاین است و اتاق اجباری نیست. ' : 'برای جلسه حضوری قبل از تأیید، اتاق را انتخاب کنید. ' ?>«تایید اولیه برای پرداخت» فقط با بارگذاری فیش بانکی ثبت می‌شود و بدهی کیف پول را صفر می‌کند. «پرداخت نشده» وقت را رزرو می‌کند و حق ویزیت را از کیف پول کم می‌کند، حتی اگر موجودی منفی شود.<?php endif; ?></p>
    <?php endif;
    return (string) ob_get_clean();
}
