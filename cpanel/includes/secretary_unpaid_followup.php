<?php
declare(strict_types=1);

function ensure_secretary_unpaid_followup_schema(PDO $pdo): void
{
    static $ready = false;
    if ($ready) {
        return;
    }
    $pdo->exec("
      CREATE TABLE IF NOT EXISTS secretary_unpaid_acks (
        user_id VARCHAR(32) NOT NULL,
        report_date DATE NOT NULL,
        acked_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (user_id, report_date)
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
    $ready = true;
}

function secretary_unpaid_followup_yesterday(): string
{
    return (new DateTimeImmutable('yesterday', new DateTimeZone('Asia/Tehran')))->format('Y-m-d');
}

function secretary_unpaid_followup_weekday(string $ymd): string
{
    $ts = strtotime($ymd . ' 12:00:00');
    $days = ['یکشنبه', 'دوشنبه', 'سه‌شنبه', 'چهارشنبه', 'پنجشنبه', 'جمعه', 'شنبه'];

    return $days[(int) date('w', $ts ?: time())] ?? '';
}

/**
 * نوبت‌های دیروز که هنوز پرداخت‌شده نشده‌اند؛ رزرو موقتِ آزادشده هم می‌ماند.
 *
 * @return list<array{starts_at:string,patient_name:string,doctor_name:string,status:string}>
 */
function secretary_unpaid_followup_rows(PDO $pdo, string $ymd): array
{
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $ymd)) {
        return [];
    }
    if (function_exists('appointment_expire_unpaid_holds')) {
        appointment_expire_unpaid_holds($pdo);
    }
    $stmt = $pdo->prepare("
      SELECT a.starts_at, a.status, patient.name AS patient_name, doctor.name AS doctor_name
      FROM appointments a
      JOIN users patient ON patient.id = a.patient_id
      JOIN doctor_profiles dp ON dp.id = a.doctor_id
      JOIN users doctor ON doctor.id = dp.user_id
      LEFT JOIN payments p ON p.appointment_id = a.id
      WHERE DATE(a.starts_at) = ?
        AND (p.id IS NULL OR p.status <> 'PAID')
        AND (
          a.status IN ('PENDING_APPROVAL', 'PENDING_PAYMENT', 'CONFIRMED', 'COMPLETED')
          OR (a.status = 'CANCELLED' AND a.cancel_reason = 'unpaid_timeout')
        )
      ORDER BY a.starts_at ASC, patient.name ASC
    ");
    $stmt->execute([$ymd]);

    return $stmt->fetchAll() ?: [];
}

function secretary_unpaid_followup_acked(PDO $pdo, string $userId, string $ymd): bool
{
    ensure_secretary_unpaid_followup_schema($pdo);
    $stmt = $pdo->prepare('SELECT 1 FROM secretary_unpaid_acks WHERE user_id=? AND report_date=? LIMIT 1');
    $stmt->execute([$userId, $ymd]);

    return (bool) $stmt->fetchColumn();
}

function secretary_unpaid_followup_ack(PDO $pdo, string $userId, string $ymd): void
{
    ensure_secretary_unpaid_followup_schema($pdo);
    $pdo->prepare('INSERT INTO secretary_unpaid_acks (user_id, report_date, acked_at) VALUES (?,?,NOW())
        ON DUPLICATE KEY UPDATE acked_at=VALUES(acked_at)')
        ->execute([$userId, $ymd]);
}

/** @return array{date:string,weekday:string,day_label:string,rows:list<array<string,string>>}|null */
function secretary_unpaid_followup_pending_for(PDO $pdo, string $userId): ?array
{
    $ymd = secretary_unpaid_followup_yesterday();
    if (secretary_unpaid_followup_acked($pdo, $userId, $ymd)) {
        return null;
    }
    $rows = secretary_unpaid_followup_rows($pdo, $ymd);
    if ($rows === []) {
        return null;
    }
    $dayLabel = function_exists('format_fa_day_long')
        ? format_fa_day_long($ymd . ' 12:00:00')
        : $ymd;

    return [
        'date' => $ymd,
        'weekday' => secretary_unpaid_followup_weekday($ymd),
        'day_label' => $dayLabel,
        'rows' => $rows,
    ];
}

function secretary_unpaid_followup_intro(array $report): string
{
    $weekday = trim((string) ($report['weekday'] ?? ''));
    $dayLabel = trim((string) ($report['day_label'] ?? ''));

    return 'وقت‌های ' . $weekday . ' ' . $dayLabel
        . ' هنوز در پنل پرداخت‌شده ثبت نشده‌اند. برای این مراجعه‌کننده‌ها دکمه «پرداخت شده» زده نشده؛ لطفاً وضعیت پرداختشان را پیگیری کنید.';
}

function secretary_unpaid_followup_overlay_html(array $report, string $action, string $next): string
{
    $rows = is_array($report['rows'] ?? null) ? $report['rows'] : [];
    ob_start();
    ?>
<div class="handover-overlay" role="dialog" aria-modal="true" aria-labelledby="unpaid-followup-title">
  <div class="handover-card">
    <p class="handover-kicker">گزارش دیروز</p>
    <h1 id="unpaid-followup-title">پرداخت‌های ثبت‌نشده</h1>
    <div class="handover-body">
      <p style="margin:0 0 .8rem"><?= e(secretary_unpaid_followup_intro($report)) ?></p>
      <ul style="margin:0;padding:0 1.1rem 0 0;line-height:1.9">
        <?php foreach ($rows as $row): ?>
          <?php
            $when = function_exists('format_fa_time')
                ? format_fa_time((string) ($row['starts_at'] ?? ''))
                : substr((string) ($row['starts_at'] ?? ''), 11, 5);
            $patient = trim((string) ($row['patient_name'] ?? '')) ?: 'مراجع';
            $doctor = trim((string) ($row['doctor_name'] ?? ''));
          ?>
          <li><?= e($when) ?> · <?= e($patient) ?><?= $doctor !== '' ? ' · ' . e($doctor) : '' ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
    <form method="post" action="<?= e(url($action)) ?>" class="handover-actions">
      <input type="hidden" name="report_date" value="<?= e((string) ($report['date'] ?? '')) ?>">
      <input type="hidden" name="next" value="<?= e($next) ?>">
      <?= csrf_field() ?>
      <button type="submit" class="btn btn-primary">پیگیری می‌شود</button>
      <a class="btn btn-outline" href="<?= e(url('/logout')) ?>">خروج</a>
    </form>
  </div>
</div>
    <?php
    return (string) ob_get_clean();
}
