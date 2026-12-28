<?php
declare(strict_types=1);

function sms_template_catalog(): array
{
    return [
        // قالب‌های قابل مدیریت در پنل مدیر.
        'appointment_booked'=>['ثبت و تأیید نوبت','مانا کلینیک: نوبت شما در {datetime} ثبت شد.'],
        'appointment_cancelled'=>['لغو نوبت','مانا کلینیک: نوبت شما در {datetime} لغو شد.'],
        'appointment_payment_reminder'=>['یادآوری پرداخت رزرو موقت','مانا کلینیک: برای {datetime} رزرو موقت دارید. لطفاً برای قطعی شدن نوبت، پرداخت را انجام دهید و با پذیرش هماهنگ کنید.'],
        'appointment_reminder'=>['یادآوری نوبت','مانا کلینیک: یادآوری نوبت {datetime}'],
        'shared_note_from_patient'=>['یادداشت مشترک از مراجع','مانا کلینیک: {patient} برای نوبت {datetime} یادداشت مشترک گذاشت. برای مشاهده به پنل وارد شوید.'],
        'shared_note_from_doctor'=>['یادداشت مشترک از درمانگر','مانا کلینیک: {doctor} برای نوبت {datetime} یادداشت مشترک گذاشت. برای مشاهده به پنل وارد شوید.'],
        'workshop_registered'=>['تأیید ثبت‌نام کارگاه','مانا کلینیک: ثبت‌نام کارگاه از {datetime}'],
        'workshop_reminder'=>['یادآوری کارگاه','مانا کلینیک: یادآوری کارگاه {datetime}'],
        'workshop_announcement'=>['معرفی کارگاه','مانا کلینیک: کارگاه «{workshop}» | {datetime}'],
        'workshop_session_reflect'=>['یادداشت جلسه کارگاه','{message}'],
        'workshop_media_added'=>['فایل جدید کارگاه','{message}'],
        'workshop_presenter'=>['تأیید اجراکننده کارگاه','{message}'],
        'workshop_presenter_copy'=>['نمونه اجراکننده برای عماد','{message}'],
        // درمانگر همان نوبت انتخاب‌شده در پنل
        'doctor_appointment_booked'=>['اعلام نوبت به درمانگر','مانا کلینیک: نوبت {patient} {datetime}'],
        'doctor_appointment_cancelled'=>['اعلام لغو به درمانگر','مانا کلینیک: لغو {patient} {datetime}'],
        // برنامه فردا، هر شب ساعت ۲۰ به وقت تهران
        'doctor_daily_digest'=>['برنامه فردای درمانگر',"{doctor} گرامی\nنوبت های رزرو شده {date} :\n{slots}"],
        'therapist_copy'=>['کپی پیام درمانگر برای عماد','{message}'],
        'quiet'=>['پیگیری عدم مراجعه','مانا کلینیک: {message}'],
        'login_otp'=>['کد ورود','کد ورود شما {code}'],
        'service_question'=>['پرسش تازه در صفحه خدمت','مانا کلینیک: پرسش تازه در بخش {page} ثبت شد.'],
    ];
}


/** Defaults preserve the existing sending policy until the manager changes a switch. */
function sms_kind_enabled(PDO $pdo, string $kind): bool
{
    if (in_array($kind, ['doctor_appointment_booked', 'weekly_doctor_report'], true)) return false;
    if (!isset(sms_template_catalog()[$kind])) return true;
    if (in_array($kind, ['quiet','workshop_announcement'], true)) {
        $legacy = $kind === 'quiet' ? 'quiet' : 'workshop';
        $default = mail_setting_get($pdo, 'sms_notify_'.$legacy, '0');
    } else $default = '1';
    return mail_setting_get($pdo, 'sms_kind_enabled_'.$kind, $default) === '1';
}

function sms_template_tokens(string $kind): array
{
    $item = sms_template_catalog()[$kind] ?? null;
    if (!$item) return [];
    preg_match_all('/\{[a-z_]+\}/', $item[1], $matches);
    $tokens = $matches[0];
    if (in_array($kind, ['appointment_booked', 'appointment_cancelled', 'appointment_reminder'], true)) {
        $tokens = array_merge($tokens, ['{patient}', '{doctor}']);
    }
    if (in_array($kind, ['workshop_registered', 'workshop_reminder'], true)) {
        $tokens = array_merge($tokens, ['{patient}', '{workshop}', '{place}']);
    }
    return array_values(array_unique($tokens));
}

function sms_template_error(string $kind, string $text): string
{
    if (!isset(sms_template_catalog()[$kind])) return 'نوع پیامک نامعتبر است.';
    if (mb_strlen($text) > 500) return 'متن حداکثر ۵۰۰ نویسه باشد.';
    preg_match_all('/\{[^{}]*\}/u', $text, $used);
    if (array_diff($used[0], sms_template_tokens($kind)) || preg_match('/[{}]/', preg_replace('/\{[a-z_]+\}/', '', $text))) return 'فقط متغیرهای راهنما مجازند.';
    if ($kind === 'login_otp' && $text !== '' && !str_contains($text, '{code}')) return 'متن کد ورود باید {code} داشته باشد.';
    return '';
}

function sms_kind_recipient(string $kind): string
{
    if (str_starts_with($kind, 'appointment_')) return 'مراجع همان نوبت؛ شماره موبایل حسابی که نوبت برای او ثبت شده است';
    if ($kind === 'doctor_appointment_booked') return 'ارسال تک‌نوبتی غیرفعال است؛ برنامه فردا هر شب ساعت ۲۰ ارسال می‌شود';
    if (str_starts_with($kind, 'doctor_appointment_')) return 'درمانگر انتخاب‌شده برای همان نوبت';
    return [
        'doctor_daily_digest'=>'هر درمانگر، جداگانه؛ برنامه نوبت‌های پرداخت‌شده و رزرو موقت فردا ساعت ۲۰ به وقت تهران',
        'therapist_copy'=>'عماد شهابیان (eshahabian)؛ فقط کپی برنامه شیوا گرانمایه‌پور و عطیه گارسچی',
        'workshop_registered'=>'مراجع ثبت‌نام‌شده در همان کارگاه',
        'workshop_reminder'=>'اعضای تأییدشده همان کارگاه',
        'shared_note_from_patient'=>'درمانگر همان نوبت و عماد شهابیان',
        'shared_note_from_doctor'=>'مراجعه‌کننده همان نوبت',
        'workshop_announcement'=>'مراجعه‌کنندگان فعالِ غیرعضو همان کارگاه، با انتخاب اطلاع‌رسانی در فرم کارگاه',
        'workshop_session_reflect'=>'اعضای تأییدشده کارگاه پس از پایان جلسه',
        'workshop_media_added'=>'اعضای تأییدشده همان کارگاه پس از افزودن فایل',
        'workshop_presenter'=>'درمانگرانی که به‌عنوان اجراکننده همان کارگاه انتخاب شده‌اند',
        'workshop_presenter_copy'=>'شخص مشخص: عماد شهابیان (حساب eshahabian)؛ نمونه پیام اجراکننده',
        'quiet'=>'درمانگر مربوط و مدیر برای پیگیری مراجع بدون مراجعه',
        'login_otp'=>'صاحب حساب متناظر با شماره درخواست‌کننده ورود پیامکی',
        'service_question'=>'عماد شهابیان و عطیه گارسچی؛ فقط وقتی بازدیدکننده در صفحه خدمت پرسش تازه ثبت کند',
    ][$kind] ?? '';
}

function sms_template_sample_variables(): array
{
    return ['datetime'=>'۱۴۰۵/۰۷/۲۹ ۱۳:۰۰','patient'=>'مراجع نمونه','doctor'=>'درمانگر نمونه','workshop'=>'کارگاه نمونه','place'=>'محل نمونه','date'=>'۲۹ مهر','slots'=>'۱۰:۰۰، ۱۳:۰۰','code'=>'123456','message'=>'مانا کلینیک: این یک پیام نمونه برای بررسی متن است.','page'=>'زوج‌درمانی','url'=>'https://manaclinic.org/services/couples#questions'];
}

/** Dynamic producers keep their original body by default; an override wraps {message}. */
function sms_dynamic_body(PDO $pdo, string $kind, string $body): string
{
    if (!in_array($kind, ['workshop_presenter','workshop_presenter_copy','workshop_session_reflect','workshop_media_added'], true)) return $body;
    if (trim(mail_setting_get($pdo, 'sms_template_'.$kind, '')) === '') return $body;
    return sms_template_render($pdo, $kind, ['message'=>$body]);
}

function sms_first_name(string $fullName): string
{
    $fullName = trim($fullName);
    if ($fullName === '') {
        return 'مراجع';
    }
    $bits = preg_split('/\s+/u', $fullName) ?: [];
    $first = trim((string) ($bits[0] ?? $fullName));

    return $first !== '' ? $first : 'مراجع';
}

function sms_template_render(PDO $pdo, string $kind, array $variables, ?string $draft = null): string
{
    $catalog=sms_template_catalog();
    if (!isset($catalog[$kind])) {
        return '';
    }
    $template=$draft ?? mail_setting_get($pdo,'sms_template_'.$kind,'');
    if(trim((string)$template)==='')$template=$catalog[$kind][1];
    $map=[];foreach($variables as $key=>$value)$map['{'.$key.'}']=trim((string)$value);
    $body = str_replace(["\r\n", "\r"], "\n", strtr($template, $map));
    $body = trim(preg_replace('/[^\S\n]+/u', ' ', $body) ?? '');
    $maxLen = in_array($kind, ['doctor_daily_digest', 'therapist_copy'], true) ? 1200 : 500;
    if (mb_strlen($body) > $maxLen) {
        $body = mb_substr($body, 0, $maxLen - 3) . '…';
    }
    return $body;
}

/**
 * ارسال فوری یک پیامک و ثبت در outbox.
 * @return array{ok:bool,status:string,error?:string}
 */
function sms_send_immediate(
    PDO $pdo,
    string $phone,
    string $body,
    string $kind,
    string $dedup,
    ?string $expiresAt = null,
    array $context = []
): array {
    if (!sms_connection_ready($pdo) || !sms_kind_enabled($pdo, $kind)) return ['ok'=>false,'status'=>'SKIPPED','error'=>'ارسال این نوع پیامک یا اتصال پیامک غیرفعال است.'];
    $body = sms_dynamic_body($pdo, $kind, $body);
    $mobile = sms_iran_mobile($phone);
    if ($mobile === null) {
        return ['ok' => false, 'status' => 'SKIPPED', 'error' => 'پیامک فقط به شماره موبایل ایران ارسال می‌شود.'];
    }
    $context['body_prepared'] = 1;
    sms_queue_extended(
        $pdo,
        $mobile,
        $body,
        $kind,
        $dedup,
        date('Y-m-d H:i:s'),
        $expiresAt ?? date('Y-m-d H:i:s', time() + 86400),
        $context
    );
    $hash = hash('sha256', $dedup);
    $job = $pdo->prepare("SELECT id,body,status,last_error FROM sms_outbox WHERE dedup_key=? ORDER BY created_at DESC LIMIT 1");
    $job->execute([$hash]);
    $queued = $job->fetch();
    if (!$queued) return ['ok'=>false,'status'=>'SKIPPED','error'=>'پیامک وارد صف نشد.'];
    $jobId = (string) $queued['id'];
    $claim = $pdo->prepare("UPDATE sms_outbox SET status='PROCESSING',claimed_at=NOW() WHERE id=? AND status='PENDING'");
    $claim->execute([$jobId]);
    if (!$claim->rowCount()) return ['ok'=>$queued['status']==='SENT','status'=>(string)$queued['status'],'error'=>(string)($queued['last_error'] ?? '')];
    $result = sms_provider_send(sms_connection_config($pdo), $mobile, (string) $queued['body']);
    if ($jobId !== '') {
        $pdo->prepare("UPDATE sms_outbox SET status=?,provider_id=?,last_error=?,sent_at=IF(?='SENT',NOW(),NULL),attempts=attempts+1,claimed_at=NOW() WHERE id=?")
            ->execute([$result['status'], $result['id'] ?? null, $result['error'] ?? null, $result['status'], $jobId]);
    }
    return [
        'ok' => ($result['status'] ?? '') === 'SENT',
        'status' => (string) ($result['status'] ?? 'FAILED'),
        'error' => (string) ($result['error'] ?? ''),
    ];
}

/**
 * ارسال فوری پیامک ثبت/لغو نوبت به مراجع و درمانگر همان نوبت (بدون انتظار برای کرون).
 * @return array{ok:bool,status:string,error?:string,doctor_ok?:bool,doctor_status?:string,doctor_error?:string}
 */
function sms_notify_appointment_now(PDO $pdo, string $appointmentId, string $event): array
{
    $event = $event === 'cancelled' ? 'cancelled' : 'booked';
    $kind = $event === 'cancelled' ? 'appointment_cancelled' : 'appointment_booked';
    $doctorKind = $event === 'cancelled' ? 'doctor_appointment_cancelled' : 'doctor_appointment_booked';
    if (!sms_connection_ready($pdo)) {
        return ['ok' => false, 'status' => 'FAILED', 'error' => 'اتصال پیامک آماده نیست.'];
    }
    ensure_outreach_schema($pdo);
    $stmt = $pdo->prepare("SELECT a.id,a.status,a.starts_at,a.doctor_id,u.phone,u.name AS patient_name,d.name AS doctor_name,d.phone AS doctor_phone
        FROM appointments a
        JOIN users u ON u.id=a.patient_id
        JOIN doctor_profiles dp ON dp.id=a.doctor_id
        JOIN users d ON d.id=dp.user_id
        WHERE a.id=? LIMIT 1");
    $stmt->execute([$appointmentId]);
    $row = $stmt->fetch();
    if (!is_array($row)) {
        return ['ok' => false, 'status' => 'FAILED', 'error' => 'نوبت یافت نشد.'];
    }
    if ($event === 'booked') {
        $pilot = $pdo->prepare("SELECT 1 FROM payments WHERE appointment_id=? AND ref_id='CARD_PILOT' LIMIT 1");
        $pilot->execute([$appointmentId]);
        if ($pilot->fetchColumn()) {
            $phone = sms_iran_mobile((string) ($row['phone'] ?? ''));
            $when = appointment_card_pilot_when_label((string) ($row['starts_at'] ?? ''));
            $body = 'مانا کلینیک: نوبت شما' . ($when !== '' ? ' ' . $when : '') . ' ثبت شد.';
            if ($phone === null) {
                return ['ok' => false, 'status' => 'SKIPPED', 'error' => 'پیامک فقط به شماره موبایل ایران ارسال می‌شود.'];
            }
            $result = sms_send_immediate(
                $pdo,
                $phone,
                $body,
                'appointment_booked',
                'appointment:' . $appointmentId . ':booked-plain:' . (string) ($row['starts_at'] ?? ''),
                (string) ($row['starts_at'] ?? date('Y-m-d H:i:s', time() + 86400)),
                ['entity' => 'appointment', 'id' => $appointmentId, 'starts_at' => $row['starts_at'], 'status' => $row['status'], 'doctor_id' => $row['doctor_id'] ?? null, 'immediate' => 1]
            );

            return [
                'ok' => ($result['status'] ?? '') === 'SENT',
                'status' => (string) ($result['status'] ?? 'FAILED'),
                'error' => (string) ($result['error'] ?? ''),
            ];
        }
    }
    $phone = sms_iran_mobile((string) ($row['phone'] ?? ''));
    $when = format_fa_datetime((string) ($row['starts_at'] ?? ''));
    $patientName = (string) ($row['patient_name'] ?? '');
    $body = sms_template_render($pdo, $kind, [
        'patient' => $patientName,
        'doctor' => (string) ($row['doctor_name'] ?? ''),
        'datetime' => $when,
        'status' => 'ثبت شد.',
    ]);
    $expires = $event === 'cancelled'
        ? date('Y-m-d H:i:s', time() + 86400)
        : (string) ($row['starts_at'] ?? date('Y-m-d H:i:s', time() + 86400));
    $result = $phone === null
        ? ['ok' => false, 'status' => 'SKIPPED', 'error' => 'پیامک فقط به شماره موبایل ایران ارسال می‌شود.']
        : sms_send_immediate(
        $pdo,
        $phone,
        $body,
        $kind,
        'appointment:' . $appointmentId . ':' . $event . ':' . (string) ($row['starts_at'] ?? ''),
        $expires,
        ['entity' => 'appointment', 'id' => $appointmentId, 'starts_at' => $row['starts_at'], 'status' => $row['status'], 'doctor_id' => $row['doctor_id'] ?? null, 'immediate' => 1]
    );

    $doctorResult = ['ok' => false, 'status' => 'SKIPPED', 'error' => $event === 'booked' ? 'برنامه نوبت‌ها ساعت ۲۰ ارسال می‌شود.' : 'شماره درمانگر موجود نیست.'];
    $doctorPhone = sms_iran_mobile((string) ($row['doctor_phone'] ?? ''));
    if ($event === 'cancelled' && $doctorPhone !== null && $doctorPhone !== $phone) {
        $doctorBody = sms_template_render($pdo, $doctorKind, [
            'patient' => $patientName,
            'datetime' => $when,
        ]);
        $doctorResult = sms_send_immediate(
            $pdo,
            $doctorPhone,
            $doctorBody,
            $doctorKind,
            'appointment:' . $appointmentId . ':doctor:' . $event . ':' . (string) ($row['starts_at'] ?? ''),
            $expires,
            ['entity' => 'appointment_doctor', 'id' => $appointmentId, 'starts_at' => $row['starts_at'], 'status' => $row['status'], 'doctor_id' => $row['doctor_id'] ?? null, 'immediate' => 1]
        );
    }

    try {
        $fingerprint = hash('sha256', json_encode([(string) $row['status'], (string) $row['starts_at'], 'immediate']));
        sms_entity_save($pdo, 'appointment:' . $appointmentId, $fingerprint, (string) $row['status']);
    } catch (Throwable $ignored) {
    }
    return [
        'ok' => ($result['status'] ?? '') === 'SENT',
        'status' => (string) ($result['status'] ?? 'FAILED'),
        'error' => (string) ($result['error'] ?? ''),
        'doctor_ok' => ($doctorResult['status'] ?? '') === 'SENT',
        'doctor_status' => (string) ($doctorResult['status'] ?? 'FAILED'),
        'doctor_error' => (string) ($doctorResult['error'] ?? ''),
    ];
}

function sms_iran_mobile(string $input): ?string
{
    $number = normalize_phone($input);
    if (str_starts_with($number, '+98')) $number = '0' . substr($number, 3);
    elseif (str_starts_with($number, '0098')) $number = '0' . substr($number, 4);
    elseif (str_starts_with($number, '98') && strlen($number) === 12) $number = '0' . substr($number, 2);
    elseif (preg_match('/^9\d{9}$/D', $number)) $number = '0' . $number;
    return preg_match('/^09\d{9}$/D', $number) ? $number : null;
}

function sms_connection_config(PDO $pdo): array
{
    $privateFile = dirname(__DIR__) . '/config.sms.php';
    $private = is_file($privateFile) ? require $privateFile : [];
    if (!is_array($private)) {
        $private = [];
    }
    $result = [];
    foreach (['sender', 'username', 'password', 'api_key', 'enabled'] as $name) {
        $fallback = (string) ($private[$name] ?? '');
        $fromDb = mail_setting_get($pdo, 'sms_' . $name, null);
        // Empty DB values fall back to config.sms.php.
        $result[$name] = ($fromDb !== null && $fromDb !== '') ? (string) $fromDb : $fallback;
    }
    return $result;
}

function sms_connection_ready(PDO $pdo): bool
{
    $c = sms_connection_config($pdo);
    if ($c['enabled'] !== '1' || $c['sender'] === '') {
        return false;
    }
    if ($c['api_key'] !== '') {
        return true;
    }
    return $c['username'] !== '' && $c['password'] !== '';
}

function sms_provider_error_message(int $code): string
{
    $map = [
        0 => 'ارسال با موفقیت انجام شد.',
        1 => 'کلید API یا نام کاربری/رمز نامعتبر است.',
        2 => 'حساب پیامک مسدود شده است.',
        3 => 'شماره فرستنده نامعتبر است.',
        4 => 'محدودیت ارسال روزانه یا شماره فرستنده نامعتبر است.',
        5 => 'تعداد گیرندگان بیش از حد مجاز است.',
        6 => 'خط فرستنده غیرفعال است.',
        7 => 'متن پیامک شامل کلمات فیلترشده است.',
        8 => 'اعتبار پنل کافی نیست.',
        9 => 'سامانه پیامک در حال به‌روزرسانی است.',
        10 => 'وب‌سرویس پیامک غیرفعال است.',
        14 => 'تعرفه کاربر مشخص نشده است.',
        15 => 'ارسال تکراری؛ کمی بعد دوباره تلاش کنید.',
        16 => 'شماره موبایل گیرنده نامعتبر است.',
        17 => 'خط OTP برای این حساب یافت نشد.',
        19 => 'متن با الگوی پنل یکی نیست؛ بخش ثابت باید عین الگو باشد.',
        21 => 'IP سرور برای وب‌سرویس مجاز نیست؛ IP را در پنل وب‌وان ثبت کنید.',
        22 => 'احراز هویت پنل (کارت ملی) تکمیل نشده است.',
    ];
    return $map[$code] ?? ('ارسال پیامک ناموفق بود (کد ' . $code . ').');
}

function sms_status_label(string $status): string
{
    return ['PENDING'=>'در صف','PROCESSING'=>'در حال ارسال','SENT'=>'پذیرفته‌شده در پنل پیامک','FAILED'=>'ناموفق','UNKNOWN'=>'نیازمند بررسی گزارش سرویس','SKIPPED'=>'لغو یا منقضی‌شده'][$status] ?? $status;
}

function sms_service_ensure_schema(PDO $pdo): void
{
    static $ready = false;
    if ($ready) return;
    // Older installs used VARCHAR(500), below the 1200-character digest limit.
    $bodyColumn = $pdo->query("SHOW FULL COLUMNS FROM sms_outbox LIKE 'body'")->fetch();
    if (is_array($bodyColumn) && preg_match('/^varchar\((\d+)\)$/i', (string) $bodyColumn['Type'], $bodyMatch)
        && (int) $bodyMatch[1] < 1200) {
        $pdo->exec('ALTER TABLE sms_outbox MODIFY COLUMN body TEXT CHARACTER SET utf8mb4 NOT NULL');
    }
    foreach ([
        'due_at'=>'DATETIME NULL', 'expires_at'=>'DATETIME NULL',
        'dedup_key'=>'CHAR(64) NULL', 'context_json'=>'TEXT NULL',
        'attempts'=>'INT NOT NULL DEFAULT 0', 'claimed_at'=>'DATETIME NULL',
        'sent_at'=>'DATETIME NULL', 'provider_id'=>'VARCHAR(191) NULL',
        'last_error'=>'VARCHAR(255) NULL',
    ] as $column=>$definition) {
        if (!$pdo->query("SHOW COLUMNS FROM sms_outbox LIKE '$column'")->fetch()) $pdo->exec("ALTER TABLE sms_outbox ADD COLUMN $column $definition");
    }
    if (!$pdo->query("SHOW INDEX FROM sms_outbox WHERE Key_name='uq_sms_dedup'")->fetch()) {
        $pdo->exec('ALTER TABLE sms_outbox ADD UNIQUE KEY uq_sms_dedup(dedup_key)');
    }
    $pdo->exec("CREATE TABLE IF NOT EXISTS sms_entity_state (
        entity_key VARCHAR(100) PRIMARY KEY, fingerprint CHAR(64) NOT NULL,
        last_status VARCHAR(32) NOT NULL, updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $ready = true;
}

function sms_queue_extended(PDO $pdo, ?string $phone, string $body, string $kind, ?string $key = null, ?string $dueAt = null, ?string $expiresAt = null, array $context = []): bool
{
    if (!sms_kind_enabled($pdo, $kind)) return false;
    if (empty($context['body_prepared'])) $body = sms_dynamic_body($pdo, $kind, $body);
    ensure_outreach_schema($pdo);
    $phone = sms_iran_mobile((string) $phone);
    $body = trim($body);
    if ($phone === null || $body === '') return false;
    $maxLen = in_array($kind, ['doctor_daily_digest', 'therapist_copy', 'workshop_presenter', 'workshop_presenter_copy', 'weekly_doctor_report'], true) ? 1200 : 500;
    if (mb_strlen($body) > $maxLen) {
        $body = mb_substr($body, 0, $maxLen - 3) . '…';
    }
    $stmt = $pdo->prepare("INSERT IGNORE INTO sms_outbox(id,phone,body,kind,status,dedup_key,due_at,expires_at,context_json)
        VALUES(?,?,?,?,'PENDING',?,?,?,?)");
    $smsId=cuid();
    $stmt->execute([$smsId,$phone,$body,$kind,$key !== null ? hash('sha256',$key) : null,$dueAt ?? date('Y-m-d H:i:s'),$expiresAt,$context ? json_encode($context,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR) : null]);
    $inserted=$stmt->rowCount()>0;
    if($inserted && ($context['entity']??'') === 'doctor_digest'
        && sms_doctor_digest_copy_allowed($pdo, (string) ($context['doctor_id'] ?? ''))){
        $copyQuery=$pdo->query("SELECT id,phone FROM users WHERE LOWER(username)='eshahabian' AND COALESCE(is_disabled,0)=0 LIMIT 1");$copyUser=$copyQuery->fetch();
        $copyPhone=$copyUser?sms_iran_mobile((string)$copyUser['phone']):null;
        if($copyPhone!==null&&$copyPhone!==$phone)sms_queue_extended($pdo,$copyPhone,$body,'therapist_copy','therapist-copy:'.$smsId,$dueAt,$expiresAt,['entity'=>'therapist_copy','source_id'=>$smsId,'copy_for'=>$copyUser['id']]);
    }
    return $inserted;
}

function sms_entity_previous(PDO $pdo, string $key): ?array
{
    $stmt=$pdo->prepare('SELECT * FROM sms_entity_state WHERE entity_key=?');$stmt->execute([$key]);
    $row=$stmt->fetch();return is_array($row)?$row:null;
}

function sms_entity_save(PDO $pdo, string $key, string $fingerprint, string $status): void
{
    $pdo->prepare('INSERT INTO sms_entity_state(entity_key,fingerprint,last_status) VALUES(?,?,?) ON DUPLICATE KEY UPDATE fingerprint=VALUES(fingerprint),last_status=VALUES(last_status),updated_at=NOW()')->execute([$key,$fingerprint,$status]);
}

function sms_collect_events(PDO $pdo): void
{
    ensure_outreach_schema($pdo);
    $activated=mail_setting_get($pdo,'sms_events_started_at','');
    if ($activated==='') {$activated=date('Y-m-d H:i:s');mail_setting_set($pdo,'sms_events_started_at',$activated);}
    $appointments=$pdo->prepare("SELECT a.*,u.phone,u.name AS patient_name,d.name AS doctor_name
        FROM appointments a JOIN users u ON u.id=a.patient_id
        JOIN doctor_profiles dp ON dp.id=a.doctor_id JOIN users d ON d.id=dp.user_id
        WHERE a.starts_at>=DATE_SUB(NOW(),INTERVAL 2 DAY) OR a.updated_at>=DATE_SUB(NOW(),INTERVAL 2 DAY)");
    $appointments->execute();
    foreach ($appointments->fetchAll() ?: [] as $a) sms_plan_appointment($pdo,$a,$activated);
    $enrollments=$pdo->prepare("SELECT e.id AS enrollment_id,e.patient_id,e.status AS enrollment_status,e.enrolled_at,
        u.phone,u.name AS patient_name,w.* FROM workshop_enrollments e JOIN workshops w ON w.id=e.workshop_id
        JOIN users u ON u.id=e.patient_id WHERE w.ends_at>=NOW() OR e.updated_at>=DATE_SUB(NOW(),INTERVAL 2 DAY)");
    $enrollments->execute();
    foreach ($enrollments->fetchAll() ?: [] as $w) sms_plan_workshop($pdo,$w,$activated);
}

function sms_plan_appointment(PDO $pdo, array $a, string $activated): void
{
    $key='appointment:'.$a['id'];$old=sms_entity_previous($pdo,$key);
    $fingerprint=hash('sha256',json_encode([$a['status'],$a['starts_at'],$a['doctor_id'],$a['session_mode']??'IN_PERSON']));
    $when=format_fa_datetime((string)$a['starts_at']);
    $context=['entity'=>'appointment','id'=>$a['id'],'starts_at'=>$a['starts_at'],'status'=>$a['status'],'doctor_id'=>$a['doctor_id']];
    $starts = strtotime($a['starts_at']);
    $now = time();
    $reminderDue = date('Y-m-d H:i:s', max($now, $starts - 48 * 3600));
    $scheduled = !empty($a['scheduled_hold']);
    $vars=['patient'=>$a['patient_name'],'doctor'=>$a['doctor_name'],'datetime'=>$when,'status'=>$a['status']==='CONFIRMED'?'ثبت شد.':'برای بررسی ثبت شد.'];
    $pdo->beginTransaction();
    try {
        $changed = $old === null || $old['fingerprint'] !== $fingerprint;
        $recent = $old !== null || $a['created_at'] >= $activated
            || ($scheduled && ($a['payment_confirmed_at'] ?? '') >= $activated);
        $cardPilot = false;
        if ($changed && $recent && $starts > time()
            && ($a['status'] === 'CONFIRMED' || (!$scheduled && $a['status'] === 'PENDING_APPROVAL'))) {
            $pilotPay = $pdo->prepare("SELECT ref_id FROM payments WHERE appointment_id=? LIMIT 1");
            $pilotPay->execute([(string) $a['id']]);
            $cardPilot = (string) $pilotPay->fetchColumn() === 'CARD_PILOT';
            if (!$cardPilot) {
                $bookedKey = $key . ':booked:' . ($scheduled ? $a['starts_at'] : $fingerprint);
                sms_queue_extended($pdo,$a['phone'],sms_template_render($pdo,'appointment_booked',$vars),'appointment_booked',$bookedKey,null,$a['starts_at'],$context);
            }
        }
        if ($scheduled && in_array($a['status'], ['PENDING_APPROVAL', 'PENDING_PAYMENT'], true) && $starts > $now && !$cardPilot) {
            if (!isset($pilotPay)) {
                $pilotPay = $pdo->prepare("SELECT ref_id FROM payments WHERE appointment_id=? LIMIT 1");
                $pilotPay->execute([(string) $a['id']]);
                $cardPilot = (string) $pilotPay->fetchColumn() === 'CARD_PILOT';
            }
        }
        if ($scheduled && in_array($a['status'], ['PENDING_APPROVAL', 'PENDING_PAYMENT'], true) && $starts > $now && !$cardPilot) {
            $kind = 'appointment_payment_reminder';
            $paymentContext = $context + ['awaiting_payment' => true];
            sms_queue_extended($pdo, $a['phone'], sms_template_render($pdo, $kind, $vars), $kind,
                $key . ':payment-reminder:' . $a['starts_at'] . ':' . $a['doctor_id'] . ':' . $a['status'], $reminderDue, $a['starts_at'], $paymentContext);
        }
        if ($a['status']==='CANCELLED' && (($old!==null && $old['last_status']!=='CANCELLED') || ($old===null && $a['updated_at']>=$activated))) {
            sms_queue_extended($pdo,$a['phone'],sms_template_render($pdo,'appointment_cancelled',$vars),'appointment_cancelled',$key.':cancelled:'.$a['updated_at'],null,date('Y-m-d H:i:s',time()+86400),$context);
        }
        if ($a['status'] === 'CONFIRMED' && $starts > $now && strtotime($a['created_at']) <= $starts - 86400) {
            $reminderKey = $key . ':reminder:' . $a['starts_at'] . ':' . $a['doctor_id'];
            $queued = sms_queue_extended($pdo, $a['phone'], sms_template_render($pdo, 'appointment_reminder', $vars),
                'appointment_reminder', $reminderKey, $reminderDue, $a['starts_at'], $context);
            if (!$queued) {
                $pdo->prepare("UPDATE sms_outbox SET due_at=? WHERE dedup_key=? AND status='PENDING' AND due_at>?")
                    ->execute([$reminderDue, hash('sha256', $reminderKey), $reminderDue]);
            }
        }
        sms_entity_save($pdo,$key,$fingerprint,$a['status']);$pdo->commit();
    } catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
}

function sms_workshop_place(array $w): string
{
    if ($w['type']==='ONLINE') return 'آنلاین؛ ورود از پنل سایت';
    if ($w['type']==='OFFLINE') return 'محتوای ضبط‌شده؛ پنل سایت';
    return trim(preg_replace('/\s+/u',' ',strip_tags((string)($w['location']??''))) ?? '');
}

function sms_plan_workshop(PDO $pdo, array $w, string $activated): void
{
    $key='enrollment:'.$w['enrollment_id'];$old=sms_entity_previous($pdo,$key);
    $detailsHash=hash('sha256',json_encode([$w['starts_at'],$w['location'],$w['type'],$w['title']]));
    $fingerprint=hash('sha256',json_encode([$w['enrollment_status'],$detailsHash,$w['status']]));
    $context=['entity'=>'enrollment','id'=>$w['enrollment_id'],'starts_at'=>$w['starts_at'],'details_hash'=>$detailsHash];
    $active=in_array($w['enrollment_status'],['CONFIRMED','COMPLETED'],true)&&!in_array($w['status'],['CANCELLED','DRAFT','COMPLETED'],true);
    $place=sms_workshop_place($w);
    if ($active && ($old===null || $old['fingerprint']!==$fingerprint) && ($old!==null || $w['enrolled_at']>=$activated)) {
        sms_queue_extended($pdo,$w['phone'],sms_template_render($pdo,'workshop_registered',['patient'=>$w['patient_name'],'workshop'=>$w['title'],'datetime'=>format_fa_datetime($w['starts_at']),'place'=>$place]),'workshop_registered',$key.':registered:'.$fingerprint,null,$w['ends_at'],$context);
    }
    if ($active && $w['type']!=='OFFLINE') {
        $stmt=$pdo->prepare('SELECT id,session_date FROM workshop_sessions WHERE workshop_id=? ORDER BY session_date');$stmt->execute([$w['id']]);$sessions=$stmt->fetchAll()?:[];
        if (!$sessions) $sessions=[['id'=>'first','session_date'=>substr($w['starts_at'],0,10)]];
        foreach($sessions as $session){
            $start=$session['session_date'].' '.substr($w['starts_at'],11,8);
            if(strtotime($start)<=time() || strtotime($w['enrolled_at'])>strtotime($start)-86400)continue;
            $sessionContext=$context+['session_id'=>$session['id'],'session_start'=>$start];
            sms_queue_extended($pdo,$w['phone'],sms_template_render($pdo,'workshop_reminder',['patient'=>$w['patient_name'],'workshop'=>$w['title'],'datetime'=>format_fa_datetime($start),'place'=>$place]),'workshop_reminder',$key.':reminder:'.$session['id'].':'.$start.':'.$detailsHash,date('Y-m-d H:i:s',max(time(),strtotime($start)-86400)),$start,$sessionContext);
        }
    }
    sms_entity_save($pdo,$key,$fingerprint,$w['enrollment_status']);
}

function sms_job_still_valid(PDO $pdo, array $job): bool
{
    if (sms_iran_mobile((string) ($job['phone'] ?? '')) === null) return false;
    if (!sms_kind_enabled($pdo, (string) $job['kind'])) return false;
    if ($job['kind'] === 'quiet') {
        // Also validate jobs queued before the recipient rules changed.
        $allowed = $pdo->query("SELECT phone FROM users WHERE role IN ('ADMIN','DOCTOR') AND is_disabled=0")->fetchAll(PDO::FETCH_COLUMN);
        if (!in_array($job['phone'], array_map(static fn ($phone) => sms_iran_mobile((string) $phone), $allowed), true)) {
            return false;
        }
    }
    if (!empty($job['expires_at']) && strtotime($job['expires_at'])<=time())return false;
    $context=json_decode((string)($job['context_json']??''),true);
    if(!is_array($context)||!isset($context['entity']))return true;
    if ($context['entity'] === 'workshop_announcement') {
        require_once __DIR__ . '/outreach.php';
        $workshopId = (string) ($context['workshop_id'] ?? '');
        $patientId = (string) ($context['patient_id'] ?? '');
        if ($workshopId === '' || $patientId === '' || workshop_announcement_record($pdo, $workshopId) === null) {
            return false;
        }
        $candidate = workshop_announcement_candidates($pdo, $workshopId, $patientId)[0] ?? null;
        return $candidate !== null
            && sms_iran_mobile((string) $candidate['phone']) === $job['phone']
            && !isset(workshop_announcement_member_phones($pdo, $workshopId)[$job['phone']]);
    }
    if ($context['entity'] === 'staff_daily_task') {
        $stmt = $pdo->prepare("
          SELECT u.phone FROM users u
          WHERE u.id = ? AND LOWER(u.username) = 'eshahabian' AND COALESCE(u.is_disabled,0) = 0
            AND EXISTS (
              SELECT 1 FROM staff_app_emad_tasks t
              WHERE t.assignee_user_id = u.id AND t.task_date = ?
            )
        ");
        $stmt->execute([(string) ($context['user_id'] ?? ''), (string) ($context['task_date'] ?? '')]);
        return sms_iran_mobile((string) $stmt->fetchColumn()) === $job['phone'];
    }
    if ($context['entity'] === 'staff_daily_task_comment') {
        $stmt = $pdo->prepare("
          SELECT sender.phone
          FROM staff_app_task_comments c
          JOIN staff_app_emad_tasks t ON t.id = c.task_id AND t.assignee_user_id = c.author_user_id
          JOIN users author ON author.id = c.author_user_id
          JOIN users sender ON sender.id = t.created_by
          WHERE c.id = ? AND sender.id = ? AND LOWER(author.username) = 'eshahabian'
            AND sender.id <> author.id AND COALESCE(sender.is_disabled,0)=0 AND COALESCE(author.is_disabled,0)=0
        ");
        $stmt->execute([(string) ($context['id'] ?? ''), (string) ($context['user_id'] ?? '')]);
        return sms_iran_mobile((string) $stmt->fetchColumn()) === $job['phone'];
    }
    if ($context['entity'] === 'appointment_card_pilot') {
        $stmt = $pdo->prepare("
          SELECT u.phone FROM appointments a
          JOIN users u ON u.id=a.patient_id
          JOIN payments p ON p.appointment_id=a.id
          WHERE a.id=? AND a.status='PENDING_PAYMENT' AND a.starts_at>NOW()
            AND p.status='PENDING' AND p.ref_id='CARD_PILOT'
            AND LOWER(u.username)='eshahabian' AND u.is_disabled=0
        ");
        $stmt->execute([(string) ($context['appointment_id'] ?? '')]);
        return sms_iran_mobile((string) $stmt->fetchColumn()) === $job['phone'];
    }
    if ($context['entity'] === 'petty_cash_purchase_request') {
        require_once __DIR__ . '/petty_cash_supplies.php';
        $ids = $context['ids'] ?? [];
        if (!is_array($ids) || !$ids || count($ids) > 30 || !in_array($job['phone'], petty_cash_supply_notification_phones($pdo, ($context['urgent'] ?? false) === true), true)) {
            return false;
        }
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $pdo->prepare("SELECT 1 FROM petty_cash_supplies WHERE completed_at IS NULL AND id IN ($placeholders) LIMIT 1");
        $stmt->execute($ids);
        return (bool) $stmt->fetchColumn();
    }
    if (in_array($context['entity'], ['petty_cash_supply', 'petty_cash_urgent_expense'], true)) {
        require_once __DIR__ . '/petty_cash_supplies.php';
        $id = (string) ($context['id'] ?? '');
        if ($context['entity'] === 'petty_cash_urgent_expense') {
            $stmt = $pdo->prepare("SELECT 1 FROM petty_cash_entries WHERE id = ? AND kind = 'OUT'");
            $stmt->execute([$id]);
        } else {
            $stmt = $pdo->prepare('SELECT 1 FROM petty_cash_supplies WHERE id = ? AND revision = ? AND is_urgent = 1 AND completed_at IS NULL');
            $stmt->execute([$id, (int) ($context['revision'] ?? 0)]);
        }
        if (!$stmt->fetchColumn()) {
            return false;
        }
        foreach (petty_cash_supply_recipients($pdo) as $recipient) {
            if (in_array((string) $recipient['id'], $context['recipients'] ?? [], true)
                && sms_iran_mobile((string) $recipient['phone']) === $job['phone']) {
                return true;
            }
        }
        return false;
    }
    if ($context['entity'] === 'appointment_shared_note') {
        require_once __DIR__ . '/appointment_session.php';
        $stmt = $pdo->prepare("
          SELECT n.author_role, a.patient_id, dp.user_id AS doctor_user_id
          FROM appointment_shared_notes n
          JOIN appointments a ON a.id = n.appointment_id
          JOIN doctor_profiles dp ON dp.id = a.doctor_id
          WHERE n.id = ?
        ");
        $stmt->execute([(string) ($context['id'] ?? '')]);
        $note = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$note) {
            return false;
        }
        foreach (appointment_shared_note_recipients($pdo, $note, $note['author_role']) as $recipient) {
            if (in_array((string) $recipient['id'], $context['recipients'] ?? [], true)
                && sms_iran_mobile((string) $recipient['phone']) === $job['phone']) {
                return true;
            }
        }
        return false;
    }
    if($context['entity']==='appointment' || $context['entity']==='appointment_doctor'){
        $stmt=$pdo->prepare('SELECT starts_at,status,doctor_id FROM appointments WHERE id=?');$stmt->execute([$context['id']]);$a=$stmt->fetch();
        if(!$a || $a['starts_at']!==$context['starts_at'] || $a['status']!==$context['status'])return false;
        if (!empty($context['awaiting_payment'])) {
            $payment = $pdo->prepare("SELECT 1 FROM payments WHERE appointment_id=? AND status='PAID' LIMIT 1");
            $payment->execute([$context['id']]);
            if ($payment->fetchColumn()) return false;
        }
        if(isset($context['doctor_id']) && $context['doctor_id']!==null && $context['doctor_id']!=='' && (string)$a['doctor_id']!==(string)$context['doctor_id'])return false;
        return true;
    }
    if($context['entity']==='therapist_copy'){
        $q=$pdo->prepare("SELECT phone FROM users WHERE id=? AND LOWER(username)='eshahabian' AND COALESCE(is_disabled,0)=0");$q->execute([$context['copy_for']??'']);$phone=$q->fetchColumn();
        if($phone===false||sms_iran_mobile((string)$phone)!==$job['phone'])return false;
        $q=$pdo->prepare('SELECT * FROM sms_outbox WHERE id=?');$q->execute([$context['source_id']??'']);$source=$q->fetch();
        $sourceContext=$source?json_decode((string)$source['context_json'],true):[];
        return $source && $source['body'] === $job['body'] && ($sourceContext['entity'] ?? '') === 'doctor_digest'
            && sms_doctor_digest_copy_allowed($pdo, (string) ($sourceContext['doctor_id'] ?? ''))
            && sms_job_still_valid($pdo, $source);
    }
    if($context['entity']==='workshop_presenter'){
        $q=$pdo->prepare('SELECT w.title,w.starts_at,w.ends_at,w.location,w.type,u.phone FROM workshop_presenters wp JOIN workshops w ON w.id=wp.workshop_id JOIN doctor_profiles dp ON dp.id=wp.doctor_id JOIN users u ON u.id=dp.user_id WHERE wp.workshop_id=? AND wp.doctor_id=? AND dp.is_active=1 AND dp.is_approved=1 AND COALESCE(u.is_disabled,0)=0');
        $q->execute([$context['workshop_id'],$context['doctor_id']]);$w=$q->fetch();
        if($w&&!empty($context['copy_for'])){
            $copyQuery=$pdo->prepare("SELECT phone FROM users WHERE id=? AND LOWER(username)='eshahabian' AND COALESCE(is_disabled,0)=0");$copyQuery->execute([$context['copy_for']]);$copyPhone=$copyQuery->fetchColumn();
            $w['phone']=$copyPhone===false?'':(string)$copyPhone;
        }
        return $w && sms_iran_mobile((string)$w['phone'])===$job['phone'] && hash('sha256',json_encode([$w['title'],$w['starts_at'],$w['ends_at'],$w['location'],$w['type']]))===($context['details_hash']??'');
    }
    if($context['entity']==='workshop_copy'){
        $q=$pdo->prepare("SELECT phone FROM users WHERE id=? AND LOWER(username)='eshahabian' AND COALESCE(is_disabled,0)=0");
        $q->execute([$context['copy_for']??'']);
        $phone=$q->fetchColumn();
        return $phone!==false && sms_iran_mobile((string)$phone)===$job['phone'];
    }
    if($context['entity']==='workshop_session_reflect' || $context['entity']==='workshop_media'){
        $stmt=$pdo->prepare('SELECT e.status,w.status AS workshop_status,w.starts_at,w.location,w.type,w.title FROM workshop_enrollments e JOIN workshops w ON w.id=e.workshop_id WHERE e.id=?');
        $stmt->execute([$context['id']??'']);
        $w=$stmt->fetch();
        if(!$w||!in_array($w['status'],['CONFIRMED','COMPLETED'],true)||in_array($w['workshop_status'],['DRAFT','CANCELLED'],true))return false;
        if(isset($context['session_id']) && ($context['entity']==='workshop_session_reflect')){
            $s=$pdo->prepare('SELECT id FROM workshop_sessions WHERE id=? AND workshop_id=?');
            $s->execute([$context['session_id'],$context['workshop_id']??'']);
            if(!$s->fetchColumn())return false;
        }
        return true;
    }
    if($context['entity']==='weekly_doctor_report'){
        require_once __DIR__.'/weekly_doctor_sms.php';
        return in_array($job['phone'], weekly_doctor_sms_phones($pdo), true);
    }
    if($context['entity']==='learning_publication'){
        require_once __DIR__.'/learning_sms.php';
        return learning_sms_job_valid($pdo,$job,$context);
    }
    if($context['entity']==='workshop_broadcast'){
        require_once __DIR__.'/workshop_broadcast.php';
        return workshop_broadcast_job_valid($pdo,$job,$context);
    }
    if($context['entity']==='doctor_digest'){
        if (!empty($context['manual'])) return ($context['digest_date'] ?? '') >= date('Y-m-d');
        $window = sms_doctor_digest_window();
        return $window !== null && ($context['slot'] ?? '') === $window['slot']
            && ($context['digest_date'] ?? '') === $window['date'];
    }
    $stmt=$pdo->prepare('SELECT e.status,w.status AS workshop_status,w.starts_at,w.location,w.type,w.title FROM workshop_enrollments e JOIN workshops w ON w.id=e.workshop_id WHERE e.id=?');$stmt->execute([$context['id']]);$w=$stmt->fetch();
    if(!$w||!in_array($w['status'],['CONFIRMED','COMPLETED'],true)||in_array($w['workshop_status'],['DRAFT','CANCELLED','COMPLETED'],true)||$w['starts_at']!==$context['starts_at'])return false;
    if(hash('sha256',json_encode([$w['starts_at'],$w['location'],$w['type'],$w['title']]))!==$context['details_hash'])return false;
    if(isset($context['session_id'])&&$context['session_id']!=='first'){
        $stmt=$pdo->prepare('SELECT session_date FROM workshop_sessions WHERE id=?');$stmt->execute([$context['session_id']]);
        return $stmt->fetchColumn()===substr($context['session_start'],0,10);
    }
    return true;
}

/**
 * WebOne REST (RestDocument): https://api.payamakapi.ir/api/v1/SMS/Send
 * هدر X-API-KEY؛ بدنه From + ToNumber + Content (بدون IsFlash، مثل مسیر OTP پایدار).
 * بدون کلید API، مسیر قدیمی rest.payamakapi.ir با UserName/Password باقی می‌ماند.
 */
function sms_provider_parse_response(string $raw, int $http, string $sender): array
{
    if ($raw === '') {
        return ['status' => 'UNKNOWN', 'error' => 'پاسخ قطعی از سرویس دریافت نشد؛ قبل از ارسال مجدد گزارش پنل بررسی شود.'];
    }
    $data = json_decode(trim($raw), true);
    if ($http < 200 || $http >= 300) {
        $apiMsg = is_array($data) ? trim((string) ($data['message'] ?? $data['Message'] ?? '')) : '';
        $clientIp = is_array($data) ? trim((string) ($data['clientIp'] ?? $data['ClientIp'] ?? '')) : '';
        $traceId = is_array($data) ? trim((string) ($data['traceId'] ?? $data['TraceId'] ?? '')) : '';
        if ($apiMsg !== '' && stripos($apiMsg, 'IP') !== false) {
            return [
                'status' => 'FAILED',
                'error' => 'IP سرور برای وب‌سرویس مجاز نیست'
                    . ($clientIp !== '' ? (' (IP: ' . $clientIp . ')') : '')
                    . '. در پنل وب‌وان آی‌پی‌های مجاز REST را ثبت کنید.',
            ];
        }
        if ($http >= 500) {
            $detail = $apiMsg !== '' ? $apiMsg : 'خطای داخلی درگاه';
            if ($traceId !== '') {
                $detail .= ' (traceId: ' . $traceId . ')';
            }
            return [
                'status' => 'FAILED',
                'error' => 'وب‌وان روی ارسال با خط «' . $sender . '» خطا داد: ' . $detail
                    . '. شماره خط را از بخش «خطوط» پنل کپی کنید و فعال بودن وب‌سرویس/اعتبار را چک کنید.',
                'retryable_500' => true,
            ];
        }
        return ['status' => 'FAILED', 'error' => $apiMsg !== '' ? ($apiMsg . ' (HTTP ' . $http . ')') : ('درگاه پیامک پاسخ HTTP ' . $http . ' داد.')];
    }
    if (!is_array($data)) {
        return ['status' => 'UNKNOWN', 'error' => 'قالب پاسخ درگاه نیازمند بررسی است؛ ارسال خودکار تکرار نمی‌شود.'];
    }
    $succeeded = ($data['succeeded'] ?? $data['Succeeded'] ?? null);
    $ok = $succeeded === true || $succeeded === 1 || $succeeded === '1'
        || (is_string($succeeded) && strtolower(trim($succeeded)) === 'true');
    $hasCode = array_key_exists('resultCode', $data) || array_key_exists('ResultCode', $data);
    $resultCode = $hasCode ? (int) ($data['resultCode'] ?? $data['ResultCode']) : null;
    if ($resultCode !== null && $resultCode !== 0) {
        $ok = false;
    }
    if ($ok && ($resultCode === null || $resultCode === 0)) {
        $ref = trim((string) ($data['refId'] ?? $data['RefId'] ?? ''));
        return ['status' => 'SENT', 'id' => $ref !== '' ? $ref : null];
    }
    return ['status' => 'FAILED', 'error' => sms_provider_error_message($resultCode ?? -1)];
}

/**
 * درخواست خام به API وب‌وان (همان هدر/JSON هفت‌رخ).
 * @param array<string,mixed> $fields
 * @return array{status:string,id?:?string,error?:string,retryable_500?:bool}
 */
function sms_provider_request(string $apiKey, string $endpoint, array $fields, string $senderLabel): array
{
    $curl = curl_init('https://api.payamakapi.ir/api/v1/' . ltrim($endpoint, '/'));
    curl_setopt_array($curl, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 25,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Accept: application/json',
            'X-API-KEY: ' . $apiKey,
        ],
        CURLOPT_POSTFIELDS => json_encode($fields, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
    ]);
    $raw = curl_exec($curl);
    $http = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);
    if ($raw === false) {
        return ['status' => 'UNKNOWN', 'error' => 'پاسخ قطعی از سرویس دریافت نشد؛ قبل از ارسال مجدد گزارش پنل بررسی شود.'];
    }
    $parsed = sms_provider_parse_response((string) $raw, $http, $senderLabel);
    unset($parsed['retryable_500']);
    return $parsed;
}

function sms_provider_send(array $config, string $phone, string $body): array
{
    $apiKey = trim((string) ($config['api_key'] ?? ''));
    if ($apiKey !== '') {
        $sender = (string) $config['sender'];
        // عین هفت‌رخ (RestDocument): فقط From + ToNumber + Content — بدون IsFlash.
        return sms_provider_request($apiKey, 'SMS/Send', [
            'From' => $sender,
            'ToNumber' => $phone,
            'Content' => $body,
        ], $sender);
    }

    $curl = curl_init('https://rest.payamakapi.ir/api/v1/SMS/Send');
    curl_setopt_array($curl, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 25,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_POSTFIELDS => json_encode([
            'UserName' => $config['username'],
            'Password' => $config['password'],
            'From' => $config['sender'],
            'To' => $phone,
            'Message' => $body,
        ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
    ]);
    $raw = curl_exec($curl);
    $code = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);
    if ($raw === false || $code >= 500) {
        return ['status' => 'UNKNOWN', 'error' => 'پاسخ قطعی از سرویس دریافت نشد؛ قبل از ارسال مجدد گزارش پنل بررسی شود.'];
    }
    if ($code < 200 || $code >= 300) {
        return ['status' => 'FAILED', 'error' => 'درگاه پیامک پاسخ HTTP ' . $code . ' داد.'];
    }
    $result = json_decode(trim((string) $raw), true);
    if (is_int($result) || is_string($result)) {
        $id = (string) $result;
        if (ctype_digit($id) && (int) $id > 0) {
            return ['status' => 'SENT', 'id' => $id];
        }
        if (is_numeric($id)) {
            return ['status' => 'FAILED', 'error' => 'درگاه پیامک ارسال را نپذیرفت (کد ' . $id . ').'];
        }
    }
    return ['status' => 'UNKNOWN', 'error' => 'قالب پاسخ درگاه نیازمند بررسی است؛ ارسال خودکار تکرار نمی‌شود.'];
}

/**
 * ارسال کد ورود: اول همان مسیر متنی هفت‌رخ، بعد SmartOTP (Auto / خط پنل).
 * @return array{status:string,id?:?string,error?:string}
 */
function sms_provider_send_otp(array $config, string $phone, string $body): array
{
    $apiKey = trim((string) ($config['api_key'] ?? ''));
    if ($apiKey === '') {
        return sms_provider_send($config, $phone, $body);
    }
    $sender = (string) ($config['sender'] ?? '');
    $last = sms_provider_request($apiKey, 'SMS/Send', [
        'From' => $sender,
        'ToNumber' => $phone,
        'Content' => $body,
    ], $sender);
    if (($last['status'] ?? '') === 'SENT') {
        return $last;
    }
    // اگر خط/فرستنده یا مسیر متنی گیر کرد، مثل هفت‌رخ SmartOTP را امتحان کن.
    foreach (['Auto', $sender] as $otpSender) {
        if ($otpSender === '') {
            continue;
        }
        $try = sms_provider_request($apiKey, 'SMS/SmartOTP', [
            'OTPSender' => $otpSender,
            'ToNumber' => $phone,
            'Content' => $body,
        ], (string) $otpSender);
        if (($try['status'] ?? '') === 'SENT') {
            return $try;
        }
        $last = $try;
        // ۸ کمبود اعتبار / ۱۵ تکراری — ادامه بی‌فایده است.
        $err = (string) ($try['error'] ?? '');
        if (str_contains($err, 'اعتبار') || str_contains($err, 'تکراری')) {
            break;
        }
    }
    return $last;
}

function appointment_card_pilot_when_label(string $startsAt): string
{
    $ts = strtotime($startsAt);
    if (!$ts) {
        return '';
    }
    $weekdays = ['یکشنبه', 'دوشنبه', 'سه‌شنبه', 'چهارشنبه', 'پنجشنبه', 'جمعه', 'شنبه'];
    $weekday = $weekdays[(int) date('w', $ts)] ?? '';
    $parts = explode('-', date('Y-m-d', $ts));
    if (count($parts) !== 3 || !function_exists('gregorian_to_jalali')) {
        return trim($weekday . ' ' . to_fa_digits(date('H:i', $ts)));
    }
    [$gy, $gm, $gd] = array_map('intval', $parts);
    [$jy, $jm, $jd] = gregorian_to_jalali($gy, $gm, $gd);
    $months = function_exists('jalali_month_names') ? jalali_month_names() : [];
    $month = (string) ($months[$jm] ?? $jm);
    $minute = (int) date('i', $ts);
    $time = $minute === 0
        ? to_fa_digits((string) (int) date('G', $ts))
        : to_fa_digits(date('H:i', $ts));

    return trim($weekday . ' ' . to_fa_digits((string) $jd) . ' ' . $month . ' ' . $time);
}

function appointment_card_pilot_request_sms_body(): string
{
    return 'مانا کلینیک: درخواست نوبت شما ثبت شد. منتظر تأیید منشی بمانید.';
}

/** پیام ثبت درخواست، فقط برای آزمایش کارت‌به‌کارت عماد شهابیان. */
function sms_notify_card_pilot_request(PDO $pdo, string $appointmentId): array
{
    if (!sms_connection_ready($pdo)) {
        return ['ok' => false, 'status' => 'FAILED', 'error' => 'اتصال پیامک آماده نیست.'];
    }
    ensure_outreach_schema($pdo);
    $stmt = $pdo->prepare("
      SELECT a.id, a.starts_at, u.phone
      FROM appointments a
      JOIN users u ON u.id=a.patient_id
      JOIN payments p ON p.appointment_id=a.id
      WHERE a.id=? AND p.ref_id='CARD_PILOT' AND LOWER(u.username)='eshahabian'
      LIMIT 1
    ");
    $stmt->execute([$appointmentId]);
    $row = $stmt->fetch();
    if (!is_array($row)) {
        return ['ok' => false, 'status' => 'SKIPPED', 'error' => 'نوبت آزمایشی یافت نشد.'];
    }
    $phone = sms_iran_mobile((string) ($row['phone'] ?? ''));
    if ($phone === null) {
        return ['ok' => false, 'status' => 'SKIPPED', 'error' => 'پیامک فقط به شماره موبایل ایران ارسال می‌شود.'];
    }

    return sms_send_immediate(
        $pdo,
        $phone,
        appointment_card_pilot_request_sms_body(),
        'appointment_card_request',
        'appointment:' . $appointmentId . ':requested',
        (string) ($row['starts_at'] ?? date('Y-m-d H:i:s', time() + 86400)),
        ['entity' => 'appointment_card_request', 'id' => $appointmentId, 'immediate' => 1]
    );
}

function appointment_card_pilot_schedule_phrase(string $startsAt): string
{
    $ts = strtotime($startsAt);
    if (!$ts) {
        return '';
    }
    $weekdays = ['یکشنبه', 'دوشنبه', 'سه‌شنبه', 'چهارشنبه', 'پنجشنبه', 'جمعه', 'شنبه'];
    $weekday = $weekdays[(int) date('w', $ts)] ?? '';
    $minute = (int) date('i', $ts);
    $time = $minute === 0
        ? (string) (int) date('G', $ts)
        : date('H:i', $ts);
    $parts = explode('-', date('Y-m-d', $ts));
    if (count($parts) !== 3 || !function_exists('gregorian_to_jalali')) {
        return trim('روز ' . $weekday . ' ' . $time);
    }
    [$gy, $gm, $gd] = array_map('intval', $parts);
    [, $jm, $jd] = gregorian_to_jalali($gy, $gm, $gd);
    $months = function_exists('jalali_month_names') ? jalali_month_names() : [];
    $month = (string) ($months[$jm] ?? $jm);

    return trim('روز ' . $weekday . ' ' . to_fa_digits((string) $jd) . ' ' . $month . ' ماه ' . $time);
}

function appointment_card_pilot_amount_label(array $row): string
{
    $toman = (int) ($row['session_price'] ?? 0);
    if ($toman <= 0) {
        $toman = (int) ($row['amount'] ?? 0);
    }
    if ($toman <= 0) {
        return '';
    }

    return to_fa_digits(number_format($toman, 0, '', '/'));
}

/** پیام واریز نوبت آزمایشی. نام، زمان و مبلغ از نوبت و پنل درمانگر است. */
function appointment_card_pilot_sms_body(array $row): string
{
    $doctor = trim((string) ($row['doctor_name'] ?? ''));
    $doctor = preg_replace('/^دکتر\s+/u', '', $doctor) ?? $doctor;
    if ($doctor === '') {
        $doctor = 'درمانگر';
    }
    $when = appointment_card_pilot_schedule_phrase((string) ($row['starts_at'] ?? ''));
    $amount = appointment_card_pilot_amount_label($row);
    $lines = [
        'مرکز روانشناسی و مشاوره مانا',
        'دکتر ' . $doctor . ($when !== '' ? '، ' . $when : ''),
    ];
    if ($amount !== '') {
        $lines[] = $amount;
    }
    $lines[] = 'شماره کارت';
    $lines[] = '5041721059902990';
    $lines[] = 'به نام الهه علائیان';

    return implode("\n", $lines);
}

function sms_dispatch_pending(PDO $pdo, int $limit=20, ?string $dedup = null): int
{
    if(!sms_connection_ready($pdo))return 0;
    if(!(int)$pdo->query("SELECT GET_LOCK('mana_sms_dispatch',0)")->fetchColumn())return 0;
    $sent=0;
    try{
        $pdo->exec("UPDATE sms_outbox SET status='UNKNOWN',last_error='اجرای قبلی قطع شده؛ گزارش سرویس قبل از ارسال مجدد بررسی شود.' WHERE status='PROCESSING' AND claimed_at<DATE_SUB(NOW(),INTERVAL 5 MINUTE)");
        $pending = "SELECT * FROM sms_outbox WHERE status='PENDING' AND due_at IS NOT NULL AND due_at<=NOW()";
        if ($dedup === null) {
            $jobs = $pdo->query($pending . " ORDER BY due_at,id LIMIT " . max(1, min(100, $limit)))->fetchAll() ?: [];
        } else {
            $stmt = $pdo->prepare($pending . " AND dedup_key=? LIMIT 1");
            $stmt->execute([hash('sha256', $dedup)]);
            $jobs = $stmt->fetchAll() ?: [];
            $extra = $pdo->prepare($pending . " AND kind='appointment_card_pilot' AND (dedup_key IS NULL OR dedup_key<>?) ORDER BY due_at,id LIMIT 5");
            $extra->execute([hash('sha256', $dedup)]);
            foreach ($extra->fetchAll() ?: [] as $row) {
                $jobs[] = $row;
            }
        }
        foreach($jobs as $job){
            $claim=$pdo->prepare("UPDATE sms_outbox SET status='PROCESSING',claimed_at=NOW(),attempts=attempts+1 WHERE id=? AND status='PENDING'");$claim->execute([$job['id']]);if(!$claim->rowCount())continue;
            if(!sms_job_still_valid($pdo,$job)){$pdo->prepare("UPDATE sms_outbox SET status='SKIPPED',last_error='نوبت یا ثبت‌نام تغییر کرده، لغو شده یا مهلت پیام گذشته است.' WHERE id=?")->execute([$job['id']]);continue;}
            $result=sms_provider_send(sms_connection_config($pdo),$job['phone'],$job['body']);
            $pdo->prepare('UPDATE sms_outbox SET status=?,provider_id=?,last_error=?,sent_at=IF(?=\'SENT\',NOW(),NULL) WHERE id=?')->execute([$result['status'],$result['id']??null,$result['error']??null,$result['status'],$job['id']]);
            if($result['status']==='SENT')$sent++;
        }
    }finally{$pdo->query("SELECT RELEASE_LOCK('mana_sms_dispatch')");}
    return $sent;
}

/** برنامه هر درمانگر، یک ساعت در هر خط؛ بدون حذف ساعت‌های انتهای فهرست. */
function sms_doctor_daily_digest_body(string $doctorName, string $dayLabel, array $times, ?array $appointmentLabels = null): string
{
    $times = array_values(array_unique(array_filter(array_map('trim', $times))));
    sort($times, SORT_STRING);
    // Provider rejects the old date/time labels; keep every time on its own line.
    $slots = $appointmentLabels === null ? $times : array_values(array_filter(array_map('trim', $appointmentLabels)));
    sort($slots, SORT_STRING);
    $vars = ['doctor' => trim($doctorName), 'date' => $dayLabel, 'slots' => implode("\n", $slots)];
    global $pdo;
    if ($pdo instanceof PDO) {
        return sms_template_render($pdo, 'doctor_daily_digest', $vars);
    }
    return $vars['doctor'] . " گرامی\nنوبت های رزرو شده " . $dayLabel . " :\n" . $vars['slots'];
}

/** کپی فقط برای دو پروفایل تأییدشده شیوا و عطیه؛ پیام اصلی به خود درمانگر می‌رود. */
function sms_doctor_digest_copy_allowed(PDO $pdo, string $doctorId): bool
{
    $q = $pdo->prepare("SELECT u.username FROM doctor_profiles dp JOIN users u ON u.id=dp.user_id
        WHERE dp.id=? AND dp.is_active=1 AND dp.is_approved=1 AND COALESCE(u.is_disabled,0)=0 AND u.role='DOCTOR'");
    $q->execute([$doctorId]);
    return in_array(strtolower(trim((string) $q->fetchColumn())), ['shgeranmaye', 'atieh'], true);
}

/** نوبت پرداخت‌شده و رزرو موقت؛ هر دو در برنامهٔ پیامکی درمانگر می‌آیند. */
function sms_doctor_digest_statuses(): array
{
    return ['CONFIRMED', 'PENDING_PAYMENT'];
}

/**
 * خلاصه نوبت‌های ثبت‌شدهٔ یک روز برای درمانگرها؛ پرداخت‌شده و پرداخت‌نشده.
 *
 * @param list<string>|null $doctorIds اگر null باشد همه؛ وگرنه فقط همین پروفایل‌ها
 * @return list<array{doctor_id:string,name:string,phone:?string,times:list<string>,slots:list<string>,body:string,slot_count:int}>
 */
function sms_doctor_digests_for_date(PDO $pdo, string $ymd, ?array $doctorIds = null): array
{
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $ymd)) {
        return [];
    }
    $doctorIds = $doctorIds === null ? null : array_values(array_filter(array_map('strval', $doctorIds)));
    if ($doctorIds !== null && $doctorIds === []) {
        return [];
    }

    $statusMarks = implode(',', array_fill(0, count(sms_doctor_digest_statuses()), '?'));
    $sql = "
      SELECT dp.id AS doctor_id, u.name AS doctor_name, u.phone AS doctor_phone, a.starts_at,
        patient.name AS patient_name
      FROM appointments a
      JOIN doctor_profiles dp ON dp.id = a.doctor_id
      JOIN users u ON u.id = dp.user_id
      LEFT JOIN users patient ON patient.id = a.patient_id
      WHERE DATE(a.starts_at) = ?
        AND a.status IN ($statusMarks)
        AND dp.is_active = 1
        AND dp.is_approved = 1
        AND u.is_disabled = 0
    ";
    $params = array_merge([$ymd], sms_doctor_digest_statuses());
    if ($doctorIds !== null) {
        $marks = implode(',', array_fill(0, count($doctorIds), '?'));
        $sql .= " AND dp.id IN ($marks)";
        foreach ($doctorIds as $id) {
            $params[] = $id;
        }
    }
    $sql .= ' ORDER BY dp.id ASC, a.starts_at ASC';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll() ?: [];

    $dayLabel = function_exists('format_fa_day_long')
        ? format_fa_day_long($ymd . ' 12:00:00')
        : to_fa_digits($ymd);

    /** @var array<string,array{name:string,phone:string,times:list<string>,slots:list<string>}> $byDoctor */
    $byDoctor = [];
    foreach ($rows as $row) {
        $doctorId = (string) ($row['doctor_id'] ?? '');
        if ($doctorId === '') {
            continue;
        }
        if (!isset($byDoctor[$doctorId])) {
            $byDoctor[$doctorId] = [
                'name' => (string) ($row['doctor_name'] ?? ''),
                'phone' => (string) ($row['doctor_phone'] ?? ''),
                'times' => [],
                'slots' => [],
            ];
        }
        $ts = strtotime((string) ($row['starts_at'] ?? ''));
        if (!$ts) {
            continue;
        }
        $byDoctor[$doctorId]['times'][] = date('H:i', $ts);
        $patientName = trim(preg_replace('/\s+/u', ' ', (string) ($row['patient_name'] ?? '')) ?? '');
        $byDoctor[$doctorId]['slots'][] = date('H:i', $ts) . ' — ' . ($patientName !== '' ? $patientName : 'نام ثبت نشده');
    }

    $out = [];
    foreach ($byDoctor as $doctorId => $pack) {
        $times = array_values(array_unique($pack['times']));
        if ($times === []) {
            continue;
        }
        $out[] = [
            'doctor_id' => $doctorId,
            'name' => $pack['name'],
            'phone' => sms_iran_mobile($pack['phone']),
            'times' => $times,
            'slots' => $pack['slots'],
            'body' => sms_doctor_daily_digest_body($pack['name'], $dayLabel, $times, $pack['slots']),
            'slot_count' => count($pack['slots']),
        ];
    }

    return $out;
}

/** برنامه فردا، فقط یک بار در شب و از ساعت ۲۰ به وقت تهران. */
function sms_doctor_digest_window(?DateTimeImmutable $now = null): ?array
{
    $zone = new DateTimeZone('Asia/Tehran');
    $now = ($now ?? new DateTimeImmutable('now', $zone))->setTimezone($zone);
    if ((int) $now->format('G') < 20) return null;
    $tomorrow = $now->modify('+1 day')->format('Y-m-d');
    return ['date' => $tomorrow, 'due_at' => $now->format('Y-m-d') . ' 20:00:00',
        'expires_at' => $tomorrow . ' 00:00:00', 'slot' => 'night20'];
}

function sms_queue_doctor_daily_digests(PDO $pdo): int
{
    $window = sms_doctor_digest_window();
    if ($window === null || !sms_connection_ready($pdo)) return 0;
    ensure_outreach_schema($pdo);
    $queued = 0;
    foreach (sms_doctor_digests_for_date($pdo, $window['date']) as $pack) {
        if (($pack['phone'] ?? null) === null) continue;
        if (sms_queue_extended($pdo, (string) $pack['phone'], (string) $pack['body'], 'doctor_daily_digest',
            'doctor-digest:' . $pack['doctor_id'] . ':' . $window['date'] . ':' . $window['slot'],
            $window['due_at'], $window['expires_at'],
            ['entity' => 'doctor_digest', 'doctor_id' => $pack['doctor_id'], 'digest_date' => $window['date'], 'slot' => $window['slot']])) {
            $queued++;
        }
    }
    return $queued;
}

/**
 * ارسال دستی خلاصه نوبت یک روز برای درمانگرهای انتخاب‌شده (فوری).
 *
 * @param list<string> $doctorIds
 * @return array{queued:int,sent:int,failed:int,skipped:int,errors:list<string>}
 */
function sms_send_doctor_digests_manual(PDO $pdo, string $ymd, array $doctorIds): array
{
    $result = ['queued' => 0, 'sent' => 0, 'failed' => 0, 'skipped' => 0, 'errors' => []];
    if (!sms_connection_ready($pdo)) {
        $result['errors'][] = 'اتصال پیامک آماده نیست.';
        return $result;
    }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $ymd)) {
        $result['errors'][] = 'تاریخ نامعتبر است.';
        return $result;
    }
    $doctorIds = array_values(array_unique(array_filter(array_map('strval', $doctorIds))));
    if ($doctorIds === []) {
        $result['errors'][] = 'حداقل یک درمانگر را انتخاب کنید.';
        return $result;
    }

    $packs = sms_doctor_digests_for_date($pdo, $ymd, $doctorIds);
    $found = [];
    $sendIndex = 0;
    foreach ($packs as $pack) {
        $found[(string) $pack['doctor_id']] = true;
        if (($pack['phone'] ?? null) === null) {
            $result['skipped']++;
            $result['errors'][] = 'شماره موبایل «' . ($pack['name'] ?: 'درمانگر') . '» معتبر نیست.';
            continue;
        }
        // فاصله بین ارسال‌ها تا وب‌وان burst را با کد ۸/۱۵ رد نکند
        if ($sendIndex > 0) {
            usleep(1_600_000);
        }
        $sendIndex++;
        $stamp = date('YmdHis');
        $key = 'doctor-digest-manual:' . $pack['doctor_id'] . ':' . $ymd . ':' . $stamp;
        $context = ['entity' => 'doctor_digest', 'doctor_id' => $pack['doctor_id'], 'digest_date' => $ymd, 'manual' => 1];
        $send = sms_send_immediate(
            $pdo,
            (string) $pack['phone'],
            (string) $pack['body'],
            'doctor_daily_digest',
            $key,
            $ymd . ' 23:59:59',
            $context
        );
        $err = trim((string) ($send['error'] ?? ''));
        if (
            empty($send['ok'])
            && $err !== ''
            && (str_contains($err, 'اعتبار') || str_contains($err, 'تکراری'))
        ) {
            usleep(2_500_000);
            $send = sms_send_immediate(
                $pdo,
                (string) $pack['phone'],
                (string) $pack['body'],
                'doctor_daily_digest',
                $key . ':retry',
                $ymd . ' 23:59:59',
                $context
            );
            $err = trim((string) ($send['error'] ?? ''));
        }
        $result['queued']++;
        if (!empty($send['ok'])) {
            $result['sent']++;
        } else {
            $result['failed']++;
            $result['errors'][] = ($pack['name'] ?: 'درمانگر') . ($err !== '' ? (': ' . $err) : ' — ارسال ناموفق');
        }
    }
    foreach ($doctorIds as $id) {
        if (!isset($found[$id])) {
            $result['skipped']++;
        }
    }
    if ($result['queued'] === 0 && $result['errors'] === []) {
        $result['errors'][] = 'برای این تاریخ و درمانگرهای انتخاب‌شده نوبت ثبت‌شده‌ای نیست.';
    }

    return $result;
}

/** فهرست درمانگرهای فعال برای انتخاب دستی خلاصه نوبت. */
function sms_digest_doctor_choices(PDO $pdo): array
{
    return $pdo->query("
      SELECT dp.id, u.name, u.phone
      FROM doctor_profiles dp
      JOIN users u ON u.id = dp.user_id
      WHERE dp.is_active = 1 AND dp.is_approved = 1 AND u.is_disabled = 0
      ORDER BY u.name ASC
    ")->fetchAll() ?: [];
}

function sms_run_worker(PDO $pdo): void
{
    ensure_outreach_schema($pdo);
    if(!(int)$pdo->query("SELECT GET_LOCK('mana_sms_collect',0)")->fetchColumn())return;
    try{
        sms_collect_events($pdo);
        sms_queue_doctor_daily_digests($pdo);
        require_once __DIR__ . '/workshop_sms.php';
        workshop_sms_queue_session_reflections($pdo);
        require_once __DIR__ . '/appointment_session.php';
        try {
            appointment_shared_notes_backfill_sms($pdo);
        } catch (Throwable $exception) {
            error_log('Shared appointment note SMS backfill failed (error ' . $exception->getCode() . ').');
        }
        try {
            require_once __DIR__ . '/learning_sms.php';
            learning_sms_queue_publications($pdo);
        } catch (Throwable $exception) {
            error_log('Learning publication SMS queue failed (error ' . $exception->getCode() . ').');
        }
    }finally{$pdo->query("SELECT RELEASE_LOCK('mana_sms_collect')");}
    sms_dispatch_pending($pdo);
}

/** توکن ثابت برای کرون URL (هر دقیقه از هاست). */
function sms_cron_ensure_token(PDO $pdo): string
{
    ensure_mail_schema($pdo);
    $token = trim((string) mail_setting_get($pdo, 'sms_cron_token', ''));
    if ($token !== '' && preg_match('/^[a-f0-9]{32,64}$/D', $token)) {
        return $token;
    }
    $token = bin2hex(random_bytes(24));
    mail_setting_set($pdo, 'sms_cron_token', $token);
    return $token;
}

function sms_cron_url(PDO $pdo): string
{
    $path = '/cron/sms?token=' . rawurlencode(sms_cron_ensure_token($pdo));
    if (function_exists('seo_absolute_url')) {
        return seo_absolute_url($path);
    }
    global $config;
    $base = rtrim((string) (($config['app_url'] ?? '') ?: ($GLOBALS['config']['app_url'] ?? '')), '/');
    if ($base === '') {
        return url('/cron/sms') . '?token=' . rawurlencode(sms_cron_ensure_token($pdo));
    }

    return $base . $path;
}

function sms_worker_is_stale(PDO $pdo, int $maxAgeMinutes = 90): bool
{
    $seen = trim((string) mail_setting_get($pdo, 'sms_worker_last_run', ''));
    if ($seen === '') {
        return true;
    }
    $ts = strtotime($seen);
    if (!$ts) {
        return true;
    }

    return (time() - $ts) > ($maxAgeMinutes * 60);
}
