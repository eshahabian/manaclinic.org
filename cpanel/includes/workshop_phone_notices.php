<?php
declare(strict_types=1);

/** Source details for the two existing printed phone-registration notices. */
function workshop_phone_notices(): array
{
    return [
        'schema-group' => [
            'doctor' => 'حمید بهرامی‌زاده',
            'title' => 'گروه‌درمانی مبتنی بر طرحواره',
            'description' => 'چهارشنبه‌ها',
            'banner' => '/assets/img/workshops/schema-group-dec26.jpg?v=096d5899',
            'service_page' => 'individual',
            'phone' => '09101387838',
            'alternate_phone' => '02186127114',
        ],
        'mbsr-51' => [
            'doctor' => 'شیوا گرانمایه‌پور',
            'title' => 'کاهش استرس بر اساس بهوشیاری (MBSR) · دورهٔ ۵۱',
            'description' => 'دورهٔ پنجاه و یکم · ۸ جلسه · پنجشنبه‌ها از ساعت ۹:۳۰ تا ۱۲',
            'banner' => '/assets/img/workshops/mbsr-51-banner-v4.webp',
            'service_page' => null,
            'phone' => '09101387838',
            'alternate_phone' => null,
        ],
    ];
}

function workshop_phone_notice_name_key(string $name): string
{
    $name = strtr(trim($name), ['ي' => 'ی', 'ك' => 'ک']);
    $name = preg_replace('/^دکتر[\s\p{Cf}]+/u', '', $name) ?? $name;
    return preg_replace('/[\s\p{Cf}]+/u', '', $name) ?? $name;
}

function workshop_import_phone_notices(PDO $pdo): void
{
    static $checked = false;
    if ($checked || $pdo->inTransaction()) {
        return;
    }
    $checked = true;

    $pending = workshop_phone_notices();
    $markers = $pdo->query("SELECT setting_key FROM app_settings WHERE setting_key IN ('workshop_notice_schema-group', 'workshop_notice_mbsr-51')")->fetchAll(PDO::FETCH_COLUMN);
    foreach ($pending as $id => $notice) {
        if (in_array('workshop_notice_' . $id, $markers, true)) {
            unset($pending[$id]);
        }
    }
    if (!$pending) {
        return;
    }

    $doctorIds = [];
    foreach (workshop_approved_doctors($pdo) as $doctor) {
        $doctorIds[workshop_phone_notice_name_key((string) $doctor['name'])][] = $doctor['id'];
    }
    $marker = $pdo->prepare("INSERT INTO app_settings (setting_key, setting_value) VALUES (?, '1')");
    $insert = $pdo->prepare("
      INSERT INTO workshops
        (id, doctor_id, title, type, session_interval, starts_at, ends_at, description, banner_url, service_page, is_published, enrollment_open, status)
      VALUES (?, ?, ?, 'IN_PERSON', 'WEEKLY', ?, ?, ?, ?, ?, 1, 1, 'PUBLISHED')
    ");
    foreach ($pending as $id => $notice) {
        $matches = $doctorIds[workshop_phone_notice_name_key($notice['doctor'])] ?? [];
        if (count($matches) !== 1) {
            continue;
        }
        try {
            $pdo->beginTransaction();
            $marker->execute(['workshop_notice_' . $id]);
            $insert->execute([
                $id, $matches[0], $notice['title'],
                WORKSHOP_UNSCHEDULED_DATETIME, WORKSHOP_UNSCHEDULED_DATETIME,
                $notice['description'], $notice['banner'], $notice['service_page'],
            ]);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if (!$e instanceof PDOException || ($e->errorInfo[1] ?? null) !== 1062) {
                throw $e;
            }
        }
    }
}

function workshop_phone_notice_banners(PDO $pdo): array
{
    try {
        $rows = $pdo->query("
          SELECT w.*, u.name AS doctor_name
          FROM workshops w
          " . workshop_active_doctor_join('w') . "
          JOIN users u ON u.id = dp.user_id
          WHERE w.id IN ('schema-group', 'mbsr-51') AND w.is_published = 1 AND w.status = 'PUBLISHED'
          ORDER BY FIELD(w.id, 'schema-group', 'mbsr-51')
        ")->fetchAll();
    } catch (Throwable $e) {
        return [];
    }

    return array_values(array_filter($rows, static fn(array $row): bool =>
        workshop_can_enroll($row) && !workshop_is_archived($row)));
}
