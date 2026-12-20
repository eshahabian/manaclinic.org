<?php
declare(strict_types=1);
require __DIR__.'/../cpanel/includes/helpers.php';
require __DIR__.'/../cpanel/includes/follow_up.php';
require __DIR__.'/../cpanel/includes/staff_app.php';
require_once __DIR__.'/../cpanel/includes/sms_service.php';
date_default_timezone_set('Asia/Tehran');
function check_follow_up(bool $ok): void {
    if (!$ok) throw new RuntimeException('Failed at line '.debug_backtrace()[0]['line']);
}
foreach ([
    [['role'=>'DOCTOR','name'=>'عطیه گارسچی','id'=>'other'],false,false],
    [['role'=>'ADMIN','username'=>'eshahabian'],true,true],
    [['role'=>'DOCTOR','name'=>'شیوا'],false,false],
    [['role'=>'SECRETARY'],false,false],
    [['role'=>'SECRETARY','username'=>'eshahabian'],false,false],
    [['role'=>'PATIENT'],false,false],
] as [$actor,$read,$write]) {
    check_follow_up(staff_app_path_allowed($actor,'/app/follow-up','GET')===$read);
    check_follow_up(staff_app_path_allowed($actor,'/app/follow-up','POST')===$write);
}
$pdo = new PDO('sqlite::memory:');
$pdo->exec("CREATE TABLE users(id,name,role,created_at,preferred_doctor_id);
INSERT INTO users VALUES ('u','A','PATIENT','2026-11-22 18:00','d'),('v','B','PATIENT','2026-11-21','d'),
('z','Z','PATIENT','2026-12-01','e'),('t','T','DOCTOR',NULL,NULL);
ALTER TABLE users ADD username TEXT;
CREATE TABLE doctor_profiles(id,user_id);
INSERT INTO doctor_profiles VALUES ('d','t');
CREATE TABLE appointments(id,patient_id,doctor_id,starts_at,status,session_mode);
INSERT INTO appointments VALUES
('1','u','d','2026-12-01','CONFIRMED','IN_PERSON'),
('2','u','d','2026-12-01','COMPLETED','ONLINE'),
('3','u','d','2026-12-02','CANCELLED','IN_PERSON'),
('4','u','d','2026-11-25','COMPLETED','IN_PERSON'),
('5','v','d','2026-12-01','CONFIRMED','IN_PERSON'),
('6','u','d','2026-12-03','COMPLETED','IN_PERSON');
ALTER TABLE appointments ADD ends_at TEXT;
UPDATE appointments SET ends_at=starts_at || ' 11:00:00';
CREATE TABLE payments(appointment_id PRIMARY KEY,status);
INSERT INTO payments SELECT id,'PAID' FROM appointments;
UPDATE payments SET status='PENDING' WHERE appointment_id='5';
CREATE TABLE clinic_follow_up(appointment_id,patient_id,session_start,mark);
INSERT INTO clinic_follow_up VALUES ('1','u','2026-12-01','cash');");
$now = new DateTimeImmutable('2026-12-02 12:00');
foreach ([false,true] as $month) {
    [$a,$b] = follow_up_period($now->setTime(0,0),$month);
    check_follow_up($a->format('Y-m-d')===($month?'2026-11-22':'2026-11-28'));
    check_follow_up($b->format('Y-m-d')===($month?'2026-12-22':'2026-12-05'));
    $rows = follow_up_rows($pdo,$a->format('Y-m-d'),$b->format('Y-m-d'),'d',$now);
    check_follow_up(count($rows)===2 && $rows['v']['kind']==='◆ قدیمی' && !$rows['v']['visits']);
    $u = $rows['u'];
    check_follow_up($u['days']===10 && $u['kind']==='جدید' && $u['total']===2 && $u['cash']===1);
    check_follow_up($u['visits']===($month?2:1));
}
check_follow_up(isset(follow_up_rows($pdo,'2026-11-28','2026-12-05','',$now)['z']));
$pdo->exec("UPDATE payments SET status='PAID' WHERE appointment_id='5'");
$report = fn()=>follow_up_rows($pdo,'2026-11-28','2026-12-05','',$now);
$r=$report();
check_follow_up($r['v']['estimated']===1 && $r['v']['visits']===1 && $r['u']['estimated_total']===0);
check_follow_up(array_keys(follow_up_filter($r,'old',true))===['v']);
check_follow_up(!follow_up_filter($r,'new',true));
check_follow_up(count(follow_up_filter($r,'new',false))===2);
$pdo->exec("INSERT INTO doctor_profiles VALUES ('e','t');
    INSERT INTO appointments VALUES ('7','v','e','2026-12-20','PENDING_APPROVAL','ONLINE','2026-12-20 11:00:00')");
foreach (['PENDING_APPROVAL','PENDING_PAYMENT','CONFIRMED','CANCELLED'] as $status) {
    $pdo->exec("UPDATE appointments SET status='$status' WHERE id='7'");
    $filtered=follow_up_rows($pdo,'2026-11-22','2026-12-03','d',$now);
    check_follow_up($filtered['v']['follow']===($status==='CANCELLED'));
}
$pdo->exec("INSERT INTO appointments VALUES ('8','v','e','2026-11-21','COMPLETED','IN_PERSON','2026-11-21 11:00:00')");
check_follow_up($report()['v']['follow'] && $report()['v']['total']===2);
$pdo->exec("UPDATE appointments SET starts_at='2026-11-22',ends_at='2026-11-22 11:00:00' WHERE id='8'");
check_follow_up(!$report()['v']['follow']);
$pdo->exec("UPDATE appointments SET ends_at='2026-12-02 13:00:00' WHERE id='5'");
check_follow_up($report()['v']['visits']===0);
$pdo->exec("UPDATE appointments SET ends_at='2026-12-01 11:00:00' WHERE id='5';
    INSERT INTO clinic_follow_up VALUES ('5','v','2026-12-01','pending')");
check_follow_up($report()['v']['visits']===0);
$pdo->exec("ALTER TABLE appointments ADD notes TEXT;
    ALTER TABLE appointments ADD created_by_user_id TEXT;
    ALTER TABLE appointments ADD created_at TEXT;
    ALTER TABLE appointments ADD updated_at TEXT;
    ALTER TABLE appointments ADD staff_payment_note TEXT;
    UPDATE appointments SET notes='booking',created_by_user_id='t',created_at='2026-11-20 10:00:00' WHERE id='1';
    ALTER TABLE users ADD phone TEXT;
    UPDATE users SET phone='012345' WHERE id='u';
    CREATE TABLE clinic_follow_calls(id INTEGER PRIMARY KEY,patient_id,caller_id,caller_name,called_at,outcome,request_id UNIQUE)");
$actor=['id'=>'test','name'=>'Test','username'=>'eshahabian','role'=>'ADMIN'];
$directory=fn()=>follow_up_rows($pdo,'1000-01-01','9999-12-31','',$now,true);
check_follow_up(count(follow_up_filter($directory(),'all',false,'waiting'))===3);
check_follow_up($directory()['u']['timeline'][0]['outcome']==='booking' && !$directory()['u']['calls']);
check_follow_up(!follow_up_record_call($pdo,['role'=>'SECRETARY'],'u','hello',str_repeat('a',32)));
check_follow_up(!follow_up_record_call($pdo,$actor,'t','hello',str_repeat('a',32)));
check_follow_up(!follow_up_record_call($pdo,$actor,'u','   ',str_repeat('a',32)));
foreach(['first','second'] as $outcome){
    check_follow_up(follow_up_record_call($pdo,$actor,'u',$outcome,bin2hex(random_bytes(16))));
}
$done=follow_up_filter($directory(),'new',false,'done');
check_follow_up(count($done)===1 && $done['u']['phone']==='012345');
check_follow_up(count($done['u']['calls'])===2 && $done['u']['calls'][0]['outcome']==='second');
check_follow_up(count($done['u']['timeline'])===3 && $done['u']['timeline'][2]['caller_name']==='T');
check_follow_up(count(follow_up_filter($directory(),'all',false,'waiting'))===2);
check_follow_up($report()['u']['phone']===null && !$report()['u']['calls']);
$pdo->exec("ALTER TABLE users ADD is_disabled INTEGER DEFAULT 0;
    UPDATE users SET phone='09120000000',username='eshahabian' WHERE id='t';
    UPDATE users SET phone='09120000001' WHERE id='v'");
$messages=[];
$mock = static function ($db,$phone,$body,$kind,$key) use (&$messages) {
    $messages[] = [$phone,$body,$kind,$key];
    return ['ok'=>true];
};
check_follow_up(follow_up_notify_call($pdo,str_repeat('0',32),$mock)===0);
foreach($pdo->query('SELECT request_id FROM clinic_follow_calls')->fetchAll() as $call) {
    check_follow_up(follow_up_notify_call($pdo,$call['request_id'],$mock)===1);
}
check_follow_up(count($messages)===2 && $messages[0][3]!==$messages[1][3]);
check_follow_up($messages[0][0]==='09120000000' && $messages[0][1]==="مانا کلینیک\nنتیجه تماس برای A ثبت شد.");
$messages=[];
check_follow_up(follow_up_notify_booking_note($pdo,'1','wrong',$mock)===0);
check_follow_up(follow_up_notify_booking_note($pdo,'missing','t',$mock)===0);
$pdo->beginTransaction();
check_follow_up(follow_up_notify_booking_note($pdo,'1','t',$mock)===0);
$pdo->rollBack();
check_follow_up(follow_up_notify_booking_note($pdo,'1','t',$mock)===1);
check_follow_up(count($messages)===1 && $messages[0][1]==="مانا کلینیک\nهنگام ثبت نوبت برای A یادداشت ثبت شد."
    && $messages[0][2]==='follow_up_booking_note' && $messages[0][3]==='booking-note:1:emad');
$pdo->exec("UPDATE appointments SET notes='   ' WHERE id='1'");
check_follow_up(follow_up_notify_booking_note($pdo,'1','t',$mock)===0);
$pdo->exec("UPDATE appointments SET notes='private',status='PENDING_PAYMENT' WHERE id='1'");
check_follow_up(follow_up_notify_booking_note($pdo,'1','t',$mock)===1);
$pdo->exec("UPDATE appointments SET status='CANCELLED' WHERE id='1'");
check_follow_up(follow_up_notify_booking_note($pdo,'1','t',$mock)===0);
$pdo->exec("UPDATE users SET role='ADMIN',name='Emad',created_at='2025-01-01' WHERE id='t';
    INSERT INTO users (id,name,role,username,created_at) VALUES ('other','Emad','ADMIN','other','2025-01-01');
    INSERT INTO appointments (id,patient_id,doctor_id,starts_at,ends_at,status,session_mode,staff_payment_note,updated_at,notes,created_by_user_id,created_at)
    VALUES ('admin-test','t','d','2026-12-21 17:00','2026-12-21 18:00','CONFIRMED','IN_PERSON','private','2026-12-16','booking','staff','2026-12-15')");
$list=$directory();
check_follow_up(isset($list['t']) && !isset($list['other']) && count($list['t']['timeline'])===2);
check_follow_up($list['t']['timeline'][0]['staff_comment'] && !$list['t']['visits']);
$messages=[];
$before=['id'=>'admin-test','staff_payment_note'=>''];
check_follow_up(follow_up_notify_staff_note($pdo,$before,'private',$mock)===1);
check_follow_up(follow_up_notify_staff_note($pdo,['id'=>'admin-test','staff_payment_note'=>'private'],'private',$mock)===0);
check_follow_up(follow_up_notify_staff_note($pdo,$before,'not saved',$mock)===0);
check_follow_up(follow_up_notify_booking_note($pdo,'admin-test','staff',$mock)===1);
$request=bin2hex(random_bytes(16));
check_follow_up(follow_up_record_call($pdo,$actor,'t','test',$request));
check_follow_up(follow_up_notify_call($pdo,$request,$mock)===1);
check_follow_up(count($messages)===3 && str_contains($messages[0][1],'Emad') && !str_contains($messages[0][1],'private'));
$pdo->exec("UPDATE users SET is_disabled=1 WHERE id='t'");
check_follow_up(follow_up_sms_recipients($pdo)===[]);
echo "OK\n";
