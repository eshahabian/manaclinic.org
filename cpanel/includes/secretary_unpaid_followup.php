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
    $pdo->exec("
      CREATE TABLE IF NOT EXISTS secretary_unpaid_item_reviews (
        appointment_id VARCHAR(32) NOT NULL,
        report_date DATE NOT NULL,
        choice VARCHAR(16) NOT NULL,
        user_id VARCHAR(32) NOT NULL,
        reviewed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (appointment_id, report_date)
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
 * @return list<array<string,mixed>>
 */
function secretary_unpaid_followup_rows(PDO $pdo, string $ymd): array
{
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $ymd)) {
        return [];
    }
    ensure_secretary_unpaid_followup_schema($pdo);
    if (function_exists('appointment_expire_unpaid_holds')) {
        appointment_expire_unpaid_holds($pdo);
    }
    $stmt = $pdo->prepare("
      SELECT a.id, a.starts_at, a.status, a.cancel_reason, a.scheduled_hold, a.session_mode, a.room_no,
             a.staff_payment_note, a.doctor_id, a.patient_id,
             patient.name AS patient_name, doctor.name AS doctor_name,
             p.id AS payment_id, p.status AS pay_status, p.ref_id, p.receipt_path, p.amount
      FROM appointments a
      JOIN users patient ON patient.id = a.patient_id
      JOIN doctor_profiles dp ON dp.id = a.doctor_id
      JOIN users doctor ON doctor.id = dp.user_id
      LEFT JOIN payments p ON p.appointment_id = a.id
      LEFT JOIN secretary_unpaid_item_reviews r
        ON r.appointment_id = a.id AND r.report_date = ?
      WHERE DATE(a.starts_at) = ?
        AND (p.id IS NULL OR p.status <> 'PAID')
        AND r.appointment_id IS NULL
        AND (
          a.status IN ('PENDING_APPROVAL', 'PENDING_PAYMENT', 'CONFIRMED', 'COMPLETED')
          OR (a.status = 'CANCELLED' AND a.cancel_reason = 'unpaid_timeout')
        )
      ORDER BY a.starts_at ASC, patient.name ASC
    ");
    $stmt->execute([$ymd, $ymd]);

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

function secretary_unpaid_followup_review_item(PDO $pdo, string $appointmentId, string $ymd, string $choice, string $userId): void
{
    ensure_secretary_unpaid_followup_schema($pdo);
    $pdo->prepare('INSERT INTO secretary_unpaid_item_reviews (appointment_id, report_date, choice, user_id, reviewed_at)
        VALUES (?,?,?,?,NOW())
        ON DUPLICATE KEY UPDATE choice=VALUES(choice), user_id=VALUES(user_id), reviewed_at=VALUES(reviewed_at)')
        ->execute([$appointmentId, $ymd, $choice, $userId]);
}

/**
 * ثبت پرداخت‌شده یا پرداخت‌نشده برای نوبت دیروز؛ وضعیت همان نوبت در پنل هم عوض می‌شود.
 *
 * @return array{patient_name:string,paid:bool}
 */
function secretary_unpaid_followup_settle(PDO $pdo, string $appointmentId, array $actor, bool $paid): array
{
    require_once __DIR__ . '/appointment_payment.php';
    require_once __DIR__ . '/billing_pause.php';
    if (!function_exists('wallet_release_visit_charge')) {
        require_once __DIR__ . '/wallet.php';
    }
    ensure_secretary_unpaid_followup_schema($pdo);
    $ymd = secretary_unpaid_followup_yesterday();
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare("
          SELECT a.*, p.id AS payment_id, p.status AS pay_status, p.amount, p.ref_id,
                 pu.name AS patient_name, pu.id AS patient_user_id
          FROM appointments a
          JOIN users pu ON pu.id = a.patient_id
          LEFT JOIN payments p ON p.appointment_id = a.id
          WHERE a.id = ?
          LIMIT 1 FOR UPDATE
        ");
        $stmt->execute([$appointmentId]);
        $row = $stmt->fetch();
        if (!$row) {
            throw new RuntimeException('نوبت یافت نشد.');
        }
        if (substr((string) ($row['starts_at'] ?? ''), 0, 10) !== $ymd) {
            throw new RuntimeException('این نوبت مال گزارش دیروز نیست.');
        }
        if ((string) ($row['pay_status'] ?? '') === 'PAID') {
            throw new RuntimeException('پرداخت این نوبت قبلاً ثبت شده است.');
        }
        $status = (string) ($row['status'] ?? '');
        $lateHold = $status === 'CANCELLED' && (string) ($row['cancel_reason'] ?? '') === 'unpaid_timeout';
        $openHold = in_array($status, ['PENDING_APPROVAL', 'PENDING_PAYMENT', 'CONFIRMED', 'COMPLETED'], true);
        if (!$lateHold && !$openHold) {
            throw new RuntimeException('این نوبت قابل تغییر وضعیت پرداخت نیست.');
        }
        $paymentId = trim((string) ($row['payment_id'] ?? ''));
        if ($paymentId === '') {
            throw new RuntimeException('پرداخت این نوبت پیدا نشد.');
        }
        $staffUserId = (string) ($actor['id'] ?? '');
        if ($paid) {
            $pdo->prepare("UPDATE payments SET status='PAID', ref_id='SECRETARY', recorded_by_user_id=? WHERE id=?")
                ->execute([$staffUserId, $paymentId]);
            if (!patient_wallet_paused()) {
                wallet_release_visit_charge(
                    $pdo,
                    (string) ($row['patient_user_id'] ?? ''),
                    $appointmentId,
                    (int) ($row['amount'] ?? 0),
                    'تسویه بدهی نوبت از گزارش پرداخت دیروز'
                );
            }
        } else {
            $pdo->prepare("UPDATE payments SET status='PENDING', ref_id='UNPAID', recorded_by_user_id=? WHERE id=?")
                ->execute([$staffUserId, $paymentId]);
        }
        $pdo->prepare("
          UPDATE appointments
          SET status='CONFIRMED',
              cancel_reason=NULL,
              cancellation_note=NULL,
              cancelled_at=NULL,
              payment_confirmed_at=CASE WHEN ? = 1 THEN NOW() ELSE payment_confirmed_at END,
              reviewed_at=COALESCE(reviewed_at, NOW()),
              staff_payment_note=CASE WHEN ? = 1 THEN staff_payment_note ELSE COALESCE(NULLIF(staff_payment_note, ''), 'پرداخت نشده') END
          WHERE id=?
        ")->execute([$paid ? 1 : 0, $paid ? 1 : 0, $appointmentId]);
        secretary_unpaid_followup_review_item($pdo, $appointmentId, $ymd, $paid ? 'paid' : 'unpaid', $staffUserId);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }

    if (function_exists('staff_log_action')) {
        staff_log_action(
            $pdo,
            (string) ($actor['id'] ?? ''),
            $paid ? 'appointment_confirm_payment' : 'appointment_confirm_unpaid',
            'appointment',
            $appointmentId,
            (string) ($row['patient_name'] ?? '')
        );
    }

    return [
        'patient_name' => (string) ($row['patient_name'] ?? 'مراجع'),
        'paid' => $paid,
    ];
}

/** @return array{date:string,weekday:string,day_label:string,rows:list<array<string,mixed>>}|null */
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
    $payAction = str_starts_with($next, '/app') ? '/app/unpaid-followup/pay' : '/secretary/unpaid-followup/pay';
    ob_start();
    ?>
<div class="handover-overlay" role="dialog" aria-modal="true" aria-labelledby="unpaid-followup-title">
  <div class="handover-card unpaid-followup-card">
    <p class="handover-kicker">گزارش دیروز</p>
    <h1 id="unpaid-followup-title">پرداخت‌های ثبت‌نشده</h1>
    <div class="handover-body unpaid-followup-body">
      <p class="unpaid-followup-intro"><?= e(secretary_unpaid_followup_intro($report)) ?></p>
      <ul class="unpaid-followup-list">
        <?php foreach ($rows as $row): ?>
          <?php
            $when = function_exists('format_fa_time')
                ? format_fa_time((string) ($row['starts_at'] ?? ''))
                : substr((string) ($row['starts_at'] ?? ''), 11, 5);
            $patient = trim((string) ($row['patient_name'] ?? '')) ?: 'مراجع';
            $doctor = trim((string) ($row['doctor_name'] ?? ''));
            $appointmentId = trim((string) ($row['id'] ?? ''));
          ?>
          <li class="unpaid-followup-item">
            <div class="unpaid-followup-who"><?= e($when) ?> · <?= e($patient) ?><?= $doctor !== '' ? ' · ' . e($doctor) : '' ?></div>
            <?php if ($appointmentId !== ''): ?>
              <form method="post" action="<?= e(url($payAction)) ?>" class="unpaid-followup-pay">
                <input type="hidden" name="appointment_id" value="<?= e($appointmentId) ?>">
                <input type="hidden" name="report_date" value="<?= e((string) ($report['date'] ?? '')) ?>">
                <input type="hidden" name="next" value="<?= e($next) ?>">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-primary btn-sm" name="pay_choice" value="paid">پرداخت شده</button>
                <button type="submit" class="btn btn-outline btn-sm" name="pay_choice" value="unpaid">پرداخت نشد</button>
              </form>
            <?php endif; ?>
          </li>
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
