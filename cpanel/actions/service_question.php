<?php
declare(strict_types=1);

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    redirect('/services');
}

$serviceKey = post('service_key');
$meta = service_question_services()[$serviceKey] ?? null;
$back = is_array($meta) ? $meta['path'] . '#questions' : '/services';

if (!is_array($meta)) {
    flash_set('error', 'صفحه خدمت پیدا نشد.');
    redirect('/services');
}

if (trim((string) ($_POST['website'] ?? '')) !== '') {
    flash_set('success', 'پرسش شما ثبت شد. پس از تأیید کلینیک در همین صفحه دیده می‌شود.');
    redirect($back);
}

csrf_verify();

$intent = post('intent');
if ($intent === 'ask') {
    if (function_exists('throttle_too_many') && throttle_too_many('service_question:' . $serviceKey, 4, 600)) {
        flash_set('error', 'چند پرسش پشت‌سرهم فرستاده شده. کمی بعد دوباره تلاش کنید.');
        redirect($back);
    }
    $error = service_question_submit($pdo, $serviceKey, post('question'), post('asker_name'));
    if ($error !== '') {
        flash_set('error', $error);
        redirect($back);
    }
    if (function_exists('throttle_hit')) {
        throttle_hit('service_question:' . $serviceKey, 600);
    }
    flash_set('success', 'پرسش شما ثبت شد. پس از تأیید کلینیک در همین صفحه دیده می‌شود.');
    redirect($back);
}

if (!service_question_moderator(current_user())) {
    flash_set('error', 'تأیید و پاسخ پرسش فقط برای عماد شهابیان و عطیه گارسچی است.');
    redirect($back);
}

$message = service_question_moderate($pdo, $serviceKey, post('id'), $intent, (string) ($_POST['answer'] ?? ''));
if (str_starts_with($message, 'پرسش تأیید') || str_starts_with($message, 'پاسخ ذخیره') || str_starts_with($message, 'پرسش از صفحه')) {
    flash_set('success', $message);
} else {
    flash_set('error', $message);
}
redirect($back);
