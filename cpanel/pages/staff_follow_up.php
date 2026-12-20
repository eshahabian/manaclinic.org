<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/follow_up.php';
header('Cache-Control: private, no-store');
if (!staff_app_path_allowed($user, '/app/follow-up', $method)) {
    http_response_code(403);
    echo 'شما به پیگیری مراجعان دسترسی ندارید.';
    return;
}
$now = new DateTimeImmutable('now', new DateTimeZone('Asia/Tehran'));
$period = in_array($_GET['period'] ?? '', ['week','month','single'], true)
    ? $_GET['period'] : 'directory';
$monthly = $period === 'month';
$single = $period === 'single';
$directory = $period === 'directory';
$states = ['all'=>'همه وضعیت‌ها','waiting'=>'پیگیری نشده','done'=>'پیگیری شده'];
$state = in_array($_GET['state'] ?? '', array_keys($states),true) ? $_GET['state'] : 'all';
$kinds = ['all'=>'همه','new'=>'جدید','old'=>'قدیمی'];
$kind = in_array($_GET['kind'] ?? '', array_keys($kinds), true) ? $_GET['kind'] : 'all';
$rangeLabel = $single ? 'از اول آذر' : ($monthly ? 'این ماه' : 'این هفته');
$anchor = (string)($_GET['day'] ?? '');
$day = DateTimeImmutable::createFromFormat('!Y-m-d', $anchor, $now->getTimezone());
if (!$day || $day->format('Y-m-d') !== $anchor || $day > $now || $anchor < '1900-01-01') {
    $day = $now->setTime(0,0);
}
[$start,$end] = follow_up_period($day, $monthly);
$from = $start->format('Y-m-d');
$until = $end->format('Y-m-d');
if ($directory) {
    $from = '1000-01-01';
    $until = '9999-12-31';
    $rangeLabel = 'از ابتدا';
}
if ($single) {
    $from = jalali_ymd(1405,9,1);
    $until = $now->modify('+1 day')->format('Y-m-d');
}
$doctor = (string)($_GET['doctor'] ?? '');
$link = static fn(array $changes = []) => '/app/follow-up?' . http_build_query($changes + [
    'day'=>$day->format('Y-m-d'), 'period'=>$period, 'doctor'=>$doctor, 'kind'=>$kind,'state'=>$state,
]);
follow_up_call_schema($pdo);
if ($method === 'POST') {
    csrf_verify();
    if (($_POST['action'] ?? '') !== 'call') {
        http_response_code(403);
        exit;
    }
    $target = (string)($_POST['patient'] ?? '');
    $request = (string)($_POST['request'] ?? '');
    $saved = follow_up_record_call($pdo,$user,$target,(string)($_POST['outcome'] ?? ''),$request);
    $sent = $saved ? follow_up_notify_call($pdo,$request,'sms_send_immediate') : 0;
    $leaveQueue = $saved && $state === 'waiting';
    redirect($link(['result'=>$saved?'called':'failed','sent'=>$sent,'open'=>$leaveQueue?'':$target])
        . ($leaveQueue?'#call-status':'#p-'.rawurlencode($target)));
}
$pdo->exec("CREATE TABLE IF NOT EXISTS clinic_follow_up (
    appointment_id VARCHAR(32) PRIMARY KEY, patient_id VARCHAR(32) NOT NULL,
    session_start DATETIME NOT NULL, mark ENUM('pending','present','cash') NOT NULL,
    recorded_by VARCHAR(32) NOT NULL, recorded_at DATETIME NOT NULL,
    FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$allRows = follow_up_rows($pdo,$from,$until,$doctor,$now,true);
$rows = follow_up_filter($allRows,$kind,$single,$state);
if ($single) {
    uasort($rows,static fn($a,$b)=>strcmp($a['single_date'],$b['single_date']));
}
$names = static fn(array $r) => implode('، ', array_keys($r['doctors'])) ?: ($r['preferred'] ?: 'تعیین نشده');
if (($monthly || $single) && isset($_GET['csv'])) {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="follow-up-' . $period . '-' . $kind . '-' . $from . '.csv"');
    $out = fopen('php://output','wb');
    fwrite($out,"\xEF\xBB\xBF");
    fputcsv($out,['مراجع','درمانگر','نوع','عضویت','روز تا امروز','مراجعه '.$rangeLabel,'کل مراجعات تا امروز','نقدی '.$rangeLabel,'برآوردی '.$rangeLabel,'از این تعداد برآوردی کل','تک‌مراجعه بدون نوبت بعدی از اول آذر','تاریخ تک‌مراجعه'],',', '"', '');
    foreach ($rows as $r) {
        $safe = static fn($s) => preg_match('/^[\s\p{C}]*[=+@-]/u',(string)$s) ? "'" . $s : (string)$s;
        fputcsv($out,[$safe($r['name']),$safe($names($r)),$r['kind'],to_jalali_label(substr($r['created_at'],0,10)),
            $r['days'],$r['visits'],$r['total'],$r['cash'],$r['estimated'],$r['estimated_total'],
            $r['follow']?'بله':'خیر',$r['follow']?to_jalali_label(substr($r['single_date'],0,10)):''],',','"','');
    }
    exit;
}
$doctors = $pdo->query('SELECT d.id,u.name FROM doctor_profiles d JOIN users u ON u.id=d.user_id ORDER BY u.name');
$num = static fn($n) => to_fa_digits((string)$n);
ob_start();
?>
<style>
.fup{max-width:850px;margin:auto;line-height:1.9}
.fup nav,.fup form,.fup summary{display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin:10px 0}
.fup a,.fup button,.fup select,.fup small{padding:5px 11px;border:1px solid #bddad5;border-radius:12px;background:white;color:#17544f;font:inherit}
.fup button,.fup .on{background:#14655e;color:white}
.fup details{background:white;color:#193e41;border-radius:16px;margin:10px 0;padding:4px 14px;border:1px solid #d5e5e3}
.fup summary{cursor:pointer;display:grid;grid-template-columns:minmax(0,1fr) auto 40px;line-height:1.6}
.fup summary::-webkit-details-marker{display:none}
.fup summary strong{overflow-wrap:anywhere}
.fup summary span{grid-column:1/-1;font-size:.9rem}
.fup summary .follow-flag{color:#88420a;background:#fff2da;border-radius:10px;padding:5px 9px}
.fup small{font-size:.8rem;background:#eef7f6}
.fup summary b{display:grid;place-items:center;height:40px;border-radius:12px;background:#eef7f6;letter-spacing:2px;color:#17544f;white-space:nowrap}
.fup details[open] summary b{background:#14655e;color:white}
.fup section{border-top:1px solid #ddd;padding:10px 0}
.fup .calls{background:#f2f8f6;padding:12px;border-radius:12px;margin:12px 0;overflow-wrap:anywhere}
.fup textarea{width:100%;box-sizing:border-box;font:inherit;border:1px solid #bddad5;border-radius:10px;padding:8px;color:#193e41;background:white}
.fup .calls p{white-space:pre-wrap;margin:4px 0 12px}
.fup .called{color:#176255;font-weight:600}
.fup-search{display:flex;align-items:center;gap:8px;padding:8px 12px;border:1px solid #93bdb6;border-radius:14px;background:white;color:#17544f}
.fup-search:focus-within{outline:2px solid #14655e}
.fup-search input{font:inherit;min-width:0;flex:1;background:transparent;color:#193e41;border:0;outline:0}
.fup details[hidden]{display:none}
</style>
<div class="fup">
<label class="fup-search">
<svg aria-hidden="true" width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="10" cy="10" r="7"/><path d="m15 15 6 6"/></svg>
<input type="search" id="follow-search" aria-label="جستجوی مراجع" autocomplete="off" placeholder="جستجو با نام یا شماره موبایل">
</label>
<div id="follow-matches" role="status"></div>
<nav><a class="<?= $directory?'on':'' ?>" href="<?= e(url('/app/follow-up?period=directory')) ?>">همه مراجعان سایت</a></nav>
<nav>
<?php foreach (['week'=>'هفتگی','month'=>'ماهانه'] as $key=>$label): ?>
<a class="<?= $key===$period?'on':'' ?>" href="<?= e(url($link(['period'=>$key]))) ?>"><?= $label ?></a>
<?php endforeach ?>
<?php if (!$single && !$directory): ?><a href="<?= e(url($link(['day'=>'']))) ?>">امروز</a><?php endif ?>
<a class="<?= $single?'on':'' ?>" href="<?= e(url($link(['period'=>'single']))) ?>">یک مراجعه از اول آذر، بدون نوبت بعدی</a>
<?php if ($monthly || $single): ?><a href="<?= e(url($link(['csv'=>1]))) ?>">دریافت CSV <?= $single?'پیگیری':'ماه' ?></a><?php endif ?>
</nav>
<?php if ($directory): ?>
<p>همه مراجعان، حتی بدون نوبت · جدید از ۱ آذر ۱۴۰۵ به بعد، ◆ قدیمی پیش از آن</p>
<?php if ($doctor !== ''): ?><p>مراجعان منتسب به این درمانگر یا دارای نوبت تأییدشده یا تکمیل‌شده نزد او</p><?php endif ?>
<?php elseif (!$single): ?>
<p>فقط ثبت‌نام‌ها و نوبت‌های تأییدشده یا تکمیل‌شده در تاریخ‌های زیر</p>
<nav>
<a href="<?= e(url($link(['day'=>$start->modify('-1 day')->format('Y-m-d')]))) ?>">قبلی</a>
<strong><?= e(to_jalali_label($from)) ?> تا <?= e(to_jalali_label($end->modify('-1 day')->format('Y-m-d'))) ?></strong>
<?php if ($end <= $now): ?><a href="<?= e(url($link(['day'=>$until]))) ?>">بعدی</a><?php endif ?>
</nav>
<?php else: ?>
<p>از ۱ آذر ۱۴۰۵ تا امروز، فقط یک مراجعه حضوری و بدون نوبت بعدی نزد هیچ درمانگری. نوبت در انتظار پرداخت یا تأیید هم بررسی می‌شود. نوبت لغوشده حساب نمی‌شود.</p>
<?php endif ?>
<nav aria-label="نوع مراجع">
<?php foreach ($kinds as $key=>$label): ?>
<a class="<?= $kind===$key?'on':'' ?>" href="<?= e(url($link(['kind'=>$key]))) ?>"><?= $label ?> (<?= $num(count(follow_up_filter($allRows,$key,$single,$state))) ?>)</a>
<?php endforeach ?>
</nav>
<nav aria-label="وضعیت پیگیری">
<?php foreach ($states as $key=>$label): ?>
<a class="<?= $state===$key?'on':'' ?>" href="<?= e(url($link(['state'=>$key]))) ?>"><?= $label ?> (<?= $num(count(follow_up_filter($allRows,$kind,$single,$key))) ?>)</a>
<?php endforeach ?>
</nav>
<p>پیگیری شده یعنی حداقل یک نتیجه تماس برای مراجع ثبت شده، حتی اگر پاسخ نداده باشد.</p>
<?php if (($_GET['result'] ?? '')==='called'): ?><p id="call-status" role="status">نتیجه تماس ثبت شد. <?= $state==='waiting'?'مراجع به فهرست پیگیری شده منتقل شد.':'' ?>
<?= ($_GET['sent'] ?? '')==='2'?'پیامک برای عماد و عطیه ارسال شد.':'ارسال پیامک به هر دو نفر تأیید نشد. نتیجه تماس را دوباره ثبت نکنید.' ?></p><?php endif ?>
<form method="get">
<input type="hidden" name="state" value="<?= $state ?>">
<input type="hidden" name="day" value="<?= e($day->format('Y-m-d')) ?>">
<input type="hidden" name="period" value="<?= $period ?>">
<input type="hidden" name="kind" value="<?= $kind ?>">
<select name="doctor" aria-label="درمانگر"><option value="">همه درمانگران</option>
<?php foreach ($doctors as $d): ?><option value="<?= e($d['id']) ?>" <?= $doctor===$d['id']?'selected':'' ?>><?= e($d['name']) ?></option><?php endforeach ?>
</select><button>نمایش</button>
</form>
<?php if (!$directory): ?><p>◆ قدیمی یعنی عضویت پیش از ۱ آذر ۱۴۰۵</p><?php endif ?>
<?php if ($doctor!==''): ?><p>آمار مراجعه فقط برای درمانگر انتخابی است.</p><?php endif ?>
<p>مراجعات شامل حضور ثبت‌شده و جلسات حضوری تکمیل‌شده است. نوبت حضوری تأییدشده که پایان یافته و پرداخت شده، تا ثبت وضعیت حضور به‌صورت برآوردی حساب می‌شود.</p>
<strong><?= $num(count($rows)) ?> مراجع · <?= $num(array_sum(array_column($rows,'visits'))) ?> مراجعه در بازه</strong>
<div>از این تعداد <?= $num(array_sum(array_column($rows,'estimated'))) ?> مراجعه برآوردی است.</div>
<?php if (!$rows): ?><p>با این فیلترها مراجعی پیدا نشد.</p><?php endif ?>
<?php foreach ($rows as $id=>$r): ?>
<?php $opened = ($_GET['open'] ?? '') === (string)$id; ?>
<details id="p-<?= e((string)$id) ?>" data-mobile="<?= e(normalize_phone((string)$r['phone'])) ?>" <?= $opened?'open':'' ?>>
<summary><strong><?= e($r['name']) ?></strong><small><?= $r['kind'] ?></small><b aria-label="جزئیات">•••</b>
<span><?= $num($r['days']) ?> روز عضویت · <?= $rangeLabel ?> <?= $num($r['visits']) ?> مراجعه<?= $directory?'':' · از ابتدا '.$num($r['total']).' مراجعه' ?></span>
<span class="<?= $r['calls']?'called':'' ?>"><?= $r['calls']?'پیگیری شده · '.e($r['calls'][0]['caller_name']).' · '.e(format_fa_datetime($r['calls'][0]['called_at'])):'پیگیری نشده' ?></span>
<?php if ($r['follow']): ?><span class="follow-flag">تک‌مراجعه از اول آذر · <?= e(to_jalali_label(substr($r['single_date'],0,10))) ?> · بدون نوبت بعدی</span><?php endif ?>
</summary>
<?php $phone=trim((string)$r['phone']); ?>
<div class="calls">
شماره تماس
<?php if ($phone!==''): ?><a dir="ltr" href="tel:<?= e(preg_replace('/[^+0-9۰-۹٠-٩]/u','',$phone)) ?>"><?= e($phone) ?></a><?php else: ?>ثبت نشده<?php endif ?>
<?php if ($opened && ($_GET['result'] ?? '')==='failed'): ?><p role="alert">تماس جدید ثبت نشد. نتیجه و سابقه تماس را بررسی کنید.</p><?php endif ?>
<form method="post" action="<?= e(url($link())) ?>"><?= csrf_field() ?>
<input type="hidden" name="action" value="call">
<input type="hidden" name="patient" value="<?= e((string)$id) ?>">
<input type="hidden" name="request" value="<?= bin2hex(random_bytes(16)) ?>">
<textarea name="outcome" rows="2" required maxlength="1000" aria-label="نتیجه تماس" placeholder="نتیجه تماس، مثلاً پاسخ نداد یا درخواست تماس مجدد داشت"></textarea>
<button>ثبت نتیجه تماس</button>
</form>
<?php foreach ($r['timeline'] as $entry): ?>
<section>
<?php if (!empty($entry['staff_comment'])): ?>
<strong>یادداشت منشی</strong>
<?php else: ?>
<strong><?= isset($entry['starts_at']) ? 'یادداشت نوبت‌گیری' : 'نتیجه تماس' ?></strong>
<?= e($entry['caller_name'] ?? '') ?> · <bdi dir="ltr"><?= e(format_fa_datetime($entry['called_at'])) ?></bdi>
<?php endif ?>
<?php if (isset($entry['starts_at'])): ?>
<div>زمان نوبت <bdi dir="ltr"><?= e(format_fa_datetime($entry['starts_at'])) ?></bdi><?= $entry['status']==='CANCELLED'?' · لغو شده':'' ?></div>
<?php endif ?>
<p><?= e($entry['outcome']) ?></p></section>
<?php endforeach ?>
</div>
<div>از این تعداد، برآوردی از روی پرداخت · <?= $rangeLabel ?> <?= $num($r['estimated']) ?><?= $directory?'':' · از ابتدا '.$num($r['estimated_total']) ?></div>
عضویت از <?= e(to_jalali_label(substr($r['created_at'],0,10))) ?> · <?= e($names($r)) ?> · <?= $num($r['cash']) ?> نقدی در بازه
<?php if (!$r['sessions']): ?><p>در این بازه نوبتی ندارد.</p><?php endif ?>
<?php foreach ($r['sessions'] as $s): ?>
<section><?= e(format_fa_datetime($s['starts_at'])) ?> · <?= e($s['doctor']) ?> ·
<?php if (!$s['eligible']): ?>
<?= $s['session_mode']==='ONLINE'?'آنلاین':'نوبت آینده' ?>
<?php else:
$options = ['pending'=>$s['status']==='COMPLETED'?'تکمیل‌شده':'حضور تأیید نشده · بدون شمارش','present'=>'حاضر','cash'=>'حاضر · نقدی'];
$current = $s['mark'] ?? 'pending';
if ($s['estimated']) {
    $current = '';
    $options = ['' => 'برآوردی · پرداخت‌شده'] + $options;
}
echo $options[$current]; endif ?>
</section>
<?php endforeach ?>
</details>
<?php endforeach ?>
</div>
<script>
(() => {
    const input = document.getElementById('follow-search');
    const status = document.getElementById('follow-matches');
    const normalize = value => value.toLowerCase()
        .replace(/[۰-۹٠-٩]/g, c => String(c.charCodeAt(0) & 15))
        .replace(/[يى]/g,'ی').replace(/ك/g,'ک').replace(/[آأإ]/g,'ا')
        .replace(/[\s\u200c-\u200f\u064b-\u065f.()\-ـ]/g,'');
    const mobile = value => normalize(value).replace(/^(?:\+98|0098|98)(?=9)/,'0');
    const cards = Array.from(document.querySelectorAll('.fup details[data-mobile]'), el => ({
        el, name: normalize(el.querySelector('summary strong').textContent), phone: mobile(el.dataset.mobile)
    }));
    function search() {
        const query = normalize(input.value);
        const number = mobile(query);
        let matches = 0;
        for (const card of cards) {
            card.el.hidden = !!query && !card.name.includes(query) && !card.phone.includes(number);
            if (!card.el.hidden) matches++;
        }
        status.textContent = !query ? '' : matches
            ? matches.toLocaleString('fa-IR') + ' نتیجه در فهرست فعلی'
            : 'در این فهرست پیدا نشد. فیلترها را بررسی کنید.';
    }
    input.addEventListener('input', search);
    window.addEventListener('pageshow', search);
    search();
})();
</script>
<?php
staff_app_render('follow-up','پیگیری مراجعان','',ob_get_clean());
