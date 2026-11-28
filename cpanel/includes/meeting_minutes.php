<?php
declare(strict_types=1);

function meeting_minutes_is_accountant(array $user): bool
{
    return ($user['role'] ?? '') === 'ACCOUNTANT'
        && strtolower((string) ($user['username'] ?? '')) === 'accountant';
}

function meeting_minutes_can_write(PDO $pdo, array $user): bool
{
    $id = (string) ($user['id'] ?? '');
    if ($id === '' || ($user['role'] ?? '') !== 'DOCTOR'
        || strtolower((string) ($user['username'] ?? '')) === 'shgeranmaye') {
        return false;
    }

    require_once __DIR__ . '/seed_articles.php';
    try {
        return find_doctor_atiyeh_garsichi_id($pdo) === $id;
    } catch (PDOException $e) {
        error_log('meeting minutes account lookup: ' . $e->getMessage());
        return false;
    }
}

function meeting_minutes_can_read(PDO $pdo, array $user): bool
{
    return ($user['role'] ?? '') === 'SECRETARY'
        || meeting_minutes_is_accountant($user)
        || strtolower((string) ($user['username'] ?? '')) === 'shgeranmaye'
        || meeting_minutes_can_write($pdo, $user);
}

function meeting_minutes_fields(): array
{
    return [
        'subject' => ['موضوع جلسه', 200],
        'discussion' => ['خلاصه موارد مطرح‌شده', 4000],
        'decisions' => ['مصوبات جلسه', 4000],
        'follow_up' => ['مسئول پیگیری', 1000],
        'attendees' => ['حاضران جلسه', 2000],
        'absentees' => ['غایبان جلسه', 2000],
    ];
}

function meeting_minutes_week_start(string $date): DateTimeImmutable
{
    $day = new DateTimeImmutable($date, new DateTimeZone('Asia/Tehran'));
    $daysSinceSaturday = ((int) $day->format('w') + 1) % 7;
    return $day->modify('-' . $daysSinceSaturday . ' days');
}

function meeting_minutes_parse_date(string $value): ?string
{
    $value = normalize_input($value);
    if (!preg_match('~^(1[23456][0-9]{2})[-/]([0-9]{1,2})[-/]([0-9]{1,2})$~D', $value, $parts)) {
        return null;
    }
    $year = (int) $parts[1];
    $month = (int) $parts[2];
    $day = (int) $parts[3];
    if ($month < 1 || $month > 12 || $day < 1 || $day > jalali_month_length($year, $month)) {
        return null;
    }
    return parse_user_date($value);
}

function meeting_minutes_schema(PDO $pdo): void
{
    $pdo->exec("CREATE TABLE IF NOT EXISTS staff_meeting_minutes (
        id CHAR(24) PRIMARY KEY,
        author_id VARCHAR(32) NOT NULL,
        meeting_date DATE NOT NULL,
        meeting_time TIME NOT NULL,
        week_start DATE NOT NULL,
        subject VARCHAR(200) NOT NULL,
        discussion TEXT NOT NULL,
        decisions TEXT NOT NULL,
        follow_up TEXT NOT NULL,
        attendees TEXT NOT NULL,
        absentees TEXT NOT NULL,
        INDEX idx_meeting_minutes_week (week_start, meeting_date, meeting_time, id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}
