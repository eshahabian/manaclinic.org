<?php
declare(strict_types=1);

// Keep the administrator's role intact. Only patient-facing appointment lookups use this scope.
const FOLLOW_UP_PATIENT_SQL = "(u.role='PATIENT' OR (u.role='ADMIN' AND LOWER(u.username)='eshahabian'))";

function follow_up_staff_comment(string $note): bool
{
    return preg_match('/[^\s\p{C}]/u',$note) === 1 && !in_array(trim($note), [
        'پرداخت نشده','پرداخت بعدی؛ تکرار نوبت','پرداخت بعدی؛ بدهی نوبت منشی',
    ],true);
}

function follow_up_period(DateTimeImmutable $day, bool $monthly): array
{
    if (!$monthly) {
        $start = $day->modify('-' . (((int) $day->format('w') + 1) % 7) . ' days');
        return [$start, $start->modify('+7 days')];
    }
    [$y, $m] = gregorian_to_jalali((int)$day->format('Y'), (int)$day->format('m'), (int)$day->format('d'));
    [$ny, $nm] = jalali_shift_month($y, $m, 1);
    return [$day->modify(jalali_ymd($y, $m, 1)), $day->modify(jalali_ymd($ny, $nm, 1))];
}

function follow_up_rows(PDO $pdo, string $from, string $until, string $doctor, DateTimeImmutable $now, bool $contacts = false, bool $searchPhone = false): array
{
    $cutoff = jalali_ymd(1405, 9, 1);
    $phone = ($contacts || $searchPhone) ? 'u.phone' : 'NULL';
    $stmt = $pdo->prepare("SELECT u.id, u.name, u.created_at, $phone AS phone, du.name AS preferred
        FROM users u LEFT JOIN doctor_profiles dp ON dp.id=u.preferred_doctor_id
        LEFT JOIN users du ON du.id=dp.user_id
        WHERE " . FOLLOW_UP_PATIENT_SQL . " AND (
            (u.created_at >= ? AND u.created_at < ? AND (?='' OR u.preferred_doctor_id=?))
            OR EXISTS (SELECT 1 FROM appointments a WHERE a.patient_id=u.id
                AND a.starts_at >= ? AND a.starts_at < ? AND a.status IN ('CONFIRMED','COMPLETED')
                AND (?='' OR a.doctor_id=?)))
        ORDER BY u.created_at DESC, u.id");
    $stmt->execute([$from,$until,$doctor,$doctor,$from,$until,$doctor,$doctor]);
    $rows = [];
    foreach ($stmt as $patient) {
        $created = substr($patient['created_at'], 0, 10);
        $rows[$patient['id']] = $patient + [
            'kind' => $created >= $cutoff ? 'جدید' : '◆ قدیمی',
            'days' => max(0, (int)(new DateTimeImmutable($created, $now->getTimezone()))->diff($now)->format('%r%a')),
            'total' => 0, 'visits' => 0, 'cash' => 0, 'sessions' => [], 'doctors' => [],
            'estimated' => 0, 'estimated_total' => 0, 'since_count' => 0,
            'single_date' => null, 'latest_booking' => null, 'follow' => false, 'calls' => [], 'timeline' => [],
        ];
    }
    foreach (array_chunk(array_keys($rows), 400) as $ids) {
        $slots = implode(',', array_fill(0, count($ids), '?'));
        if ($contacts) {
            $history = $pdo->prepare("SELECT patient_id, caller_name, called_at, outcome
                FROM clinic_follow_calls WHERE patient_id IN ($slots) ORDER BY called_at DESC,id DESC");
            $history->execute($ids);
            foreach ($history as $call) {
                $rows[$call['patient_id']]['calls'][] = $call;
                $rows[$call['patient_id']]['timeline'][] = $call;
            }
            // Like call history, booking comments belong to the patient across date ranges.
            $notes = $pdo->prepare("SELECT a.patient_id, a.created_at AS called_at,
                author.name AS caller_name, a.notes AS outcome, a.starts_at, a.status,
                a.staff_payment_note, a.updated_at
                FROM appointments a LEFT JOIN users author ON author.id=a.created_by_user_id
                WHERE a.patient_id IN ($slots) AND (TRIM(a.notes) <> '' OR TRIM(a.staff_payment_note) <> '')
                AND (?='' OR a.doctor_id=?) ORDER BY a.created_at DESC, a.starts_at DESC");
            $notes->execute([...$ids,$doctor,$doctor]);
            foreach ($notes as $note) {
                if (trim((string)$note['outcome']) !== '') {
                    $rows[$note['patient_id']]['timeline'][] = $note;
                }
                $staffText = trim((string)$note['staff_payment_note']);
                if (follow_up_staff_comment($staffText) && $staffText !== trim((string)$note['outcome'])) {
                    $rows[$note['patient_id']]['timeline'][] = [
                        'staff_comment'=>true, 'called_at'=>$note['updated_at'], 'outcome'=>$staffText,
                        'starts_at'=>$note['starts_at'], 'status'=>$note['status'],
                    ];
                }
            }
            foreach ($ids as $id) {
                usort($rows[$id]['timeline'],static fn($a,$b)=>strcmp($b['called_at'],$a['called_at']));
            }
        }
        $stmt = $pdo->prepare("SELECT a.id,a.patient_id,a.doctor_id,a.starts_at,a.status,a.session_mode,
            du.name AS doctor,f.mark,a.ends_at,p.status AS pay_status FROM appointments a
            LEFT JOIN payments p ON p.appointment_id=a.id
            JOIN doctor_profiles dp ON dp.id=a.doctor_id JOIN users du ON du.id=dp.user_id
            LEFT JOIN clinic_follow_up f ON f.appointment_id=a.id AND f.session_start=a.starts_at
                AND f.patient_id=a.patient_id
            WHERE a.patient_id IN ($slots)
            AND a.status IN ('CONFIRMED','COMPLETED','PENDING_APPROVAL','PENDING_PAYMENT')
            ORDER BY a.starts_at DESC");
        $stmt->execute($ids);
        foreach ($stmt as $session) {
            $row = &$rows[$session['patient_id']];
            $date = $session['starts_at'];
            // Look across all therapists and beyond the displayed period before filtering.
            $row['latest_booking'] ??= $date;
            if (!in_array($session['status'], ['CONFIRMED','COMPLETED'], true)) {
                unset($row);
                continue;
            }
            $timestamp = $now->format('Y-m-d H:i:s');
            $session['eligible'] = $date <= $timestamp && $session['session_mode'] === 'IN_PERSON';
            // Explicit marks override payment inference. A pending mark suppresses it.
            $session['estimated'] = $session['eligible'] && $session['mark'] === null
                && $session['status'] === 'CONFIRMED' && $session['pay_status'] === 'PAID'
                && $session['ends_at'] > $date && $session['ends_at'] <= $timestamp;
            $attended = $session['eligible'] && ($session['status'] === 'COMPLETED'
                || in_array($session['mark'], ['present','cash'], true) || $session['estimated']);
            $matches = $doctor === '' || $session['doctor_id'] === $doctor;
            if ($attended && $date >= $cutoff) {
                $row['since_count']++;
                $row['single_date'] = $date;
                $row['follow'] = $row['since_count'] === 1 && $row['latest_booking'] === $date
                    && $matches && $session['ends_at'] <= $timestamp;
            }
            if (!$matches) {
                unset($row);
                continue;
            }
            $row['estimated_total'] += (int)$session['estimated'];
            if ($attended) {
                $row['total']++;
            }
            if ($date >= $from && $date < $until) {
                $row['doctors'][$session['doctor']] = true;
                $row['sessions'][] = $session;
                $row['visits'] += (int)$attended;
                $row['estimated'] += (int)$session['estimated'];
                $row['cash'] += (int)($attended && $session['mark'] === 'cash');
            }
            unset($row);
        }
    }
    return $rows;
}

function follow_up_filter(array $rows, string $kind, bool $single, string $state = 'all'): array
{
    return array_filter($rows, static function (array $row) use ($kind, $single, $state): bool {
        return (!$single || $row['follow'])
            && ($state === 'all' || $state === ($row['calls'] ? 'done' : 'waiting'))
            && ($kind === 'all' || $kind === ($row['kind'] === 'جدید' ? 'new' : 'old'));
    });
}

function follow_up_call_schema(PDO $pdo): void
{
    $pdo->exec("CREATE TABLE IF NOT EXISTS clinic_follow_calls (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        patient_id VARCHAR(32) NOT NULL, caller_id VARCHAR(32) NOT NULL,
        caller_name VARCHAR(255) NOT NULL, called_at DATETIME NOT NULL,
        outcome TEXT NOT NULL, request_id CHAR(32) NOT NULL UNIQUE,
        INDEX idx_patient_calls(patient_id,called_at),
        FOREIGN KEY (patient_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

function follow_up_sms_recipients(PDO $pdo): array
{
    $phones = [];
    $staff = $pdo->query("SELECT id, username, role, phone FROM users
        WHERE role IN ('ADMIN','DOCTOR') AND COALESCE(is_disabled,0)=0");
    foreach ($staff as $account) {
        if (!staff_app_path_allowed($account, '/app/follow-up', 'GET')) {
            continue;
        }
        $mobile = sms_iran_mobile((string)$account['phone']);
        if ($mobile !== null) {
            $phones[staff_app_is_eshahabian($account) ? 'emad' : 'atieh'] = $mobile;
        }
    }
    return array_unique($phones);
}

// Only the patient name belongs in these notifications, never the note or phone.
function follow_up_dispatch_sms(PDO $pdo, string $body, string $kind, string $key, callable $send): int
{
    $sent = 0;
    foreach (follow_up_sms_recipients($pdo) as $recipient => $mobile) {
        try {
            $response = $send($pdo, $mobile, $body, $kind, $key . ':' . $recipient);
            $sent += (int)!empty($response['ok']);
        } catch (Throwable $e) {
            error_log('Follow-up SMS dispatch failed for ' . $recipient);
        }
    }
    return $sent;
}

function follow_up_notify_booking_note(PDO $pdo, string $appointmentId, string $actorId, callable $send): int
{
    if ($pdo->inTransaction()) {
        return 0;
    }
    $query = $pdo->prepare("SELECT u.name,a.notes FROM appointments a
        JOIN users u ON u.id=a.patient_id AND " . FOLLOW_UP_PATIENT_SQL . "
        WHERE a.id=? AND a.created_by_user_id=? AND a.status<>'CANCELLED'");
    $query->execute([$appointmentId,$actorId]);
    $appointment = $query->fetch();
    if (!$appointment || !preg_match('/[^\s\p{C}]/u',(string)$appointment['notes'])) {
        return 0;
    }
    $name = trim(preg_replace('/[\s\p{Cc}]+/u',' ',(string)$appointment['name']) ?? '');
    if ($name === '') {
        return 0;
    }
    return follow_up_dispatch_sms($pdo, "مانا کلینیک\nهنگام ثبت نوبت برای {$name} یادداشت ثبت شد.",
        'follow_up_booking_note', 'booking-note:' . $appointmentId, $send);
}

function follow_up_notify_staff_note(PDO $pdo, array $before, string $note, callable $send): int
{
    $note = trim($note);
    if ($pdo->inTransaction() || !follow_up_staff_comment($note)
        || $note === trim((string)($before['staff_payment_note'] ?? ''))) {
        return 0;
    }
    $query = $pdo->prepare("SELECT u.name,a.staff_payment_note FROM appointments a
        JOIN users u ON u.id=a.patient_id AND " . FOLLOW_UP_PATIENT_SQL . "
        WHERE a.id=? AND a.status<>'CANCELLED'");
    $query->execute([$before['id']]);
    $saved = $query->fetch();
    if (!$saved || trim((string)$saved['staff_payment_note']) !== $note) {
        return 0;
    }
    $name = trim(preg_replace('/[\s\p{Cc}]+/u',' ',(string)$saved['name']) ?? '');
    if ($name === '') {
        return 0;
    }
    $key = 'staff-note:' . $before['id'] . ':' . hash('sha256',$note);
    return follow_up_dispatch_sms($pdo,"مانا کلینیک\nبرای نوبت {$name} یادداشت ثبت شد.",
        'follow_up_booking_note',$key,$send);
}

function follow_up_notify_call(PDO $pdo, string $request, callable $send): int
{
    try {
        $query = $pdo->prepare("SELECT c.id,u.name FROM clinic_follow_calls c
            JOIN users u ON u.id=c.patient_id AND " . FOLLOW_UP_PATIENT_SQL . " WHERE c.request_id=?");
        $query->execute([$request]);
        $call = $query->fetch();
        if (!$call) {
            return 0;
        }
        $name = trim(preg_replace('/[\s\p{Cc}]+/u',' ',(string)$call['name']) ?? '');
        if ($name === '') {
            return 0;
        }
        $body = "مانا کلینیک\nنتیجه تماس برای {$name} ثبت شد.";
        return follow_up_dispatch_sms($pdo, $body, 'follow_up_call', 'follow-up:' . $call['id'], $send);
    } catch (Throwable $e) {
        error_log('Follow-up SMS preparation failed');
        return 0;
    }
}

function follow_up_record_call(PDO $pdo, array $actor, string $patient, string $outcome, string $request): bool
{
    $outcome = trim($outcome);
    if (($actor['role'] ?? '') === 'SECRETARY' || !staff_app_path_allowed($actor,'/app/follow-up','POST')
        || !preg_match('/^[a-f0-9]{32}$/D',$request) || !preg_match('/\S/u',$outcome)
        || !preg_match('/^.{1,1000}$/usD',$outcome)) {
        return false;
    }
    $stmt = $pdo->prepare("INSERT INTO clinic_follow_calls
        (patient_id,caller_id,caller_name,called_at,outcome,request_id)
        SELECT u.id,?,?,?, ?,? FROM users u WHERE u.id=? AND " . FOLLOW_UP_PATIENT_SQL);
    try {
        $stmt->execute([$actor['id'],$actor['name'],(new DateTimeImmutable('now',new DateTimeZone('Asia/Tehran')))->format('Y-m-d H:i:s'),$outcome,$request,$patient]);
    } catch (PDOException $error) {
        if (($error->errorInfo[1] ?? null) === 1062) {
            return false;
        }
        throw $error;
    }
    return $stmt->rowCount() === 1;
}
