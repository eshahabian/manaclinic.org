<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/secretary_patient.php';
require_once __DIR__ . '/../includes/user_referral.php';
require_once __DIR__ . '/../includes/outreach.php';
require_once __DIR__ . '/../includes/patient_fee.php';
require_once __DIR__ . '/../includes/doctor_profile_fields.php';

$actor = require_login(['SECRETARY', 'DOCTOR', 'ADMIN']);
if (!patient_fee_can_edit($actor)) {
    flash_set('error', 'این بخش برای این حساب باز نیست.');
    redirect('/login');
}
csrf_verify();

if (post('action') === 'set_disabled') {
    $userId = trim((string) post('user_id'));
    $disabled = post('disabled') === '1' ? 1 : 0;
    $stmt = $pdo->prepare('SELECT id, name, phone, preferred_doctor_id, referral_source, role FROM users WHERE id=? AND role=? LIMIT 1');
    $stmt->execute([$userId, 'PATIENT']);
    $patient = $stmt->fetch();
    if (!$patient) {
        flash_set('error', 'این مراجعه‌کننده از اینجا قابل تغییر نیست.');
        redirect('/secretary/patients');
    }
    if ($disabled === 0) {
        $doctorIds = [];
        foreach (secretary_active_doctors($pdo) as $doctor) {
            $doctorId = (string) ($doctor['id'] ?? '');
            if ($doctorId !== '') {
                $doctorIds[] = $doctorId;
            }
        }
        if (secretary_patient_profile_gaps($patient, $doctorIds) !== []) {
            flash_set('error', 'پروفایل «' . (string) $patient['name'] . '» ناقص است. با دکمه فعال، فقط موردهای ناقص را کامل کنید.');
            redirect('/secretary/patients');
        }
    }
    if ($disabled === 0) {
        // Clicking the explicit Activate control is an intentional status change.
        secretary_claim_inactive_patient($pdo, $userId, $actor, includeDisabled: false);
    }
    $pdo->prepare('UPDATE users SET is_disabled=? WHERE id=?')->execute([$disabled, $userId]);
    flash_set('success', $disabled
        ? 'حساب «' . (string) $patient['name'] . '» غیرفعال شد.'
        : 'حساب «' . (string) $patient['name'] . '» دوباره فعال شد.');
    redirect('/secretary/patients');
}

if (post('action') === 'add_patient_note') {
    $userId = trim((string) post('user_id'));
    $body = trim((string) post('body'));
    $body = str_replace(["\r\n", "\r"], "\n", $body);
    if ($userId === '' || !preg_match('/^[a-zA-Z0-9_-]{1,64}$/', $userId)) {
        flash_set('error', 'این مراجعه‌کننده از اینجا قابل تغییر نیست.');
        redirect('/secretary/patients');
    }
    if ($body === '') {
        flash_set('error', 'متن یادداشت را بنویسید.');
        redirect('/secretary/patients?open=' . rawurlencode($userId));
    }
    if (mb_strlen($body) > 1000) {
        flash_set('error', 'یادداشت حداکثر هزار نویسه است.');
        redirect('/secretary/patients?open=' . rawurlencode($userId));
    }
    $stmt = $pdo->prepare("
      SELECT id, name FROM users
      WHERE id=? AND is_disabled=0
        AND " . secretary_patient_directory_sql('users') . "
      LIMIT 1
    ");
    $stmt->execute([$userId]);
    $patient = $stmt->fetch();
    if (!$patient) {
        flash_set('error', 'این مراجعه‌کننده از اینجا قابل تغییر نیست.');
        redirect('/secretary/patients');
    }
    $actor = current_user();
    $actorId = trim((string) ($actor['id'] ?? ''));
    if ($actorId === '') {
        flash_set('error', 'یادداشت ذخیره نشد.');
        redirect('/secretary/patients?open=' . rawurlencode($userId));
    }
    ensure_patient_secretary_notes_schema($pdo);
    $pdo->prepare('INSERT INTO patient_secretary_notes (id, patient_user_id, body, created_by) VALUES (?,?,?,?)')
        ->execute([cuid(), $userId, $body, $actorId]);
    flash_set('success', 'یادداشت برای «' . (string) $patient['name'] . '» ثبت شد.');
    redirect('/secretary/patients?open=' . rawurlencode($userId));
}

if (post('action') === 'send_patient_sms') {
    $userId = trim((string) post('user_id'));
    $body = trim((string) post('body'));
    $body = str_replace(["\r\n", "\r"], "\n", $body);
    $back = '/secretary/patients' . ($userId !== '' ? '?open=' . rawurlencode($userId) : '');
    if ($userId === '' || !preg_match('/^[a-zA-Z0-9_-]{1,64}$/', $userId)) {
        flash_set('error', 'این مراجعه‌کننده از اینجا قابل پیامک نیست.');
        redirect('/secretary/patients');
    }
    if ($body === '') {
        flash_set('error', 'متن پیامک را بنویسید.');
        redirect($back);
    }
    if (mb_strlen($body) > 500) {
        flash_set('error', 'پیامک حداکثر ۵۰۰ نویسه است.');
        redirect($back);
    }
    $stmt = $pdo->prepare("
      SELECT id, name, phone FROM users
      WHERE id=?
        AND " . secretary_patient_directory_sql('users') . "
      LIMIT 1
    ");
    $stmt->execute([$userId]);
    $patient = $stmt->fetch();
    if (!$patient) {
        flash_set('error', 'این مراجعه‌کننده از اینجا قابل پیامک نیست.');
        redirect('/secretary/patients');
    }
    $phone = (string) ($patient['phone'] ?? '');
    if (!sms_queue_one($pdo, $phone, $body, 'manual')) {
        flash_set('error', 'برای «' . (string) $patient['name'] . '» موبایل معتبری ثبت نشده. پیامک ارسال نشد.');
        redirect($back);
    }
    $tail = sms_panel_enabled()
        ? ' در صف ارسال پیامک قرار گرفت.'
        : ' در صف ماند. تا روشن شدن پنل پیامک ارسال نمی‌شود.';
    flash_set('success', 'پیامک برای «' . (string) $patient['name'] . '»' . $tail);
    redirect($back);
}

$userId = trim((string) post('user_id'));
$patientName = null;
if (array_key_exists('patient_name', $_POST)) {
    if (($actor['role'] ?? '') !== 'SECRETARY' || !is_string($_POST['patient_name'])) {
        flash_set('error', 'ویرایش نام مراجعه‌کننده از این حساب مجاز نیست.');
        redirect('/secretary/patients');
    }
    $patientName = trim($_POST['patient_name']);
    if (mb_strlen($patientName) < 2 || mb_strlen($patientName) > 191 || preg_match('/[\x00-\x1F\x7F]/u', $patientName)) {
        flash_set('error', 'نام و نام خانوادگی معتبر، بین ۲ تا ۱۹۱ نویسه وارد کنید.');
        redirect('/secretary/patients');
    }
}

$hasPatientGender = array_key_exists('patient_gender', $_POST);
$patientGender = $hasPatientGender ? $_POST['patient_gender'] : '';
if ($hasPatientGender && (($actor['role'] ?? '') !== 'SECRETARY'
    || !is_string($patientGender) || ($patientGender !== '' && !isset(user_gender_options()[$patientGender])))) {
    flash_set('error', 'گزینهٔ جنسیت معتبر نیست یا ویرایش آن از این حساب مجاز نیست.');
    redirect('/secretary/patients');
}
$patientGender = $patientGender !== '' ? $patientGender : null;
ensure_users_gender_schema($pdo);

if (in_array(post('action'), ['rename_patient', 'update_patient_identity'], true)) {
    if (($patientName === null && !$hasPatientGender) || $userId === '') {
        flash_set('error', 'نام یا جنسیت مراجعه‌کننده را وارد کنید.');
        redirect('/secretary/patients');
    }
    // Identity corrections can be saved on older profiles with incomplete contact or payment details.
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE id=? AND role='PATIENT' LIMIT 1 FOR UPDATE");
        $stmt->execute([$userId]);
        if (!$stmt->fetch()) {
            $pdo->rollBack();
            flash_set('error', 'این مراجعه‌کننده از اینجا قابل ویرایش نیست.');
            redirect('/secretary/patients');
        }
        $update = $pdo->prepare("UPDATE users SET name=COALESCE(?, name), gender=CASE WHEN ?=1 THEN ? ELSE gender END WHERE id=? AND role='PATIENT'");
        $update->execute([$patientName, (int) $hasPatientGender, $patientGender, $userId]);
        secretary_claim_inactive_patient($pdo, $userId, $actor);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
    flash_set('success', 'مشخصات مراجعه‌کننده ذخیره شد.');
    redirect('/secretary/patients');
}

$doctorId = trim((string) post('preferred_doctor_id'));
$phone = normalize_phone((string) post('phone'));
$allowed = false;
foreach (secretary_bookable_patients($pdo) as $row) {
    if ((string) ($row['id'] ?? '') === $userId) {
        $allowed = ($patientName === null && !$hasPatientGender) || ($row['role'] ?? '') === 'PATIENT';
        break;
    }
}
if (!$allowed) {
    flash_set('error', 'این کاربر از اینجا قابل ویرایش نیست.');
    redirect('/secretary/patients');
}
if ($doctorId === '') {
    flash_set('error', 'درمانگر را انتخاب کنید.');
    redirect('/secretary/patients');
}
$doctor = $pdo->prepare('SELECT id FROM doctor_profiles WHERE id=? AND is_active=1 AND is_approved=1 LIMIT 1');
$doctor->execute([$doctorId]);
if (!$doctor->fetch()) {
    flash_set('error', 'درمانگر معتبر نیست.');
    redirect('/secretary/patients');
}
if (!is_valid_phone($phone)) {
    flash_set('error', 'موبایل معتبر نیست.');
    redirect('/secretary/patients');
}

$feeResidence = post('fee_residence');
$feeAmount = post('fee_amount');
$feeValues = patient_fee_booking_values($feeResidence, $feeAmount);
if ($feeValues === null && ($feeResidence !== '' || $feeAmount !== '')) {
    flash_set('error', 'محل اقامت و مبلغ معتبر ویزیت را وارد کنید.');
    redirect('/secretary/patients');
}
$referral = user_referral_normalize((string) post('referral_source'));
patient_fee_ensure_schema($pdo);
$feeUpdate = $feeValues === null ? '' : ',
      custom_fee_on=?, custom_fee_toman=?, foreign_fee_on=?, foreign_fee_usd=?, fee_abroad_toman=?, foreign_fee_gbp=?, foreign_fee_eur=?';
try {
    user_phone_write($pdo, $phone, $userId, function ($phone) use ($pdo, $userId, $doctorId, $referral, $feeUpdate, $feeValues, $actor, $patientName, $hasPatientGender, $patientGender) {
        $pdo->beginTransaction();
        try {
            $update = $pdo->prepare('UPDATE users SET name=COALESCE(?, name), gender=CASE WHEN ?=1 THEN ? ELSE gender END, preferred_doctor_id=?, phone=?, referral_source=COALESCE(?, referral_source)' . $feeUpdate . ' WHERE id=?');
            $update->execute([$patientName, (int) $hasPatientGender, $patientGender, $doctorId, $phone, $referral, ...($feeValues ?? []), $userId]);
            secretary_claim_inactive_patient($pdo, $userId, $actor);
            if ($referral !== null) {
                user_referral_sync_payments($pdo, $userId);
            }
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    });
} catch (RuntimeException $e) {
    flash_set('error', $e->getMessage()); redirect('/secretary/patients');
}

flash_set('success', 'تغییرات کاربر ذخیره شد.');
redirect('/secretary/patients');
