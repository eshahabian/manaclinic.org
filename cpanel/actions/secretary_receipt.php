<?php
declare(strict_types=1);

$user = require_login(['SECRETARY', 'ADMIN']);
csrf_verify();

$paymentId = trim(post('payment_id'));
if ($paymentId === '') {
    flash_set('error', 'پرداخت یافت نشد.');
    redirect('/secretary/appointments');
}

$stmt = $pdo->prepare('
  SELECT p.id, p.receipt_path, p.ref_id, a.starts_at, a.status, a.id AS appointment_id, a.patient_id
  FROM payments p
  JOIN appointments a ON a.id = p.appointment_id
  WHERE p.id=?
  LIMIT 1
');
$stmt->execute([$paymentId]);
$payment = $stmt->fetch();
if (!$payment) {
    flash_set('error', 'پرداخت یافت نشد.');
    redirect('/secretary/appointments');
}
if (($payment['ref_id'] ?? '') === 'CARD_PILOT') {
    $next = safe_next_path(post('next')) ?? '/secretary/appointments?tab=reservations';
    try {
        if (($user['role'] ?? '') !== 'SECRETARY' || $payment['status'] !== 'PENDING_PAYMENT') {
            throw new RuntimeException('ثبت رسید فقط پس از تأیید اولیه و توسط منشی انجام می‌شود.');
        }
        if (post('receipt_action') === 'delete') {
            $deleted = $pdo->prepare("
              UPDATE payments p JOIN appointments a ON a.id=p.appointment_id
              SET p.receipt_path=NULL
              WHERE p.id=? AND p.ref_id='CARD_PILOT' AND p.status='PENDING'
                AND a.status='PENDING_PAYMENT' AND p.receipt_path=?
            ");
            $deleted->execute([$paymentId, $payment['receipt_path']]);
            if ($deleted->rowCount() !== 1) {
                throw new RuntimeException('رسید تغییر کرده یا نوبت قطعی شده است.');
            }
            @unlink(staff_receipt_abs((string) $payment['receipt_path']));
            staff_log_action($pdo, (string) $user['id'], 'receipt_delete', 'payment', $paymentId);
            flash_set('success', 'رسید حذف شد.');
            redirect($next);
        }
        require_once __DIR__ . '/../includes/appointment_payment.php';
        patient_upload_appointment_receipt($pdo, (string) $payment['appointment_id'], (string) $payment['patient_id'], $_FILES['receipt'] ?? []);
        flash_set('success', 'رسید ثبت شد. پس از بررسی، تأیید نهایی را بزنید.');
    } catch (Throwable $e) {
        flash_set('error', $e->getMessage());
    }
    redirect($next);
}
if (post('receipt_action') === 'delete') {
    flash_set('error', 'حذف این رسید از این مسیر ممکن نیست.');
    redirect('/secretary/appointments');
}
if (function_exists('receipt_upload_paused') && receipt_upload_paused()) {
    flash_set('error', 'آپلود فیش فعلاً غیرفعال است.');
    redirect('/secretary/appointments');
}

try {
    $relative = staff_save_receipt($_FILES['receipt'] ?? [], $paymentId);
    if (!empty($payment['receipt_path'])) {
        $old = staff_receipt_abs((string) $payment['receipt_path']);
        if (is_file($old)) {
            @unlink($old);
        }
    }
    $pdo->prepare('UPDATE payments SET receipt_path=?, recorded_by_user_id=? WHERE id=?')
        ->execute([$relative, $user['id'], $paymentId]);
    staff_log_action($pdo, (string) $user['id'], 'receipt_upload', 'payment', $paymentId);
    flash_set('success', 'رسید پرداخت ذخیره شد.');
} catch (RuntimeException $e) {
    flash_set('error', $e->getMessage());
}

$next = safe_next_path((string) ($_POST['next'] ?? ''));
if ($next && (str_starts_with($next, '/secretary') || str_starts_with($next, '/admin'))) {
    redirect($next);
}
$status = (string) ($payment['status'] ?? '');
$start = strtotime((string) ($payment['starts_at'] ?? '')) ?: 0;
if ($status === 'CANCELLED') {
    $tab = 'cancelled';
} elseif ($status === 'COMPLETED' || $start < time()) {
    $tab = 'done';
} else {
    $tab = 'upcoming';
}
$roleHome = (($user['role'] ?? '') === 'ADMIN') ? '/admin/appointments' : '/secretary/appointments';
redirect($roleHome . '?tab=' . $tab);
