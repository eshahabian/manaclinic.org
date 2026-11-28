<?php
declare(strict_types=1);

/** @var PDO $pdo */
// Both entry points authorize the request before rendering this shared page.
$route = $path;
if (!isset($renderMeetingMinutes)) {
    $renderMeetingMinutes = static function (string $title, string $html) use ($user): void {
        staff_app_render('meeting-minutes', $title, '', $html, meeting_minutes_is_accountant($user));
    };
}
header('Cache-Control: no-store');
$fields = meeting_minutes_fields();
$canWrite = $method === 'POST' || meeting_minutes_can_write($pdo, $user);
$values = [];
$error = '';

try {
    meeting_minutes_schema($pdo);
    if ($method === 'POST') {
        csrf_verify();
        foreach (['meeting_date', 'meeting_time', ...array_keys($fields)] as $key) {
            $values[$key] = is_string($_POST[$key] ?? null) ? trim($_POST[$key]) : '';
        }
        $date = meeting_minutes_parse_date($values['meeting_date']);
        $time = normalize_input($values['meeting_time']);
        if ($date === null || !preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/D', $time)) {
            $error = 'تاریخ و ساعت معتبر جلسه را وارد کنید.';
        } elseif ($values['subject'] === '') {
            $error = 'موضوع جلسه را وارد کنید.';
        }
        foreach ($fields as $key => [$label, $limit]) {
            if (!mb_check_encoding($values[$key], 'UTF-8') || mb_strlen($values[$key], 'UTF-8') > $limit) {
                $error = 'متن «' . $label . '» معتبر نیست یا از حد مجاز طولانی‌تر است.';
                break;
            }
        }

        if ($error === '') {
            $week = meeting_minutes_week_start($date)->format('Y-m-d');
            $statement = $pdo->prepare('INSERT INTO staff_meeting_minutes
                (id, author_id, meeting_date, meeting_time, week_start, subject, discussion, decisions, follow_up, attendees, absentees)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $statement->execute([
                bin2hex(random_bytes(12)), $userId, $date, $time, $week,
                $values['subject'], $values['discussion'], $values['decisions'],
                $values['follow_up'], $values['attendees'], $values['absentees'],
            ]);
            flash_set('success', 'صورت جلسه ثبت شد.');
            redirect($route . '?week=' . $week);
        }
        http_response_code(422);
    }

    $weeks = $pdo->query('SELECT DISTINCT week_start FROM staff_meeting_minutes ORDER BY week_start DESC')
        ->fetchAll(PDO::FETCH_COLUMN);
    $week = $_GET['week'] ?? null;
    if (!in_array($week, $weeks, true)) {
        $week = $weeks[0] ?? null;
    }
    $minutes = [];
    if ($week !== null) {
        $statement = $pdo->prepare('SELECT meeting_date, meeting_time, subject, discussion, decisions, follow_up, attendees, absentees
            FROM staff_meeting_minutes WHERE week_start = ? ORDER BY meeting_date DESC, meeting_time DESC, id DESC');
        $statement->execute([$week]);
        $minutes = $statement->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (Throwable $e) {
    error_log('meeting minutes: ' . $e->getMessage());
    http_response_code(500);
    $renderMeetingMinutes('صورت جلسه', '<h1>صورت جلسه</h1><p>بارگذاری یا ذخیرهٔ صورت جلسه انجام نشد. دوباره تلاش کنید.</p>');
    return;
}

if ($canWrite) {
    $picker = '/assets/vendor/jalali/jalalidatepicker.min';
    $GLOBALS['pageHead'] = ($GLOBALS['pageHead'] ?? '')
        . '<link rel="stylesheet" href="' . e(url($picker . '.css')) . '">';
    $GLOBALS['pageScripts'] = ($GLOBALS['pageScripts'] ?? '')
        . '<script src="' . e(url($picker . '.js')) . '"></script>'
        . '<script>
          if (window.jalaliDatepicker) {
            jalaliDatepicker.startWatch({
              selector: "#meeting-date",
              time: false,
              hideAfterChange: true,
              showTodayBtn: true,
              showEmptyBtn: false,
              autoReadOnlyInput: true,
              persianDigits: true,
              zIndex: 100000,
              container: "body"
            });
          }
        </script>';
}

ob_start();
?>
<style>
  .meeting-panel{background:#fff;border-radius:1rem;padding:1rem;margin:0 0 1rem;overflow-wrap:anywhere}
  .meeting-panel h2{margin:0 0 1rem;font-size:1.15rem}
  .meeting-panel form,.meeting-fields{display:grid;gap:.85rem}
  .meeting-panel label{display:grid;gap:.3rem;min-width:0}
  .meeting-panel .input{width:100%;min-width:0}
  .meeting-fields{grid-template-columns:repeat(auto-fit,minmax(min(100%,12rem),1fr))}
  .meeting-entry{border-top:1px solid #dce8e3;padding:.75rem 0}
  .meeting-entry summary{cursor:pointer;font-weight:700}
  .meeting-entry dt{font-weight:700;margin-top:.75rem}
  .meeting-entry dd{margin:0;white-space:pre-wrap}
</style>
<h1>صورت جلسه</h1>
<?php if ($canWrite): ?>
  <details class="meeting-panel"<?= $error !== '' ? ' open' : '' ?>>
    <summary>ثبت صورت جلسه</summary>
    <?php if ($error !== ''): ?><p role="alert"><?= e($error) ?></p><?php endif; ?>
    <form method="post" action="<?= e(url($route)) ?>">
      <?= csrf_field() ?>
      <div class="meeting-fields">
        <label>تاریخ برگزاری (شمسی)
          <input class="input" id="meeting-date" name="meeting_date" type="text" data-jdp data-jdp-only-date
                 autocomplete="off" value="<?= e($values['meeting_date'] ?? '') ?>" maxlength="10"
                 placeholder="انتخاب تاریخ" dir="ltr" required>
        </label>
        <label>زمان برگزاری
          <input class="input" name="meeting_time" type="time" value="<?= e($values['meeting_time'] ?? '') ?>" dir="ltr" required>
        </label>
      </div>
      <?php foreach ($fields as $key => [$label, $limit]): ?>
        <label><?= e($label) ?>
          <?php if ($key === 'subject'): ?>
            <input class="input" name="subject" maxlength="<?= $limit ?>" value="<?= e($values[$key] ?? '') ?>" required>
          <?php else: ?>
            <textarea class="input" name="<?= e($key) ?>" maxlength="<?= $limit ?>" rows="3"><?= e($values[$key] ?? '') ?></textarea>
          <?php endif; ?>
        </label>
      <?php endforeach; ?>
      <button type="submit" class="btn btn-primary">ثبت</button>
    </form>
  </details>
<?php endif; ?>
<section class="meeting-panel">
  <h2>آرشیو هفتگی</h2>
  <?php if ($weeks === []): ?>
    <p>هنوز صورت جلسه‌ای ثبت نشده است.</p>
  <?php else: ?>
    <form method="get" action="<?= e(url($route)) ?>">
      <label>هفتهٔ برگزاری
        <select class="input" name="week">
          <?php foreach ($weeks as $start): ?>
            <?php $end = meeting_minutes_week_start($start)->modify('+6 days')->format('Y-m-d'); ?>
            <option value="<?= e($start) ?>"<?= $start === $week ? ' selected' : '' ?>><?= e(to_jalali_label($start) . ' تا ' . to_jalali_label($end)) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <button type="submit" class="btn btn-outline">نمایش هفته</button>
    </form>
    <?php foreach ($minutes as $entry): ?>
      <details class="meeting-entry">
        <summary><?= e($entry['subject']) ?> · <?= e(to_jalali_label($entry['meeting_date'])) ?> · <bdi dir="ltr"><?= e(to_fa_digits(substr($entry['meeting_time'], 0, 5))) ?></bdi></summary>
        <dl>
          <?php foreach ($fields as $key => [$label]): ?>
            <?php if ($key === 'subject' || $entry[$key] === '') continue; ?>
            <dt><?= e($label) ?></dt>
            <dd><?= e($entry[$key]) ?></dd>
          <?php endforeach; ?>
        </dl>
      </details>
    <?php endforeach; ?>
  <?php endif; ?>
</section>
<?php
$renderMeetingMinutes('صورت جلسه', ob_get_clean());
