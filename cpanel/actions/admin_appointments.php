<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/admin_panel.php';
require_once __DIR__ . '/../includes/user_cleanup.php';
$admin = require_login(['ADMIN']);
csrf_verify();

$action = post('action');
$next = safe_next_path((string) ($_POST['next'] ?? '')) ?: '/admin/appointments';

if (in_array($action, ['prepare_delete_all', 'arm_delete_all', 'cancel_delete_all'], true)) {
    $reply = static function (array $body, int $status = 200): never {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode($body, JSON_UNESCAPED_UNICODE);
        exit;
    };

    if ($action === 'prepare_delete_all') {
        $left = random_int(11, 49);
        $right = random_int(11, 49);
        $token = bin2hex(random_bytes(24));
        $_SESSION['delete_all_appointments_confirmation'] = [
            'admin_id' => $admin['id'],
            'token' => $token,
            'answer' => (string) ($left + $right),
            'expires_at' => time() + 300,
        ];
        $reply(['ok' => true, 'confirmation' => $token, 'question' => to_fa_digits("$left + $right")]);
    }

    $state = $_SESSION['delete_all_appointments_confirmation'] ?? [];
    if (($state['admin_id'] ?? null) !== $admin['id']
        || !hash_equals($state['token'] ?? '', post('confirmation'))
        || ($state['expires_at'] ?? 0) <= time()) {
        $reply(['ok' => false, 'error' => 'تأیید منقضی شد. پنجره را ببندید و دوباره باز کنید.'], 409);
    }
    if ($action === 'cancel_delete_all') {
        unset($_SESSION['delete_all_appointments_confirmation']);
        $reply(['ok' => true]);
    }
    if (isset($state['ready_at'])) {
        $reply(['ok' => false, 'error' => 'شمارش آغاز شده است. برای شروع دوباره، پنجره را ببندید.'], 409);
    }

    $answer = strtr(post('captcha'), [
        '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
        '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
        '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
        '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
    ]);
    if (!hash_equals($state['answer'], $answer)) {
        $reply(['ok' => false, 'error' => 'پاسخ کپچا درست نیست. دوباره تلاش کنید.'], 422);
    }

    $delaySeconds = 15;
    unset($state['answer']);
    $state['ready_at'] = microtime(true) + $delaySeconds;
    $state['expires_at'] = time() + 120;
    $_SESSION['delete_all_appointments_confirmation'] = $state;
    $reply(['ok' => true, 'delay_seconds' => $delaySeconds]);
}

if ($action === 'delete') {
    $id = post('appointment_id');
    try {
        delete_appointment_by_id($pdo, $id);
        flash_set('success', 'نوبت حذف شد.');
    } catch (Throwable $e) {
        flash_set('error', $e->getMessage());
    }
    redirect($next);
}

if ($action === 'delete_all') {
    $state = $_SESSION['delete_all_appointments_confirmation'] ?? [];
    if (($state['admin_id'] ?? null) !== $admin['id']
        || !hash_equals($state['token'] ?? '', post('confirmation'))
        || !isset($state['ready_at']) || microtime(true) < $state['ready_at']
        || ($state['expires_at'] ?? 0) <= time()) {
        flash_set('error', 'برای حذف همه نوبت‌ها، کپچا را تأیید کنید و تا پایان شمارش صبر کنید.');
        redirect('/admin/appointments');
    }
    unset($_SESSION['delete_all_appointments_confirmation']);
    try {
        $pdo->beginTransaction();
        $count = delete_all_appointments($pdo);
        $pdo->commit();
        flash_set('success', $count . ' نوبت حذف شد.');
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        flash_set('error', 'حذف ناموفق: ' . $e->getMessage());
    }
    redirect('/admin/appointments');
}

flash_set('error', 'درخواست نامعتبر است.');
redirect('/admin/appointments');
