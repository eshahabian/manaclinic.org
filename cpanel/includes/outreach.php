<?php
declare(strict_types=1);
require_once __DIR__ . '/sms_service.php';

/**
 * فهرست مراجعه‌کنندگان قدیمی و صف پیامک.
 * ارسال واقعی خاموش است تا پنل پیامک وصل شود؛ فقط sms_panel_enabled را true کنید
 * و در sms_dispatch_pending درگاه را صدا بزنید.
 */

function sms_panel_enabled(): bool
{
    global $pdo;
    return $pdo instanceof PDO && function_exists('mail_setting_get') && sms_connection_ready($pdo);
}

/** همین دو حساب ادمین منو و ابزار پیامک را مثل هم می‌بینند. */
function require_site_admin(): void
{
    require_login(['ADMIN']);
    $user = current_user();
    if (!$user || !in_array(strtolower(trim((string) ($user['username'] ?? ''))), sms_operator_usernames(), true)) {
        flash_set('error', 'این بخش فقط برای مدیر سایت است.');
        redirect('/admin');
    }
}

function sms_notify_kind_enabled(PDO $pdo, string $kind): bool
{
    // Appointment confirmations are handled by the deduplicated event planner.
    if ($kind === 'approval') return false;
    if (!function_exists('mail_setting_get')) {
        return false;
    }
    $value = mail_setting_get($pdo, 'sms_notify_' . $kind, '');
    if ($value === '1' || $value === '0') {
        return $value === '1';
    }

    return false;
}

function sms_operator_usernames(): array
{
    return ['admin', 'eshahabian'];
}

function outreach_user_allowed(?array $user): bool
{
    if (!function_exists('clinic_rooms_user_allowed') && is_file(__DIR__ . '/clinic_rooms.php')) {
        require_once __DIR__ . '/clinic_rooms.php';
    }

    return function_exists('clinic_rooms_user_allowed') && clinic_rooms_user_allowed($user);
}

function sms_operator_allowed(?array $user): bool
{
    if (!$user) {
        return false;
    }
    require_once __DIR__ . '/doctor_profile_fields.php';
    return clinic_user_is_access_exception($user);
}

function require_sms_operator(): array
{
    $user = require_login();
    if (!sms_operator_allowed($user)) {
        http_response_code(403);
        exit('ابزار پیامک فقط برای عماد شهابیان، عطیه گارسچی و شیوا گرانمایه‌پور است.');
    }
    return $user;
}

function sms_settings_allowed(?array $user): bool
{
    return $user && strtolower(trim((string) ($user['username'] ?? ''))) === 'eshahabian';
}

function require_sms_settings_operator(): array
{
    $user=require_login();
    if(!sms_settings_allowed($user)){http_response_code(403);exit('تنظیمات اتصال پیامک فقط برای عماد شهابیان است.');}
    return $user;
}

function sms_render_page(string $title, string $html): void
{
    if ((current_user()['role'] ?? '') === 'DOCTOR') {
        require_once __DIR__ . '/doctor_panel.php';
        render_doctor_page($title,$html);
    } else {
        require_once __DIR__ . '/admin_panel.php';
        render_admin_page($title,$html);
    }
}

function ensure_outreach_schema(PDO $pdo): void
{
    static $ready = false;
    if ($ready || $pdo->inTransaction()) {
        return;
    }
    $pdo->exec("
      CREATE TABLE IF NOT EXISTS outreach_contacts (
        id VARCHAR(32) PRIMARY KEY,
        name VARCHAR(191) NOT NULL,
        phone VARCHAR(32) NOT NULL,
        note VARCHAR(255) NULL,
        linked_user_id VARCHAR(32) NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uq_outreach_phone (phone)
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
    $pdo->exec("
      CREATE TABLE IF NOT EXISTS sms_outbox (
        id VARCHAR(32) PRIMARY KEY,
        phone VARCHAR(32) NOT NULL,
        body TEXT CHARACTER SET utf8mb4 NOT NULL,
        kind VARCHAR(32) NOT NULL DEFAULT 'manual',
        status VARCHAR(16) NOT NULL DEFAULT 'PENDING',
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_sms_status (status, created_at)
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
    $pdo->exec("
      CREATE TABLE IF NOT EXISTS patient_quiet_notices (
        patient_id VARCHAR(32) PRIMARY KEY,
        notified_at DATETIME NOT NULL
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
    try {
        $has = $pdo->query("SHOW COLUMNS FROM users LIKE 'last_login_at'")->fetch();
        if (!$has) {
            try {
                $pdo->exec('ALTER TABLE users ADD COLUMN last_login_at DATETIME NULL');
            } catch (Throwable $ignored) {
            }
        }
    } catch (Throwable $ignored) {
    }
    sms_service_ensure_schema($pdo);
    $ready = true;
}

function user_touch_last_login(PDO $pdo, string $userId): void
{
    if ($userId === '') {
        return;
    }
    try {
        ensure_outreach_schema($pdo);
        $pdo->prepare('UPDATE users SET last_login_at=NOW() WHERE id=?')->execute([$userId]);
    } catch (Throwable $ignored) {
    }
}

function outreach_link_user_by_phone(PDO $pdo, string $phone, string $userId): void
{
    $phone = normalize_phone($phone);
    if ($phone === '' || $userId === '') {
        return;
    }
    try {
        ensure_outreach_schema($pdo);
        $pdo->prepare('UPDATE outreach_contacts SET linked_user_id=? WHERE phone=?')->execute([$userId, $phone]);
    } catch (Throwable $ignored) {
    }
}

function outreach_save_contact(PDO $pdo, string $name, string $phone, string $note = ''): bool
{
    ensure_outreach_schema($pdo);
    $name = trim($name);
    $phone = normalize_phone($phone);
    $note = mb_substr(trim($note), 0, 255);
    if ($name === '' || !is_valid_phone($phone)) {
        return false;
    }
    $linked = null;
    try {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE phone=? AND role='PATIENT' ORDER BY created_at ASC LIMIT 1");
        $stmt->execute([$phone]);
        $found = $stmt->fetchColumn();
        if ($found) {
            $linked = (string) $found;
        }
    } catch (Throwable $ignored) {
    }
    $pdo->prepare('
      INSERT INTO outreach_contacts (id, name, phone, note, linked_user_id)
      VALUES (?,?,?,?,?)
      ON DUPLICATE KEY UPDATE name=VALUES(name), note=IF(VALUES(note)="", note, VALUES(note)), linked_user_id=COALESCE(VALUES(linked_user_id), linked_user_id)
    ')->execute([cuid(), $name, $phone, $note !== '' ? $note : null, $linked]);

    return true;
}

/** @return array{saved:int,skipped:int} */
function outreach_import_lines(PDO $pdo, string $raw): array
{
    $saved = 0;
    $skipped = 0;
    $lines = preg_split('/\R/u', $raw) ?: [];
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '') {
            continue;
        }
        $line = str_replace(['،', '؛', '|', "\t"], ',', $line);
        $phone = '';
        $name = '';
        if (preg_match('/^(.*?)[, ]+(\+?\d[\d\s\-]{7,20})$/u', $line, $m)) {
            $name = trim($m[1], " \t,");
            $phone = $m[2];
        }
        if (outreach_save_contact($pdo, $name, $phone)) {
            $saved++;
        } else {
            $skipped++;
        }
    }

    return ['saved' => $saved, 'skipped' => $skipped];
}

/** @return list<array<string,mixed>> */
function outreach_contacts(PDO $pdo): array
{
    ensure_outreach_schema($pdo);

    return $pdo->query('
      SELECT c.*, u.name AS linked_name
      FROM outreach_contacts c
      LEFT JOIN users u ON u.id = c.linked_user_id
      ORDER BY c.created_at DESC
    ')->fetchAll();
}

function sms_queue(PDO $pdo, string $phone, string $body, string $kind = 'manual'): bool
{
    return sms_queue_extended($pdo,$phone,$body,$kind,null,null,date('Y-m-d H:i:s',time()+($kind==='test'?3600:86400)));
}

function sms_queue_one(PDO $pdo, string $phone, string $body, string $kind = 'manual'): bool
{
    return sms_queue($pdo,$phone,$body,$kind);
}

function outreach_queue_message(PDO $pdo, string $body, string $kind = 'manual'): int
{
    $count = 0;
    foreach (outreach_contacts($pdo) as $row) {
        $phone = (string) ($row['phone'] ?? '');
        if ($phone === '') {
            continue;
        }
        if (sms_queue($pdo, $phone, $body, $kind)) $count++;
    }

    return $count;
}

/** @return list<array<string,mixed>> */
function sms_recent(PDO $pdo, string $kind, int $limit = 20): array
{
    ensure_outreach_schema($pdo);
    $limit = max(1, min(50, $limit));
    $stmt = $pdo->prepare('SELECT phone, body, status, created_at FROM sms_outbox WHERE kind=? ORDER BY created_at DESC LIMIT ' . $limit);
    $stmt->execute([$kind]);

    return $stmt->fetchAll() ?: [];
}

function sms_broadcast_queue(PDO $pdo, string $audience, string $body): int
{
    ensure_outreach_schema($pdo);
    $phones = [];
    $roles = [];
    if ($audience === 'patients' || $audience === 'everyone') {
        $roles[] = 'PATIENT';
    }
    if ($audience === 'doctors' || $audience === 'everyone') {
        $roles[] = 'DOCTOR';
    }
    if ($audience === 'secretaries' || $audience === 'everyone') {
        $roles[] = 'SECRETARY';
    }
    foreach ($roles as $role) {
        $stmt = $pdo->prepare('SELECT phone FROM users WHERE role=? AND is_disabled=0');
        $stmt->execute([$role]);
        foreach ($stmt->fetchAll() as $row) {
            $phone = sms_iran_mobile((string) ($row['phone'] ?? ''));
            if ($phone !== null) {
                $phones[$phone] = true;
            }
        }
    }
    if ($audience === 'outreach' || $audience === 'everyone') {
        foreach (outreach_contacts($pdo) as $row) {
            $phone = sms_iran_mobile((string) ($row['phone'] ?? ''));
            if ($phone !== null) {
                $phones[$phone] = true;
            }
        }
    }
    $count = 0;
    foreach (array_keys($phones) as $phone) {
        if (sms_queue($pdo, $phone, $body, 'broadcast')) $count++;
    }

    return $count;
}

function workshop_announcement_record(PDO $pdo, string $workshopId): ?array
{
    require_once __DIR__ . '/workshops.php';
    $stmt = $pdo->prepare("
      SELECT id, title, type, status, starts_at, ends_at, closed_at
      FROM workshops WHERE id=? AND is_published=1 AND status='PUBLISHED'
    ");
    $stmt->execute([$workshopId]);
    $workshop = $stmt->fetch();
    return $workshop && !workshop_is_archived($workshop) ? $workshop : null;
}

function workshop_announcement_candidates(PDO $pdo, string $workshopId, ?string $patientId = null): array
{
    $sql = "
      SELECT u.id, u.phone FROM users u
      WHERE u.role='PATIENT' AND COALESCE(u.is_disabled,0)=0
        AND u.phone IS NOT NULL AND u.phone<>''
        AND NOT EXISTS (
          SELECT 1 FROM workshop_enrollments e
          WHERE e.workshop_id=? AND e.patient_id=u.id AND e.status IN ('PENDING_PAYMENT','CONFIRMED','COMPLETED')
        )
    ";
    $params = [$workshopId];
    if ($patientId !== null) {
        $sql .= ' AND u.id=?';
        $params[] = $patientId;
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function workshop_announcement_member_phones(PDO $pdo, string $workshopId): array
{
    $stmt = $pdo->prepare("
      SELECT u.phone FROM workshop_enrollments e JOIN users u ON u.id=e.patient_id
      WHERE e.workshop_id=? AND e.status IN ('PENDING_PAYMENT','CONFIRMED','COMPLETED')
    ");
    $stmt->execute([$workshopId]);
    $phones = [];
    foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $rawPhone) {
        $phone = sms_iran_mobile((string) $rawPhone);
        if ($phone !== null) {
            $phones[$phone] = true;
        }
    }
    return $phones;
}

function workshop_announcement_feedback(PDO $pdo, string $workshopId): string
{
    if (post('notify_nonmembers') !== '1') {
        return '';
    }

    try {
        $kind = 'workshop_announcement';
        if (!sms_kind_enabled($pdo, $kind)) {
            return ' پیامک معرفی کارگاه در تنظیمات غیرفعال است.';
        }
        $workshop = workshop_announcement_record($pdo, $workshopId);
        if ($workshop === null) {
            return ' پیامک فقط برای کارگاه فعال و منتشرشده در صف قرار می‌گیرد.';
        }
        $when = workshop_is_offline((string) $workshop['type'])
            ? 'دوره آفلاین'
            : (workshop_has_schedule($workshop) ? format_fa_datetime((string) $workshop['starts_at']) : 'زمان برگزاری بعداً اعلام می‌شود');
        $body = sms_template_render($pdo, $kind, ['workshop' => $workshop['title'], 'datetime' => $when]);
        $excluded = workshop_announcement_member_phones($pdo, $workshopId);
        $expiresAt = date('Y-m-d H:i:s', time() + 86400);
        $count = 0;
        foreach (workshop_announcement_candidates($pdo, $workshopId) as $candidate) {
            $phone = sms_iran_mobile((string) $candidate['phone']);
            if ($phone === null || isset($excluded[$phone])) {
                continue;
            }
            $excluded[$phone] = true;
            if (sms_queue_extended($pdo, $phone, $body, $kind, "$kind:$workshopId:$phone", null, $expiresAt, [
                'entity' => $kind,
                'workshop_id' => $workshopId,
                'patient_id' => (string) $candidate['id'],
            ])) {
                $count++;
            }
        }

        return $count > 0
            ? ' پیامک اطلاع‌رسانی برای ' . to_fa_digits((string) $count) . ' مراجعه‌کنندهٔ غیرعضو در صف قرار گرفت.'
            : ' پیامک تازه‌ای برای مراجعه‌کنندگان غیرعضو در صف قرار نگرفت.';
    } catch (Throwable $e) {
        error_log('Workshop announcement queue failed: ' . $e->getMessage());
        return ' صف اطلاع‌رسانی کامل نشد. می‌توانید دوباره از فرم ویرایش اقدام کنید.';
    }
}

/** @return array<string,string> patient_id => last starts_at */
function patient_last_therapy_map(PDO $pdo): array
{
    $map = [];
    try {
        $rows = $pdo->query("
          SELECT patient_id, MAX(starts_at) AS last_at
          FROM appointments
          WHERE status IN ('CONFIRMED','COMPLETED')
          GROUP BY patient_id
        ")->fetchAll();
        foreach ($rows as $row) {
            $id = (string) ($row['patient_id'] ?? '');
            if ($id !== '') {
                $map[$id] = (string) ($row['last_at'] ?? '');
            }
        }
    } catch (Throwable $ignored) {
    }

    return $map;
}

function outreach_scan_quiet_patients(PDO $pdo): void
{
    if ($pdo->inTransaction()) {
        return;
    }
    ensure_outreach_schema($pdo);
    if (function_exists('ensure_clinic_maintenance')) {
        ensure_clinic_maintenance($pdo);
    }
    $today = date('Y-m-d');
    try {
        $done = $pdo->query("SELECT v FROM clinic_maintenance WHERE k='quiet_patient_scan'")->fetchColumn();
        if ((string) $done === $today) {
            return;
        }
    } catch (Throwable $ignored) {
        return;
    }

    $cutoff = time() - (30 * 86400);
    $notices = [];
    try {
        foreach ($pdo->query('SELECT patient_id, notified_at FROM patient_quiet_notices') as $row) {
            $notices[(string) $row['patient_id']] = (string) $row['notified_at'];
        }
    } catch (Throwable $ignored) {
    }

    $patients = [];
    try {
        $patients = $pdo->query("
          SELECT u.id, u.name, u.created_at, u.last_login_at,
            (SELECT MAX(a.starts_at) FROM appointments a
              WHERE a.patient_id = u.id AND a.status IN ('CONFIRMED','COMPLETED')) AS last_therapy
          FROM users u
          WHERE u.role = 'PATIENT' AND u.is_disabled = 0
        ")->fetchAll();
    } catch (Throwable $ignored) {
        return;
    }

    $quiet = [];
    foreach ($patients as $row) {
        $stamps = [];
        foreach (['created_at', 'last_login_at', 'last_therapy'] as $key) {
            $ts = strtotime((string) ($row[$key] ?? ''));
            if ($ts) {
                $stamps[] = $ts;
            }
        }
        if (!$stamps) {
            continue;
        }
        $last = max($stamps);
        if ($last > $cutoff) {
            continue;
        }
        $id = (string) $row['id'];
        $told = strtotime($notices[$id] ?? '');
        if ($told && $told >= $last) {
            continue;
        }
        $quiet[] = [
            'id' => $id,
            'name' => (string) ($row['name'] ?? ''),
        ];
    }

    if ($quiet) {
        try {
            $recipients = $pdo->query("
              SELECT id, phone, role FROM users
              WHERE is_disabled = 0 AND username IN ('eshahabian', 'atieh')
            ")->fetchAll();
        } catch (Throwable $ignored) {
            return;
        }
        $names = array_values(array_filter(array_unique(array_column($quiet, 'name'))));
        foreach ($recipients as $person) {
            if (!$names) {
                continue;
            }
            $shown = array_slice($names, 0, 12);
            $text = 'بیش از یک ماه از این مراجعه‌کنندگان خبری نیست: ' . implode('، ', $shown);
            if (count($names) > count($shown)) {
                $text .= ' و ' . (count($names) - count($shown)) . ' نفر دیگر';
            }
            $role = (string) ($person['role'] ?? '');
            $link = $role === 'DOCTOR' ? '/doctor/patients' : '/admin/users';
            if (function_exists('notify_user')) {
                notify_user($pdo, (string) $person['id'], 'مراجعه‌کننده بی‌خبر', $text, $link, 'other', null, 'personal');
            }
            if (sms_notify_kind_enabled($pdo, 'quiet')) {
                sms_queue($pdo, (string) ($person['phone'] ?? ''), sms_template_render($pdo,'quiet',['message'=>$text]), 'quiet');
            }
        }

        $mark = $pdo->prepare('
          INSERT INTO patient_quiet_notices (patient_id, notified_at) VALUES (?, NOW())
          ON DUPLICATE KEY UPDATE notified_at=NOW()
        ');
        foreach ($quiet as $row) {
            try {
                $mark->execute([$row['id']]);
            } catch (Throwable $ignored) {
            }
        }
    }

    try {
        $pdo->prepare("INSERT INTO clinic_maintenance (k, v) VALUES ('quiet_patient_scan', ?) ON DUPLICATE KEY UPDATE v=VALUES(v)")
            ->execute([$today]);
    } catch (Throwable $ignored) {
    }
}
