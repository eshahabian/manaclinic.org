<?php
declare(strict_types=1);

/**
 * پرسش بازدیدکننده در صفحات خدمت.
 * تا تأیید عماد شهابیان یا عطیه گارسچی دیده نمی‌شود و فقط همین دو نفر پاسخ می‌دهند.
 *
 * @return array<string, array{path:string,label:string}>
 */
function service_question_services(): array
{
    return [
        'individual' => ['path' => '/services/individual', 'label' => 'مشاوره فردی'],
        'couples' => ['path' => '/services/couples', 'label' => 'زوج‌درمانی'],
        'child' => ['path' => '/services/child', 'label' => 'مشاوره کودک و نوجوان'],
        'premarital' => ['path' => '/services/premarital', 'label' => 'مشاوره پیش از ازدواج'],
        'family' => ['path' => '/services/family', 'label' => 'خانواده‌درمانی'],
        'assessments' => ['path' => '/services/assessments', 'label' => 'آزمون و ارزیابی'],
        'workshops' => ['path' => '/services/workshops', 'label' => 'کارگاه و دوره'],
    ];
}

function service_question_moderator(?array $user): bool
{
    if (!$user) {
        return false;
    }
    if (function_exists('doctor_is_garsichi') && doctor_is_garsichi($user)) {
        return true;
    }
    $username = strtolower(trim((string) ($user['username'] ?? '')));
    if (in_array($username, ['eshahabian', 'atieh', 'garsichi'], true)) {
        return true;
    }
    $name = (string) ($user['name'] ?? '');

    return str_contains($name, 'عماد') && str_contains($name, 'شهابیان');
}

function ensure_service_questions_schema(PDO $pdo): void
{
    static $ready = false;
    if ($ready) {
        return;
    }
    $pdo->exec("
      CREATE TABLE IF NOT EXISTS service_questions (
        id VARCHAR(32) NOT NULL PRIMARY KEY,
        service_key VARCHAR(32) NOT NULL,
        sample_key VARCHAR(64) NULL,
        question VARCHAR(500) NOT NULL,
        asker_name VARCHAR(80) NOT NULL DEFAULT '',
        asker_user_id VARCHAR(32) NULL,
        status VARCHAR(16) NOT NULL DEFAULT 'pending',
        answer TEXT NULL,
        approved_by VARCHAR(32) NULL,
        approved_at DATETIME NULL,
        answered_by VARCHAR(32) NULL,
        answered_at DATETIME NULL,
        is_sample TINYINT(1) NOT NULL DEFAULT 0,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uq_service_question_sample (sample_key),
        KEY idx_service_question_status (service_key, status, created_at)
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
    service_question_seed_samples($pdo);
    $ready = true;
}

function service_question_seed_samples(PDO $pdo): void
{
    $insert = $pdo->prepare("
      INSERT IGNORE INTO service_questions
        (id, service_key, sample_key, question, asker_name, status, answer, is_sample, approved_at, created_at)
      VALUES (?, ?, ?, ?, '', 'approved', ?, 1, NOW(), NOW())
    ");
    foreach (service_question_samples() as $sample) {
        $insert->execute([
            cuid(),
            $sample['service'],
            $sample['key'],
            $sample['q'],
            $sample['a'],
        ]);
    }
}

/**
 * نمونه پاسخ‌ها از پرسش‌های پرتکرار سایت‌های درمانی ایران نوشته شده‌اند و متن آن سایت‌ها نیستند.
 *
 * @return list<array{key:string,service:string,q:string,a:string}>
 */
function service_question_samples(): array
{
    return [
        [
            'key' => 'couples-separation',
            'service' => 'couples',
            'q' => 'آیا زوج‌درمانی فقط وقتی لازم است که بحث جدایی پیش آمده باشد؟',
            'a' => 'نه. بسیاری از زوج‌ها برای فاصله عاطفی، بحث‌های تکراری یا یک تصمیم مشترک مثل فرزند و پول مراجعه می‌کنند، نه فقط در آستانه جدایی. درمانگر به جای شما تصمیم نمی‌گیرد که بمانید یا جدا شوید.',
        ],
        [
            'key' => 'couples-length',
            'service' => 'couples',
            'q' => 'هر جلسه زوج‌درمانی چقدر طول می‌کشد؟',
            'a' => 'جلسه معمولاً حدود ۵۰ دقیقه است و در زمان خودش شروع می‌شود. اگر دیر برسید، از همان زمان جلسه کم می‌شود. تعداد جلسه‌ها برای همه زوج‌ها یکسان نیست و بعد از جلسه‌های اول روشن‌تر می‌شود.',
        ],
        [
            'key' => 'couples-one-stops',
            'service' => 'couples',
            'q' => 'اگر وسط کار یکی از ما دیگر نیاید چه می‌شود؟',
            'a' => 'درمانگر کسی را مجبور به ماندن نمی‌کند. می‌شود درباره علت نیامدن حرف زد. اگر فقط یک نفر حاضر باشد، ادامه می‌تواند به جلسه فردی منتقل شود.',
        ],
        [
            'key' => 'child-silent',
            'service' => 'child',
            'q' => 'کودک در جلسه اول باید حتماً حرف بزند؟',
            'a' => 'نه. خیلی از کودکان در جلسه اول ساکت یا خجالتی‌اند. درمانگر با بازی، نقاشی یا مشاهده ارتباط می‌گیرد و برای حرف کشیدن عجله نمی‌کند.',
        ],
        [
            'key' => 'child-anger-age',
            'service' => 'child',
            'q' => 'پرخاشگری کودک از چه سنی به مراجعه نیاز دارد؟',
            'a' => 'سن به‌تنهایی معیار نیست. اگر پرخاشگری مکرر یا آسیب‌زا شده، یا هم در خانه و هم در مدرسه دیده می‌شود، ارزیابی به‌جا است. خشم گاه‌به‌گاه بخشی از رشد است.',
        ],
        [
            'key' => 'child-privacy',
            'service' => 'child',
            'q' => 'حرف‌های نوجوان را به والدین منتقل می‌کنید؟',
            'a' => 'گزارش کلمه‌به‌کلمه داده نمی‌شود. در شروع جلسات روشن می‌شود چه چیزی میان درمانگر و نوجوان می‌ماند و در چه صورتی، برای حفظ ایمنی، موضوع با والدین در میان گذاشته می‌شود.',
        ],
        [
            'key' => 'individual-first',
            'service' => 'individual',
            'q' => 'جلسه اول مشاوره فردی را از کجا شروع کنم؟',
            'a' => 'لازم نیست موضوع را مرتب و با نتیجه آماده کنید. بگویید چه چیزی شما را آورده و از کی شروع شده است. هدف‌ها بعد از همین شناخت چیده می‌شود.',
        ],
        [
            'key' => 'individual-anxiety',
            'service' => 'individual',
            'q' => 'مشاوره فردی برای اضطراب هم مناسب است؟',
            'a' => 'اگر نگرانی، خواب، کار یا رابطه را گرفته باشد، جلسه فردی جا دارد. درمانگر اول شرایط شما را می‌شنود و از روی یک عنوان تشخیص قطعی نمی‌گذارد.',
        ],
        [
            'key' => 'individual-psychiatrist',
            'service' => 'individual',
            'q' => 'این جلسه با مراجعه به روانپزشک چه فرقی دارد؟',
            'a' => 'نوبت مانا کلینیک برای گفت‌وگو و روان‌درمانی است. تصمیم درباره دارو کار پزشک روانپزشک است. اگر بررسی پزشکی لازم باشد، درمانگر آن را با شما در میان می‌گذارد.',
        ],
        [
            'key' => 'premarital-legal',
            'service' => 'premarital',
            'q' => 'مشاوره پیش از ازدواج جای کلاس ثبت ازدواج را می‌گیرد؟',
            'a' => 'نه. کلاس و آزمایش مراکز بهداشت برای ثبت ازدواج جداست و مانا کلینیک مدرک آن مرحله را نمی‌دهد. این جلسات برای شناخت انتظارها، تفاوت‌ها و شیوه حل اختلاف است.',
        ],
        [
            'key' => 'premarital-doubt',
            'service' => 'premarital',
            'q' => 'اگر هنوز برای ازدواج مردد باشیم، آمدن فایده دارد؟',
            'a' => 'اگر هر دو نفر حاضر به حرف زدن باشند، تردید می‌تواند موضوع جلسه باشد. درمانگر به جای شما تصمیم نمی‌گیرد که ازدواج کنید یا نه.',
        ],
        [
            'key' => 'premarital-topics',
            'service' => 'premarital',
            'q' => 'در جلسه پیش از ازدواج درباره چه چیزهایی حرف می‌زنیم؟',
            'a' => 'ارزش‌ها، پول، رابطه با خانواده‌ها، فرزند، صمیمیت و شیوه حل اختلاف. دوست داشتن به‌تنهایی این موضوع‌ها را روشن نمی‌کند.',
        ],
        [
            'key' => 'family-when',
            'service' => 'family',
            'q' => 'کی به‌جای جلسه دونفره باید خانواده را بیاوریم؟',
            'a' => 'وقتی موضوع بین والد و فرزند یا چند نفر از خانه است، خانواده‌درمانی مناسب‌تر است. رابطه دو شریک عاطفی در زوج‌درمانی دیده می‌شود. درمانگر بعد از شنیدن موضوع ممکن است ترکیب جلسه را عوض کند.',
        ],
        [
            'key' => 'family-who',
            'service' => 'family',
            'q' => 'همه فرزندان باید در هر جلسه خانواده باشند؟',
            'a' => 'نه. سن کودک، موضوع و ایمنی رابطه تعیین می‌کند چه کسی بیاید. گاهی فقط والدین در جلسه هستند.',
        ],
        [
            'key' => 'family-hotline',
            'service' => 'family',
            'q' => 'مشاوره خانواده شبانه‌روزی هم دارید؟',
            'a' => 'نه. نوبت حضوری در سعادت‌آباد یا آنلاین طبق برنامه درمانگر است. اگر کسی در خطر فوری است با اورژانس ۱۱۵ تماس بگیرید.',
        ],
        [
            'key' => 'assessments-online',
            'service' => 'assessments',
            'q' => 'تست رایگان اینترنتی به‌جای ارزیابی کافی است؟',
            'a' => 'معمولاً نه. بسیاری از آن تست‌ها سرگرمی یا تیپ‌شناسی‌اند و تشخیص بالینی نیستند. ارزیابی روان‌شناختی کنار مصاحبه و توسط متخصص خوانده می‌شود.',
        ],
        [
            'key' => 'assessments-score',
            'service' => 'assessments',
            'q' => 'نمره آزمون افسردگی یعنی تشخیص قطعی؟',
            'a' => 'نه. پرسشنامه شدت نشانه‌ها را در یک بازه نشان می‌دهد و جای مصاحبه، و در صورت نیاز بررسی پزشکی، را نمی‌گیرد.',
        ],
        [
            'key' => 'assessments-mbti',
            'service' => 'assessments',
            'q' => 'MBTI همان آزمون بالینی شخصیت است؟',
            'a' => 'نه. MBTI یک تیپ‌شناسی رایج است. آزمون‌هایی مثل نئو یا MMPI کاربرد دیگری دارند و تفسیر تخصصی می‌خواهند. آزمون‌های معرفی‌شده کلینیک در صفحه آزمون‌ها آمده است.',
        ],
        [
            'key' => 'workshops-instead',
            'service' => 'workshops',
            'q' => 'شرکت در کارگاه جای جلسه درمان را می‌گیرد؟',
            'a' => 'نه. کارگاه آموزش و تمرین گروهی است. جلسه درمان فضای خصوصی برای مسئله شخصی شماست. اگر ناراحتی شدید است، نوبت مشاوره فردی مناسب‌تر است.',
        ],
        [
            'key' => 'workshops-certificate',
            'service' => 'workshops',
            'q' => 'بعد از کارگاه مدرک دانشگاهی یا بین‌المللی می‌گیریم؟',
            'a' => 'این صفحه چنین مدرکی وعده نمی‌دهد. اگر برنامه‌ای گواهی حضور داشته باشد، فقط در توضیح همان برنامه نوشته می‌شود.',
        ],
        [
            'key' => 'workshops-mode',
            'service' => 'workshops',
            'q' => 'کارگاه آنلاین است یا حضوری؟',
            'a' => 'نوع برگزاری و زمان هر برنامه روی همان کارت نوشته شده است. دوره آفلاین با کارگاه زنده یکی نیست.',
        ],
    ];
}

/**
 * @return list<array<string, mixed>>
 */
function service_questions_visible(PDO $pdo, string $serviceKey): array
{
    ensure_service_questions_schema($pdo);
    $stmt = $pdo->prepare("
      SELECT * FROM service_questions
      WHERE service_key=? AND status='approved'
      ORDER BY is_sample DESC, created_at ASC
    ");
    $stmt->execute([$serviceKey]);

    return $stmt->fetchAll() ?: [];
}

/**
 * @return list<array<string, mixed>>
 */
function service_questions_pending(PDO $pdo, string $serviceKey): array
{
    ensure_service_questions_schema($pdo);
    $stmt = $pdo->prepare("
      SELECT * FROM service_questions
      WHERE service_key=? AND status='pending'
      ORDER BY created_at ASC
    ");
    $stmt->execute([$serviceKey]);

    return $stmt->fetchAll() ?: [];
}

function service_question_plain(string $value, int $max): string
{
    $value = trim(preg_replace('/\s+/u', ' ', str_replace(["\r", "\n"], ' ', $value)) ?? '');
    if (mb_strlen($value) > $max) {
        $value = mb_substr($value, 0, $max);
    }

    return $value;
}

function service_question_submit(PDO $pdo, string $serviceKey, string $question, string $askerName): string
{
    ensure_service_questions_schema($pdo);
    $question = service_question_plain($question, 400);
    $askerName = service_question_plain($askerName, 60);
    if (mb_strlen($question) < 8) {
        return 'پرسش را کمی روشن‌تر بنویسید.';
    }
    $dup = $pdo->prepare("
      SELECT id FROM service_questions
      WHERE service_key=? AND question=? AND created_at >= DATE_SUB(NOW(), INTERVAL 6 HOUR)
      LIMIT 1
    ");
    $dup->execute([$serviceKey, $question]);
    if ($dup->fetch()) {
        return '';
    }
    $user = function_exists('current_user') ? current_user() : null;
    $id = cuid();
    $pdo->prepare("
      INSERT INTO service_questions (id, service_key, question, asker_name, asker_user_id, status, created_at)
      VALUES (?, ?, ?, ?, ?, 'pending', NOW())
    ")->execute([
        $id,
        $serviceKey,
        $question,
        $askerName,
        is_array($user) ? (string) ($user['id'] ?? '') : null,
    ]);
    service_question_notify($pdo, $serviceKey, $id);

    return '';
}

function service_question_notify(PDO $pdo, string $serviceKey, string $questionId): void
{
    $meta = service_question_services()[$serviceKey] ?? null;
    if ($meta === null) {
        return;
    }
    if (!function_exists('sms_send_immediate')) {
        require_once __DIR__ . '/sms_service.php';
    }
    if (!function_exists('sms_send_immediate') || !function_exists('sms_connection_ready')) {
        return;
    }
    try {
        if (!sms_connection_ready($pdo)) {
            return;
        }
        if (function_exists('ensure_users_disabled_schema')) {
            ensure_users_disabled_schema($pdo);
        }
        $page = $meta['label'];
        $body = function_exists('sms_template_render')
            ? sms_template_render($pdo, 'service_question', [
                'page' => $page,
                'url' => function_exists('seo_absolute_url') ? seo_absolute_url($meta['path']) . '#questions' : $meta['path'],
            ])
            : '';
        if ($body === '' || !str_contains($body, $page)) {
            $body = 'مانا کلینیک: پرسش تازه در بخش ' . $page . ' ثبت شد.';
        }
        $rows = $pdo->query("
          SELECT id, phone, username, name
          FROM users
          WHERE COALESCE(is_disabled,0)=0
            AND (
              LOWER(username) IN ('eshahabian', 'atieh', 'garsichi')
              OR (name LIKE '%عماد%' AND name LIKE '%شهابیان%')
              OR name LIKE '%گارسچی%'
              OR name LIKE '%گرسچی%'
            )
        ")->fetchAll() ?: [];
        $sent = 0;
        foreach ($rows as $row) {
            if (!service_question_moderator($row)) {
                continue;
            }
            $result = sms_send_immediate(
                $pdo,
                (string) ($row['phone'] ?? ''),
                $body,
                'service_question',
                'service-question:' . $questionId . ':' . (string) ($row['id'] ?? ''),
                date('Y-m-d H:i:s', time() + 3 * 86400),
                ['entity' => 'service_question', 'id' => $questionId, 'service' => $serviceKey, 'page' => $page]
            );
            if (!empty($result['ok'])) {
                $sent++;
            }
        }
        if ($sent === 0) {
            error_log('service question sms not sent for ' . $serviceKey);
        }
    } catch (Throwable $e) {
        error_log('service question sms failed');
    }
}

function service_question_find(PDO $pdo, string $id, string $serviceKey): ?array
{
    $stmt = $pdo->prepare('SELECT * FROM service_questions WHERE id=? AND service_key=? LIMIT 1');
    $stmt->execute([$id, $serviceKey]);
    $row = $stmt->fetch();

    return is_array($row) ? $row : null;
}

function service_question_moderate(PDO $pdo, string $serviceKey, string $id, string $intent, string $answer): string
{
    ensure_service_questions_schema($pdo);
    $user = function_exists('current_user') ? current_user() : null;
    if (!service_question_moderator($user)) {
        return 'این کار فقط برای عماد شهابیان و عطیه گارسچی است.';
    }
    $row = service_question_find($pdo, $id, $serviceKey);
    if ($row === null) {
        return 'پرسش پیدا نشد.';
    }
    $userId = (string) ($user['id'] ?? '');
    if ($intent === 'hide') {
        $pdo->prepare("UPDATE service_questions SET status='rejected' WHERE id=? AND service_key=?")->execute([$id, $serviceKey]);

        return 'پرسش از صفحه برداشته شد.';
    }
    if ($intent === 'approve') {
        $pdo->prepare("
          UPDATE service_questions
          SET status='approved', approved_by=?, approved_at=NOW()
          WHERE id=? AND service_key=?
        ")->execute([$userId, $id, $serviceKey]);

        return 'پرسش تأیید شد و در صفحه دیده می‌شود.';
    }
    if ($intent === 'answer') {
        $answer = trim($answer);
        if (mb_strlen($answer) < 2 || mb_strlen($answer) > 2000) {
            return 'پاسخ را بنویسید. حداکثر ۲۰۰۰ نویسه.';
        }
        $pdo->prepare("
          UPDATE service_questions
          SET status='approved', answer=?, answered_by=?, answered_at=NOW(),
              approved_by=COALESCE(approved_by, ?), approved_at=COALESCE(approved_at, NOW())
          WHERE id=? AND service_key=?
        ")->execute([$answer, $userId, $userId, $id, $serviceKey]);

        return 'پاسخ ذخیره شد و پرسش در صفحه نمایش داده می‌شود.';
    }

    return 'درخواست نامعتبر است.';
}

/**
 * @param array<string, mixed> $jsonLd
 * @return array<string, mixed>
 */
function service_questions_extend_json_ld(array $jsonLd, PDO $pdo, string $serviceKey): array
{
    try {
        $entities = [];
        foreach (service_questions_visible($pdo, $serviceKey) as $row) {
            $question = trim((string) ($row['question'] ?? ''));
            $answer = trim((string) ($row['answer'] ?? ''));
            if ($question === '' || $answer === '') {
                continue;
            }
            $entities[] = [
                '@type' => 'Question',
                'name' => $question,
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $answer],
            ];
        }
        if ($entities === [] || !isset($jsonLd['@graph']) || !is_array($jsonLd['@graph'])) {
            return $jsonLd;
        }
        foreach ($jsonLd['@graph'] as $index => $node) {
            if (($node['@type'] ?? '') !== 'FAQPage' || !isset($node['mainEntity']) || !is_array($node['mainEntity'])) {
                continue;
            }
            $jsonLd['@graph'][$index]['mainEntity'] = array_merge($node['mainEntity'], $entities);

            return $jsonLd;
        }
        $meta = service_question_services()[$serviceKey] ?? null;
        if ($meta !== null) {
            $jsonLd['@graph'][] = service_faq_json_ld($meta['path'], array_map(
                static fn (array $row): array => ['q' => (string) $row['question'], 'a' => (string) $row['answer']],
                array_values(array_filter(
                    service_questions_visible($pdo, $serviceKey),
                    static fn (array $row): bool => trim((string) ($row['answer'] ?? '')) !== ''
                ))
            ));
        }
    } catch (Throwable $e) {
        return $jsonLd;
    }

    return $jsonLd;
}

function service_questions_section_html(PDO $pdo, string $serviceKey): string
{
    $meta = service_question_services()[$serviceKey] ?? null;
    $faqItems = service_faq_html($serviceKey);
    if ($meta === null && $faqItems === '') {
        return '';
    }
    $visible = [];
    $pending = [];
    $moderator = false;
    if ($meta !== null) {
        try {
            ensure_service_questions_schema($pdo);
            $visible = service_questions_visible($pdo, $serviceKey);
            $user = function_exists('current_user') ? current_user() : null;
            $moderator = service_question_moderator($user);
            $pending = $moderator ? service_questions_pending($pdo, $serviceKey) : [];
        } catch (Throwable $e) {
            $visible = [];
            $pending = [];
            $moderator = false;
        }
    }

    ob_start();
    ?>
    <section class="service-detail-faq" id="faq" aria-labelledby="service-faq-heading">
      <h2 id="service-faq-heading">سوالات متداول</h2>
      <div id="questions"></div>
      <p class="muted">پرسش‌هایی که پیش از شروع این خدمت بیشتر پرسیده می‌شود. اگر پرسش شما در این فهرست نیست، پایین همین بخش بنویسید تا بعد از تأیید کلینیک همین‌جا دیده شود.</p>
      <?php if ($moderator && $pending === []): ?>
        <p class="muted">پرسش تازه‌ای در انتظار تأیید نیست.</p>
      <?php endif; ?>
      <?php if ($moderator && $pending !== []): ?>
        <div class="service-questions-mod">
          <?php foreach ($pending as $row): ?>
            <?php service_question_moderator_card($serviceKey, $row, true); ?>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
      <div class="faq-list">
        <?= $faqItems ?>
        <?php foreach ($visible as $row): ?>
          <details class="faq-item">
            <summary><?= e((string) $row['question']) ?></summary>
            <div class="faq-answer">
              <?php if (trim((string) ($row['asker_name'] ?? '')) !== ''): ?>
                <p class="muted"><?= e((string) $row['asker_name']) ?></p>
              <?php endif; ?>
              <?php if (trim((string) ($row['answer'] ?? '')) !== ''): ?>
                <p><?= e((string) $row['answer']) ?></p>
              <?php else: ?>
                <p>این پرسش تأیید شده و پاسخ آن به‌زودی در همین‌جا نوشته می‌شود.</p>
              <?php endif; ?>
              <?php if ($moderator): ?>
                <?php service_question_moderator_card($serviceKey, $row, false); ?>
              <?php endif; ?>
            </div>
          </details>
        <?php endforeach; ?>
      </div>
      <?php if ($meta !== null): ?>
      <form class="service-questions-form" method="post" action="<?= e(url('/services/questions')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="intent" value="ask">
        <input type="hidden" name="service_key" value="<?= e($serviceKey) ?>">
        <input class="footer-consult-hp" type="text" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">
        <label class="label" for="service-question-<?= e($serviceKey) ?>">پرسش شما</label>
        <label class="sr-only" for="service-question-name-<?= e($serviceKey) ?>">نام، اگر مایلید کنار پرسش دیده شود</label>
        <input class="input" id="service-question-name-<?= e($serviceKey) ?>" name="asker_name" maxlength="60" autocomplete="name" placeholder="نام، اگر مایلید کنار پرسش دیده شود">
        <textarea class="input" id="service-question-<?= e($serviceKey) ?>" name="question" required maxlength="400" rows="3" placeholder="پرسش خود را درباره این خدمت بنویسید"></textarea>
        <button class="btn btn-primary" type="submit">ثبت پرسش</button>
      </form>
      <?php endif; ?>
    </section>
    <?php

    return (string) ob_get_clean();
}

/**
 * @param array<string, mixed> $row
 */
function service_question_moderator_card(string $serviceKey, array $row, bool $pending): void
{
    $id = (string) ($row['id'] ?? '');
    ?>
    <form class="service-question-tools" method="post" action="<?= e(url('/services/questions')) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="service_key" value="<?= e($serviceKey) ?>">
      <input type="hidden" name="id" value="<?= e($id) ?>">
      <?php if ($pending): ?>
        <p><strong><?= e((string) ($row['question'] ?? '')) ?></strong></p>
        <button class="btn btn-outline" type="submit" name="intent" value="approve">تأیید و نمایش پرسش</button>
      <?php endif; ?>
      <label class="label" for="service-answer-<?= e($id) ?>">پاسخ کلینیک</label>
      <textarea class="input" id="service-answer-<?= e($id) ?>" name="answer" maxlength="2000" rows="4"><?= e((string) ($row['answer'] ?? '')) ?></textarea>
      <div class="service-question-actions">
        <button class="btn btn-primary" type="submit" name="intent" value="answer"><?= $pending ? 'ثبت پاسخ و نمایش' : 'ذخیره پاسخ' ?></button>
        <button class="btn btn-outline" type="submit" name="intent" value="hide">برداشتن از صفحه</button>
      </div>
    </form>
    <?php
}
