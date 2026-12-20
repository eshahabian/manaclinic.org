<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/secretary_unpaid_followup.php';

$user = require_login(['SECRETARY']);
csrf_verify();

$ymd = secretary_unpaid_followup_yesterday();
$posted = post('report_date');
if ($posted !== '' && $posted !== $ymd) {
    flash_set('error', 'گزارش دیروز عوض شده است. صفحه را دوباره باز کنید.');
    redirect(post('next') === '/app' ? '/app' : '/secretary/messages');
}

secretary_unpaid_followup_ack($pdo, (string) $user['id'], $ymd);
unset($GLOBALS['unpaidFollowupBlock']);
flash_set('success', 'گزارش پرداخت‌های دیروز دیده شد.');

$next = post('next');
if ($next === '/app' || str_starts_with($next, '/app/')) {
    redirect('/app');
}
redirect('/secretary/messages');
