<?php
declare(strict_types=1);

/** گروه‌ها و متن چک‌لیست پذیرش. مورد سوم، توضیح مشروط است. */
function secretary_daily_task_defaults(): array
{
    return [
        ['آماده‌سازی و نظم مطب', [
            ['clean', 'اطمینان از تمیزی میز پذیرش، میزهای آشپزخانه، اتاق‌های درمان، سرویس بهداشتی و کف کلینیک.', ''],
            ['previous-files', 'اطمینان از جمع شدن پرونده‌های روز قبل.', ''],
            ['next-files', 'اطمینان از وجود پرونده‌های روز بعدی بر روی میز.', ''],
            ['water', 'گذاشتن لیوان یک‌بارمصرف و شکلات روی میز پذیرایی.', ''],
            ['file-order', 'اطمینان از به ترتیب قرار دادن پرونده‌ها که توالی شماره به‌هم نخورد.', ''],
            ['supplies', 'تهیه فهرست مایحتاج مطب و ثبت آن در سایت. در صورت ضروری بودن خرید، ضرورت آن را هنگام ثبت مشخص کنید.', ''],
            ['tissues', 'اطمینان از وجود دستمال در سرویس و اتاق‌ها و همچنین مواد شوینده و الکل.', ''],
        ]],
        ['پیام‌ها، برنامه‌ها و مراجعان', [
            ['messages', 'پاسخ‌گویی در اسرع وقت به پیام‌ها در همه پیام‌رسان‌ها و به پیام‌های رزرو نوبت و درخواست مشاوره در سایت.', ''],
            ['triage', 'چک کردن هفتگی برنامه‌های تریاژ، اطلاع به مراجعان، تعیین زمان و هماهنگی با دکتر گرانمایه برای ارجاع نوبت یک هفته بعد از تریاژ.', 'هفتگی؛ در روز بررسی برنامه انجام شود.'],
            ['new-triage-contact', 'اگر مراجع جدید تماس گرفت یا پیام داد، درباره جلسه رایگان ۲۰ دقیقه‌ای برای بررسی نیاز و ارجاع به درمانگر مناسب اطلاع دهید و در اسرع وقت به مسئول کلینیک خبر دهید تا با مراجع تماس بگیرد.', 'در صورت تماس یا پیام مراجع جدید.'],
            ['former-therapist-contact', 'اگر مراجع قبلی تماس گرفت یا پیام داد و درمانگرش دیگر با مانا همکاری نمی‌کند، در اسرع وقت مسئول کلینیک را مطلع کنید.', 'در صورت تماس یا پیام مراجع قبلی با این شرایط.'],
            ['payments', 'بررسی پرداخت مراجعان روز قبل و به‌روزرسانی پرونده نوبت در سامانه پس از پرداخت. وضعیت پرداخت‌شده را سبز و وضعیت پرداخت‌نشده را قرمز کنید.', ''],
            ['holiday', 'در روزهای تعطیل، هماهنگی و اطلاع به خانم دکتر گرانمایه.', 'فقط در روزهای تعطیل.'],
            ['full-schedule', 'در صورت لغو نوبت، در اسرع وقت نوبت جایگزین تعیین کنید.', 'در صورت لغو نوبت.'],
            ['room-conflicts', 'اطمینان از تداخل نداشتن اتاق‌ها.', ''],
            ['new-forms', 'دادن فرم به مراجعان جدید پیش از جلسه، حتی برای جلسات آنلاین.', 'در صورت وجود مراجع جدید.'],
            ['update-therapist-patient-lists', 'به‌روز نگه‌داشتن فهرست درمانگران و مراجعان، ثبت مبالغ در پنل داخلی و مشخص کردن مراجعان خارج از کشور.', ''],
            ['weekly-new-patient-report', 'تهیه گزارش هفتگی شروع و ادامه جلسات مراجعان جدید و پیگیری آن‌ها تا یک ماه پس از شروع.', 'هفتگی؛ در روز تهیه گزارش انجام شود.'],
            ['workshop-suggestions', 'ثبت پیشنهاد یا درخواست مراجعان برای گروه یا کارگاه در بخش پیشنهادات سایت.', 'در صورت دریافت پیشنهاد یا درخواست.'],
            ['record-complaints', 'ثبت شکایت یا نارضایتی مراجع یا درمانگر در بخش انتقادات سایت.', 'در صورت دریافت شکایت یا اعلام نارضایتی.'],
        ]],
        ['در طول فعالیت کلینیک', [
            ['music', 'پخش موسیقی بی‌کلام در زمان مشغول بودن اتاق‌ها.', 'هنگام مشغول بودن اتاق‌ها.'],
            ['fragrance', 'استفاده از خوشبوکننده یا عود و شمع در روزهای شلوغ.', 'در روزهای شلوغ.'],
        ]],
        ['پایان ساعت کار', [
            ['bins', 'هر شب همه سطل‌های زباله را تمیز کنید و زباله‌ها را به سطل زباله شهری منتقل کنید.', ''],
            ['lights', 'اطمینان از خاموش بودن کولر و چراغ اتاق‌ها و سرویس بعد از اتمام کار درمانگران.', ''],
            ['closing', 'پایان شب مطمئن شوید کف کلینیک عاری از زباله است و ظرف‌ها شسته شده‌اند.', ''],
        ]],
    ];
}

/** Apply saved edits without changing the keys used by daily completion records. */
function secretary_daily_task_groups(?PDO $db = null): array
{
    $groups = secretary_daily_task_defaults();
    $db = $db ?? ($GLOBALS['pdo'] ?? null);
    if (!$db instanceof PDO) {
        return $groups;
    }

    static $catalogs;
    $catalogs ??= new WeakMap();
    if (isset($catalogs[$db])) {
        return $catalogs[$db];
    }
    $db->exec("
      CREATE TABLE IF NOT EXISTS secretary_checklist_overrides (
        task_key VARCHAR(40) PRIMARY KEY,
        group_index TINYINT UNSIGNED NOT NULL,
        label VARCHAR(1000) NOT NULL,
        note VARCHAR(500) NOT NULL,
        is_removed TINYINT(1) NOT NULL DEFAULT 0
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
    $overrides = $db->query('SELECT * FROM secretary_checklist_overrides ORDER BY task_key')->fetchAll(PDO::FETCH_UNIQUE | PDO::FETCH_ASSOC);
    foreach ($groups as $index => [$title, $tasks]) {
        $groups[$index][1] = [];
        foreach ($tasks as $task) {
            $key = $task[0];
            $edit = $overrides[$key] ?? null;
            if ($edit === null) {
                $groups[$index][1][] = $task;
            } elseif (!(int) $edit['is_removed']) {
                $groups[$index][1][] = [$key, $edit['label'], $edit['note']];
            }
            unset($overrides[$key]);
        }
    }
    foreach ($overrides as $key => $edit) {
        $index = (int) $edit['group_index'];
        if (isset($groups[$index]) && !(int) $edit['is_removed']) {
            $groups[$index][1][] = [$key, $edit['label'], $edit['note']];
        }
    }

    return $catalogs[$db] = $groups;
}

/** فهرست تخت وظایف برای ذخیره و شمارش. */
function secretary_daily_task_catalog(): array
{
    $out = [];
    foreach (secretary_daily_task_groups() as $group) {
        foreach ($group[1] as $task) {
            $out[$task[0]] = $task[1];
        }
    }

    return $out;
}

function secretary_daily_task_note(string $key): string
{
    foreach (secretary_daily_task_groups() as $group) {
        foreach ($group[1] as $task) {
            if ($task[0] === $key) {
                return (string) ($task[2] ?? '');
            }
        }
    }

    return '';
}

/** نام کاربری را از دیتابیس می‌خواند تا نشست قدیمی لینک را پنهان نکند. */
function secretary_daily_tasks_identity(?array $user = null): ?array
{
    $user = $user ?? (function_exists('current_user') ? current_user() : null);
    if (!$user) {
        return null;
    }
    $id = (string) ($user['id'] ?? '');
    static $cache = [];
    if ($id !== '' && isset($cache[$id])) {
        return $cache[$id];
    }
    global $pdo;
    if ($id !== '' && ($pdo ?? null) instanceof PDO) {
        try {
            $stmt = $pdo->prepare('SELECT username, name, role FROM users WHERE id=? LIMIT 1');
            $stmt->execute([$id]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (is_array($row)) {
                if (array_key_exists('username', $row)) {
                    $user['username'] = $row['username'];
                }
                if (isset($row['name']) && (string) $row['name'] !== '') {
                    $user['name'] = $row['name'];
                }
                if (isset($row['role']) && (string) $row['role'] !== '') {
                    $user['role'] = $row['role'];
                }
                $cache[$id] = $user;
            }
        } catch (Throwable $e) {
        }
    }

    return $user;
}

function secretary_daily_tasks_can_review(?array $user = null): bool
{
    $user = secretary_daily_tasks_identity($user);
    if (!$user) {
        return false;
    }
    $username = strtolower(trim((string) ($user['username'] ?? '')));
    if ($username === 'eshahabian') {
        return true;
    }

    return function_exists('doctor_has_shiva_access') && doctor_has_shiva_access($user);
}

function secretary_checklist_can_manage(?array $user): bool
{
    if (!$user) {
        return false;
    }
    $user = secretary_daily_tasks_identity($user);
    if (empty($user['id'])) {
        return false;
    }
    if (strtolower(trim((string) ($user['username'] ?? ''))) === 'eshahabian') {
        return true;
    }
    // Verified account ID also used by the clinic Excel reports.
    return ($user['role'] ?? '') === 'DOCTOR'
        && $user['id'] === '36dfdb042124cb0a89814c30';
}

function secretary_checklist_form_html(string $returnTo, int $groupIndex, ?array $task = null): string
{
    [$key, $label, $note] = $task ?? ['', '', ''];
    ob_start();
    ?>
    <details class="rx-catalog-editor">
      <summary class="btn btn-outline btn-sm"><?= $task ? 'ویرایش' : '+ افزودن وظیفه' ?></summary>
      <form method="post" action="<?= e(url('/secretary/checklist-catalog')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="return_to" value="<?= e($returnTo) ?>">
        <?php if ($task): ?>
          <input type="hidden" name="task_key" value="<?= e($key) ?>">
        <?php else: ?>
          <input type="hidden" name="group_index" value="<?= $groupIndex ?>">
        <?php endif; ?>
        <label>متن وظیفه <textarea name="label" required maxlength="1000" rows="2"><?= e($label) ?></textarea></label>
        <label>توضیح اختیاری <input name="note" maxlength="500" value="<?= e($note) ?>"></label>
        <button class="btn btn-sm" name="operation" value="<?= $task ? 'edit' : 'add' ?>"><?= $task ? 'ذخیره تغییرات' : 'ثبت وظیفه' ?></button>
      </form>
    </details>
    <?php
    return (string) ob_get_clean();
}

function secretary_checklist_save(PDO $pdo, string $operation, string $key, string $label, string $note, string $group): void
{
    if (!in_array($operation, ['add', 'edit', 'remove'], true)) {
        throw new InvalidArgumentException('عملیات نامعتبر است.');
    }
    if ($operation !== 'remove' && ($label === '' || mb_strlen($label) > 1000 || mb_strlen($note) > 500)) {
        throw new InvalidArgumentException('متن وظیفه الزامی است و طول متن یا توضیح باید در محدوده مجاز باشد.');
    }

    $groups = secretary_daily_task_groups($pdo);
    if ($operation === 'add') {
        if (!array_key_exists($group, $groups)) {
            throw new InvalidArgumentException('بخش انتخاب‌شده معتبر نیست.');
        }
        $pdo->prepare('INSERT INTO secretary_checklist_overrides (task_key, group_index, label, note) VALUES (?,?,?,?)')
            ->execute(['custom-' . bin2hex(random_bytes(12)), (int) $group, $label, $note]);
        return;
    }

    foreach ($groups as $index => [, $tasks]) {
        foreach ($tasks as [$taskKey, $oldLabel, $oldNote]) {
            if ($taskKey !== $key) {
                continue;
            }
            if ($operation === 'remove') {
                $pdo->prepare('INSERT INTO secretary_checklist_overrides (task_key, group_index, label, note, is_removed)
                    VALUES (?,?,?,?,1) ON DUPLICATE KEY UPDATE is_removed=1')
                    ->execute([$key, $index, $oldLabel, $oldNote]);
            } else {
                $pdo->prepare('INSERT INTO secretary_checklist_overrides (task_key, group_index, label, note)
                    VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE label=VALUES(label), note=VALUES(note)')
                    ->execute([$key, $index, $label, $note]);
            }
            return;
        }
    }
    throw new InvalidArgumentException('این وظیفه دیگر در چک‌لیست وجود ندارد.');
}

function ensure_secretary_daily_tasks_schema(PDO $pdo): void
{
    static $ready = false;
    if ($ready) {
        return;
    }
    $pdo->exec("
      CREATE TABLE IF NOT EXISTS secretary_daily_tasks (
        id VARCHAR(32) PRIMARY KEY,
        user_id VARCHAR(32) NOT NULL,
        task_date DATE NOT NULL,
        task_key VARCHAR(40) NOT NULL,
        done TINYINT(1) NOT NULL DEFAULT 0,
        skipped TINYINT(1) NOT NULL DEFAULT 0,
        done_at DATETIME NULL,
        UNIQUE KEY uniq_sec_daily_task (user_id, task_date, task_key),
        INDEX idx_sec_daily_date (task_date, user_id)
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
    $keyCol = $pdo->query("SHOW COLUMNS FROM secretary_daily_tasks LIKE 'task_key'")->fetch(PDO::FETCH_ASSOC);
    $keyType = strtolower((string) ($keyCol['Type'] ?? ''));
    if ($keyType !== '' && $keyType !== 'varchar(40)') {
        $pdo->exec('ALTER TABLE secretary_daily_tasks MODIFY task_key VARCHAR(40) NOT NULL');
    }
    $skipCol = $pdo->query("SHOW COLUMNS FROM secretary_daily_tasks LIKE 'skipped'")->fetch(PDO::FETCH_ASSOC);
    if (!$skipCol) {
        $pdo->exec('ALTER TABLE secretary_daily_tasks ADD COLUMN skipped TINYINT(1) NOT NULL DEFAULT 0 AFTER done');
    }
    $legacy = [
        '01' => 'clean',
        '02' => 'previous-files',
        '03' => 'next-files',
        '04' => 'messages',
        '05' => 'water',
        '06' => 'music',
        '07' => 'triage',
        '08' => 'daily-rooms',
        '09' => 'performance',
        '10' => 'payments',
        '11' => 'mana-tomorrow',
        '12' => 'file-order',
        '13' => 'bins',
        '14' => 'lights',
        '15' => 'media',
        '16' => 'fragrance',
        '17' => 'holiday',
        '18' => 'closing',
        '19' => 'supplies',
        '20' => 'full-schedule',
        '21' => 'tissues',
        '22' => 'therapists',
        '23' => 'room-conflicts',
        '24' => 'new-forms',
    ];
    $hasLegacy = $pdo->query("SELECT 1 FROM secretary_daily_tasks WHERE task_key='01' LIMIT 1")->fetchColumn();
    if ($hasLegacy) {
        $move = $pdo->prepare('UPDATE secretary_daily_tasks SET task_key=? WHERE task_key=?');
        foreach ($legacy as $oldKey => $newKey) {
            try {
                $move->execute([$newKey, $oldKey]);
            } catch (Throwable $e) {
            }
        }
    }
    $ready = true;
}

function secretary_daily_task_weekday(string $ymd): string
{
    $ts = strtotime($ymd . ' 12:00:00');
    if (!$ts) {
        return '';
    }
    $names = ['یکشنبه', 'دوشنبه', 'سه‌شنبه', 'چهارشنبه', 'پنجشنبه', 'جمعه', 'شنبه'];

    return $names[(int) date('w', $ts)] ?? '';
}

function secretary_daily_task_date_label(string $ymd): string
{
    $day = secretary_daily_task_weekday($ymd);
    $jalali = function_exists('to_jalali_label') ? to_jalali_label($ymd) : $ymd;

    return trim($day . ' · ' . $jalali);
}

function secretary_was_present(PDO $pdo, string $userId, string $ymd): bool
{
    if ($userId === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $ymd)) {
        return false;
    }
    if (function_exists('ensure_staff_desk_schema')) {
        ensure_staff_desk_schema($pdo);
    }
    try {
        $stmt = $pdo->prepare('SELECT 1 FROM staff_shifts WHERE user_id=? AND DATE(started_at)=? LIMIT 1');
        $stmt->execute([$userId, $ymd]);

        return (bool) $stmt->fetchColumn();
    } catch (Throwable $e) {
        return false;
    }
}

/** @return list<string> Y-m-d newest first */
function secretary_presence_days(PDO $pdo, string $userId, int $limit = 45): array
{
    if ($userId === '') {
        return [];
    }
    if (function_exists('ensure_staff_desk_schema')) {
        ensure_staff_desk_schema($pdo);
    }
    try {
        $stmt = $pdo->prepare("
          SELECT DISTINCT DATE(started_at) AS day
          FROM staff_shifts
          WHERE user_id=?
          ORDER BY day DESC
          LIMIT {$limit}
        ");
        $stmt->execute([$userId]);
        $days = [];
        foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $day) {
            $day = (string) $day;
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $day)) {
                $days[] = $day;
            }
        }

        return $days;
    } catch (Throwable $e) {
        return [];
    }
}

function secretary_daily_task_can_edit(PDO $pdo, string $userId, string $ymd, bool $isSelf): bool
{
    if (!$isSelf || $ymd > date('Y-m-d')) {
        return false;
    }
    if ($ymd === date('Y-m-d')) {
        return true;
    }

    return secretary_was_present($pdo, $userId, $ymd);
}

/** @return array<string, array{done:int, done_at:?string}> */
function secretary_daily_task_states(PDO $pdo, string $userId, string $ymd): array
{
    ensure_secretary_daily_tasks_schema($pdo);
    $stmt = $pdo->prepare('SELECT task_key, done, skipped, done_at FROM secretary_daily_tasks WHERE user_id=? AND task_date=?');
    $stmt->execute([$userId, $ymd]);
    $out = [];
    foreach ($stmt->fetchAll() as $row) {
        $out[(string) $row['task_key']] = [
            'done' => (int) ($row['done'] ?? 0) === 1 ? 1 : 0,
            'skipped' => (int) ($row['skipped'] ?? 0) === 1 ? 1 : 0,
            'done_at' => $row['done_at'] !== null ? (string) $row['done_at'] : null,
        ];
    }

    return $out;
}

function secretary_daily_task_posted_mark(): string
{
    $mark = trim((string) post('status'));
    if (!in_array($mark, ['done', 'skip', 'pending'], true)) {
        $mark = post('done') === '1' ? 'done' : 'pending';
    }

    return $mark;
}

function secretary_daily_task_set(PDO $pdo, string $userId, string $ymd, string $taskKey, bool $done, string $mark = ''): ?string
{
    ensure_secretary_daily_tasks_schema($pdo);
    if (!isset(secretary_daily_task_catalog()[$taskKey])) {
        if (preg_match('/^[a-f0-9]{24}$/', $taskKey)) {
            return secretary_assigned_task_set($pdo, $userId, $ymd, $taskKey, $done, $mark);
        }
        throw new RuntimeException('این مورد در فهرست نیست.');
    }
    if (!in_array($mark, ['done', 'skip', 'pending'], true)) {
        $mark = $done ? 'done' : 'pending';
    }
    if ($mark === 'skip' && secretary_daily_task_note($taskKey) === '') {
        throw new RuntimeException('این مورد را نمی‌توان «امروز نیاز نیست» زد.');
    }
    $doneFlag = $mark === 'done' ? 1 : 0;
    $skipFlag = $mark === 'skip' ? 1 : 0;
    $doneAt = $mark === 'done' ? date('Y-m-d H:i:s') : null;
    $existing = $pdo->prepare('SELECT id FROM secretary_daily_tasks WHERE user_id=? AND task_date=? AND task_key=? LIMIT 1');
    $existing->execute([$userId, $ymd, $taskKey]);
    $id = (string) ($existing->fetchColumn() ?: '');
    if ($id === '') {
        $pdo->prepare('INSERT INTO secretary_daily_tasks (id, user_id, task_date, task_key, done, skipped, done_at) VALUES (?,?,?,?,?,?,?)')
            ->execute([cuid(), $userId, $ymd, $taskKey, $doneFlag, $skipFlag, $doneAt]);

        return $doneAt;
    }
    $pdo->prepare('UPDATE secretary_daily_tasks SET done=?, skipped=?, done_at=? WHERE id=?')
        ->execute([$doneFlag, $skipFlag, $doneAt, $id]);

    return $doneAt;
}

function secretary_daily_task_save_response(PDO $pdo, string $userId, string $ymd, string $mark, ?string $doneAt): void
{
    $progress = secretary_daily_task_progress(secretary_daily_task_states($pdo, $userId, $ymd));
    $extra = secretary_assigned_task_counts($pdo, $userId, $ymd);
    $progress['done'] += $extra['done'];
    $progress['required'] += $extra['required'];
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'ok' => true,
        'done' => $mark === 'done',
        'status' => $mark,
        'time' => ($mark === 'done' && is_string($doneAt) && $doneAt !== '') ? format_fa_time($doneAt) : '',
        'done_count' => $progress['done'],
        'skipped_count' => $progress['skipped'],
        'required' => $progress['required'],
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

function secretary_daily_task_request_is_ajax(): bool
{
    return function_exists('request_expects_json') && request_expects_json();
}

function secretary_daily_task_json_error(string $message, int $status = 400): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => false, 'error' => $message], JSON_UNESCAPED_UNICODE);
    exit;
}

function secretary_checklist_register_script(): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;
    $tag = '<script src="' . e(url('/assets/js/secretary-checklist.js')) . '?v=20261009b"></script>';
    $current = (string) ($GLOBALS['pageScripts'] ?? '');
    if (!str_contains($current, 'secretary-checklist.js')) {
        $GLOBALS['pageScripts'] = $current . $tag;
    }
}

function secretary_daily_task_progress(array $states): array
{
    $total = count(secretary_daily_task_catalog());
    $done = 0;
    $skipped = 0;
    foreach (secretary_daily_task_catalog() as $key => $_label) {
        if (!empty($states[$key]['skipped'])) {
            $skipped++;
            continue;
        }
        if (!empty($states[$key]['done'])) {
            $done++;
        }
    }

    return [
        'done' => $done,
        'total' => $total,
        'skipped' => $skipped,
        'required' => max(0, $total - $skipped),
    ];
}

/** @return list<array{id:string,name:string,username:string}> */
function secretary_daily_task_secretaries(PDO $pdo): array
{
    try {
        return $pdo->query("
          SELECT id, name, username
          FROM users
          WHERE COALESCE(is_disabled,0)=0
            AND role='SECRETARY'
          ORDER BY name ASC
        ")->fetchAll() ?: [];
    } catch (Throwable $e) {
        return [];
    }
}

function secretary_daily_task_requested_date(PDO $pdo, string $userId): string
{
    $today = date('Y-m-d');
    $requested = trim((string) ($_GET['task_date'] ?? $_GET['date'] ?? $today));
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $requested) || $requested > $today) {
        return $today;
    }
    $presence = secretary_presence_days($pdo, $userId);
    if (!in_array($requested, $presence, true) && $requested !== $today) {
        return $today;
    }

    return $requested;
}

function secretary_daily_tasks_html(
    PDO $pdo,
    array $secretary,
    string $ymd,
    bool $editable,
    string $postUrl,
    bool $startOpen = false,
    bool $showCard = true,
    string $shadowIdOverride = ''
): string {
    $states = secretary_daily_task_states($pdo, (string) ($secretary['id'] ?? ''), $ymd);
    $progress = secretary_daily_task_progress($states);
    $name = trim((string) ($secretary['name'] ?? ''));
    if ($name === '') {
        $name = (string) ($secretary['username'] ?? 'منشی');
    }
    $total = (int) $progress['total'];
    $doneCount = to_fa_digits((string) $progress['done']);
    $totalCount = to_fa_digits((string) $total);
    $dateLabel = secretary_daily_task_date_label($ymd);
    $shadowId = $shadowIdOverride !== ''
        ? $shadowIdOverride
        : 'dayshadow-' . substr(md5((string) ($secretary['id'] ?? '') . '|' . $ymd), 0, 12);
    $returnPath = parse_url($_SERVER['REQUEST_URI'] ?? '/secretary/messages', PHP_URL_PATH);
    $returnPath = is_string($returnPath) ? $returnPath : '/secretary/messages';
    if (str_contains($returnPath, 'daily-tasks')) {
        $returnPath = '/secretary/messages';
    }
    $presence = [];
    static $booted = false;
    ob_start();
    if (!$booted) {
        $booted = true;
        ?>
    <style>
      [data-dayshadow-live]{position:fixed;top:0;right:0;bottom:0;left:0;z-index:5000;display:flex;align-items:center;justify-content:center;padding:16px;background:rgba(26,46,40,.55);direction:rtl;text-align:right;font-family:Vazirmatn,Tahoma,sans-serif;box-sizing:border-box}
      [data-dayshadow] *{box-sizing:border-box}
      .dayshadow-card{width:min(42rem,calc(100vw - 32px)) !important;max-width:42rem !important;max-height:calc(100vh - 32px);display:flex;flex-direction:column;overflow:hidden;background:#fff;color:#1a2e28;border:1px solid #d5e0da;border-radius:16px;direction:rtl;text-align:right;position:relative;box-shadow:0 18px 50px rgba(26,46,40,.28)}
      .dayshadow-x{position:absolute;top:8px;left:8px;width:36px;height:36px;border:0;border-radius:999px;background:transparent;font-size:24px;line-height:1;cursor:pointer;color:#5a6f66}
      .dayshadow-head{padding:16px 18px 10px 48px;border-bottom:1px solid #d5e0da;direction:rtl;text-align:right}
      .dayshadow-head h2{margin:0 0 12px;font-size:1.15rem;font-family:Vazirmatn,Tahoma,sans-serif}
      .dayshadow-meta{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px;margin:0;direction:rtl;text-align:right}
      .dayshadow-meta div{min-width:0}
      .dayshadow-meta dt{margin:0;font-size:.78rem;color:#5a6f66;font-weight:500}
      .dayshadow-meta dd{margin:4px 0 0;font-weight:700;line-height:1.55}
      .dayshadow-scroll{overflow-x:hidden;overflow-y:auto;max-height:calc(100vh - 220px);padding:12px 14px 20px;direction:rtl;text-align:right}
      .dayshadow-row{display:block;margin:0 0 8px;padding:10px 12px;border:1px solid #d5e0da;border-radius:12px;background:#f7f5f0;direction:rtl;text-align:right;line-height:1.75}
      .dayshadow-row.is-done{background:#e8f6ee;border-color:#b7e0c6}
      .dayshadow-row form,.dayshadow-row label{display:flex;direction:rtl;text-align:right;gap:8px;align-items:flex-start;margin:0;width:100%;cursor:pointer;font-family:Vazirmatn,Tahoma,sans-serif}
      .dayshadow-row input{margin-top:6px;width:18px;height:18px;flex:none}
      .dayshadow-row b{flex:none;min-width:1.7rem}
      .dayshadow-row span{flex:1;text-align:right}
      .dayshadow-row small{display:block;margin:6px 26px 0 0;color:#1f6b45;font-size:.82rem;font-weight:700}
      .dayshadow-row small[hidden]{display:none}
      @media (max-width:640px){.dayshadow-meta{grid-template-columns:1fr}}
    </style>
    <script>
    (function(){
      if (window.__dayshadow) return;
      window.__dayshadow = true;
      function closeLive(root){ if (root && root.parentNode) root.parentNode.removeChild(root); }
      document.addEventListener("click", function(e){
        var open = e.target.closest ? e.target.closest("[data-dayshadow-open]") : null;
        if (open) {
          if (e.preventDefault) e.preventDefault();
          var id = open.getAttribute("data-dayshadow-open");
          var live = document.getElementById(id + "-live");
          if (live) { closeLive(live); return; }
          var tpl = document.getElementById(id);
          if (!tpl) return;
          live = document.createElement("div");
          live.id = id + "-live";
          live.setAttribute("data-dayshadow-live", "1");
          live.style.cssText = "position:fixed;top:0;right:0;bottom:0;left:0;z-index:5000;display:flex;align-items:center;justify-content:center;padding:16px;background:rgba(26,46,40,.55);direction:rtl;text-align:right;font-family:Vazirmatn,Tahoma,sans-serif";
          if (tpl.content) live.appendChild(tpl.content.cloneNode(true));
          document.body.appendChild(live);
          return;
        }
        var close = e.target.closest ? e.target.closest("[data-dayshadow-close]") : null;
        if (close) {
          closeLive(close.closest("[data-dayshadow-live]"));
          return;
        }
        if (e.target && e.target.getAttribute && e.target.getAttribute("data-dayshadow-live")) closeLive(e.target);
      }, true);
      document.addEventListener("change", function(e){
        var input = e.target;
        if (!input || !input.form || !input.form.classList || !input.form.classList.contains("daytask-form")) return;
        var form = input.form;
        var data = new FormData(form);
        data.set("done", input.checked ? "1" : "0");
        var row = form.closest(".dayshadow-row");
        fetch(form.action, {method:"POST", body:data, credentials:"same-origin", headers:{"X-Requested-With":"XMLHttpRequest","Accept":"application/json"}})
          .then(function(r){ if (!r.ok) throw new Error(); return r.json(); })
          .then(function(res){
            if (row) row.classList.toggle("is-done", !!input.checked);
            var time = row ? row.querySelector(".daytask-time") : null;
            if (time) {
              if (input.checked && res && res.time) {
                time.hidden = false;
                time.textContent = "ساعت تیک: " + res.time;
              } else {
                time.hidden = true;
                time.textContent = "";
              }
            }
          })
          .catch(function(){ input.checked = !input.checked; });
      });
    })();
    </script>
        <?php
    }
    ?>
    <?php if ($showCard): ?>
    <article class="panel" style="margin-top:1rem;direction:rtl;text-align:right">
      <div style="display:flex;flex-wrap:wrap;gap:12px;align-items:center;justify-content:space-between;direction:rtl">
        <div>
          <strong><?= e($name) ?></strong>
          <span class="muted" style="display:block"><?= e($dateLabel) ?></span>
          <span style="display:block">انجام‌شده: <?= e($doneCount) ?> · همهٔ کارها: <?= e($totalCount) ?></span>
        </div>
        <button type="button" class="btn btn-primary btn-sm" data-dayshadow-open="<?= e($shadowId) ?>">باز کردن فهرست</button>
      </div>
    </article>
    <?php endif; ?>
    <template id="<?= e($shadowId) ?>">
      <div class="dayshadow-card" role="dialog" aria-modal="true" aria-label="لیست انجام کارهای روزانه" dir="rtl">
        <button type="button" class="dayshadow-x" data-dayshadow-close aria-label="بستن">×</button>
        <div class="dayshadow-head">
          <h2>لیست انجام کارهای روزانه</h2>
          <?php if (!$showCard && count($presence) > 1): ?>
            <form method="get" action="" style="margin:0 0 10px">
              <input type="hidden" name="open_tasks" value="1">
              <select class="input" name="task_date" onchange="this.form.submit()" style="max-width:16rem">
                <?php foreach ($presence as $day): ?>
                  <option value="<?= e($day) ?>"<?= $day === $ymd ? ' selected' : '' ?>><?= e(secretary_daily_task_date_label($day)) ?></option>
                <?php endforeach; ?>
              </select>
            </form>
          <?php endif; ?>
          <dl class="dayshadow-meta">
            <div><dt>نام و نام خانوادگی</dt><dd><?= e($name) ?></dd></div>
            <div><dt>روز و تاریخ</dt><dd><?= e($dateLabel) ?></dd></div>
            <div><dt>انجام‌شده</dt><dd><?= e($doneCount) ?></dd></div>
            <div><dt>تعداد کارها</dt><dd><?= e($totalCount) ?></dd></div>
          </dl>
        </div>
        <div class="dayshadow-scroll" dir="rtl">
          <?php $n = 0; foreach (secretary_daily_task_catalog() as $key => $label): ?>
            <?php
              $n++;
              $checked = !empty($states[$key]['done']);
              $doneAt = (string) ($states[$key]['done_at'] ?? '');
            ?>
            <div class="dayshadow-row<?= $checked ? ' is-done' : '' ?>">
              <?php if ($editable): ?>
                <form class="daytask-form" method="post" action="<?= e($postUrl) ?>" onsubmit="return false">
                  <?= csrf_field() ?>
                  <input type="hidden" name="task_date" value="<?= e($ymd) ?>">
                  <input type="hidden" name="task_key" value="<?= e($key) ?>">
                  <input type="hidden" name="return_to" value="<?= e($returnPath) ?>">
                  <input type="hidden" name="done" value="0">
                  <label>
                    <input type="checkbox" name="done" value="1"<?= $checked ? ' checked' : '' ?>>
                    <b><?= e(to_fa_digits((string) $n)) ?></b>
                    <span><?= e($label) ?></span>
                  </label>
                </form>
              <?php else: ?>
                <label>
                  <input type="checkbox" disabled<?= $checked ? ' checked' : '' ?>>
                  <b><?= e(to_fa_digits((string) $n)) ?></b>
                  <span><?= e($label) ?></span>
                </label>
              <?php endif; ?>
              <small class="daytask-time"<?= ($checked && $doneAt !== '') ? '' : ' hidden' ?>><?= ($checked && $doneAt !== '') ? 'ساعت تیک: ' . e(format_fa_time($doneAt)) : '' ?></small>
            </div>
          <?php endforeach; ?>
          <p style="margin:8px 0 0;text-align:center;color:#5a6f66;font-size:.85rem">پایان فهرست · <?= e($totalCount) ?> کار</p>
        </div>
      </div>
    </template>
    <?php if ($startOpen): ?>
    <script>
    document.addEventListener("DOMContentLoaded", function(){
      var btn = document.querySelector("[data-dayshadow-open=\"<?= e($shadowId) ?>\"]");
      if (btn) btn.click();
    });
    </script>
    <?php endif; ?>
    <?php
    return (string) ob_get_clean();
}

function secretary_daily_tasks_page_html(PDO $pdo, array $secretary, string $ymd, bool $editable, string $postUrl): string
{
    return secretary_daily_tasks_sheet_html($pdo, $secretary, $ymd, $editable, $postUrl);
}

function secretary_daily_tasks_sheet_html(PDO $pdo, array $secretary, string $ymd, bool $editable, string $postUrl): string
{
    try {
        $states = secretary_daily_task_states($pdo, (string) ($secretary['id'] ?? ''), $ymd);
    } catch (Throwable $e) {
        $states = [];
    }
    $progress = secretary_daily_task_progress($states);
    $name = trim((string) ($secretary['name'] ?? ''));
    if ($name === '') {
        $name = (string) ($secretary['username'] ?? 'منشی');
    }
    $doneCount = to_fa_digits((string) $progress['done']);
    $totalCount = to_fa_digits((string) $progress['total']);
    $dateLabel = secretary_daily_task_date_label($ymd);
    ob_start();
    ?>
    <div style="max-width:42rem;margin:0 auto;background:#fff;color:#1a2e28;border:1px solid #d5e0da;border-radius:16px;box-shadow:0 18px 50px rgba(26,46,40,.18);direction:rtl;text-align:right;overflow:hidden">
      <div style="padding:16px 18px 10px;border-bottom:1px solid #d5e0da">
        <h1 style="margin:0 0 12px;font-size:1.15rem">لیست انجام کارهای روزانه</h1>
        <p style="margin:0;line-height:1.7"><b><?= e($name) ?></b><br><?= e($dateLabel) ?><br>انجام‌شده <span id="day-sheet-done"><?= e($doneCount) ?></span> از <?= e($totalCount) ?></p>
      </div>
      <div style="padding:12px 14px 20px">
        <?php $n = 0; foreach (secretary_daily_task_catalog() as $key => $label): ?>
          <?php
            $n++;
            $checked = !empty($states[$key]['done']);
            $doneAt = (string) ($states[$key]['done_at'] ?? '');
            $timeLabel = ($checked && $doneAt !== '') ? format_fa_time($doneAt) : '';
          ?>
          <div data-day-row style="margin:0 0 8px;padding:10px 12px;border:1px solid <?= $checked ? '#b7e0c6' : '#d5e0da' ?>;border-radius:12px;background:<?= $checked ? '#e8f6ee' : '#f7f5f0' ?>;line-height:1.75">
            <?php if ($editable): ?>
              <form class="daytask-form" method="post" action="<?= e($postUrl) ?>" onsubmit="return false" style="margin:0">
                <?= csrf_field() ?>
                <input type="hidden" name="task_date" value="<?= e($ymd) ?>">
                <input type="hidden" name="task_key" value="<?= e($key) ?>">
                <input type="hidden" name="done" value="0">
                <label style="display:flex;gap:10px;align-items:flex-start;cursor:pointer">
                  <input type="checkbox" name="done" value="1" style="margin-top:6px;width:18px;height:18px;flex:none"<?= $checked ? ' checked' : '' ?>>
                  <span style="flex:1;min-width:0">
                    <span style="display:block"><b><?= e(to_fa_digits((string) $n)) ?></b> <?= e($label) ?></span>
                    <small class="daytask-time" style="display:<?= $timeLabel === '' ? 'none' : 'block' ?>;margin-top:4px;color:#1f6b45;font-size:.82rem;font-weight:700"><?= $timeLabel !== '' ? 'ساعت تیک: ' . e($timeLabel) : '' ?></small>
                  </span>
                </label>
              </form>
            <?php else: ?>
              <label style="display:flex;gap:10px;align-items:flex-start">
                <input type="checkbox" disabled style="margin-top:6px;width:18px;height:18px;flex:none"<?= $checked ? ' checked' : '' ?>>
                <span style="flex:1;min-width:0">
                  <span style="display:block"><b><?= e(to_fa_digits((string) $n)) ?></b> <?= e($label) ?></span>
                  <?php if ($timeLabel !== ''): ?><small style="display:block;margin-top:4px;color:#1f6b45;font-size:.82rem;font-weight:700">ساعت تیک: <?= e($timeLabel) ?></small><?php endif; ?>
                </span>
              </label>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
    <?php if ($editable): ?>
    <script>
    (function(){
      function faDigits(n){ return String(n).replace(/\d/g, function(d){ return "۰۱۲۳۴۵۶۷۸۹"[d]; }); }
      document.addEventListener("change", function(e){
        var input = e.target;
        if (!input || !input.form || !input.form.classList || !input.form.classList.contains("daytask-form")) return;
        var form = input.form;
        var data = new FormData(form);
        data.set("done", input.checked ? "1" : "0");
        var row = form.closest("[data-day-row]");
        var time = form.querySelector(".daytask-time");
        fetch(form.action, {method:"POST", body:data, credentials:"same-origin", headers:{"X-Requested-With":"XMLHttpRequest","Accept":"application/json"}})
          .then(function(r){ if (!r.ok) throw new Error(); return r.json(); })
          .then(function(res){
            var on = !!input.checked && !!(res && res.time);
            if (row) {
              row.style.background = on ? "#e8f6ee" : "#f7f5f0";
              row.style.borderColor = on ? "#b7e0c6" : "#d5e0da";
            }
            if (time) {
              time.style.display = on ? "block" : "none";
              time.textContent = on ? "ساعت تیک: " + res.time : "";
            }
            var count = document.getElementById("day-sheet-done");
            if (count) count.textContent = faDigits(document.querySelectorAll('.daytask-form input[type="checkbox"]:checked').length);
          })
          .catch(function(){ input.checked = !input.checked; });
      });
    })();
    </script>
    <?php endif; ?>
    <?php
    return (string) ob_get_clean();
}
function secretary_daily_tasks_table_html(
    PDO $pdo,
    array $secretary,
    string $ymd,
    bool $editable,
    string $postUrl,
    bool $showDate = true,
    string $catalogReturnTo = ''
): string {
    $userId = (string) ($secretary['id'] ?? '');
    try {
        $states = $userId !== '' ? secretary_daily_task_states($pdo, $userId, $ymd) : [];
    } catch (Throwable $e) {
        $states = [];
    }
    $progress = secretary_daily_task_progress($states);
    $name = trim((string) ($secretary['name'] ?? ''));
    if ($name === '') {
        $name = (string) ($secretary['username'] ?? '');
    }
    $extraRows = $userId !== '' ? secretary_assigned_tasks_for($pdo, $userId, $ymd) : [];
    $extraDone = 0;
    foreach ($extraRows as $extraRow) {
        if ((int) ($extraRow['done'] ?? 0) === 1) {
            $extraDone++;
        }
    }
    $progress['done'] += $extraDone;
    $progress['required'] = (int) ($progress['required'] ?? $progress['total']) + count($extraRows);
    $required = (int) $progress['required'];
    $skipped = (int) ($progress['skipped'] ?? 0);
    $summary = to_fa_digits((string) $progress['done']) . ' از ' . to_fa_digits((string) $required) . ' کار انجام شده';
    if ($skipped > 0) {
        $summary .= ' · ' . to_fa_digits((string) $skipped) . ' مورد امروز نیاز نیست';
    }
    $dateLabel = secretary_daily_task_date_label($ymd);
    $live = $editable && $postUrl !== '' && $userId !== '';
    $canManageCatalog = $catalogReturnTo !== '' && secretary_checklist_can_manage(current_user());
    static $booted = false;
    ob_start();
    if (!$booted) {
        $booted = true;
        ?>
    <style>
      .rx-sheet{margin-top:.85rem;direction:rtl;text-align:right}
      .rx-head{display:flex;flex-wrap:wrap;gap:.35rem .8rem;align-items:center;margin:0 0 .55rem;line-height:1.6}
      .rx-progress{display:block;width:100%;height:16px;margin:0 0 .45rem;accent-color:#16836d}
      .rx-summary{margin:0 0 .8rem;color:#627872}
      .rx-group{background:#fff;border:1px solid #dce7e3;border-radius:16px;padding:14px 16px;margin:0 0 12px}
      .rx-group h2{font-size:1.02rem;margin:0 0 .15rem}
      .rx-item{padding:12px 0;border-bottom:1px solid #eef2f0}
      .rx-item:last-child{border-bottom:0}
      .rx-task{display:flex;align-items:flex-start;gap:12px;margin:0;cursor:pointer}
      .rx-task input{width:22px;height:22px;flex:none;margin-top:6px;accent-color:#16836d}
      .rx-title{flex:1;min-width:0;white-space:pre-wrap;overflow-wrap:anywhere}
      .rx-item.is-done .rx-title{text-decoration:line-through;color:#72857e}
      .rx-note,.rx-time,.rx-skip{display:block;margin:2px 34px 0 0;color:#6b827a;font-size:.82rem}
      .rx-skip input{width:15px;height:15px;vertical-align:middle;accent-color:#16836d}
      .rx-sheet.is-locked .rx-task,.rx-sheet.is-locked .rx-skip{cursor:default}
      .rx-error{margin:0 0 .7rem;color:#b42318;font-size:.9rem}
      .rx-error[hidden]{display:none}
      .rx-item-heading{display:flex;align-items:flex-start;gap:.5rem;flex-wrap:wrap}
      .rx-item-heading .rx-task{flex:1 1 13rem}
      .rx-catalog-actions{display:flex;gap:.35rem;align-items:flex-start}
      .rx-catalog-actions form{margin:0}
      .rx-catalog-editor summary{display:inline-flex;cursor:pointer}
      .rx-catalog-editor form{display:grid;gap:.5rem;margin:.5rem 0;max-width:26rem}
      .rx-catalog-editor textarea,.rx-catalog-editor input:not([type=hidden]){display:block;width:100%}
      .rx-catalog-add{margin-top:.6rem}
      @media print{.rx-catalog-actions,.rx-catalog-add{display:none}}
    </style>
        <?php
    }
    secretary_checklist_register_script();
    ?>
    <section class="rx-sheet<?= $live ? '' : ' is-locked' ?>" data-rx-sheet<?= $live ? ' data-rx-live="1" data-rx-url="' . e($postUrl) . '"' : '' ?>>
      <?php if ($live): ?>
        <input type="hidden" data-rx-csrf value="<?= e(csrf_token()) ?>">
      <?php endif; ?>
      <div class="rx-head">
        <?php if ($name !== ''): ?><strong><?= e($name) ?></strong><?php endif; ?>
        <?php if ($showDate): ?><span><?= e($dateLabel) ?></span><?php endif; ?>
      </div>
      <progress class="rx-progress" data-rx-progress max="<?= $required > 0 ? $required : 1 ?>" value="<?= (int) $progress['done'] ?>"></progress>
      <p class="rx-summary" data-rx-summary><?= e($summary) ?></p>
      <p class="rx-error" data-rx-error role="alert" hidden></p>
      <?php foreach (secretary_daily_task_groups($pdo) as $groupIndex => $group): ?>
        <?php if (!$group[1] && !$canManageCatalog) continue; ?>
        <section class="rx-group">
          <h2><?= e($group[0]) ?></h2>
          <?php foreach ($group[1] as $task): ?>
            <?php
              $key = $task[0];
              $label = $task[1];
              $note = (string) ($task[2] ?? '');
              $checked = !empty($states[$key]['done']);
              $isSkip = $note !== '' && !empty($states[$key]['skipped']);
              $doneAt = (string) ($states[$key]['done_at'] ?? '');
              $timeLabel = ($checked && $doneAt !== '') ? format_fa_time($doneAt) : '';
            ?>
            <article class="rx-item<?= $checked ? ' is-done' : '' ?><?= $isSkip ? ' is-skip' : '' ?>" data-rx-item data-rx-key="<?= e($key) ?>" data-rx-date="<?= e($ymd) ?>">
              <div class="rx-item-heading">
              <label class="rx-task">
                <input type="checkbox" data-rx-done data-rx-was="<?= $checked ? '1' : '0' ?>"<?= $checked ? ' checked' : '' ?><?= (!$live || $isSkip) ? ' disabled' : '' ?>>
                <span class="rx-title"><?= e($label) ?></span>
              </label>
              <?php if ($canManageCatalog): ?>
                <div class="rx-catalog-actions">
                  <?= secretary_checklist_form_html($catalogReturnTo, $groupIndex, [$key, $label, $note]) ?>
                  <form method="post" action="<?= e(url('/secretary/checklist-catalog')) ?>"
                        onsubmit="return confirm('این وظیفه از چک‌لیست همه منشی‌ها حذف شود؟')">
                    <?= csrf_field() ?>
                    <input type="hidden" name="return_to" value="<?= e($catalogReturnTo) ?>">
                    <input type="hidden" name="task_key" value="<?= e($key) ?>">
                    <button class="btn btn-outline btn-sm" name="operation" value="remove">حذف</button>
                  </form>
                </div>
              <?php endif; ?>
              </div>
              <?php if ($note !== ''): ?><small class="rx-note"><?= e($note) ?></small><?php endif; ?>
              <small class="rx-time" data-rx-time><?= e($timeLabel) ?></small>
              <?php if ($note !== ''): ?>
                <label class="rx-skip">
                  <input type="checkbox" data-rx-skip data-rx-was="<?= $isSkip ? '1' : '0' ?>"<?= $isSkip ? ' checked' : '' ?><?= $live ? '' : ' disabled' ?>>
                  امروز نیاز نیست
                </label>
              <?php endif; ?>
            </article>
          <?php endforeach; ?>
          <?php if ($canManageCatalog): ?>
            <div class="rx-catalog-add"><?= secretary_checklist_form_html($catalogReturnTo, $groupIndex) ?></div>
          <?php endif; ?>
        </section>
      <?php endforeach; ?>
      <?php if ($extraRows !== []): ?>
        <section class="rx-group">
          <h2>کارهای اضافه‌شده</h2>
          <?php foreach ($extraRows as $extraRow): ?>
            <?php
              $key = (string) ($extraRow['id'] ?? '');
              $label = (string) ($extraRow['body'] ?? '');
              $checked = (int) ($extraRow['done'] ?? 0) === 1;
              $doneAt = (string) ($extraRow['done_at'] ?? '');
              $timeLabel = ($checked && $doneAt !== '') ? format_fa_time($doneAt) : '';
              $creator = trim((string) ($extraRow['creator_name'] ?? ''));
            ?>
            <article class="rx-item<?= $checked ? ' is-done' : '' ?>" data-rx-item data-rx-key="<?= e($key) ?>" data-rx-date="<?= e($ymd) ?>">
              <label class="rx-task">
                <input type="checkbox" data-rx-done data-rx-was="<?= $checked ? '1' : '0' ?>"<?= $checked ? ' checked' : '' ?><?= $live ? '' : ' disabled' ?>>
                <span class="rx-title"><?= e($label) ?></span>
              </label>
              <?php if ($creator !== ''): ?><small class="rx-note"><?= e('از طرف ' . $creator) ?></small><?php endif; ?>
              <small class="rx-time" data-rx-time><?= e($timeLabel) ?></small>
            </article>
          <?php endforeach; ?>
        </section>
      <?php endif; ?>
    </section>
    <?php
    return (string) ob_get_clean();
}

function secretary_daily_tasks_fragment(PDO $pdo, array $secretary, string $ymd, bool $editable, string $postUrl): string
{
    $states = secretary_daily_task_states($pdo, (string) ($secretary['id'] ?? ''), $ymd);
    $progress = secretary_daily_task_progress($states);
    $name = trim((string) ($secretary['name'] ?? ''));
    if ($name === '') {
        $name = (string) ($secretary['username'] ?? 'منشی');
    }
    $doneCount = to_fa_digits((string) $progress['done']);
    $totalCount = to_fa_digits((string) $progress['total']);
    $dateLabel = secretary_daily_task_date_label($ymd);
    ob_start();
    ?>
    <button type="button" data-daytasks-close aria-label="بستن" style="position:absolute;top:8px;left:8px;width:36px;height:36px;border:0;background:transparent;font-size:24px;cursor:pointer">×</button>
    <h2 style="margin:0 0 12px;font-size:1.15rem">لیست انجام کارهای روزانه</h2>
    <p style="margin:0 0 12px;line-height:1.6"><b><?= e($name) ?></b><br><?= e($dateLabel) ?><br>انجام‌شده <?= e($doneCount) ?> از <?= e($totalCount) ?></p>
    <?php $n = 0; foreach (secretary_daily_task_catalog() as $key => $label): ?>
      <?php
        $n++;
        $checked = !empty($states[$key]['done']);
        $doneAt = (string) ($states[$key]['done_at'] ?? '');
        $timeLabel = ($checked && $doneAt !== '') ? format_fa_time($doneAt) : '';
      ?>
      <div class="dayshadow-row<?= $checked ? ' is-done' : '' ?>" style="margin:0 0 8px;padding:10px 12px;border:1px solid #d5e0da;border-radius:12px;background:<?= $checked ? '#e8f6ee' : '#f7f5f0' ?>;line-height:1.75">
        <?php if ($editable): ?>
          <form class="daytask-form" method="post" action="<?= e($postUrl) ?>" onsubmit="return false" style="margin:0">
            <?= csrf_field() ?>
            <input type="hidden" name="task_date" value="<?= e($ymd) ?>">
            <input type="hidden" name="task_key" value="<?= e($key) ?>">
            <input type="hidden" name="done" value="0">
            <label style="display:flex;gap:8px;align-items:flex-start;cursor:pointer">
              <input type="checkbox" name="done" value="1"<?= $checked ? ' checked' : '' ?>>
              <span>
                <b><?= e(to_fa_digits((string) $n)) ?></b>
                <?= e($label) ?>
                <small class="daytask-time" style="display:<?= $timeLabel === '' ? 'none' : 'block' ?>;margin-top:4px;color:#1f6b45;font-weight:700"><?= $timeLabel !== '' ? 'ساعت تیک: ' . e($timeLabel) : '' ?></small>
              </span>
            </label>
          </form>
        <?php else: ?>
          <label style="display:flex;gap:8px;align-items:flex-start">
            <input type="checkbox" disabled<?= $checked ? ' checked' : '' ?>>
            <span>
              <b><?= e(to_fa_digits((string) $n)) ?></b>
              <?= e($label) ?>
              <?php if ($timeLabel !== ''): ?><small class="daytask-time" style="display:block;margin-top:4px;color:#1f6b45;font-weight:700">ساعت تیک: <?= e($timeLabel) ?></small><?php endif; ?>
            </span>
          </label>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
    <?php
    return (string) ob_get_clean();
}

function secretary_receives_extra_tasks(array $sec): bool
{
    $haystack = trim((string) ($sec['name'] ?? '') . ' ' . (string) ($sec['username'] ?? ''));

    return str_contains($haystack, 'شیرخدایی') || str_contains($haystack, 'مرادی');
}

function secretary_assigned_tasks_can_give(?array $user = null): bool
{
    $user = secretary_daily_tasks_identity($user);
    if (!$user) {
        return false;
    }
    if ((!function_exists('doctor_is_shiva') || !function_exists('doctor_is_garsichi')) && is_file(__DIR__ . '/doctor_profile_fields.php')) {
        require_once __DIR__ . '/doctor_profile_fields.php';
    }

    return (function_exists('doctor_is_shiva') && doctor_is_shiva($user))
        || (function_exists('doctor_is_garsichi') && doctor_is_garsichi($user));
}

function ensure_secretary_assigned_tasks_schema(PDO $pdo): void
{
    static $ready = false;
    if ($ready) {
        return;
    }
    $pdo->exec("
      CREATE TABLE IF NOT EXISTS secretary_assigned_tasks (
        id VARCHAR(32) NOT NULL PRIMARY KEY,
        user_id VARCHAR(32) NOT NULL,
        task_date DATE NOT NULL,
        body VARCHAR(500) NOT NULL,
        created_by VARCHAR(32) NOT NULL,
        created_at DATETIME NOT NULL,
        done TINYINT(1) NOT NULL DEFAULT 0,
        done_at DATETIME NULL,
        INDEX idx_sec_assigned_day (user_id, task_date)
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
    $ready = true;
}

/** @return list<array<string, mixed>> */
function secretary_assigned_tasks_for(PDO $pdo, string $userId, string $ymd): array
{
    if ($userId === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $ymd)) {
        return [];
    }
    ensure_secretary_assigned_tasks_schema($pdo);
    $stmt = $pdo->prepare('
      SELECT t.id, t.body, t.created_by, t.created_at, t.done, t.done_at, u.name AS creator_name
      FROM secretary_assigned_tasks t
      LEFT JOIN users u ON u.id = t.created_by
      WHERE t.user_id = ? AND t.task_date = ?
      ORDER BY t.created_at ASC, t.id ASC
    ');
    $stmt->execute([$userId, $ymd]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    return is_array($rows) ? $rows : [];
}

/** @return array{done:int,required:int} */
function secretary_assigned_task_counts(PDO $pdo, string $userId, string $ymd): array
{
    $done = 0;
    $rows = secretary_assigned_tasks_for($pdo, $userId, $ymd);
    foreach ($rows as $row) {
        if ((int) ($row['done'] ?? 0) === 1) {
            $done++;
        }
    }

    return ['done' => $done, 'required' => count($rows)];
}

function secretary_assigned_task_set(PDO $pdo, string $userId, string $ymd, string $taskId, bool $done, string $mark = ''): ?string
{
    ensure_secretary_assigned_tasks_schema($pdo);
    if ($mark === 'skip') {
        throw new RuntimeException('این کار فقط انجام‌شده یا انجام‌نشده است.');
    }
    if (!preg_match('/^[a-f0-9]{24}$/', $taskId)) {
        throw new RuntimeException('این کار پیدا نشد.');
    }
    $stmt = $pdo->prepare('SELECT task_date, user_id FROM secretary_assigned_tasks WHERE id=? LIMIT 1');
    $stmt->execute([$taskId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row || (string) ($row['user_id'] ?? '') !== $userId || (string) ($row['task_date'] ?? '') !== $ymd) {
        throw new RuntimeException('این کار پیدا نشد.');
    }
    $doneAt = ($mark === 'done' || $done) && $mark !== 'pending' ? date('Y-m-d H:i:s') : null;
    if ($mark === 'pending') {
        $doneAt = null;
    }
    $pdo->prepare('UPDATE secretary_assigned_tasks SET done=?, done_at=? WHERE id=? AND user_id=? AND task_date=?')
        ->execute([$doneAt !== null ? 1 : 0, $doneAt, $taskId, $userId, $ymd]);

    return $doneAt;
}

function secretary_assigned_task_safe_return(string $raw, string $fallback): string
{
    $raw = trim($raw);
    if ($raw === '' || !str_starts_with($raw, '/') || str_contains($raw, '://') || str_contains($raw, '\\') || str_contains($raw, "\n")) {
        return $fallback;
    }
    $path = (string) (parse_url($raw, PHP_URL_PATH) ?: '');
    $allowed = ['/doctor/secretary-tasks', '/admin/secretary-tasks', '/secretary/secretary-tasks', '/app/checklist'];
    foreach ($allowed as $prefix) {
        if ($path === $prefix) {
            return $raw;
        }
    }

    return $fallback;
}

function secretary_task_lines_register_script(): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;
    $tag = '<script src="' . e(url('/assets/js/task-lines.js')) . '?v=20261011b"></script>';
    $current = (string) ($GLOBALS['pageScripts'] ?? '');
    if (!str_contains($current, 'task-lines.js')) {
        $GLOBALS['pageScripts'] = $current . $tag;
    }
}

function secretary_assigned_task_composer_html(
    string $postUrl,
    string $ymd,
    array $secretaries,
    string $selectedId,
    string $returnPath
): string {
    $choices = [];
    foreach ($secretaries as $sec) {
        if (!is_array($sec)) {
            continue;
        }
        if (!secretary_receives_extra_tasks($sec)) {
            continue;
        }
        $id = (string) ($sec['id'] ?? '');
        if ($id === '') {
            continue;
        }
        $label = trim((string) ($sec['name'] ?? ''));
        if ($label === '') {
            $label = trim((string) ($sec['username'] ?? ''));
        }
        if ($label === '') {
            $label = 'منشی';
        }
        $choices[] = ['id' => $id, 'name' => $label];
    }
    if ($choices === []) {
        return '';
    }
    secretary_task_lines_register_script();
    $picked = $selectedId;
    if ($picked !== 'all') {
        $known = array_column($choices, 'id');
        if (!in_array($picked, $known, true)) {
            $picked = $choices[0]['id'];
        }
    }
    ob_start();
    ?>
    <form class="form-stack panel" method="post" action="<?= e($postUrl) ?>" data-task-composer style="margin-top:1rem">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="create">
      <input type="hidden" name="task_date" value="<?= e($ymd) ?>">
      <input type="hidden" name="return" value="<?= e($returnPath) ?>">
      <p style="margin:0;font-weight:700">تسک جدید برای منشی</p>
      <?php if (count($choices) > 1): ?>
        <div>
          <label class="label" for="assigned-secretary">منشی</label>
          <select class="input" id="assigned-secretary" name="secretary_id">
            <option value="all"<?= $picked === 'all' ? ' selected' : '' ?>>هر دو منشی</option>
            <?php foreach ($choices as $choice): ?>
              <option value="<?= e($choice['id']) ?>"<?= $choice['id'] === $picked ? ' selected' : '' ?>><?= e($choice['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      <?php else: ?>
        <input type="hidden" name="secretary_id" value="<?= e($choices[0]['id']) ?>">
      <?php endif; ?>
      <div>
        <label class="label" for="assigned-task-body">متن کار</label>
        <textarea class="input" id="assigned-task-body" name="body" maxlength="500" rows="4" data-task-line autocomplete="off" placeholder="کل کار در همین کادر می‌ماند؛ اینتر خط جدید همان کار است" style="min-height:6.5rem;resize:vertical;line-height:1.75"></textarea>
      </div>
      <button class="btn btn-primary" type="submit" style="justify-self:start">فرستادن کار</button>
    </form>
    <?php
    return (string) ob_get_clean();
}

function secretary_assigned_tasks_handle_create(PDO $pdo, array $user, string $fallbackReturn): void
{
    csrf_verify();
    $ymd = trim((string) post('task_date'));
    $safeDate = (preg_match('/^\d{4}-\d{2}-\d{2}$/', $ymd) && $ymd <= date('Y-m-d')) ? $ymd : date('Y-m-d');
    $back = secretary_assigned_task_safe_return((string) post('return'), $fallbackReturn);
    if (!str_contains($back, 'date=')) {
        $join = str_contains($back, '?') ? '&' : '?';
        $back .= $join . 'date=' . rawurlencode($safeDate);
    }
    $fail = static function (string $message) use ($back): never {
        flash_set('error', $message);
        redirect($back);
    };
    if (!secretary_assigned_tasks_can_give($user)) {
        $fail('تسک جدید برای منشی‌ها فقط از طرف دکتر عطیه گارسچی و دکتر شیوا گرانمایه‌پور ثبت می‌شود.');
    }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $ymd) || $ymd > date('Y-m-d')) {
        $fail('تاریخ این فهرست معتبر نیست.');
    }
    $secretaries = secretary_daily_task_secretaries($pdo);
    $allowed = [];
    foreach ($secretaries as $sec) {
        if (!secretary_receives_extra_tasks($sec)) {
            continue;
        }
        $allowed[(string) ($sec['id'] ?? '')] = true;
    }
    unset($allowed['']);
    $target = trim((string) post('secretary_id'));
    $ids = [];
    if ($target === 'all') {
        $ids = array_keys($allowed);
    } elseif (isset($allowed[$target])) {
        $ids = [$target];
    }
    if ($ids === []) {
        $fail('منشی را انتخاب کنید.');
    }
    try {
        $text = staff_app_emad_task_normalize_body(staff_task_posted_body_raw());
    } catch (RuntimeException $e) {
        $fail($e->getMessage());
    }
    $createdBy = (string) ($user['id'] ?? '');
    if ($createdBy === '' || !preg_match('/^[a-zA-Z0-9_-]+$/', $createdBy)) {
        $fail('فرستنده مشخص نیست.');
    }
    ensure_secretary_assigned_tasks_schema($pdo);
    $insert = $pdo->prepare('INSERT INTO secretary_assigned_tasks (id, user_id, task_date, body, created_by, created_at, done, done_at) VALUES (?,?,?,?,?,?,0,NULL)');
    $count = 0;
    try {
        $pdo->beginTransaction();
        foreach ($ids as $secretaryId) {
            $insert->execute([cuid(), $secretaryId, $ymd, $text, $createdBy, date('Y-m-d H:i:s')]);
            $count++;
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('secretary assigned tasks: ' . $e->getMessage());
        $fail('ثبت کار انجام نشد.');
    }
    flash_set('success', $count === 1 ? 'کار برای منشی ثبت شد.' : to_fa_digits((string) $count) . ' کار برای منشی‌ها ثبت شد.');
    redirect($back);
}

/** شناسه پایدار تب عماد؛ با شناسه کاربران منشی تداخل ندارد. */
function staff_app_emad_task_tab(): string
{
    return 'eshahabian';
}

function staff_peer_task_tab(string $userId): string
{
    return 'peer-' . $userId;
}

function staff_peer_task_id_from_tab(string $tab): string
{
    if (!str_starts_with($tab, 'peer-')) {
        return '';
    }
    $id = substr($tab, 5);

    return preg_match('/^[a-zA-Z0-9_-]+$/', $id) ? $id : '';
}

/** @return list<array<string, mixed>> */
function staff_peer_task_people(PDO $pdo): array
{
    static $cache = null;
    if (is_array($cache)) {
        return $cache;
    }
    $cache = [];
    try {
        $rows = $pdo->query("SELECT id, name, username, role FROM users WHERE COALESCE(is_disabled,0)=0")->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {
        return $cache;
    }
    if (!is_array($rows)) {
        return $cache;
    }
    $eshahabian = null;
    $shiva = null;
    $garsichi = null;
    foreach ($rows as $row) {
        if (!is_array($row)) {
            continue;
        }
        if ($eshahabian === null && staff_app_emad_tasks_is_owner($row)) {
            $eshahabian = $row;
            continue;
        }
        if ($shiva === null && staff_app_emad_tasks_matches_doctors($row) && function_exists('doctor_is_shiva') && doctor_is_shiva($row)) {
            $shiva = $row;
            continue;
        }
        if ($garsichi === null && function_exists('doctor_is_garsichi') && doctor_is_garsichi($row)) {
            $garsichi = $row;
        }
    }
    foreach ([$eshahabian, $shiva, $garsichi] as $person) {
        if (is_array($person)) {
            $cache[] = $person;
        }
    }

    return $cache;
}

function staff_peer_task_by_id(PDO $pdo, string $userId): ?array
{
    foreach (staff_peer_task_people($pdo) as $person) {
        if ((string) ($person['id'] ?? '') === $userId) {
            return $person;
        }
    }

    return null;
}

function staff_peer_task_safe_return(string $raw, string $fallback): string
{
    $raw = trim($raw);
    if ($raw === '' || !str_starts_with($raw, '/') || str_contains($raw, '://') || str_contains($raw, '\\') || str_contains($raw, "\n")) {
        return $fallback;
    }
    $path = (string) (parse_url($raw, PHP_URL_PATH) ?: '');
    $allowed = ['/app/checklist', '/doctor/secretary-tasks', '/admin/secretary-tasks', '/secretary/secretary-tasks'];
    foreach ($allowed as $prefix) {
        if ($path === $prefix) {
            return $raw;
        }
    }

    return $fallback;
}

function staff_app_emad_tasks_is_owner(?array $user = null): bool
{
    $user = secretary_daily_tasks_identity($user);
    if (!$user) {
        return false;
    }

    return strtolower(trim((string) ($user['username'] ?? ''))) === 'eshahabian';
}

/**
 * دکتر شیوا و دکتر عطیه، با همان تشخیص doctor_is_shiva / doctor_is_garsichi.
 * doctor_has_shiva_access عمداً استفاده نمی‌شود چون برای هر منشی هم true است.
 */
function staff_app_emad_tasks_matches_doctors(?array $user): bool
{
    if (!$user) {
        return false;
    }
    if ((!function_exists('doctor_is_shiva') || !function_exists('doctor_is_garsichi')) && is_file(__DIR__ . '/doctor_profile_fields.php')) {
        require_once __DIR__ . '/doctor_profile_fields.php';
    }
    if (!function_exists('doctor_is_shiva') || !function_exists('doctor_is_garsichi')) {
        return false;
    }

    return doctor_is_shiva($user) || doctor_is_garsichi($user);
}

function staff_app_emad_tasks_can_assign(?array $user = null): bool
{
    $user = secretary_daily_tasks_identity($user);

    return $user !== null && (staff_app_emad_tasks_is_owner($user) || staff_app_emad_tasks_matches_doctors($user));
}

function staff_app_emad_tasks_can_open(?array $user = null): bool
{
    return staff_app_emad_tasks_is_owner($user) || staff_app_emad_tasks_can_assign($user);
}

function staff_app_emad_display_name(PDO $pdo): string
{
    $fallback = 'عماد شهابیان';
    try {
        $stmt = $pdo->prepare('SELECT name FROM users WHERE LOWER(username)=? LIMIT 1');
        $stmt->execute(['eshahabian']);
        $name = trim((string) ($stmt->fetchColumn() ?: ''));

        return $name !== '' ? $name : $fallback;
    } catch (Throwable $e) {
        return $fallback;
    }
}

function ensure_staff_app_emad_tasks_schema(PDO $pdo): void
{
    static $ready = false;
    if ($ready) {
        return;
    }
    $pdo->exec("
      CREATE TABLE IF NOT EXISTS staff_app_emad_tasks (
        id VARCHAR(32) NOT NULL PRIMARY KEY,
        task_date DATE NOT NULL,
        body VARCHAR(500) NOT NULL,
        created_by VARCHAR(32) NOT NULL,
        created_at DATETIME NOT NULL,
        done TINYINT(1) NOT NULL DEFAULT 0,
        done_at DATETIME NULL,
        INDEX idx_emad_task_date (task_date)
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
    $column = $pdo->query("SHOW COLUMNS FROM staff_app_emad_tasks LIKE 'assignee_user_id'")->fetch();
    if (!$column) {
        $pdo->exec('ALTER TABLE staff_app_emad_tasks ADD COLUMN assignee_user_id VARCHAR(32) NULL AFTER created_by');
    }
    $index = $pdo->query("SHOW INDEX FROM staff_app_emad_tasks WHERE Key_name = 'idx_emad_assignee'")->fetch();
    if (!$index) {
        $pdo->exec('ALTER TABLE staff_app_emad_tasks ADD INDEX idx_emad_assignee (assignee_user_id, task_date)');
    }
    $ready = true;
    staff_peer_tasks_backfill_assignee($pdo);
}

function staff_peer_tasks_backfill_assignee(PDO $pdo): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;
    $pending = $pdo->query("SELECT 1 FROM staff_app_emad_tasks WHERE assignee_user_id IS NULL OR assignee_user_id = '' LIMIT 1")->fetchColumn();
    if (!$pending) {
        return;
    }
    $eshahabianId = '';
    foreach (staff_peer_task_people($pdo) as $person) {
        if (staff_app_emad_tasks_is_owner($person)) {
            $eshahabianId = (string) ($person['id'] ?? '');
            break;
        }
    }
    if ($eshahabianId === '') {
        return;
    }
    $pdo->prepare("UPDATE staff_app_emad_tasks SET assignee_user_id = ? WHERE assignee_user_id IS NULL OR assignee_user_id = ''")
        ->execute([$eshahabianId]);
}

function staff_task_posted_body_raw(): string
{
    $raw = $_POST['body'] ?? '';
    if (!is_array($raw)) {
        return (string) $raw;
    }
    $parts = [];
    foreach ($raw as $part) {
        if (!is_scalar($part)) {
            continue;
        }
        $part = trim(str_replace(["\r\n", "\r"], "\n", (string) $part));
        if ($part !== '') {
            $parts[] = $part;
        }
    }

    return implode("\n", $parts);
}

function staff_app_emad_task_normalize_body(string $raw): string
{
    $body = strip_tags($raw);
    $body = str_replace(["\r\n", "\r"], "\n", $body);
    $body = preg_replace('/[^\S\n]+/u', ' ', $body);
    $lines = explode("\n", (string) $body);
    $lines = array_map(static fn (string $line): string => trim($line), $lines);
    $body = trim(implode("\n", $lines));
    if ($body === '') {
        throw new RuntimeException('متن کار را بنویسید.');
    }
    if (mb_strlen($body) > 500) {
        throw new RuntimeException('متن کار باید حداکثر ۵۰۰ نویسه باشد.');
    }

    return $body;
}

/** @return list<array<string, mixed>> */
function staff_app_emad_tasks_for_date(PDO $pdo, string $ymd, string $assigneeId = ''): array
{
    ensure_staff_app_emad_tasks_schema($pdo);
    if ($assigneeId === '') {
        foreach (staff_peer_task_people($pdo) as $person) {
            if (staff_app_emad_tasks_is_owner($person)) {
                $assigneeId = (string) ($person['id'] ?? '');
                break;
            }
        }
    }
    $stmt = $pdo->prepare('
      SELECT t.id, t.body, t.created_by, t.assignee_user_id, t.created_at, t.done, t.done_at, u.name AS creator_name
      FROM staff_app_emad_tasks t
      LEFT JOIN users u ON u.id = t.created_by
      WHERE t.task_date = ? AND t.assignee_user_id = ?
      ORDER BY t.created_at ASC, t.id ASC
    ');
    $stmt->execute([$ymd, $assigneeId]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    return is_array($rows) ? $rows : [];
}

/** @return array{done:int,required:int,skipped:int} */
function staff_app_emad_task_progress(PDO $pdo, string $ymd, string $assigneeId = ''): array
{
    $done = 0;
    $rows = staff_app_emad_tasks_for_date($pdo, $ymd, $assigneeId);
    foreach ($rows as $row) {
        if ((int) ($row['done'] ?? 0) === 1) {
            $done++;
        }
    }

    return [
        'done' => $done,
        'required' => count($rows),
        'skipped' => 0,
    ];
}

/** @return array{id:string,sms_unavailable:bool} */
function staff_app_emad_task_create(PDO $pdo, string $ymd, string $body, string $createdBy, array $assignee): array
{
    ensure_staff_app_emad_tasks_schema($pdo);
    $assigneeId = (string) ($assignee['id'] ?? '');
    if ($createdBy === '' || strlen($createdBy) > 32 || !preg_match('/^[a-zA-Z0-9_-]+$/', $createdBy)) {
        throw new RuntimeException('فرستنده مشخص نیست.');
    }
    if ($assigneeId === '' || strlen($assigneeId) > 32 || !preg_match('/^[a-zA-Z0-9_-]+$/', $assigneeId)) {
        throw new RuntimeException('گیرنده کار مشخص نیست.');
    }
    $text = staff_app_emad_task_normalize_body($body);
    $notify = staff_app_emad_tasks_is_owner($assignee);
    $phone = null;
    if ($notify) {
        require_once __DIR__ . '/outreach.php';
        $recipient = $pdo->prepare("SELECT phone FROM users WHERE id=? AND LOWER(username)='eshahabian' AND COALESCE(is_disabled,0)=0");
        $recipient->execute([$assigneeId]);
        $phone = sms_iran_mobile((string) $recipient->fetchColumn());
        if ($phone !== null) {
            // MySQL schema setup can implicitly commit, so do it before the transaction.
            ensure_outreach_schema($pdo);
        }
    }

    $id = cuid();
    $insert = $pdo->prepare('INSERT INTO staff_app_emad_tasks (id, task_date, body, created_by, assignee_user_id, created_at, done, done_at) VALUES (?,?,?,?,?,?,0,NULL)');
    $values = [$id, $ymd, $text, $createdBy, $assigneeId, date('Y-m-d H:i:s')];
    if ($phone === null) {
        $insert->execute($values);
        return ['id' => $id, 'sms_unavailable' => $notify];
    }

    $pdo->beginTransaction();
    try {
        $insert->execute($values);
        // The outbox's unique dedup key handles concurrent assignments for the same date.
        sms_queue_extended(
            $pdo,
            $phone,
            'مانا کلینیک: عماد عزیز، در تاریخ ' . to_jalali_label($ymd) . ' یک کار داری.',
            'staff_daily_task',
            'staff-daily-task:' . $assigneeId . ':' . $ymd,
            null,
            null,
            ['entity' => 'staff_daily_task', 'user_id' => $assigneeId, 'task_date' => $ymd]
        );
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }

    return ['id' => $id, 'sms_unavailable' => false];
}

/** @return array{done_at:?string,was_done:bool,body:string,created_by:string,assignee_user_id:string} */
function staff_app_emad_task_set(PDO $pdo, string $taskId, string $ymd, string $mark, string $actorId = ''): array
{
    ensure_staff_app_emad_tasks_schema($pdo);
    if (!preg_match('/^[a-f0-9]{24}$/', $taskId)) {
        throw new RuntimeException('این کار پیدا نشد.');
    }
    if (!in_array($mark, ['done', 'pending'], true)) {
        throw new RuntimeException('وضعیت نامعتبر است.');
    }
    $stmt = $pdo->prepare('SELECT task_date, body, created_by, assignee_user_id, done FROM staff_app_emad_tasks WHERE id=? LIMIT 1');
    $stmt->execute([$taskId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row || (string) ($row['task_date'] ?? '') !== $ymd) {
        throw new RuntimeException('این کار پیدا نشد.');
    }
    if ($actorId !== '' && (string) ($row['assignee_user_id'] ?? '') !== $actorId) {
        throw new RuntimeException('تیک هر کار را فقط کسی می‌زند که کار برای او فرستاده شده.');
    }
    $doneAt = $mark === 'done' ? date('Y-m-d H:i:s') : null;
    $pdo->prepare('UPDATE staff_app_emad_tasks SET done=?, done_at=? WHERE id=? AND task_date=?')
        ->execute([$mark === 'done' ? 1 : 0, $doneAt, $taskId, $ymd]);

    return [
        'done_at' => $doneAt,
        'was_done' => (int) ($row['done'] ?? 0) === 1,
        'body' => (string) ($row['body'] ?? ''),
        'created_by' => (string) ($row['created_by'] ?? ''),
        'assignee_user_id' => (string) ($row['assignee_user_id'] ?? ''),
    ];
}

function staff_peer_task_notify_completed(PDO $pdo, array $actor, array $task, string $ymd): void
{
    if (!function_exists('notify_user') && is_file(__DIR__ . '/notifications.php')) {
        require_once __DIR__ . '/notifications.php';
    }
    if (!function_exists('notify_user')) {
        return;
    }
    $creatorId = trim((string) ($task['created_by'] ?? ''));
    $actorId = trim((string) ($actor['id'] ?? ''));
    $assigneeId = trim((string) ($task['assignee_user_id'] ?? ''));
    if ($creatorId === '' || $actorId === '' || $creatorId === $actorId || $assigneeId !== $actorId) {
        return;
    }
    if (staff_peer_task_by_id($pdo, $creatorId) === null || staff_peer_task_by_id($pdo, $actorId) === null) {
        return;
    }
    $who = trim((string) ($actor['name'] ?? ''));
    if ($who === '') {
        $who = trim((string) ($actor['username'] ?? ''));
    }
    $text = trim((string) ($task['body'] ?? ''));
    $when = secretary_daily_task_date_label($ymd);
    $link = '/app/checklist?date=' . rawurlencode($ymd) . '&secretary=' . rawurlencode(staff_peer_task_tab($assigneeId));
    try {
        notify_user(
            $pdo,
            $creatorId,
            'کار انجام شد',
            $who . ' کار «' . $text . '» را برای ' . $when . ' انجام داد.',
            $link,
            'other',
            $actorId
        );
    } catch (Throwable $e) {
        error_log('peer task done notice: ' . $e->getMessage());
    }
}

function ensure_staff_app_task_comments_schema(PDO $pdo): void
{
    static $ready = false;
    if ($ready) {
        return;
    }
    $pdo->exec("
      CREATE TABLE IF NOT EXISTS staff_app_task_comments (
        id VARCHAR(32) PRIMARY KEY,
        task_id VARCHAR(32) NOT NULL,
        author_user_id VARCHAR(32) NOT NULL,
        body VARCHAR(500) NOT NULL,
        created_at DATETIME NOT NULL,
        INDEX idx_staff_task_comments (task_id, created_at, id)
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
    $ready = true;
}

/** @return 'duplicate'|'no_phone'|'queued' */
function staff_app_task_add_comment(PDO $pdo, array $user, string $taskId, string $ymd, string $commentId, string $body): string
{
    if (!staff_app_emad_tasks_is_owner($user) || !preg_match('/^[a-f0-9]{24}$/D', $taskId)) {
        throw new RuntimeException('امکان ثبت نظر برای این کار وجود ندارد.');
    }
    if (!preg_match('/^[a-f0-9]{24}$/D', $commentId)) {
        throw new RuntimeException('فرم نظر معتبر نیست. صفحه را دوباره باز کنید.');
    }
    $body = trim($body);
    if ($body === '' || !mb_check_encoding($body, 'UTF-8') || mb_strlen($body) > 500) {
        throw new RuntimeException('نظر باید بین ۱ تا ۵۰۰ نویسه باشد.');
    }

    ensure_staff_app_emad_tasks_schema($pdo);
    $authorId = (string) ($user['id'] ?? '');
    $stmt = $pdo->prepare("
      SELECT t.created_by, sender.phone
      FROM staff_app_emad_tasks t
      JOIN users author ON author.id = t.assignee_user_id
      LEFT JOIN users sender ON sender.id = t.created_by AND COALESCE(sender.is_disabled,0)=0
      WHERE t.id = ? AND t.task_date = ? AND t.assignee_user_id = ?
        AND LOWER(author.username) = 'eshahabian' AND COALESCE(author.is_disabled,0)=0
        AND t.created_by <> t.assignee_user_id AND t.created_by <> ''
    ");
    $stmt->execute([$taskId, $ymd, $authorId]);
    $task = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$task) {
        throw new RuntimeException('امکان ثبت نظر برای این کار وجود ندارد.');
    }

    require_once __DIR__ . '/outreach.php';
    ensure_staff_app_task_comments_schema($pdo);
    $phone = sms_iran_mobile((string) ($task['phone'] ?? ''));
    if ($phone !== null) {
        ensure_outreach_schema($pdo);
    }

    $pdo->beginTransaction();
    try {
        // The form ID stays the same when the same submission is retried.
        $insert = $pdo->prepare('INSERT IGNORE INTO staff_app_task_comments (id, task_id, author_user_id, body, created_at) VALUES (?,?,?,?,?)');
        $insert->execute([$commentId, $taskId, $authorId, $body, date('Y-m-d H:i:s')]);
        $saved = $insert->rowCount() > 0;
        if ($saved && $phone !== null) {
            sms_queue_extended(
                $pdo,
                $phone,
                'مانا کلینیک: عماد شهابیان برای کار ' . to_jalali_label($ymd) . ' نظر گذاشت.',
                'staff_daily_task_comment',
                'staff-daily-task-comment:' . $commentId,
                null,
                null,
                ['entity' => 'staff_daily_task_comment', 'id' => $commentId, 'user_id' => $task['created_by']]
            );
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }

    if (!$saved) {
        return 'duplicate';
    }
    return $phone === null ? 'no_phone' : 'queued';
}

/** @return array<string,list<array{body:string,created_at:string}>> */
function staff_app_task_comments_for_day(PDO $pdo, string $ymd, string $assigneeId, string $viewerId): array
{
    try {
        $stmt = $pdo->prepare('
          SELECT c.task_id, c.body, c.created_at
          FROM staff_app_task_comments c
          JOIN staff_app_emad_tasks t ON t.id = c.task_id AND t.assignee_user_id = c.author_user_id
          WHERE t.task_date = ? AND t.assignee_user_id = ? AND (t.assignee_user_id = ? OR t.created_by = ?)
          ORDER BY c.created_at, c.id
        ');
        $stmt->execute([$ymd, $assigneeId, $viewerId, $viewerId]);
    } catch (PDOException $e) {
        // The comments table is created on the first write.
        if ($e->getCode() === '42S02') {
            return [];
        }
        throw $e;
    }
    $comments = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $comment) {
        $comments[$comment['task_id']][] = ['body' => $comment['body'], 'created_at' => $comment['created_at']];
    }
    return $comments;
}

function staff_app_emad_task_save_response(PDO $pdo, string $ymd, string $assigneeId, string $mark, ?string $doneAt): void
{
    $progress = staff_app_emad_task_progress($pdo, $ymd, $assigneeId);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode([
        'ok' => true,
        'done' => $mark === 'done',
        'status' => $mark,
        'time' => ($mark === 'done' && is_string($doneAt) && $doneAt !== '') ? format_fa_time($doneAt) : '',
        'done_count' => $progress['done'],
        'skipped_count' => 0,
        'required' => $progress['required'],
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

function staff_app_emad_tasks_handle_post(PDO $pdo, array $user): void
{
    csrf_verify();
    $userId = (string) ($user['id'] ?? '');
    $ymd = trim((string) post('task_date'));
    $safeDate = (preg_match('/^\d{4}-\d{2}-\d{2}$/', $ymd) && $ymd <= date('Y-m-d')) ? $ymd : date('Y-m-d');
    $postedAssignee = trim((string) post('assignee_id'));
    $assigneeTab = $postedAssignee !== '' ? staff_peer_task_tab($postedAssignee) : staff_app_emad_task_tab();
    $back = staff_peer_task_safe_return(
        (string) post('return'),
        '/app/checklist?date=' . rawurlencode($safeDate) . '&secretary=' . rawurlencode($assigneeTab)
    );
    $ajax = secretary_daily_task_request_is_ajax();
    $fail = static function (string $message, int $status = 400) use ($ajax, $back): never {
        if ($ajax) {
            secretary_daily_task_json_error($message, $status);
        }
        flash_set('error', $message);
        redirect($back);
    };
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $ymd) || $ymd > date('Y-m-d')) {
        $fail('تاریخ این فهرست معتبر نیست.');
    }
    if (!staff_app_emad_tasks_can_open($user)) {
        $fail('به این فهرست دسترسی ندارید.', 403);
    }
    try {
        if (post('action') === 'comment') {
            $result = staff_app_task_add_comment(
                $pdo,
                $user,
                (string) post('task_key'),
                $ymd,
                (string) post('comment_id'),
                (string) post('comment')
            );
            flash_set('success', match ($result) {
                'no_phone' => 'نظر ثبت شد. شمارهٔ فعال فرستنده در دسترس نبود و پیامک در صف قرار نگرفت.',
                'duplicate' => 'این نظر قبلاً ثبت شده است.',
                default => 'نظر ثبت شد و پیامک فرستنده در صف قرار گرفت.',
            });
            redirect($back);
        }
        if (post('action') === 'create') {
            if (!staff_app_emad_tasks_can_assign($user)) {
                $fail('فقط eshahabian، دکتر عطیه گارسچی و دکتر شیوا گرانمایه‌پور می‌توانند برای خودشان و برای هم کار بفرستند.', 403);
            }
            $assignee = staff_peer_task_by_id($pdo, $postedAssignee);
            if ($assignee === null) {
                $fail('گیرنده کار باید یکی از این سه نفر باشد.');
            }
            $created = staff_app_emad_task_create($pdo, $ymd, staff_task_posted_body_raw(), $userId, $assignee);
            flash_set('success', $created['sms_unavailable']
                ? 'کار فرستاده شد. شماره موبایل معتبر برای عماد ثبت نشده و پیامک در صف قرار نگرفت.'
                : 'کار فرستاده شد.');
            redirect($back);
        }
        $mark = secretary_daily_task_posted_mark();
        if ($mark === 'skip') {
            $fail('این کار فقط انجام‌شده یا انجام‌نشده است.');
        }
        if ($mark !== 'done') {
            $mark = 'pending';
        }
        $saved = staff_app_emad_task_set($pdo, strtolower(trim((string) post('task_key'))), $ymd, $mark, $userId);
        if ($mark === 'done' && empty($saved['was_done'])) {
            staff_peer_task_notify_completed($pdo, $user, $saved, $ymd);
        }
        $assigneeTab = staff_peer_task_tab((string) ($saved['assignee_user_id'] ?? $userId));
        $back = staff_peer_task_safe_return(
            (string) post('return'),
            '/app/checklist?date=' . rawurlencode($safeDate) . '&secretary=' . rawurlencode($assigneeTab)
        );
        if ($ajax) {
            staff_app_emad_task_save_response($pdo, $ymd, (string) ($saved['assignee_user_id'] ?? ''), $mark, $saved['done_at']);
        }
        redirect($back);
    } catch (PDOException $e) {
        error_log('staff app daily tasks database error: ' . $e->getCode());
        $fail('ذخیره انجام نشد.');
    } catch (RuntimeException $e) {
        $fail($e->getMessage());
    } catch (Throwable $e) {
        error_log('staff app emad tasks: ' . $e->getMessage());
        $fail('ذخیره انجام نشد.');
    }
}

function staff_app_emad_tasks_panel_html(
    PDO $pdo,
    string $ymd,
    string $displayName,
    bool $canTick,
    bool $canCreate,
    string $postUrl,
    string $assigneeId = '',
    string $returnPath = ''
): string {
    try {
        $rows = staff_app_emad_tasks_for_date($pdo, $ymd, $assigneeId);
    } catch (Throwable $e) {
        error_log('staff app emad tasks list: ' . $e->getMessage());

        return '<p class="sapp-check-absent">فهرست این روز باز نشد.</p>';
    }
    $done = 0;
    foreach ($rows as $row) {
        if ((int) ($row['done'] ?? 0) === 1) {
            $done++;
        }
    }
    $required = count($rows);
    $live = $canTick && $postUrl !== '' && $required > 0;
    $viewer = secretary_daily_tasks_identity();
    $viewerId = (string) ($viewer['id'] ?? '');
    $assignee = $assigneeId !== '' ? staff_peer_task_by_id($pdo, $assigneeId) : null;
    $comments = [];
    $canComment = false;
    if ($required > 0 && $viewerId !== '' && $assignee !== null && staff_app_emad_tasks_is_owner($assignee)) {
        try {
            $comments = staff_app_task_comments_for_day($pdo, $ymd, $assigneeId, $viewerId);
            $canComment = $live && $viewerId === $assigneeId;
        } catch (Throwable $e) {
            error_log('staff app daily task comments: ' . $e->getCode());
        }
    }
    $summary = to_fa_digits((string) $done) . ' از ' . to_fa_digits((string) $required) . ' کار انجام شده';
    ob_start();
    ?>
    <style>
      .sapp-emad-send{margin:0 0 .85rem;padding:.85rem .9rem;border-radius:1rem;background:#fff;box-shadow:0 .35rem 1rem rgba(28,70,58,.05)}
      .sapp-emad-send .btn{margin-top:.65rem}
      .rx-sheet{margin-top:.85rem;direction:rtl;text-align:right}
      .rx-head{display:flex;flex-wrap:wrap;gap:.35rem .8rem;align-items:center;margin:0 0 .55rem;line-height:1.6}
      .rx-progress{display:block;width:100%;height:16px;margin:0 0 .45rem;accent-color:#16836d}
      .rx-summary{margin:0 0 .8rem;color:#627872}
      .rx-group{background:#fff;border:1px solid #dce7e3;border-radius:16px;padding:14px 16px;margin:0 0 12px}
      .rx-item{padding:12px 0;border-bottom:1px solid #eef2f0}
      .rx-item:last-child{border-bottom:0}
      .rx-task{display:flex;align-items:flex-start;gap:12px;margin:0;cursor:pointer}
      .rx-task input{width:22px;height:22px;flex:none;margin-top:6px;accent-color:#16836d}
      .rx-title{flex:1;min-width:0;white-space:pre-wrap;overflow-wrap:anywhere}
      .rx-item.is-done .rx-title{text-decoration:line-through;color:#72857e}
      .rx-note,.rx-time{display:block;margin:2px 34px 0 0;color:#6b827a;font-size:.82rem}
      .rx-sheet.is-locked .rx-task{cursor:default}
      .rx-error{margin:0 0 .7rem;color:#b42318;font-size:.9rem}
      .rx-error[hidden]{display:none}
      .rx-comments,.rx-comment-form{margin:.65rem 34px 0 0}
      .rx-comment{padding:.55rem .65rem;margin:.35rem 0;background:#f3f6f4;border-radius:.65rem}
      .rx-comment p{margin:.25rem 0 0;white-space:pre-wrap;overflow-wrap:anywhere}
      .rx-comment-form summary{cursor:pointer;color:#166856;font-weight:700}
      .rx-comment-form form{display:grid;gap:.45rem;margin-top:.45rem}
      .rx-comment-form .btn{justify-self:start}
    </style>
    <?php if ($canCreate): ?>
      <?php secretary_task_lines_register_script(); ?>
      <form class="sapp-emad-send" method="post" action="<?= e($postUrl) ?>" data-task-composer>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="create">
        <input type="hidden" name="task_date" value="<?= e($ymd) ?>">
        <input type="hidden" name="assignee_id" value="<?= e($assigneeId) ?>">
        <?php if ($returnPath !== ''): ?>
          <input type="hidden" name="return" value="<?= e($returnPath) ?>">
        <?php endif; ?>
        <label class="label" for="peer-task-body-<?= e($assigneeId) ?>">کار برای <?= e($displayName) ?></label>
        <textarea class="input" id="peer-task-body-<?= e($assigneeId) ?>" name="body" maxlength="500" rows="4" data-task-line autocomplete="off" placeholder="کل کار در همین کادر می‌ماند؛ اینتر خط جدید همان کار است" style="min-height:6.5rem;resize:vertical;line-height:1.75"></textarea>
        <button class="btn btn-primary btn-sm" type="submit">فرستادن</button>
      </form>
    <?php endif; ?>
    <?php if ($rows === []): ?>
      <p class="sapp-check-absent">برای این روز کاری ثبت نشده.</p>
    <?php else: ?>
      <?php if ($live) {
          secretary_checklist_register_script();
      } ?>
      <section class="rx-sheet<?= $live ? '' : ' is-locked' ?>" data-rx-sheet<?= $live ? ' data-rx-live="1" data-rx-url="' . e($postUrl) . '"' : '' ?>>
        <?php if ($live): ?>
          <input type="hidden" data-rx-csrf value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="assignee_id" value="<?= e($assigneeId) ?>">
          <?php if ($returnPath !== ''): ?>
            <input type="hidden" name="return" value="<?= e($returnPath) ?>">
          <?php endif; ?>
        <?php endif; ?>
        <?php if ($displayName !== ''): ?>
          <div class="rx-head"><strong><?= e($displayName) ?></strong></div>
        <?php endif; ?>
        <progress class="rx-progress" data-rx-progress max="<?= $required ?>" value="<?= $done ?>"></progress>
        <p class="rx-summary" data-rx-summary><?= e($summary) ?></p>
        <p class="rx-error" data-rx-error role="alert" hidden></p>
        <section class="rx-group">
          <?php foreach ($rows as $row): ?>
            <?php
              $taskId = (string) ($row['id'] ?? '');
              $checked = (int) ($row['done'] ?? 0) === 1;
              $doneAt = (string) ($row['done_at'] ?? '');
              $timeLabel = ($checked && $doneAt !== '') ? format_fa_time($doneAt) : '';
              $creator = trim((string) ($row['creator_name'] ?? ''));
            ?>
            <article id="peer-task-<?= e($taskId) ?>" class="rx-item<?= $checked ? ' is-done' : '' ?>" data-rx-item data-rx-key="<?= e($taskId) ?>" data-rx-date="<?= e($ymd) ?>">
              <label class="rx-task">
                <input type="checkbox" data-rx-done data-rx-was="<?= $checked ? '1' : '0' ?>"<?= $checked ? ' checked' : '' ?><?= $live ? '' : ' disabled' ?>>
                <span class="rx-title"><?= e((string) ($row['body'] ?? '')) ?></span>
              </label>
              <?php if ($creator !== ''): ?><small class="rx-note"><?= e('از طرف ' . $creator) ?></small><?php endif; ?>
              <small class="rx-time" data-rx-time><?= e($timeLabel) ?></small>
              <?php if (!empty($comments[$taskId])): ?>
                <div class="rx-comments">
                  <?php foreach ($comments[$taskId] as $comment): ?>
                    <div class="rx-comment">
                      <small><?= e('نظر عماد شهابیان · ' . format_fa_datetime($comment['created_at'])) ?></small>
                      <p><?= e($comment['body']) ?></p>
                    </div>
                  <?php endforeach; ?>
                </div>
              <?php endif; ?>
              <?php if ($canComment && !empty($row['created_by']) && (string) $row['created_by'] !== $viewerId): ?>
                <details class="rx-comment-form">
                  <summary>ثبت نظر</summary>
                  <form method="post" action="<?= e($postUrl) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="comment">
                    <input type="hidden" name="task_key" value="<?= e($taskId) ?>">
                    <input type="hidden" name="task_date" value="<?= e($ymd) ?>">
                    <input type="hidden" name="assignee_id" value="<?= e($assigneeId) ?>">
                    <input type="hidden" name="comment_id" value="<?= e(cuid()) ?>">
                    <?php if ($returnPath !== ''): ?>
                      <input type="hidden" name="return" value="<?= e($returnPath . '#peer-task-' . $taskId) ?>">
                    <?php endif; ?>
                    <label class="label" for="peer-comment-<?= e($taskId) ?>">نظر برای فرستندهٔ کار</label>
                    <textarea class="input" id="peer-comment-<?= e($taskId) ?>" name="comment" rows="3" maxlength="500" required></textarea>
                    <button class="btn btn-primary btn-sm" type="submit">ارسال نظر</button>
                  </form>
                </details>
              <?php endif; ?>
            </article>
          <?php endforeach; ?>
        </section>
      </section>
    <?php endif; ?>
    <?php
    return (string) ob_get_clean();
}
