<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/appointment_session.php';
require_once __DIR__ . '/../includes/secretary_patient.php';
$user = require_login(['SECRETARY']);
csrf_verify();
$actorId = (string) $user['id'];
$actorName = staff_actor_label($user);
$appNext = safe_next_path(post('next'));
if ($appNext === null || !str_starts_with($appNext, '/app')) {
    $appNext = '';
}
$bookRedirect = static function (string $fallback) use ($appNext): never {
    redirect($appNext !== '' ? $appNext : $fallback);
};

$patientId = post('patient_id');
$doctorId = post('doctor_id');
$date = post('date');
$time = post('time');
$notes = post('notes');
$notes = preg_match('/[^\s\p{C}]/u', $notes) ? $notes : null;
$sessionMode = function_exists('appointment_normalize_session_mode')
    ? appointment_normalize_session_mode(post('session_mode'))
    : 'IN_PERSON';
$roomNo = function_exists('appointment_parse_room_choice')
    ? appointment_parse_room_choice((string) post('room_no'))
    : (int) post('room_no');

if ($doctorId === '' || $date === '' || $time === '') {
    flash_set('error', 'اطلاعات نوبت ناقص است.');
    $bookRedirect('/secretary/appointments?tab=new');
}
if (!function_exists('appointment_date_within_horizon')) {
    require_once __DIR__ . '/../includes/availability.php';
}
if (!appointment_date_within_horizon($date)) {
    flash_set('error', 'نوبت فقط تا دو هفته آینده قابل ثبت است.');
    $bookRedirect('/secretary/appointments?tab=new');
}
if (!function_exists('therapist_date_is_closed')) {
    require_once __DIR__ . '/../includes/therapist_presence.php';
}
if (therapist_date_is_closed($pdo, $doctorId, $date)) {
    flash_set('error', 'در این تاریخ درمانگر حضور ندارد.');
    $bookRedirect('/secretary/appointments?tab=new');
}

if ($patientId === '') {
    flash_set('error', 'مراجعه‌کننده را انتخاب کنید.');
    $bookRedirect('/secretary/appointments?tab=new');
}

if (str_starts_with($patientId, 'outreach:')) {
    flash_set('error', 'این کاربر غیرفعال است. اول از فهرست مراجعه‌کنندگان فعالش کنید.');
    $bookRedirect('/secretary/appointments?tab=new');
}
if ($patientId !== '') {
    $account = $pdo->prepare('SELECT is_disabled FROM users WHERE id=? LIMIT 1');
    $account->execute([$patientId]);
    $accountRow = $account->fetch();
    if ($accountRow && (int) ($accountRow['is_disabled'] ?? 0) === 1) {
        flash_set('error', 'این کاربر غیرفعال است. اول از فهرست مراجعه‌کنندگان فعالش کنید.');
        $bookRedirect('/secretary/appointments?tab=new');
    }
    if (function_exists('secretary_patient_creator_unknown')) {
        $creatorStmt = $pdo->prepare("
          SELECT u.role, cu.name AS created_by_name, cu.username AS created_by_username, cu.role AS created_by_role
          FROM users u
          LEFT JOIN users cu ON cu.id = u.created_by_user_id
          WHERE u.id=? LIMIT 1
        ");
        $creatorStmt->execute([$patientId]);
        $creatorRow = $creatorStmt->fetch() ?: [];
        if ($creatorRow && secretary_patient_creator_unknown($creatorRow)) {
            flash_set('error', 'ثبت‌کننده این مراجعه‌کننده نامشخص است. اول از فهرست مراجعه‌کنندگان فعالش کنید.');
            $bookRedirect('/secretary/appointments?tab=new');
        }
    }
}

if ($patientId !== '' && function_exists('secretary_complete_patient_profile')) {
    $setupError = secretary_complete_patient_profile($pdo, $patientId);
    if ($setupError !== null) {
        flash_set('error', $setupError);
        $bookRedirect('/secretary/appointments?tab=new');
    }
}

$referralToSave = null;
if (post('patient_id') !== '') {
    if (!function_exists('user_referral_of')) {
        require_once __DIR__ . '/../includes/user_referral.php';
    }
    if (user_referral_of($pdo, $patientId) === null) {
        $referralToSave = user_referral_normalize((string) post('legacy_referral'));
        if ($referralToSave === null) {
            $referralToSave = user_referral_normalize((string) post('new_referral_source'));
        }
        if ($referralToSave === null) {
            flash_set('error', 'معرف را انتخاب کنید.');
            $bookRedirect('/secretary/appointments?tab=new');
        }
    }
}

$doc = $pdo->prepare('SELECT * FROM doctor_profiles WHERE id=? AND is_active=1 AND is_approved=1');
$doc->execute([$doctorId]);
$doctor = $doc->fetch();
if (!$doctor) {
    flash_set('error', 'دکتر یافت نشد.');
    $bookRedirect('/secretary/appointments?tab=new');
}
if ($patientId !== '' && (string) ($doctor['user_id'] ?? '') === $patientId) {
    flash_set('error', 'نمی‌توان برای خودِ درمانگر، نوبت همان درمانگر را ثبت کرد.');
    $bookRedirect('/secretary/appointments?tab=new');
}

$av = $pdo->prepare('SELECT * FROM availabilities WHERE doctor_id=? AND date=?');
$av->execute([$doctorId, $date]);
$availability = $av->fetch();
if (!$availability) {
    flash_set('error', 'این روز برای دکتر خالی نیست.');
    $bookRedirect('/secretary/appointments?tab=new');
}

if (!appointment_booking_time_allowed($availability, $time)) {
    flash_set('error', 'ساعت یا دقیقه نامعتبر است.');
    $bookRedirect('/secretary/appointments?tab=new');
}

$startsAt = appointment_slot_starts_at($date, $time);
$endsAt = date('Y-m-d H:i:s', strtotime($startsAt) + (appointment_slot_minutes() * 60));

if (appointment_has_overlap($pdo, $doctorId, $startsAt, $endsAt)) {
    flash_set('error', 'این ساعت و دقیقه با نوبت دیگری تداخل دارد.');
    $bookRedirect('/secretary/appointments?tab=new');
}

$payMethod = (string) post('pay_method');
$requestedStatus = (string) post('appointment_status');
if ($requestedStatus !== '' && !in_array($requestedStatus, ['PENDING_PAYMENT', 'CONFIRMED', 'CANCELLED'], true)) {
    flash_set('error', 'وضعیت نوبت نامعتبر است.');
    $bookRedirect('/secretary/appointments?tab=new');
}
$walletPaused = function_exists('patient_wallet_paused') && patient_wallet_paused();
$receiptPaused = function_exists('receipt_upload_paused') && receipt_upload_paused();
if ($walletPaused) {
    if (!in_array($payMethod, ['paid', 'unpaid'], true)) {
        $payMethod = 'unpaid';
    }
} elseif (!in_array($payMethod, ['wallet', 'card', 'later'], true)) {
    $payMethod = !empty($_FILES['receipt']['name']) ? 'card' : 'later';
}
$feeRow = patient_fee_load($pdo, $patientId);
$savedFeeConfirmation = patient_fee_booking_confirmation($feeRow, $patientId);
$submittedFeeConfirmation = $_POST['fee_confirmation'] ?? null;
// Browsers omit unchecked checkboxes. Older forms use a different checked value.
if (!is_string($submittedFeeConfirmation) || trim($submittedFeeConfirmation) === '') {
    flash_set('error', 'تیک تأیید محل اقامت و مبلغ ویزیت این نوبت را بزنید.');
    $bookRedirect('/secretary/appointments?tab=new');
}
$feeResidence = post('fee_residence');
$feeValues = patient_fee_booking_values($feeResidence, post('fee_amount'));
if ($feeValues === null) {
    flash_set('error', 'محل اقامت و مبلغ معتبر ویزیت را وارد کنید.');
    $bookRedirect('/secretary/appointments?tab=new');
}
[, $amount, , $amountUsd, , $amountGbp, $amountEur] = $feeValues;
$amount = $amount ?? 0;
if ($amountUsd !== null || $amountGbp !== null || $amountEur !== null) {
    $walletPaused = true;
    $payMethod = post('pay_method') === 'paid' ? 'paid' : 'unpaid';
}
// Old cached forms may omit appointment_status; keep their previous first-session behaviour.
if ($requestedStatus === '') {
    $requestedStatus = in_array($payMethod, ['paid', 'wallet', 'card'], true) ? 'CONFIRMED' : 'PENDING_PAYMENT';
}
$isCancelled = $requestedStatus === 'CANCELLED';
if ($isCancelled && !$walletPaused && in_array($payMethod, ['wallet', 'card'], true)) {
    flash_set('error', 'برای نوبت لغوشده، پرداخت از کیف پول یا کارت به کارت ثبت نمی‌شود.');
    $bookRedirect('/secretary/appointments?tab=new');
}
if (!$receiptPaused && $payMethod === 'card' && empty($_FILES['receipt']['name'])) {
    flash_set('error', 'برای کارت به کارت، فیش را بارگذاری کنید.');
    $bookRedirect('/secretary/appointments?tab=new');
}
if (!$walletPaused && ($payMethod === 'wallet' || $payMethod === 'later')) {
    require_once __DIR__ . '/../includes/wallet.php';
    ensure_wallet_schema($pdo);
    $wallet = ensure_wallet($pdo, $patientId);
    if ($payMethod === 'wallet' && (int) ($wallet['balance'] ?? 0) < $amount) {
        flash_set('error', 'موجودی کیف پول مراجع برای این نوبت کافی نیست.');
        $bookRedirect('/secretary/appointments?tab=new');
    }
}

$roomDraft = [
    'id' => '',
    'starts_at' => $startsAt,
    'ends_at' => $endsAt,
    'session_mode' => $sessionMode,
    'patient_id' => $patientId,
    'doctor_id' => $doctorId,
];
try {
    $roomNo = appointment_assert_room_choice($pdo, $roomDraft, $roomNo);
} catch (Throwable $e) {
    flash_set('error', $e->getMessage());
    $bookRedirect('/secretary/appointments?tab=new');
}

$repeatEvery = (string) post('repeat_every');
if (!in_array($repeatEvery, ['week', 'biweek', 'month'], true)) {
    $repeatEvery = '';
}
$repeatCount = 1;
if ($repeatEvery !== '') {
    $repeatDigits = preg_replace('/\D+/', '', strtr((string) post('repeat_count'), [
        '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
        '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
    ])) ?? '';
    $repeatCount = (int) $repeatDigits;
    if ($repeatCount < 2) {
        $repeatCount = 2;
    }
    if ($repeatCount > 12) {
        $repeatCount = 12;
    }
}
// This count includes the selected date, and applies only to explicit manual paid entries.
$paidScope = $repeatCount > 1 && $payMethod === 'paid' ? (string) post('paid_scope') : 'first';
if ($paidScope === '') {
    $paidScope = 'first';
}
$paidCount = 1;
if ($paidScope === 'count') {
    $paidDigits = strtr((string) post('paid_count'), [
        '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
        '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
    ]);
    if (!ctype_digit($paidDigits) || (int) $paidDigits < 1 || (int) $paidDigits > $repeatCount) {
        flash_set('error', 'تعداد جلسات پرداخت‌شده باید بین یک و تعداد کل جلسات باشد.');
        $bookRedirect('/secretary/appointments?tab=new');
    }
    $paidCount = (int) $paidDigits;
} elseif (!in_array($paidScope, ['first', 'all'], true)) {
    flash_set('error', 'تعداد جلسات پرداخت‌شده نامعتبر است.');
    $bookRedirect('/secretary/appointments?tab=new');
}
$repeatDates = appointment_repeat_dates($date, $repeatEvery, $repeatCount);
$slotMinutes = appointment_slot_minutes();
$occurrences = [];
$skipped = [];
foreach ($repeatDates as $index => $occurDate) {
    $occurStart = appointment_slot_starts_at($occurDate, $time);
    $occurEnd = date('Y-m-d H:i:s', strtotime($occurStart) + ($slotMinutes * 60));
    if (strtotime($occurStart) <= time()) {
        flash_set('error', 'زمان شروع نوبت باید در آینده باشد.');
        $bookRedirect('/secretary/appointments?tab=new');
    }
    if ($index === 0) {
        $occurrences[] = ['starts' => $occurStart, 'ends' => $occurEnd, 'date' => $occurDate];
        continue;
    }
    $whenLabel = function_exists('to_jalali_label') ? to_jalali_label($occurDate) : $occurDate;
    if (therapist_date_is_closed($pdo, $doctorId, $occurDate)) {
        $skipped[] = $whenLabel . ' (درمانگر حضور ندارد)';
        continue;
    }
    if (appointment_has_overlap($pdo, $doctorId, $occurStart, $occurEnd)) {
        $skipped[] = $whenLabel . ' (تداخل با نوبت دیگر)';
        continue;
    }
    try {
        appointment_assert_room_choice($pdo, [
            'id' => '',
            'starts_at' => $occurStart,
            'ends_at' => $occurEnd,
            'session_mode' => $sessionMode,
            'patient_id' => $patientId,
            'doctor_id' => $doctorId,
        ], $roomNo);
    } catch (Throwable $e) {
        $skipped[] = $whenLabel . ' (' . $e->getMessage() . ')';
        continue;
    }
    $occurrences[] = ['starts' => $occurStart, 'ends' => $occurEnd, 'date' => $occurDate];
}

if ($paidScope === 'all') {
    $paidCount = count($occurrences);
} elseif ($paidScope === 'count' && $paidCount > count($occurrences)) {
    flash_set('error', 'تعداد جلسات قابل ثبت کمتر از تعداد جلسات پرداخت‌شده است. تعداد یا تاریخ نوبت‌ها را بررسی کنید.');
    $bookRedirect('/secretary/appointments?tab=new');
}

$appointmentId = cuid();
$paymentId = cuid();
ensure_appointment_session_schema($pdo);
appointment_ensure_room_schema($pdo);
$pdo->beginTransaction();
try {
    $lock = $pdo->prepare('SELECT id FROM doctor_profiles WHERE id=? FOR UPDATE');
    $lock->execute([$doctorId]);
    $lock->closeCursor();
    $currentFee = patient_fee_load($pdo, $patientId, true);
    if (patient_fee_booking_confirmation($currentFee, $patientId) !== $savedFeeConfirmation) {
        throw new RuntimeException('اطلاعات ویزیت تغییر کرده است. اطلاعات فعلی را دوباره بررسی کنید.');
    }
    if ($savedFeeConfirmation === '') {
        $pdo->prepare('UPDATE users SET custom_fee_on=?, custom_fee_toman=?, foreign_fee_on=?, foreign_fee_usd=?, fee_abroad_toman=?, foreign_fee_gbp=?, foreign_fee_eur=? WHERE id=?')
            ->execute([...$feeValues, $patientId]);
    }
    $receiptPath = null;
    if (!$receiptPaused && $payMethod === 'card' && !empty($_FILES['receipt']['name'])) {
        $receiptPath = staff_save_receipt($_FILES['receipt'], $paymentId);
    }
    $firstId = '';
    $confirmedIds = [];
    $paidSessions = 0;
    $rowPaymentIds = [];
    foreach ($occurrences as $index => $occur) {
        $rowId = $index === 0 ? $appointmentId : cuid();
        $rowPayId = $index === 0 ? $paymentId : cuid();
        $rowPaymentIds[] = $rowPayId;
        if ($index === 0) {
            $firstId = $rowId;
        }
        if (appointment_has_overlap($pdo, $doctorId, $occur['starts'], $occur['ends'])) {
            throw new RuntimeException('زمان ' . format_fa_datetime($occur['starts']) . ' دیگر در دسترس نیست.');
        }
        $isFirst = $index === 0;
        if ($walletPaused) {
            $payStatus = $payMethod === 'paid' && $index < $paidCount ? 'PAID' : 'PENDING';
            $payRef = $payStatus === 'PAID' ? 'SECRETARY' : ($isFirst ? 'UNPAID' : 'LATER');
            $payNote = $payStatus === 'PENDING'
                ? ($isFirst ? 'پرداخت نشده' : 'پرداخت بعدی؛ تکرار نوبت')
                : null;
        } else {
            $payStatus = (!$isFirst || $payMethod === 'later') ? 'PENDING' : 'PAID';
            $payRef = !$isFirst ? 'LATER' : ($payMethod === 'wallet' ? 'WALLET' : ($payMethod === 'card' ? 'CARD' : 'LATER'));
            $payNote = (!$isFirst || $payMethod === 'later')
                ? ($isFirst ? 'پرداخت بعدی؛ بدهی نوبت منشی' : 'پرداخت بعدی؛ تکرار نوبت')
                : null;
        }
        $isPaid = $payStatus === 'PAID';
        // Reservation status is independent of payment. Only the selected date can be final.
        $rowStatus = $isFirst || $isCancelled ? $requestedStatus : 'PENDING_PAYMENT';
        if ($isPaid) {
            $paidSessions++;
        }
        if ($rowStatus === 'CONFIRMED') {
            $confirmedIds[] = $rowId;
        }
        if ($rowStatus === 'CANCELLED' && !$isPaid) {
            // A cancelled, unpaid booking must not leave an outstanding payable link.
            $payStatus = 'FAILED';
            $payRef = 'UNPAID';
        }
        $pdo->prepare('INSERT INTO appointments (id,doctor_id,patient_id,starts_at,ends_at,status,notes,session_mode,room_no,created_by_user_id,staff_payment_note,scheduled_hold) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)')
            ->execute([$rowId, $doctorId, $patientId, $occur['starts'], $occur['ends'], $rowStatus, $notes, $sessionMode, !$isCancelled && $roomNo > 0 ? $roomNo : null, $actorId, $payNote, (int) ($rowStatus === 'PENDING_PAYMENT')]);
        if ($isCancelled) {
            $pdo->prepare("UPDATE appointments SET cancel_reason='clinic', cancelled_by_user_id=?, cancelled_at=NOW() WHERE id=?")
                ->execute([$actorId, $rowId]);
        }
        $pdo->prepare('INSERT INTO payments (id,appointment_id,amount,amount_usd,amount_gbp,amount_eur,fee_residence,status,ref_id,recorded_by_user_id,receipt_path) VALUES (?,?,?,?,?,?,?,?,?,?,?)')
            ->execute([$rowPayId, $rowId, $amount, $amountUsd, $amountGbp, $amountEur, $feeResidence, $payStatus, $payRef, $actorId, $isFirst ? $receiptPath : null]);
        if (!$isCancelled && !$walletPaused && $isFirst && $payMethod === 'wallet') {
            wallet_debit_balance(
                $pdo,
                $patientId,
                $amount,
                'appointment',
                $rowId,
                'پرداخت نوبت از کیف پول، ثبت منشی'
            );
        } elseif (!$isCancelled && !$walletPaused && (!$isFirst || $payMethod === 'later')) {
            if (!function_exists('wallet_charge_visit')) {
                require_once __DIR__ . '/../includes/wallet.php';
            }
            wallet_charge_visit(
                $pdo,
                $patientId,
                $rowId,
                $amount,
                'بدهی حق ویزیت؛ پرداخت بعدی'
            );
        }
        if (!$isCancelled) {
            $roomDraft['id'] = $rowId;
            $roomDraft['starts_at'] = $occur['starts'];
            $roomDraft['ends_at'] = $occur['ends'];
            appointment_assert_room_choice($pdo, $roomDraft, $roomNo);
            appointment_save_room($pdo, $user, $roomDraft, $roomNo);
        }
    }
    $appointmentId = $firstId !== '' ? $firstId : $appointmentId;
    if (!function_exists('user_referral_stamp_payment')) {
        require_once __DIR__ . '/../includes/user_referral.php';
    }
    if ($referralToSave !== null && !user_referral_save($pdo, $patientId, $referralToSave)) {
        throw new RuntimeException('معرف ذخیره نشد.');
    }
    foreach ($rowPaymentIds as $rowPayId) {
        user_referral_stamp_payment($pdo, $rowPayId, $patientId, $amount);
    }
    $pdo->commit();

    // A series shares one note. Notify once, after the entire booking succeeds.
    if (!$isCancelled && $notes !== null && ($user['role'] ?? '') === 'SECRETARY') {
        try {
            require_once __DIR__ . '/../includes/staff_app.php';
            require_once __DIR__ . '/../includes/follow_up.php';
            if (follow_up_notify_booking_note($pdo, $appointmentId, $actorId, 'sms_send_immediate') < 2) {
                error_log('Booking note SMS not confirmed for both recipients');
            }
        } catch (Throwable $ignored) {
            error_log('Booking note SMS unavailable after booking');
        }
    }

    $patientNameStmt = $pdo->prepare('SELECT name FROM users WHERE id = ?');
    $patientNameStmt->execute([$patientId]);
    $patientName = (string) ($patientNameStmt->fetchColumn() ?: 'مراجعه‌کننده');
    staff_log_action($pdo, $actorId, 'book_appointment', 'appointment', $appointmentId, $patientName);
    $when = format_fa_datetime($startsAt);
    $bookedCount = count($occurrences);
    $repeatLabel = match ($repeatEvery) {
        'week' => 'هر هفته',
        'biweek' => 'هر دو هفته',
        'month' => 'هر ماه',
        default => '',
    };
    if ($isCancelled) {
        $skipMsg = $skipped !== [] ? ' ثبت نشد: ' . implode('، ', $skipped) . '.' : '';
        flash_set('success', to_fa_digits((string) $bookedCount) . ' نوبت به‌عنوان لغوشده ثبت شد. ' . to_fa_digits((string) $paidSessions) . ' جلسه پرداخت‌شده است.' . $skipMsg);
        $bookRedirect('/secretary/appointments?tab=cancelled&booked=1');
    }
    $seriesBit = $bookedCount > 1 ? ' (' . to_fa_digits((string) $bookedCount) . ' نوبت، ' . $repeatLabel . ')' : '';
    notify_role(
        $pdo,
        'SECRETARY',
        'نوبت جدید توسط منشی',
        "نوبت «{$patientName}» برای {$when}{$seriesBit} توسط {$actorName} ثبت شد.",
        '/secretary/appointments',
        'appointment'
    );
    $roomBit = $roomNo > 0 && function_exists('clinic_room_label') ? ' در ' . clinic_room_label($roomNo) : '';
    if (!function_exists('therapy_self_appointments_path_for_id')) {
        require_once __DIR__ . '/../includes/booking_terms.php';
    }
    notify_user(
        $pdo,
        $patientId,
        'نوبت شما ثبت شد',
        "نوبت شما برای {$when}{$roomBit}{$seriesBit} توسط {$actorName} ثبت شد و در پنل شما و درمانگر دیده می‌شود.",
        therapy_self_appointments_path_for_id($pdo, $patientId),
        'appointment',
        $actorId
    );
    notify_doctor_profile(
        $pdo,
        $doctorId,
        'نوبت جدید توسط منشی',
        "نوبت «{$patientName}» برای {$when}{$roomBit}{$seriesBit} توسط {$actorName} ثبت شد.",
        '/doctor/appointments',
        'appointment'
    );
    if (function_exists('sms_notify_appointment_now')) {
        foreach ($confirmedIds as $smsApptId) {
            try {
                sms_notify_appointment_now($pdo, (string) $smsApptId, 'booked');
            } catch (Throwable $ignored) {
            }
        }
    }

    $payBit = $walletPaused
        ? ' ' . to_fa_digits((string) $paidSessions) . ' جلسه پرداخت‌شده و ' . to_fa_digits((string) ($bookedCount - $paidSessions)) . ' جلسه پرداخت‌نشده ثبت شد.'
        : match ($payMethod) {
            'wallet' => ' مبلغ نوبت اول از کیف پول کم شد.',
            'card' => ' پرداخت کارت به کارت نوبت اول با فیش ثبت شد.',
            default => ' حق ویزیت از کیف پول کم شد و تا تأیید فیش می‌تواند منفی بماند.',
        };
    $seriesMsg = $bookedCount > 1
        ? ' ' . to_fa_digits((string) $bookedCount) . ' نوبت ' . $repeatLabel . ' ثبت شد. نوبت‌های بعدی رزرو موقت هستند.'
        : '';
    $skipMsg = $skipped !== [] ? ' ثبت نشد: ' . implode('، ', $skipped) . '.' : '';
    flash_set('success', 'نوبت با موفقیت ثبت شد.' . $seriesMsg . $payBit . ($roomNo > 0 && function_exists('clinic_room_label') ? ' ' . clinic_room_label($roomNo) . ' هم روی نوبت است.' : '') . $skipMsg);
    $desk = is_admin_user($user) ? '/admin/appointments' : '/secretary/appointments';
    $bookRedirect($desk . '?tab=' . (count($confirmedIds) < $bookedCount ? 'reservations' : 'upcoming') . '&booked=1');
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    flash_set('error', 'خطا در ثبت نوبت: ' . $e->getMessage());
    $desk = is_admin_user($user) ? '/admin/appointments' : '/secretary/appointments';
    $bookRedirect($desk . '?tab=new');
}
