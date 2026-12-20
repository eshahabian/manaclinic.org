<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/secretary_unpaid_followup.php';

$user = require_login(['SECRETARY']);
csrf_verify();

$next = post('next') === '/app' || str_starts_with(post('next'), '/app/') ? '/app' : '/secretary/messages';
$ymd = secretary_unpaid_followup_yesterday();
$posted = post('report_date');
if ($posted !== '' && $posted !== $ymd) {
    flash_set('error', 'گزارش دیروز عوض شده است. صفحه را دوباره باز کنید.');
    redirect($next);
}

$appointmentId = trim(post('appointment_id'));
$choice = post('pay_choice');
if ($appointmentId === '' || !in_array($choice, ['paid', 'unpaid'], true)) {
    flash_set('error', 'نوبت یا وضعیت پرداخت مشخص نیست.');
    redirect($next);
}

try {
    $result = secretary_unpaid_followup_settle($pdo, $appointmentId, $user, $choice === 'paid');
    flash_set(
        'success',
        $result['paid']
            ? ('پرداخت «' . $result['patient_name'] . '» ثبت شد.')
            : ('برای «' . $result['patient_name'] . '» پرداخت‌نشده ثبت شد.')
    );
} catch (Throwable $e) {
    flash_set('error', $e->getMessage());
}
redirect($next);
