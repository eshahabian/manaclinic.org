<?php
declare(strict_types=1);

require_once __DIR__ . '/availability.php';
require_once __DIR__ . '/appointment_session.php';
require_once __DIR__ . '/appointment_cancel.php';
if (is_file(__DIR__ . '/appointment_payment.php')) {
    require_once __DIR__ . '/appointment_payment.php';
}

/**
 * بعد از ذخیره، همان تب و درمانگر و نوبت بماند.
 * تب خالی یعنی تب فعلی آدرس؛ برای تب انجام‌شده تب را صریح بدهید.
 */
function secretary_appointment_stay_next(string $deskNext, ?string $tab = null, ?string $doctorId = null, string $appointmentId = ''): string
{
    $allowed = ['new', 'reservations', 'upcoming', 'done', 'cancelled'];
    if ($tab === null || $tab === '') {
        $tab = trim((string) ($_GET['tab'] ?? ''));
    }
    if (!in_array($tab, $allowed, true)) {
        $tab = 'upcoming';
    }
    $stayBase = $deskNext;
    $stayParams = [];
    $stayQ = strpos($stayBase, '?');
    if ($stayQ !== false) {
        parse_str((string) substr($stayBase, $stayQ + 1), $stayExisting);
        $stayBase = substr($stayBase, 0, $stayQ);
        foreach ($stayExisting as $stayKey => $stayVal) {
            if (is_scalar($stayVal) && (string) $stayVal !== '') {
                $stayParams[(string) $stayKey] = (string) $stayVal;
            }
        }
    }
    $stayParams['tab'] = $tab;
    if ($doctorId === null) {
        $doctorId = trim((string) ($_GET['doctor_id'] ?? ''));
    }
    if ($doctorId !== '') {
        $stayParams['doctor_id'] = $doctorId;
    }
    foreach (['q', 'day'] as $stayKey) {
        $stayVal = trim((string) ($_GET[$stayKey] ?? ''));
        if ($stayVal !== '') {
            $stayParams[$stayKey] = $stayVal;
        }
    }
    if ($appointmentId !== '') {
        $stayParams['appt'] = $appointmentId;
    }

    return $stayBase . '?' . http_build_query($stayParams);
}

/**
 * نقشه نوبت‌های اشغال برای یک درمانگر در بازه تاریخ (با جزئیات پرداخت و نوع جلسه)
 *
 * @return array<string, array<string, mixed>> key = Y-m-d H:i
 */
function secretary_week_booked_map(array $rows, string $doctorId, string $fromYmd, string $toYmd): array
{
    $map = [];
    foreach ($rows as $row) {
        if (($row['doctor_id'] ?? '') !== $doctorId
            || !in_array($row['status'] ?? '', ['PENDING_APPROVAL', 'PENDING_PAYMENT', 'CONFIRMED', 'COMPLETED'], true)) {
            continue;
        }
        $key = substr(str_replace('T', ' ', (string) ($row['starts_at'] ?? '')), 0, 16);
        $date = substr($key, 0, 10);
        if (strlen($key) === 16 && $date >= $fromYmd && $date <= $toYmd) {
            $map[$key] = $row;
        }
    }

    return $map;
}

/**
 * برنامه ۷ روز آینده یک درمانگر: هر روز + ساعت‌های خالی اعلام‌شده
 *
 * @return list<array{date:string,label:string,weekday:string,slots:list<array<string,mixed>>}>
 */
function secretary_week_schedule(PDO $pdo, string $doctorId, array $rows, int $days = 7): array
{
    ensure_availability_schema($pdo);
    $days = max(1, min(14, $days));
    $from = date('Y-m-d');
    $to = date('Y-m-d', strtotime('+' . ($days - 1) . ' days') ?: time());
    $booked = secretary_week_booked_map($rows, $doctorId, $from, $to);

    $avStmt = $pdo->prepare('SELECT * FROM availabilities WHERE doctor_id=? AND date BETWEEN ? AND ?');
    $avStmt->execute([$doctorId, $from, $to]);
    $byDate = [];
    foreach ($avStmt->fetchAll() as $row) {
        $d = substr((string) ($row['date'] ?? ''), 0, 10);
        if ($d !== '') {
            $byDate[$d] = $row;
        }
    }

    $out = [];
    for ($i = 0; $i < $days; $i++) {
        $date = date('Y-m-d', strtotime('+' . $i . ' days') ?: time());
        $parts = jalali_day_parts($date . ' 12:00:00') ?: [];
        $label = (string) ($parts['label'] ?? to_jalali_label($date));
        $weekday = (string) ($parts['weekday'] ?? '');
        $av = $byDate[$date] ?? null;
        $hours = $av ? appointment_availability_hours($av) : [];
        $slots = [];
        foreach (appointment_day_display_slots($date, $hours, $booked) as $slot) {
            $slot['label'] = secretary_week_slot_label_for($slot);
            $slots[] = $slot;
        }
        $out[] = [
            'date' => $date,
            'label' => $label,
            'weekday' => $weekday,
            'slots' => $slots,
        ];
    }

    return $out;
}

/** نام مراجع فقط روی ساعت شروع نوبت می‌آید؛ دنبالهٔ همان جلسه نام را تکرار نمی‌کند. */
function secretary_week_slot_label_for(array $slot): string
{
    if (!empty($slot['continuation'])) {
        return appointment_hour_chip_label((int) ($slot['hour'] ?? 0));
    }
    $booking = $slot['booking'] ?? null;
    if (!is_array($booking)) {
        return appointment_display_slot_face($slot);
    }
    $clock = appointment_clock_from_row($booking);
    $who = trim((string) ($booking['patient_name'] ?? ''));
    $label = $clock !== '' ? to_fa_digits($clock) : appointment_display_slot_face($slot);
    if ($who !== '') {
        $label .= ' · ' . $who;
    }

    return $label;
}

function secretary_room_choice_list(): array
{
    if (!function_exists('clinic_rooms_numbers') && is_file(__DIR__ . '/clinic_rooms.php')) {
        require_once __DIR__ . '/clinic_rooms.php';
    }
    $numbers = function_exists('clinic_rooms_numbers') ? clinic_rooms_numbers() : [1, 2, 3];
    $choices = [];
    foreach ($numbers as $n) {
        $n = (int) $n;
        if ($n < 1) {
            continue;
        }
        $choices[] = [
            'value' => (string) $n,
            'label' => function_exists('clinic_room_label') ? clinic_room_label($n) : ('اتاق ' . $n),
        ];
    }
    if ($choices === []) {
        $choices = [
            ['value' => '1', 'label' => 'اتاق ۱'],
            ['value' => '2', 'label' => 'اتاق ۲'],
            ['value' => '3', 'label' => 'اتاق ۳'],
        ];
    }

    $choices[] = ['value' => '4', 'label' => 'خارج از کلینیک'];
    return $choices;
}

function secretary_room_choices_json(): string
{
    $json = json_encode(
        secretary_room_choice_list(),
        JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS
    );

    return is_string($json) ? $json : '[]';
}

/** رادیوهای اتاق داخل همان فرمی که دکمه ثبت اتاق دارد. */
function secretary_room_picker_markup(string $selected = ''): string
{
    $html = '<div class="sec-room-picks" role="radiogroup" aria-label="اتاق">';
    foreach (secretary_room_choice_list() as $choice) {
        $value = (string) ($choice['value'] ?? '');
        $label = (string) ($choice['label'] ?? '');
        if (!in_array($value, ['1', '2', '3'], true) || $label === '') {
            continue;
        }
        $html .= '<label class="sec-room-pick">';
        $html .= '<input type="radio" name="room_no" value="' . $value . '"' . ($value === $selected ? ' checked' : '') . '>';
        $html .= '<span>' . e($label) . '</span>';
        $html .= '</label>';
    }
    $html .= '</div>';

    return $html;
}

/** شنونده‌ای که ارسال فرم را قطع کند اینجا نمی‌ماند. */
function secretary_room_picker_script(): string
{
    return '';
}

function secretary_week_grid_html(array $week, string $doctorId, string $bookBaseUrl, ?string $deskNext = null, array $unreadNotes = []): string
{
    $deskNext = $deskNext ?: '/secretary/appointments';
    $weekBookings = [];
    ob_start();
    ?>
    <div class="sec-week-grid" data-sec-week data-doctor-id="<?= e($doctorId) ?>">
      <?php foreach ($week as $day): ?>
        <?php
          $dayHasUnread = false;
          foreach ($day['slots'] as $daySlot) {
              if (!empty($unreadNotes[$daySlot['booking']['id'] ?? ''])) {
                  $dayHasUnread = true;
                  break;
              }
          }
        ?>
        <div class="sec-week-day">
          <div class="sec-week-day-head">
            <strong><?= e((string) ($day['weekday'] !== '' ? $day['weekday'] . ' · ' : '') . ($day['label'] ?? '')) ?></strong>
            <?= $dayHasUnread ? appointment_shared_note_dot() : '' ?>
            <span class="muted" style="font-size:.8rem"><?= e(to_fa_digits((string) ($day['date'] ?? ''))) ?></span>
          </div>
          <?php if (empty($day['slots'])): ?>
            <p class="muted" style="margin:0;font-size:.85rem">برای این روز وقت خالی اعلام نشده است.</p>
          <?php else: ?>
            <div class="sec-week-hours">
              <?php foreach ($day['slots'] as $slot): ?>
                <?php
                  $booking = $slot['booking'] ?? null;
                  $isBooked = is_array($booking);
                  $continuation = !empty($slot['continuation']);
                  $time = (string) ($slot['time'] ?? '');
                  $date = (string) ($day['date'] ?? '');
                  if ($isBooked) {
                      $openHold = appointment_is_open_hold($booking);
                      $pay = function_exists('appointment_pay_status_display')
                          ? appointment_pay_status_display($booking)
                          : payment_status_label((string) ($booking['pay_status'] ?? ''));
                      $mode = function_exists('appointment_session_mode_label')
                          ? appointment_session_mode_label((string) ($booking['session_mode'] ?? ''))
                          : '';
                      $status = appointment_row_status_label($booking);
                      if (appointment_is_done($booking) && appointment_status_label_is_reserved($status)) {
                          $status = '';
                      }
                      $appointmentId = (string) $booking['id'];
                      $weekBookings[$appointmentId] = $booking;
                      $amount = appointment_payment_amount_label($booking);
                      $roomNo = (int) ($booking['room_no'] ?? 0);
                      $roomLabel = '';
                      if ($roomNo > 0) {
                          $roomLabel = function_exists('clinic_room_label') ? clinic_room_label($roomNo) : ('اتاق ' . $roomNo);
                      }
                      $title = trim(
                          (string) ($booking['patient_name'] ?? '')
                          . ($status !== '' ? "\n" . $status : '')
                          . ($pay !== '' ? "\nپرداخت: " . $pay : '')
                          . ($mode !== '' ? "\nنوع: " . $mode : '')
                          . ($roomLabel !== '' ? "\n" . $roomLabel : "\nاتاق مشخص نشده")
                          . ($amount !== '' ? "\n" . $amount : '')
                          . (!empty($booking['phone']) ? "\n" . $booking['phone'] : '')
                      );
                      ?>
                      <div class="sec-week-hour-wrap">
                        <button
                          type="button"
                          class="sec-week-hour is-booked<?= $openHold ? ' is-awaiting' : (($booking['pay_status'] ?? '') === 'PAID' ? ' is-paid' : '') ?><?= $continuation ? ' is-continuation' : '' ?>"
                          data-appt="<?= e($appointmentId) ?>"
                          aria-haspopup="dialog"
                          title="<?= e($title) ?>"
                        ><?php
                          $chip = (string) ($slot['label'] ?? $time);
                          if (!$continuation && $roomLabel !== '') {
                              $chip .= ' · ' . $roomLabel;
                          }
                          echo e($chip);
                          if (!$continuation && !empty($unreadNotes[$booking['id']])) {
                              echo appointment_shared_note_dot();
                          }
                        ?></button>
                      </div>
                      <?php
                  } else {
                      $href = $bookBaseUrl
                          . (str_contains($bookBaseUrl, '?') ? '&' : '?')
                          . http_build_query([
                              'tab' => 'new',
                              'doctor_id' => $doctorId,
                              'date' => $date,
                              'time' => $time,
                          ]);
                      ?>
                      <a class="sec-week-hour is-free" href="<?= e($href) ?>" title="رزرو برای این ساعت"><?= e((string) ($slot['label'] ?? $time)) ?></a>
                      <?php
                  }
                ?>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
    <?php if ($weekBookings !== []): ?>
    <div class="sec-week-reserve-store" hidden>
      <?php
        $appointmentList = array_values($weekBookings);
        $appointmentsDeskNext = $deskNext;
        $appointmentReservationView = true;
        $appointmentCardScope = 'week-';
        $appointmentWeekShadowStay = true;
        $appointmentWeekDoctorId = $doctorId;
        require __DIR__ . '/secretary_appointment_cards.php';
      ?>
    </div>
    <div class="sec-week-shadow" id="sec-week-shadow" hidden>
      <div class="sec-week-shadow-card sec-week-shadow-card--reserve" role="dialog" aria-modal="true" aria-label="جزئیات نوبت">
        <button type="button" class="sec-week-shadow-close" aria-label="بستن">×</button>
        <div class="sec-week-shadow-body"></div>
      </div>
    </div>
    <style>
    .sec-week-shadow-card--reserve{width:min(46rem,100%);padding:2.7rem 1rem 1rem}
    .sec-week-shadow-card--reserve .appt-card{margin:0;box-shadow:none}
    </style>
    <script>
    (function(){
      var root = document.querySelector("[data-sec-week]");
      var shadow = document.getElementById("sec-week-shadow");
      var store = document.querySelector(".sec-week-reserve-store .stack");
      if (!root || !shadow || !store) return;
      var body = shadow.querySelector(".sec-week-shadow-body");
      var closeButton = shadow.querySelector(".sec-week-shadow-close");
      var cards = new Map(Array.from(store.querySelectorAll(".appt-card--reserve"), function(card) {
        return [card.dataset.appt, card];
      }));
      var opener = null;
      document.body.appendChild(shadow);

      function close(){
        if (shadow.hidden) return;
        if (body.firstElementChild) store.appendChild(body.firstElementChild);
        shadow.hidden = true;
        if (opener) opener.focus();
        opener = null;
      }

      closeButton.addEventListener("click", close);
      shadow.addEventListener("click", function(event){
        if (event.target === shadow) close();
      });
      shadow.addEventListener("keydown", function(event){
        if (event.key !== "Escape") return;
        var picker = document.querySelector("jdp-container");
        if (!picker || picker.getClientRects().length === 0) close();
      });
      root.addEventListener("click", function(event){
        var button = event.target.closest(".sec-week-hour.is-booked");
        if (!button || !root.contains(button)) return;
        var card = cards.get(button.dataset.appt);
        if (!card) return;
        if (body.firstElementChild && body.firstElementChild !== card) {
          store.appendChild(body.firstElementChild);
        }
        body.appendChild(card);
        opener = button;
        shadow.hidden = false;
        closeButton.focus();
      });

      var params = new URLSearchParams(window.location.search);
      var appointmentId = params.get("appt");
      var tab = params.get("tab");
      if (appointmentId && (!tab || tab === "upcoming")) {
        var button = Array.from(root.querySelectorAll(".sec-week-hour.is-booked")).find(function(slot) {
          return slot.dataset.appt === appointmentId;
        });
        if (button) button.click();
      }
    })();
    </script>
    <?php endif; ?>
    <?php
    return (string) ob_get_clean();
}
