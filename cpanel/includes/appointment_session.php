<?php
declare(strict_types=1);

/** نوع جلسه نوبت فردی + یادداشت مشترک خصوصی مراجع↔درمانگر */

function ensure_appointment_session_schema(PDO $pdo): void
{
    static $ready = false;
    if ($ready) {
        return;
    }

    try {
        $has = $pdo->query("SHOW COLUMNS FROM appointments LIKE 'session_mode'")->fetch();
        if (!$has) {
            $pdo->exec("ALTER TABLE appointments ADD COLUMN session_mode ENUM('IN_PERSON','ONLINE') NOT NULL DEFAULT 'IN_PERSON' AFTER notes");
        }
    } catch (Throwable $ignored) {
    }

    try {
        $pdo->exec("
          CREATE TABLE IF NOT EXISTS appointment_shared_notes (
            id VARCHAR(32) PRIMARY KEY,
            appointment_id VARCHAR(32) NOT NULL,
            author_user_id VARCHAR(32) NOT NULL,
            author_role ENUM('DOCTOR','PATIENT','ADMIN') NOT NULL,
            body MEDIUMTEXT NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_shared_note_app (appointment_id, created_at),
            INDEX idx_shared_note_author (author_user_id)
          ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
    } catch (Throwable $ignored) {
    }

    ensure_appointment_approval_status($pdo);
    ensure_appointment_hold_columns($pdo);
    $ready = true;
}

/** زمان درخواست، تأیید پرداخت، و یادداشت منشی روی نوبت. */
function ensure_appointment_hold_columns(PDO $pdo): void
{
    static $ready = false;
    if ($ready) {
        return;
    }
    $adds = [
        'scheduled_hold' => 'ALTER TABLE appointments ADD COLUMN scheduled_hold TINYINT NOT NULL DEFAULT 0',
        'requested_at' => 'ALTER TABLE appointments ADD COLUMN requested_at DATETIME NULL',
        'reviewed_at' => 'ALTER TABLE appointments ADD COLUMN reviewed_at DATETIME NULL',
        'payment_confirmed_at' => 'ALTER TABLE appointments ADD COLUMN payment_confirmed_at DATETIME NULL',
        'staff_payment_note' => 'ALTER TABLE appointments ADD COLUMN staff_payment_note TEXT NULL',
    ];
    foreach ($adds as $name => $sql) {
        try {
            $has = $pdo->query('SHOW COLUMNS FROM appointments LIKE ' . $pdo->quote($name))->fetch();
            if (!$has) {
                $pdo->exec($sql);
            }
        } catch (Throwable $ignored) {
        }
    }
    $ready = true;
}

function appointment_hold_seconds(): int
{
    return 3600;
}

function appointment_is_open_hold(array $row): bool
{
    return in_array((string) ($row['status'] ?? ''), ['PENDING_APPROVAL', 'PENDING_PAYMENT'], true);
}

/**
 * رزروهای زمان‌بندی‌شده تا شروع جلسه و سایر درخواست‌ها تا یک ساعت نگه داشته می‌شوند.
 * لغوهای قدیمی بدون اعلان پاک می‌شوند تا صفحه اول سیل نوتیفیکیشن نسازد.
 */
function appointment_expire_unpaid_holds(PDO $pdo): int
{
    ensure_appointment_hold_columns($pdo);
    // Keep an online session usable through its scheduled end; the desk already
    // displays the elapsed start as completed. Persist only finished final reservations.
    try {
        $nowLocal = date('Y-m-d H:i:s');
        $due = $pdo->prepare("SELECT 1 FROM appointments WHERE status='CONFIRMED' AND starts_at < ? AND ends_at <= ? LIMIT 1");
        $due->execute([$nowLocal, $nowLocal]);
        $hasDue = $due->fetchColumn();
        $due->closeCursor();
        if ($hasDue) {
            $pdo->prepare("UPDATE appointments SET status='COMPLETED' WHERE status='CONFIRMED' AND starts_at < ? AND ends_at <= ?")
                ->execute([$nowLocal, $nowLocal]);
        }
    } catch (Throwable $e) {
        error_log('Appointment completion maintenance: ' . $e->getMessage());
    }
    require_once __DIR__ . '/wallet.php';
    ensure_wallet_schema($pdo);
    $seconds = appointment_hold_seconds();
    try {
        $stmt = $pdo->query("
          SELECT a.id, a.patient_id, a.starts_at, a.requested_at, a.created_at, a.scheduled_hold, p.ref_id
          FROM appointments a
          LEFT JOIN payments p ON p.appointment_id = a.id
          WHERE a.status IN ('PENDING_APPROVAL','PENDING_PAYMENT')
            AND (p.id IS NULL OR p.status <> 'PAID')
            AND ((COALESCE(p.ref_id,'') <> 'CARD_PILOT' AND a.scheduled_hold=0 AND COALESCE(a.requested_at, a.created_at) < DATE_SUB(NOW(), INTERVAL {$seconds} SECOND))
              OR (COALESCE(p.ref_id,'') <> 'CARD_PILOT' AND a.scheduled_hold=1 AND a.starts_at <= NOW())
              OR (p.ref_id='CARD_PILOT' AND a.starts_at <= NOW()))
        ");
        $rows = $stmt ? $stmt->fetchAll() : [];
    } catch (Throwable $ignored) {
        return 0;
    }
    if (!$rows) {
        return 0;
    }

    $note = 'مهلت یک‌ساعته تمام شد و چون پرداخت تأیید نشده بود، این وقت آزاد شد.';
    $n = 0;
    $now = time();
    foreach ($rows as $row) {
        $id = (string) ($row['id'] ?? '');
        if ($id === '') {
            continue;
        }
        try {
            $scheduled = !empty($row['scheduled_hold']);
            $cardPilotHold = (string) ($row['ref_id'] ?? '') === 'CARD_PILOT';
            if ($scheduled) {
                appointment_ensure_room_schema($pdo);
            }
            $pdo->beginTransaction();
            $updated = $pdo->prepare("
              UPDATE appointments
              SET status='CANCELLED',
                  cancel_reason='unpaid_timeout',
                  cancellation_note=?,
                  cancelled_at=NOW()
              WHERE id=? AND status IN ('PENDING_APPROVAL','PENDING_PAYMENT')
                AND (
                  (scheduled_hold=0 AND COALESCE(requested_at, created_at) < DATE_SUB(NOW(), INTERVAL {$seconds} SECOND)
                    AND NOT EXISTS (SELECT 1 FROM payments px WHERE px.appointment_id=appointments.id AND px.ref_id='CARD_PILOT'))
                  OR (scheduled_hold=1 AND starts_at <= NOW()
                    AND NOT EXISTS (SELECT 1 FROM payments px WHERE px.appointment_id=appointments.id AND px.ref_id='CARD_PILOT'))
                  OR (starts_at <= NOW()
                    AND EXISTS (SELECT 1 FROM payments px WHERE px.appointment_id=appointments.id AND px.ref_id='CARD_PILOT'))
                )
                AND NOT EXISTS (SELECT 1 FROM payments WHERE appointment_id=appointments.id AND status='PAID')
            ");
            $updated->execute([($scheduled || $cardPilotHold) ? 'وقت جلسه رسید و پرداخت تأیید نشده بود.' : $note, $id]);
            if ($updated->rowCount() < 1) {
                $pdo->rollBack();
                continue;
            }
            wallet_release_open_visit($pdo, $id, 'برگشت بدهی؛ مهلت پرداخت تمام شد');
            $pdo->prepare("UPDATE payments SET status='FAILED' WHERE appointment_id=? AND status='PENDING'")
                ->execute([$id]);
            if ($scheduled) {
                $pdo->prepare('DELETE FROM clinic_room_bookings WHERE appointment_id=?')->execute([$id]);
            }
            $pdo->commit();
            $n++;
            $requested = strtotime((string) ($row['requested_at'] ?: $row['created_at'] ?? '')) ?: 0;
            if (!$scheduled && $requested > 0 && ($now - $requested) < 7200 && function_exists('notify_user')) {
                $when = function_exists('format_fa_datetime')
                    ? format_fa_datetime((string) ($row['starts_at'] ?? ''))
                    : (string) ($row['starts_at'] ?? '');
                if (!function_exists('therapy_self_appointments_path_for_id')) {
                    require_once __DIR__ . '/booking_terms.php';
                }
                $holdPatientId = (string) ($row['patient_id'] ?? '');
                notify_user(
                    $pdo,
                    $holdPatientId,
                    'رزرو موقت لغو شد',
                    "وقت {$when} چون تا یک ساعت پرداختش تأیید نشد، آزاد گردید. در صورت نیاز دوباره درخواست دهید.",
                    therapy_self_appointments_path_for_id($pdo, $holdPatientId),
                    'appointment'
                );
            }
        } catch (Throwable $ignored) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
        }
    }

    return $n;
}

/** وضعیت PENDING_APPROVAL را به enum نوبت اضافه می‌کند (رزرو سایت تا تأیید منشی). */
function ensure_appointment_approval_status(PDO $pdo): void
{
    static $ready = false;
    if ($ready) {
        return;
    }
    try {
        $col = $pdo->query("SHOW COLUMNS FROM appointments LIKE 'status'")->fetch(PDO::FETCH_ASSOC);
        $type = strtoupper((string) ($col['Type'] ?? ''));
        if ($type !== '' && !str_contains($type, 'PENDING_APPROVAL')) {
            $pdo->exec("
              ALTER TABLE appointments
              MODIFY COLUMN status ENUM('PENDING_PAYMENT','CONFIRMED','CANCELLED','COMPLETED','PENDING_APPROVAL')
              NOT NULL DEFAULT 'PENDING_PAYMENT'
            ");
        }
        $ready = true;
    } catch (Throwable $ignored) {
    }
}

function appointment_normalize_session_mode(?string $mode): string
{
    $mode = strtoupper(trim((string) $mode));

    return $mode === 'ONLINE' ? 'ONLINE' : 'IN_PERSON';
}

function appointment_session_mode_label(?string $mode): string
{
    return appointment_normalize_session_mode($mode) === 'ONLINE' ? 'آنلاین' : 'حضوری';
}

function appointment_session_mode_badge_html(?string $mode): string
{
    $mode = appointment_normalize_session_mode($mode);
    $cls = $mode === 'ONLINE' ? 'appt-mode-badge appt-mode-badge--online' : 'appt-mode-badge appt-mode-badge--in-person';
    $label = appointment_session_mode_label($mode);

    return '<span class="' . e($cls) . '">' . e($label) . '</span>';
}

function appointment_is_upcoming(array $row, ?int $now = null): bool
{
    $now = $now ?? time();
    $status = (string) ($row['status'] ?? '');
    if (in_array($status, ['CANCELLED', 'COMPLETED'], true)) {
        return false;
    }
    $start = strtotime((string) ($row['starts_at'] ?? '')) ?: 0;

    return $start >= $now;
}

function appointment_is_online_mode(array $row): bool
{
    return appointment_normalize_session_mode((string) ($row['session_mode'] ?? '')) === 'ONLINE';
}

/**
 * تماس مانا روی کارت نوبت آنلاین دیده شود (هنوز لغو/تمام نشده).
 */
function appointment_mana_call_should_show(array $row, ?int $now = null): bool
{
    $now = $now ?? time();
    if (!appointment_is_online_mode($row)) {
        return false;
    }
    $status = (string) ($row['status'] ?? '');
    if (in_array($status, ['CANCELLED', 'COMPLETED'], true)) {
        return false;
    }
    $start = strtotime((string) ($row['starts_at'] ?? '')) ?: 0;
    if ($start <= 0) {
        return false;
    }
    $end = strtotime((string) ($row['ends_at'] ?? '')) ?: ($start + 3600);

    // از رزرو تا پایان جلسه دکمه دیده شود؛ فعال‌شدن جداست
    return $now <= $end;
}

/** از ۱۵ دقیقه قبل از شروع تا پایان جلسه دکمه فعال است. */
function appointment_mana_call_is_active(array $row, ?int $now = null): bool
{
    $now = $now ?? time();
    if (!appointment_mana_call_should_show($row, $now)) {
        return false;
    }
    $start = strtotime((string) ($row['starts_at'] ?? '')) ?: 0;
    $end = strtotime((string) ($row['ends_at'] ?? '')) ?: ($start + 3600);

    return $now >= ($start - 15 * 60) && $now <= $end;
}

/**
 * بازگرداندن نوبت‌های آینده‌ای که به‌خاطر مهلت پرداخت خودکار لغو شده‌اند
 * (پرداخت هنوز PENDING است؛ لغو دستی پرداخت را FAILED می‌کند).
 */
function appointment_restore_auto_cancelled_unpaid(PDO $pdo): int
{
    $n = 0;
    try {
        $pending = $pdo->query("
          SELECT 1 FROM appointments
          WHERE status = 'CANCELLED'
            AND starts_at >= NOW()
            AND (cancel_reason IS NULL OR TRIM(cancel_reason) = '')
          LIMIT 1
        ")->fetchColumn();
        if (!$pending) {
            return 0;
        }
        $n += (int) $pdo->exec("
          UPDATE appointments a
          INNER JOIN payments p ON p.appointment_id = a.id
          SET a.status = 'PENDING_PAYMENT'
          WHERE a.status = 'CANCELLED'
            AND a.starts_at >= NOW()
            AND (a.cancel_reason IS NULL OR TRIM(a.cancel_reason) = '')
            AND p.status = 'PENDING'
        ");
        $n += (int) $pdo->exec("
          UPDATE appointments a
          LEFT JOIN payments p ON p.appointment_id = a.id
          SET a.status = 'PENDING_PAYMENT'
          WHERE a.status = 'CANCELLED'
            AND a.starts_at >= NOW()
            AND (a.cancel_reason IS NULL OR TRIM(a.cancel_reason) = '')
            AND p.id IS NULL
        ");
    } catch (Throwable $ignored) {
        return 0;
    }

    return $n;
}

/** انتخاب نوع جلسه در فرم رزرو */
/** نوبت قطعی پنل درمانگر و مراجع: فقط بعد از ثبت منشی یا تأیید پرداخت. */
function appointment_is_panel_fixed(array $row): bool
{
    return in_array((string) ($row['status'] ?? ''), ['CONFIRMED', 'COMPLETED'], true);
}

function appointment_room_no_sql(string $alias = 'a'): string
{
    if (!preg_match('/^[a-z_]+$/', $alias)) {
        $alias = 'a';
    }

    return 'COALESCE((SELECT rb.room_no FROM clinic_room_bookings rb WHERE rb.appointment_id = ' . $alias . '.id ORDER BY rb.starts_at DESC LIMIT 1), ' . $alias . '.room_no) AS room_no';
}

function appointment_ensure_room_schema(PDO $pdo): void
{
    if (!function_exists('clinic_rooms_ready') && is_file(__DIR__ . '/clinic_rooms.php')) {
        require_once __DIR__ . '/clinic_rooms.php';
    }
    if (function_exists('clinic_rooms_ready')) {
        clinic_rooms_ready($pdo);
    }
    try {
        $has = $pdo->query("SHOW COLUMNS FROM appointments LIKE 'room_no'")->fetch();
        if (!$has) {
            try {
                $pdo->exec('ALTER TABLE appointments ADD COLUMN room_no TINYINT NULL AFTER session_mode');
            } catch (Throwable $ignored) {
                $pdo->exec('ALTER TABLE appointments ADD COLUMN room_no TINYINT NULL');
            }
        }
    } catch (Throwable $ignored) {
    }
}

function appointment_room_badge_html(array $row): string
{
    $room = (int) ($row['room_no'] ?? 0);
    if ($room < 1) {
        return '';
    }
    if (!function_exists('clinic_room_label') && is_file(__DIR__ . '/clinic_rooms.php')) {
        require_once __DIR__ . '/clinic_rooms.php';
    }
    $label = function_exists('clinic_room_label') ? clinic_room_label($room) : ('اتاق ' . to_fa_digits((string) $room));

    return '<span class="badge">' . e($label) . '</span>';
}

function appointment_room_pick_html(string $name = 'room_no', string $id = 'room_no', string $selected = ''): string
{
    if (!function_exists('clinic_rooms_numbers') && is_file(__DIR__ . '/clinic_rooms.php')) {
        require_once __DIR__ . '/clinic_rooms.php';
    }
    $numbers = function_exists('clinic_rooms_numbers') ? clinic_rooms_numbers() : [1, 2, 3];
    $numbers[] = 4; // Outside the clinic, not a bookable room.
    $selected = trim($selected);
    $shown = 'انتخاب اتاق';
    $shownEmpty = true;
    ob_start();
    ?>
    <div class="appt-room-pick" data-appt-room-pick>
      <label class="label" id="<?= e($id) ?>-label" for="<?= e($id) ?>-btn">اتاق جلسه</label>
      <div class="appt-room-face">
        <select class="appt-room-native" name="<?= e($name) ?>" id="<?= e($id) ?>" tabindex="-1" aria-hidden="true">
          <option value="">انتخاب اتاق</option>
          <?php foreach ($numbers as $n): ?>
            <?php
              $n = (int) $n;
              $label = function_exists('clinic_room_label') ? clinic_room_label($n) : ('اتاق ' . $n);
              $on = $selected === (string) $n;
              if ($on) {
                  $shown = $label;
                  $shownEmpty = false;
              }
            ?>
            <option value="<?= $n ?>"<?= $on ? ' selected' : '' ?>><?= e($label) ?></option>
          <?php endforeach; ?>
        </select>
        <button type="button" class="input appt-room-btn" id="<?= e($id) ?>-btn" aria-haspopup="listbox" aria-expanded="false" aria-labelledby="<?= e($id) ?>-label">
          <span class="appt-room-shown<?= $shownEmpty ? ' is-placeholder' : '' ?>"><?= e($shown) ?></span>
        </button>
        <div class="appt-room-menu" role="listbox" hidden>
          <?php foreach ($numbers as $n): ?>
            <?php
              $n = (int) $n;
              $label = function_exists('clinic_room_label') ? clinic_room_label($n) : ('اتاق ' . $n);
            ?>
            <button type="button" data-room-value="<?= $n ?>"<?= $selected === (string) $n ? ' class="is-selected"' : '' ?>><?= e($label) ?></button>
          <?php endforeach; ?>
        </div>
      </div>
      <p class="muted appt-room-hint" id="<?= e($id) ?>-hint" style="margin:.35rem 0 0;font-size:.8rem">اتاق یا خارج از کلینیک را انتخاب کنید. برای جلسه آنلاین انتخاب محل اختیاری است.</p>
    </div>
    <?php
    static $roomPickScript = false;
    if (!$roomPickScript) {
        $roomPickScript = true;
        echo '<style>
.appt-room-face{position:relative}
.appt-room-native{position:absolute;width:1px;height:1px;opacity:0;pointer-events:none}
button.input.appt-room-btn{display:block;width:100%;direction:rtl;text-align:right;cursor:pointer;color:#1a2e28;-webkit-text-fill-color:#1a2e28;font-size:1rem;line-height:1.45;overflow:visible;background-color:var(--surface,#fff);background-image:url("data:image/svg+xml,%3Csvg xmlns=\'http://www.w3.org/2000/svg\' width=\'12\' height=\'8\' viewBox=\'0 0 12 8\'%3E%3Cpath fill=\'%23334155\' d=\'M1.4.6 6 5.2 10.6.6 12 2 6 8 0 2z\'/%3E%3C/svg%3E");background-repeat:no-repeat;background-position:left .95rem center;background-size:.7rem;padding:.7rem .9rem .7rem 2.35rem}
button.input.appt-room-btn:focus{outline:none;border-color:#7c6bb5;box-shadow:0 0 0 3px rgba(124,107,181,.18)}
button.input.appt-room-btn .appt-room-shown{display:inline;color:#1a2e28;-webkit-text-fill-color:#1a2e28;font-size:1rem;font-weight:700;line-height:1.45;opacity:1;visibility:visible}
button.input.appt-room-btn .appt-room-shown.is-placeholder{color:#5a6f66;-webkit-text-fill-color:#5a6f66;font-weight:500}
html[data-theme="dark"] button.input.appt-room-btn,html[data-theme="dark"] button.input.appt-room-btn .appt-room-shown{color:#e7f0ec;-webkit-text-fill-color:#e7f0ec;background-color:var(--surface,#1c2824)}
html[data-theme="dark"] button.input.appt-room-btn{background-image:url("data:image/svg+xml,%3Csvg xmlns=\'http://www.w3.org/2000/svg\' width=\'12\' height=\'8\' viewBox=\'0 0 12 8\'%3E%3Cpath fill=\'%23c5d5ce\' d=\'M1.4.6 6 5.2 10.6.6 12 2 6 8 0 2z\'/%3E%3C/svg%3E")}
html[data-theme="dark"] button.input.appt-room-btn .appt-room-shown.is-placeholder{color:#9aafa6;-webkit-text-fill-color:#9aafa6}
.appt-room-menu{position:absolute;z-index:40;inset-inline:0;top:calc(100% + .3rem);background:#fff;border:1px solid var(--line,#d7e0dc);border-radius:.65rem;box-shadow:0 14px 36px rgba(15,23,42,.16);padding:.35rem}
.appt-room-menu[hidden]{display:none}
.appt-room-menu button{display:block;width:100%;text-align:right;background:transparent;border:0;border-radius:.45rem;padding:.6rem .8rem;font:inherit;cursor:pointer;color:#1a2e28}
.appt-room-menu button:hover,.appt-room-menu button.is-selected{background:#efeafc;color:#5b4b8a;font-weight:700}
html[data-theme="dark"] .appt-room-menu{background:#1c2824}
html[data-theme="dark"] .appt-room-menu button{color:#e7f0ec}
</style>
<script>
(function(){
  if (window.manaRoomPickReady) return;
  window.manaRoomPickReady = true;
  function paint(select){
    var face = select.closest(".appt-room-face");
    if (!face) return;
    var shown = face.querySelector(".appt-room-shown");
    var opt = select.options[select.selectedIndex];
    var empty = !String(select.value || "");
    var label = empty ? "انتخاب اتاق" : ((opt && opt.textContent) ? String(opt.textContent).replace(/\s+/g, " ").trim() : "انتخاب اتاق");
    if (!label) label = empty ? "انتخاب اتاق" : ("اتاق " + select.value);
    if (shown) {
      shown.textContent = label;
      shown.classList.toggle("is-placeholder", empty);
    }
    face.querySelectorAll("[data-room-value]").forEach(function(btn){
      btn.classList.toggle("is-selected", btn.getAttribute("data-room-value") === String(select.value || ""));
    });
    var trigger = face.querySelector(".appt-room-btn");
    if (trigger) {
      trigger.disabled = !!select.disabled;
      trigger.setAttribute("data-room-label", label);
    }
  }
  document.addEventListener("change", function(e){
    var t = e.target;
    if (t && t.matches && t.matches("select.appt-room-native")) paint(t);
  });
  document.addEventListener("click", function(e){
    var optBtn = e.target.closest && e.target.closest("[data-room-value]");
    if (optBtn) {
      var face = optBtn.closest(".appt-room-face");
      var select = face && face.querySelector("select.appt-room-native");
      if (!select || select.disabled) return;
      select.value = optBtn.getAttribute("data-room-value") || "";
      select.dispatchEvent(new Event("change", { bubbles: true }));
      var menu = face.querySelector(".appt-room-menu");
      if (menu) menu.hidden = true;
      var trigger = face.querySelector(".appt-room-btn");
      if (trigger) trigger.setAttribute("aria-expanded", "false");
      return;
    }
    var triggerBtn = e.target.closest && e.target.closest(".appt-room-btn");
    if (triggerBtn) {
      var face2 = triggerBtn.closest(".appt-room-face");
      var select2 = face2 && face2.querySelector("select.appt-room-native");
      if (!select2 || select2.disabled) return;
      var menu2 = face2.querySelector(".appt-room-menu");
      if (!menu2) return;
      var willOpen = menu2.hidden;
      document.querySelectorAll(".appt-room-menu").forEach(function(m){ m.hidden = true; });
      document.querySelectorAll(".appt-room-btn").forEach(function(b){ b.setAttribute("aria-expanded", "false"); });
      menu2.hidden = !willOpen;
      triggerBtn.setAttribute("aria-expanded", willOpen ? "true" : "false");
      return;
    }
    if (!e.target.closest || !e.target.closest(".appt-room-face")) {
      document.querySelectorAll(".appt-room-menu").forEach(function(m){ m.hidden = true; });
      document.querySelectorAll(".appt-room-btn").forEach(function(b){ b.setAttribute("aria-expanded", "false"); });
    }
  });
  document.addEventListener("keydown", function(e){
    if (e.key !== "Escape") return;
    document.querySelectorAll(".appt-room-menu").forEach(function(m){ m.hidden = true; });
    document.querySelectorAll(".appt-room-btn").forEach(function(b){ b.setAttribute("aria-expanded", "false"); });
  });
  document.querySelectorAll("select.appt-room-native").forEach(paint);
})();
</script>';
    }

    return (string) ob_get_clean();
}

function appointment_parse_room_choice(string $raw): int
{
    $raw = strtr(trim($raw), [
        '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
        '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
        '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
        '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
    ]);
    if (preg_match('/^[1-4]$/', $raw, $match)) {
        return (int) $match[0];
    }

    return 0;
}

/** اتاق حضوری اجباری است؛ آنلاین می‌تواند خالی بماند. در صورت تداخل خطا می‌دهد. */
function appointment_assert_room_choice(PDO $pdo, array $appointment, int $room): int
{
    appointment_ensure_room_schema($pdo);
    if (!function_exists('clinic_rooms_numbers')) {
        require_once __DIR__ . '/clinic_rooms.php';
    }
    $online = appointment_is_online_mode($appointment);
    if ($room === 4) {
        return $room;
    }
    if ($room === 0) {
        if ($online) {
            return 0;
        }
        throw new RuntimeException('برای جلسه حضوری اتاق یا خارج از کلینیک را انتخاب کنید.');
    }
    if (!in_array($room, clinic_rooms_numbers(), true)) {
        throw new RuntimeException('اتاق نامعتبر است.');
    }
    $starts = (string) ($appointment['starts_at'] ?? '');
    $ends = (string) ($appointment['ends_at'] ?? '');
    $apptId = trim((string) ($appointment['id'] ?? ''));
    $except = $apptId !== '' && function_exists('clinic_rooms_existing_id')
        ? clinic_rooms_existing_id($pdo, $apptId, null)
        : null;
    $clash = clinic_rooms_find_clash($pdo, $room, $starts, $ends, $except);
    if ($clash) {
        throw new RuntimeException(clinic_room_label($room) . ' در این ساعت پر است.');
    }

    return $room;
}

function appointment_save_room(PDO $pdo, array $actor, array $appointment, int $room): void
{
    if ($room < 1) {
        return;
    }
    appointment_ensure_room_schema($pdo);
    $actorId = (string) ($actor['id'] ?? '');
    if ($actorId === '') {
        throw new RuntimeException('حساب منشی برای ثبت اتاق شناخته نشد.');
    }
    $apptId = (string) ($appointment['id'] ?? '');
    if ($apptId === '') {
        throw new RuntimeException('نوبت برای ثبت اتاق مشخص نیست.');
    }
    if ($room === 4) {
        // Release any previous room when moving the session outside the clinic.
        $pdo->prepare('DELETE FROM clinic_room_bookings WHERE appointment_id=?')->execute([$apptId]);
        $pdo->prepare('UPDATE appointments SET room_no=? WHERE id=?')->execute([$room, $apptId]);
        return;
    }
    $starts = (string) ($appointment['starts_at'] ?? '');
    $ends = (string) ($appointment['ends_at'] ?? '');
    $patientId = trim((string) ($appointment['patient_id'] ?? ''));
    $doctorId = trim((string) ($appointment['doctor_id'] ?? ''));
    $existing = clinic_rooms_existing_id($pdo, $apptId, null);
    if ($existing) {
        $pdo->prepare("
          UPDATE clinic_room_bookings
          SET room_no=?, kind='APPOINTMENT', starts_at=?, ends_at=?, patient_id=?, doctor_id=?, booked_by_user_id=?
          WHERE id=?
        ")->execute([
            $room,
            $starts,
            $ends,
            $patientId !== '' ? $patientId : null,
            $doctorId !== '' ? $doctorId : null,
            $actorId,
            $existing,
        ]);
        $pdo->prepare('UPDATE appointments SET room_no=? WHERE id=?')->execute([$room, $apptId]);

        return;
    }
    $pdo->prepare("
      INSERT INTO clinic_room_bookings
        (id, room_no, kind, appointment_id, patient_id, doctor_id, starts_at, ends_at, booked_by_user_id)
      VALUES (?,?,?,?,?,?,?,?,?)
    ")->execute([
        cuid(),
        $room,
        'APPOINTMENT',
        $apptId,
        $patientId !== '' ? $patientId : null,
        $doctorId !== '' ? $doctorId : null,
        $starts,
        $ends,
        $actorId,
    ]);
    $pdo->prepare('UPDATE appointments SET room_no=? WHERE id=?')->execute([$room, $apptId]);
}

/**
 * جابه‌جایی ساعت و دقیقه یک نوبت. اگر اتاق به همین نوبت وصل باشد، بازه اتاق هم جابه‌جا می‌شود.
 *
 * @return array{patient_name:string,starts_at:string,ends_at:string,unchanged:bool}
 */
function appointment_reschedule(PDO $pdo, array $actor, string $appointmentId, int $hour, int $minute, string $date = ''): array
{
    if (!function_exists('appointment_booking_hours')) {
        require_once __DIR__ . '/availability.php';
    }
    if (!in_array($hour, appointment_booking_hours(), true) || $minute < 0 || $minute > 55 || $minute % 5 !== 0) {
        throw new RuntimeException('ساعت یا دقیقه نامعتبر است.');
    }
    $stmt = $pdo->prepare("
      SELECT a.*, u.name AS patient_name, dp.user_id AS doctor_user_id
      FROM appointments a
      JOIN users u ON u.id = a.patient_id
      JOIN doctor_profiles dp ON dp.id = a.doctor_id
      WHERE a.id = ?
      LIMIT 1
    ");
    $stmt->execute([$appointmentId]);
    $row = $stmt->fetch();
    if (!$row) {
        throw new RuntimeException('نوبت یافت نشد.');
    }
    $status = (string) ($row['status'] ?? '');
    if (in_array($status, ['CANCELLED', 'COMPLETED'], true)) {
        throw new RuntimeException('این نوبت را نمی‌توان جابه‌جا کرد.');
    }
    $oldTs = strtotime(str_replace('T', ' ', (string) ($row['starts_at'] ?? ''))) ?: 0;
    if ($oldTs <= 0) {
        throw new RuntimeException('زمان فعلی نوبت نامعتبر است.');
    }
    $date = trim($date);
    if ($date === '') {
        $date = date('Y-m-d', $oldTs);
    } elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !checkdate((int) substr($date, 5, 2), (int) substr($date, 8, 2), (int) substr($date, 0, 4))) {
        throw new RuntimeException('تاریخ نوبت معتبر نیست.');
    }
    $startsAt = $date . ' ' . sprintf('%02d:%02d:00', $hour, $minute);
    $endsAt = date('Y-m-d H:i:s', (strtotime($startsAt) ?: 0) + (appointment_slot_minutes() * 60));
    $patientName = (string) ($row['patient_name'] ?? 'مراجعه‌کننده');
    if ($startsAt === date('Y-m-d H:i:s', $oldTs)) {
        return [
            'patient_name' => $patientName,
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'unchanged' => true,
        ];
    }
    if (strtotime($startsAt) <= time()) {
        throw new RuntimeException('زمان جدید گذشته است.');
    }
    $doctorId = (string) ($row['doctor_id'] ?? '');
    if (appointment_has_overlap($pdo, $doctorId, $startsAt, $endsAt, $appointmentId)) {
        throw new RuntimeException('این ساعت برای این درمانگر پر است.');
    }

    appointment_ensure_room_schema($pdo);
    if (!function_exists('clinic_rooms_find_clash')) {
        require_once __DIR__ . '/clinic_rooms.php';
    }
    $roomStmt = $pdo->prepare('SELECT id, room_no FROM clinic_room_bookings WHERE appointment_id=?');
    $roomStmt->execute([$appointmentId]);
    $rooms = $roomStmt->fetchAll() ?: [];
    foreach ($rooms as $roomRow) {
        $roomNo = (int) ($roomRow['room_no'] ?? 0);
        $roomId = (string) ($roomRow['id'] ?? '');
        if ($roomNo < 1 || $roomId === '') {
            continue;
        }
        $clash = clinic_rooms_find_clash($pdo, $roomNo, $startsAt, $endsAt, $roomId);
        if ($clash) {
            $label = function_exists('clinic_room_label') ? clinic_room_label($roomNo) : ('اتاق ' . $roomNo);
            throw new RuntimeException($label . ' در زمان جدید پر است.');
        }
    }

    $pdo->beginTransaction();
    try {
        $pdo->prepare('UPDATE appointments SET starts_at=?, ends_at=? WHERE id=?')->execute([$startsAt, $endsAt, $appointmentId]);
        if ($rooms !== []) {
            $pdo->prepare('UPDATE clinic_room_bookings SET starts_at=?, ends_at=? WHERE appointment_id=?')
                ->execute([$startsAt, $endsAt, $appointmentId]);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }

    $when = format_fa_datetime($startsAt);
    $actorId = (string) ($actor['id'] ?? '');
    if (!function_exists('notify_user')) {
        require_once __DIR__ . '/notifications.php';
    }
    $patientId = (string) ($row['patient_id'] ?? '');
    if ($patientId !== '') {
        if (!function_exists('therapy_self_appointments_path_for_id')) {
            require_once __DIR__ . '/booking_terms.php';
        }
        notify_user(
            $pdo,
            $patientId,
            'ساعت نوبت تغییر کرد',
            "ساعت نوبت شما به {$when} تغییر کرد.",
            therapy_self_appointments_path_for_id($pdo, $patientId),
            'appointment',
            $actorId !== '' ? $actorId : null
        );
    }
    if (!function_exists('notify_doctor_profile')) {
        require_once __DIR__ . '/notifications.php';
    }
    if (function_exists('notify_doctor_profile') && $doctorId !== '') {
        notify_doctor_profile(
            $pdo,
            $doctorId,
            'ساعت نوبت تغییر کرد',
            "ساعت نوبت «{$patientName}» به {$when} تغییر کرد.",
            '/doctor/appointments',
            'appointment'
        );
    }

    return [
        'patient_name' => $patientName,
        'starts_at' => $startsAt,
        'ends_at' => $endsAt,
        'unchanged' => false,
    ];
}

function appointment_time_edit_form_html(array $row, string $next): string
{
    $status = (string) ($row['status'] ?? '');
    $appointmentId = trim((string) ($row['id'] ?? ''));
    if ($appointmentId === '' || in_array($status, ['CANCELLED', 'COMPLETED'], true)) {
        return '';
    }
    $ts = strtotime(str_replace('T', ' ', (string) ($row['starts_at'] ?? ''))) ?: 0;
    if ($ts <= 0) {
        return '';
    }
    $hourNow = (int) date('G', $ts);
    $minuteNow = (int) date('i', $ts);
    $minuteNow -= $minuteNow % 5;
    if (!function_exists('appointment_booking_hours')) {
        require_once __DIR__ . '/availability.php';
    }
    $hours = appointment_booking_hours();
    ob_start();
    ?>
    <form method="post" action="<?= e(url('/secretary/appointments')) ?>" style="display:flex;flex-wrap:wrap;gap:.4rem;align-items:end;margin:0 0 .6rem">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="set_time">
      <input type="hidden" name="appointment_id" value="<?= e($appointmentId) ?>">
      <input type="hidden" name="next" value="<?= e($next) ?>">
      <label style="margin:0">
        <span class="label" style="font-size:.75rem">تغییر ساعت</span>
        <select class="input" name="hour" style="width:auto;min-width:6.5rem;padding:.35rem .5rem">
          <?php foreach ($hours as $hour): ?>
            <?php $hour = (int) $hour; ?>
            <option value="<?= $hour ?>"<?= $hour === $hourNow ? ' selected' : '' ?>><?= e(sprintf('%02d', $hour)) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label style="margin:0">
        <span class="label" style="font-size:.75rem">دقیقه</span>
        <select class="input" name="minute" style="width:auto;min-width:4.5rem;padding:.35rem .5rem">
          <?php for ($minute = 0; $minute < 60; $minute += 5): ?>
            <option value="<?= $minute ?>"<?= $minute === $minuteNow ? ' selected' : '' ?>><?= e(sprintf('%02d', $minute)) ?></option>
          <?php endfor; ?>
        </select>
      </label>
      <button type="submit" class="btn btn-outline btn-sm">ذخیره ساعت</button>
    </form>
    <?php
    return (string) ob_get_clean();
}

function appointment_session_mode_pick_html(string $name = 'session_mode', string $selected = 'IN_PERSON', string $idPrefix = 'sm'): string
{
    $selected = appointment_normalize_session_mode($selected);
    ob_start();
    ?>
    <div class="session-mode-pick" data-session-mode-pick>
      <span class="label" style="display:block;margin-bottom:.4rem">نوع جلسه</span>
      <div class="session-mode-pick-opts" role="radiogroup" aria-label="نوع جلسه">
        <label class="session-mode-opt">
          <input type="radio" name="<?= e($name) ?>" id="<?= e($idPrefix) ?>-in-person" value="IN_PERSON"<?= $selected === 'IN_PERSON' ? ' checked' : '' ?>>
          <span>حضوری</span>
        </label>
        <label class="session-mode-opt">
          <input type="radio" name="<?= e($name) ?>" id="<?= e($idPrefix) ?>-online" value="ONLINE"<?= $selected === 'ONLINE' ? ' checked' : '' ?>>
          <span>آنلاین</span>
        </label>
      </div>
    </div>
    <?php
    return (string) ob_get_clean();
}

/**
 * @return array{ok:bool,row?:array,error?:string}
 */
function appointment_shared_note_load_context(PDO $pdo, array $user, string $appointmentId): array
{
    ensure_appointment_session_schema($pdo);
    if ($appointmentId === '') {
        return ['ok' => false, 'error' => 'نوبت مشخص نیست.'];
    }

    $stmt = $pdo->prepare("
      SELECT a.*,
             u.name AS patient_name,
             du.name AS doctor_name,
             dp.user_id AS doctor_user_id,
             dp.id AS doctor_profile_id
      FROM appointments a
      JOIN users u ON u.id = a.patient_id
      JOIN doctor_profiles dp ON dp.id = a.doctor_id
      JOIN users du ON du.id = dp.user_id
      WHERE a.id = ?
      LIMIT 1
    ");
    $stmt->execute([$appointmentId]);
    $row = $stmt->fetch();
    if (!$row) {
        return ['ok' => false, 'error' => 'نوبت یافت نشد.'];
    }

    $role = (string) ($user['role'] ?? '');
    $uid = (string) ($user['id'] ?? '');
    $isClient = $uid !== '' && $uid === (string) ($row['patient_id'] ?? '');
    $isTreatingDoctor = $role === 'DOCTOR' && $uid === (string) ($row['doctor_user_id'] ?? '');
    $allowed = $isClient || $isTreatingDoctor || $role === 'ADMIN';

    if (!$allowed) {
        return ['ok' => false, 'error' => 'دسترسی به این یادداشت ندارید.'];
    }

    $row['_viewer_is_client'] = $isClient;
    $row['_viewer_is_treating_doctor'] = $isTreatingDoctor;

    return ['ok' => true, 'row' => $row];
}

function appointment_shared_notes_list(PDO $pdo, string $appointmentId): array
{
    ensure_appointment_session_schema($pdo);
    $stmt = $pdo->prepare("
      SELECT n.*, u.name AS author_name
      FROM appointment_shared_notes n
      LEFT JOIN users u ON u.id = n.author_user_id
      WHERE n.appointment_id = ?
      ORDER BY n.created_at ASC, n.id ASC
    ");
    $stmt->execute([$appointmentId]);

    return $stmt->fetchAll() ?: [];
}

function ensure_appointment_shared_unread_schema(PDO $pdo): void
{
    static $ready = false;
    if ($ready) {
        return;
    }
    $pdo->exec("
      CREATE TABLE IF NOT EXISTS appointment_shared_note_unread (
        note_id VARCHAR(32) NOT NULL,
        user_id VARCHAR(32) NOT NULL,
        PRIMARY KEY (note_id, user_id),
        INDEX idx_shared_unread_user (user_id, note_id),
        CONSTRAINT fk_shared_unread_note FOREIGN KEY (note_id)
          REFERENCES appointment_shared_notes(id) ON DELETE CASCADE
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
    $ready = true;
}

function appointment_shared_note_recipients(PDO $pdo, array $row, string $authorRole): array
{
    if (!in_array($authorRole, ['PATIENT', 'DOCTOR'], true)) {
        return [];
    }
    $fromPatient = $authorRole === 'PATIENT';
    $recipientId = $fromPatient ? $row['doctor_user_id'] : $row['patient_id'];
    $copyEmad = $fromPatient ? " OR LOWER(username) = 'eshahabian'" : '';
    $stmt = $pdo->prepare("SELECT id, phone FROM users WHERE (id = ?{$copyEmad}) AND COALESCE(is_disabled, 0) = 0");
    $stmt->execute([$recipientId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function appointment_shared_note_queue_sms(PDO $pdo, array $row, string $noteId, string $authorRole, array $recipients): void
{
    if ($recipients === []) {
        return;
    }
    require_once __DIR__ . '/outreach.php';
    $fromPatient = $authorRole === 'PATIENT';
    $kind = $fromPatient ? 'shared_note_from_patient' : 'shared_note_from_doctor';
    $body = sms_template_render($pdo, $kind, [
        'patient' => (string) $row['patient_name'],
        'doctor' => (string) $row['doctor_name'],
        'datetime' => format_fa_datetime((string) $row['starts_at']),
    ]);
    $phones = [];
    foreach ($recipients as $recipient) {
        $phone = sms_iran_mobile((string) $recipient['phone']);
        if ($phone !== null) {
            $phones[$phone][] = (string) $recipient['id'];
        }
    }
    foreach ($phones as $phone => $recipientIds) {
        sms_queue_extended($pdo, $phone, $body, $kind, "shared-note:{$noteId}:{$phone}",
            null, date('Y-m-d H:i:s', time() + 86400), [
                'entity' => 'appointment_shared_note',
                'id' => $noteId,
                'recipients' => $recipientIds,
            ]);
    }
}

/** Process at most ten historical notes per run of the existing SMS worker. */
function appointment_shared_notes_backfill_sms(PDO $pdo): void
{
    $checkpoint = 'sms_shared_note_backfill_cursor';
    $cursor = (string) mail_setting_get($pdo, $checkpoint, '');
    if ($cursor === 'complete' || !sms_connection_ready($pdo)) {
        return;
    }

    ensure_appointment_session_schema($pdo);
    $stmt = $pdo->prepare("
      SELECT n.id AS note_id, n.author_role, a.starts_at, a.patient_id, dp.user_id AS doctor_user_id,
             pu.name AS patient_name, du.name AS doctor_name
      FROM appointment_shared_notes n
      JOIN appointments a ON a.id = n.appointment_id
      JOIN doctor_profiles dp ON dp.id = a.doctor_id
      JOIN users pu ON pu.id = a.patient_id
      JOIN users du ON du.id = dp.user_id
      WHERE n.id > ?
        AND ((n.author_role = 'PATIENT' AND n.author_user_id = a.patient_id)
          OR (n.author_role = 'DOCTOR' AND n.author_user_id = dp.user_id))
      ORDER BY n.id
      LIMIT 10
    ");
    $stmt->execute([$cursor]);
    $notes = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $pdo->beginTransaction();
    try {
        foreach ($notes as $note) {
            $role = (string) $note['author_role'];
            $id = (string) $note['note_id'];
            appointment_shared_note_queue_sms($pdo, $note, $id, $role, appointment_shared_note_recipients($pdo, $note, $role));
            $cursor = $id;
        }
        mail_setting_set($pdo, $checkpoint, count($notes) < 10 ? 'complete' : $cursor);
        $pdo->commit();
    } catch (Throwable $exception) {
        $pdo->rollBack();
        throw $exception;
    }
}

function appointment_shared_notes_open(PDO $pdo, string $appointmentId, string $viewerId, ?bool &$hadUnread = null): array
{
    $hadUnread = false;
    $notes = appointment_shared_notes_list($pdo, $appointmentId);
    if ($notes === [] || $viewerId === '') {
        return $notes;
    }
    ensure_appointment_shared_unread_schema($pdo);
    // Clear only the messages in the rendered snapshot. A concurrent arrival stays unread.
    foreach (array_chunk(array_column($notes, 'id'), 500) as $ids) {
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $pdo->prepare("DELETE FROM appointment_shared_note_unread WHERE user_id = ? AND note_id IN ({$placeholders})");
        $stmt->execute([$viewerId, ...$ids]);
        $hadUnread = $hadUnread || $stmt->rowCount() > 0;
    }
    return $notes;
}

function appointment_shared_notes_annotate(PDO $pdo, array $appointments, string $viewerId): array
{
    if ($appointments === [] || $viewerId === '') {
        return $appointments;
    }
    ensure_appointment_session_schema($pdo);
    ensure_appointment_shared_unread_schema($pdo);
    $stmt = $pdo->prepare("
      SELECT DISTINCT n.appointment_id
      FROM appointment_shared_note_unread u
      JOIN appointment_shared_notes n ON n.id = u.note_id
      WHERE u.user_id = ?
    ");
    $stmt->execute([$viewerId]);
    $unread = array_fill_keys($stmt->fetchAll(PDO::FETCH_COLUMN), true);
    foreach ($appointments as &$appointment) {
        $appointment['_shared_note_unread'] = isset($unread[$appointment['id']]);
    }
    unset($appointment);
    return $appointments;
}

function appointment_shared_note_dot(): string
{
    return '<span role="img" aria-label="یادداشت مشترک خوانده‌نشده" title="یادداشت مشترک خوانده‌نشده" style="display:inline-block;width:.58rem;height:.58rem;border-radius:50%;background:#d31e38;vertical-align:middle;margin-inline:.25rem"></span>';
}

function appointment_shared_note_add(PDO $pdo, array $user, string $appointmentId, string $body): bool
{
    $body = trim($body);
    if ($body === '') {
        return false;
    }
    $ctx = appointment_shared_note_load_context($pdo, $user, $appointmentId);
    if (empty($ctx['ok'])) {
        return false;
    }

    $role = (string) ($user['role'] ?? '');
    $row = is_array($ctx['row'] ?? null) ? $ctx['row'] : [];
    // اگر درمانگر خودش مراجع این نوبت باشد، یادداشت را به‌عنوان مراجع ثبت کن.
    if (!empty($row['_viewer_is_client'])) {
        $authorRole = 'PATIENT';
    } elseif ($role === 'ADMIN') {
        $authorRole = 'ADMIN';
    } elseif ($role === 'DOCTOR' || !empty($row['_viewer_is_treating_doctor'])) {
        $authorRole = 'DOCTOR';
    } else {
        $authorRole = 'PATIENT';
    }
    $id = function_exists('cuid') ? cuid() : bin2hex(random_bytes(12));
    $authorId = (string) $user['id'];
    $recipients = appointment_shared_note_recipients($pdo, $row, $authorRole);
    ensure_appointment_shared_unread_schema($pdo);
    if ($recipients !== []) {
        require_once __DIR__ . '/outreach.php';
        require_once __DIR__ . '/mail.php';
        ensure_outreach_schema($pdo);
        ensure_mail_schema($pdo);
    }
    $pdo->beginTransaction();
    try {
        $pdo->prepare('INSERT INTO appointment_shared_notes (id, appointment_id, author_user_id, author_role, body) VALUES (?,?,?,?,?)')
            ->execute([$id, $appointmentId, $authorId, $authorRole, $body]);
        $unread = $pdo->prepare('INSERT INTO appointment_shared_note_unread (note_id, user_id) VALUES (?,?)');
        foreach ($recipients as $recipient) {
            if ($recipient['id'] !== $authorId) {
                $unread->execute([$id, $recipient['id']]);
            }
        }
        appointment_shared_note_queue_sms($pdo, $row, $id, $authorRole, $recipients);
        $pdo->commit();
    } catch (Throwable $exception) {
        $pdo->rollBack();
        throw $exception;
    }

    return true;
}

function appointment_shared_notes_count_map(PDO $pdo, array $appointmentIds): array
{
    ensure_appointment_session_schema($pdo);
    $ids = array_values(array_filter(array_map('strval', $appointmentIds)));
    if ($ids === []) {
        return [];
    }
    $in = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare("SELECT appointment_id, COUNT(*) AS c FROM appointment_shared_notes WHERE appointment_id IN ($in) GROUP BY appointment_id");
    $stmt->execute($ids);
    $map = [];
    foreach ($stmt->fetchAll() ?: [] as $row) {
        $map[(string) $row['appointment_id']] = (int) $row['c'];
    }

    return $map;
}

function appointment_shared_note_role_label(string $role): string
{
    return match ($role) {
        'DOCTOR', 'ADMIN' => 'درمانگر',
        'PATIENT' => 'مراجعه‌کننده',
        default => 'کاربر',
    };
}

/**
 * رندر صفحه/پنل یادداشت مشترک
 *
 * @param list<array<string,mixed>> $notes
 */
function appointment_shared_notes_panel_html(
    array $appointment,
    array $notes,
    string $postUrl,
    string $backUrl,
    string $viewerRole,
    bool $hadUnread = false
): string {
    $when = function_exists('format_fa_datetime')
        ? format_fa_datetime((string) ($appointment['starts_at'] ?? ''))
        : (string) ($appointment['starts_at'] ?? '');
    $peer = $viewerRole === 'PATIENT'
        ? (string) ($appointment['doctor_name'] ?? 'درمانگر')
        : (string) ($appointment['patient_name'] ?? 'مراجعه‌کننده');
    ob_start();
    ?>
    <div class="stack shared-note-page">
      <div class="row-between" style="gap:.75rem;flex-wrap:wrap;align-items:flex-start">
        <div>
          <?= $hadUnread ? appointment_shared_note_dot() : '' ?>
          <h1 style="margin:0">یادداشت مشترک جلسه</h1>
          <p class="muted" style="margin:.35rem 0 0;font-size:.9rem;line-height:1.7">
            خصوصی بین شما و <?= e($peer) ?> · <?= e($when) ?>
            · <?= appointment_session_mode_badge_html((string) ($appointment['session_mode'] ?? '')) ?>
          </p>
        </div>
        <div style="display:flex;flex-direction:column;align-items:stretch;gap:.45rem">
          <?php if ($notes): ?>
            <form method="post" action="<?= e(url($postUrl)) ?>">
              <?= csrf_field() ?>
              <input type="hidden" name="appointment_id" value="<?= e((string) $appointment['id']) ?>">
              <button class="btn btn-outline btn-sm" type="submit" name="action" value="mark_unread">علامت‌گذاری به‌عنوان خوانده‌نشده</button>
            </form>
          <?php endif; ?>
          <a class="btn btn-outline btn-sm" href="<?= e(url($backUrl)) ?>" style="text-align:center">بازگشت</a>
        </div>
      </div>

      <div class="panel stack shared-note-thread">
        <?php if (!$notes): ?>
          <p class="muted" style="margin:0">هنوز یادداشتی برای این جلسه نوشته نشده. اولین پیام را بنویسید.</p>
        <?php else: ?>
          <ul class="shared-note-feed">
            <?php foreach ($notes as $n): ?>
              <?php
                $ar = (string) ($n['author_role'] ?? '');
                $mine = ($viewerRole === 'PATIENT' && $ar === 'PATIENT')
                    || ($viewerRole !== 'PATIENT' && in_array($ar, ['DOCTOR', 'ADMIN'], true));
              ?>
              <li class="shared-note-item<?= $mine ? ' is-mine' : ' is-peer' ?>">
                <div class="shared-note-meta muted">
                  <?= e(appointment_shared_note_role_label($ar)) ?>
                  <?php if (!empty($n['author_name'])): ?>
                    · <?= e((string) $n['author_name']) ?>
                  <?php endif; ?>
                  · <?= e(format_fa_datetime((string) ($n['created_at'] ?? ''))) ?>
                </div>
                <div class="shared-note-body"><?= nl2br(e((string) ($n['body'] ?? ''))) ?></div>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </div>

      <form class="panel form-stack" method="post" action="<?= e(url($postUrl)) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="appointment_id" value="<?= e((string) ($appointment['id'] ?? '')) ?>">
        <input type="hidden" name="next" value="<?= e($backUrl) ?>">
        <label class="label" for="shared-note-body">یادداشت جدید برای این جلسه</label>
        <textarea class="input" id="shared-note-body" name="body" rows="4" required placeholder="فقط شما و طرف مقابل این متن را می‌بینید…"></textarea>
        <button class="btn btn-primary" type="submit">ثبت یادداشت</button>
      </form>
    </div>
    <?php
    return (string) ob_get_clean();
}
