<?php
declare(strict_types=1);

function weekly_doctor_sms_window(?DateTimeImmutable $now = null): ?array
{
    $zone = new DateTimeZone('Asia/Tehran');
    $now = ($now ?? new DateTimeImmutable('now', $zone))->setTimezone($zone);
    if ($now->format('N') !== '4' || (int) $now->format('G') < 20) return null;

    $cutoff = $now->setTime(20, 0);
    return [
        'date' => $cutoff->format('Y-m-d'),
        'start' => $cutoff->modify('-7 days')->format('Y-m-d H:i:s'),
        'end' => $cutoff->format('Y-m-d H:i:s'),
        'expires' => $cutoff->modify('+1 day')->setTime(0, 0)->format('Y-m-d H:i:s'),
    ];
}

function weekly_doctor_sms_phones(PDO $pdo): array
{
    $phones = [];
    foreach ($pdo->query("SELECT phone FROM users WHERE COALESCE(is_disabled,0)=0
        AND LOWER(username) IN ('eshahabian', 'atieh')") as $row) {
        $phone = sms_iran_mobile((string) $row['phone']);
        if ($phone !== null) $phones[] = $phone;
    }
    return array_values(array_unique($phones));
}

function weekly_doctor_sms_bodies(iterable $doctors): array
{
    $header = 'گزارش هفتگی درمانگرهای مانا';
    $bodies = [];
    $body = $header;
    foreach ($doctors as $doctor) {
        $name = trim(preg_replace('/\s+/u', ' ', (string) $doctor['name']));
        $line = $name . '، ' . $doctor['patients'] . ' مراجعه‌کننده و ' . $doctor['cancellations'] . ' کنسلی';
        // Same ceiling as the outbox insert, so a normal staff list stays one message.
        if (mb_strlen($body . "\n" . $line) > 1200) {
            $bodies[] = $body;
            $body = $header;
        }
        $body .= "\n" . $line;
    }
    if ($body !== $header) $bodies[] = $body;
    return $bodies;
}

function weekly_doctor_sms_queue(PDO $pdo): void
{
    $window = weekly_doctor_sms_window();
    if ($window === null || !sms_connection_ready($pdo)) return;
    $key = 'weekly-doctor-report:' . $window['date'];
    if (sms_entity_previous($pdo, $key) !== null) return;

    $phones = weekly_doctor_sms_phones($pdo);
    if ($phones === []) return;
    // Held visits stay CONFIRMED after the start time; nothing marks them COMPLETED.
    // Expired unpaid holds and rejected requests are not a کنسلی.
    $query = $pdo->prepare("SELECT u.name,
        COUNT(DISTINCT CASE WHEN a.status IN ('CONFIRMED', 'COMPLETED') THEN a.patient_id END) AS patients,
        COUNT(CASE WHEN a.status = 'CANCELLED'
            AND COALESCE(a.cancel_reason, '') NOT IN ('unpaid_timeout', 'rejected') THEN 1 END) AS cancellations
        FROM doctor_profiles dp
        JOIN users u ON u.id = dp.user_id
        LEFT JOIN appointments a ON a.doctor_id = dp.id AND a.starts_at >= ? AND a.starts_at < ?
            AND (
                a.status IN ('CONFIRMED', 'COMPLETED')
                OR (a.status = 'CANCELLED' AND COALESCE(a.cancel_reason, '') NOT IN ('unpaid_timeout', 'rejected'))
            )
        WHERE u.role = 'DOCTOR'
            AND ((dp.is_active = 1 AND dp.is_approved = 1 AND COALESCE(u.is_disabled,0)=0) OR a.id IS NOT NULL)
        GROUP BY dp.id, u.name
        ORDER BY u.name, dp.id");
    $query->execute([$window['start'], $window['end']]);
    $bodies = weekly_doctor_sms_bodies($query->fetchAll());
    if ($bodies === []) return;

    $pdo->beginTransaction();
    try {
        foreach ($phones as $phone) {
            foreach ($bodies as $index => $body) {
                sms_queue_extended($pdo, $phone, $body, 'weekly_doctor_report',
                    $key . ':' . $phone . ':' . $index, $window['end'], $window['expires'], [
                        'entity' => 'weekly_doctor_report',
                        'body_prepared' => true,
                    ]);
            }
        }
        sms_entity_save($pdo, $key, hash('sha256', implode("\n", $bodies)), 'queued');
        $pdo->commit();
    } catch (Throwable $exception) {
        $pdo->rollBack();
        throw $exception;
    }
}
