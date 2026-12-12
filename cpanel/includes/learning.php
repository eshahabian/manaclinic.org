<?php
declare(strict_types=1);

// Public learning catalogue. Add a lesson only when its content is ready.
function mana_learning_catalog(): array
{
    return [
        'couples-therapy' => [
            'title' => 'درس‌هایی از Couples Therapy',
            'description' => 'رابطه از زاویه‌ای دیگر؛ درس‌هایی برای تأمل دربارهٔ رابطه با نقطهٔ شروع مستند زوج‌درمانی با اورنا گورالنیک.',
            'image' => '/assets/img/couples-two-meanings-v2.webp',
            'image_alt' => 'تصویرسازی مفهومی دو برداشت متفاوت در رابطه',
            'cadence' => 'مجموعهٔ هفتگی',
            'seasons' => [
                1 => ['title' => 'فصل اول', 'lessons' => [
                    1 => [
                        'title' => 'سرِ اتفاق دعوا می‌کنیم، یا سرِ معنای آن؟',
                        'summary' => 'یک اتفاق، دو برداشت متفاوت؛ همراه با تمرین جداکردن اتفاق از برداشت.',
                        'label' => 'قسمت اول',
                        'format' => 'متن و تمرین',
                        'image' => '/assets/img/couples-two-meanings-v2.webp',
                        'image_alt' => 'تصویرسازی مفهومی دو برداشت متفاوت در رابطه',
                        'template' => 'couples_therapy.php',
                    ],
                    2 => ['title' => 'اعتماد با اصرار برنمی‌گردد', 'summary' => 'درس آموزشی با نقطهٔ شروع خلاصهٔ فصل اول، اپیزود دوم؛ اعتماد، نیاز و مرزهای رابطه.', 'label' => 'قسمت دوم', 'format' => 'راهنما و تمرین', 'image' => '/assets/img/couples-trust-episode2-v1.webp', 'image_alt' => 'تصویرسازی ساختن تدریجی پل اعتماد میان دو نفر', 'template' => 'couples_episode_two.php'],
                    3 => [
                        'title' => 'وقتی گفت‌وگو گره می‌خورد، چطور ادامه بدهیم؟',
                        'summary' => 'درس فصل اول، قسمت سوم؛ مکث، شنیدن و بازگشت به گفت‌وگو.',
                        'label' => 'قسمت سوم',
                        'format' => 'راهنما و تمرین',
                        'image' => '/assets/img/couples-listening-episode3-v1.webp',
                        'image_alt' => 'تصویرسازی گفت‌وگوی یک زوج، در حالی که یکی حرف می‌زند و دیگری گوش می‌دهد',
                        'template' => 'couples_episode_three.php',
                    ],
                    4 => [
                        'title' => 'وقتی قصهٔ خانواده، وسط رابطهٔ امروز می‌نشیند',
                        'summary' => 'درس فصل اول، قسمت چهارم؛ تجربهٔ قدیمی خانواده می‌تواند انتظار امروز را رنگ کند، بی‌آنکه طرف مقابل جای آن قصه را بگیرد.',
                        'label' => 'قسمت چهارم',
                        'format' => 'راهنما و تمرین',
                        'image' => '/assets/img/couples-family-past-episode4-v1.webp',
                        'image_alt' => 'تصویرسازی دو نفر در زمان حال، با سایه‌های کم‌رنگ نسل قبل در پس‌زمینه',
                        'template' => 'couples_episode_four.php',
                    ],
                    5 => [
                        'title' => 'وقتی حس می‌کنیم برایش مهم نیستیم',
                        'summary' => 'درس فصل اول، قسمت پنجم؛ یک رفتار امروز می‌تواند خیلی زود معنای «برایم مهم نیست» بگیرد، بی‌آنکه ریشهٔ این حس همان قصد طرف مقابل باشد.',
                        'label' => 'قسمت پنجم',
                        'format' => 'راهنما و تمرین',
                        'image' => '/assets/img/couples-care-episode5-v1.webp',
                        'image_alt' => 'تصویرسازی دو نفر؛ یکی فنجان را پیش می‌آورد و دیگری کمی به درون برگشته است',
                        'template' => 'couples_episode_five.php',
                    ],
                ]],
            ],
        ],
        'schemas' => [
            'title' => 'شناخت طرح‌واره‌ها',
            'description' => 'شناخت الگوهای تکرارشوندهٔ زندگی؛ شروع با طرح‌وارهٔ رهاشدگی / بی‌ثباتی، نشانه‌ها و راه‌های کارکردن روی آن.',
            'image' => '/assets/img/schema-abandonment-v1.webp',
            'image_alt' => 'تصویرسازی مفهومی ترس از نبودن دیگری و ساختن احساس امنیت',
            'cadence' => 'مجموعهٔ آموزشی',
            'seasons' => [
                1 => ['title' => 'فصل اول', 'lessons' => [
                    1 => [
                        'title' => 'رهاشدگی / بی‌ثباتی؛ وقتی از رفتن دیگری می‌ترسیم',
                        'summary' => 'معنا، نشانه‌های احتمالی، چرخهٔ رابطه و تمرین‌های مقدماتی؛ همراه با معرفی مسیر درمان و منابع.',
                        'label' => 'طرح‌وارهٔ ۱',
                        'format' => 'راهنما و تمرین',
                        'image' => '/assets/img/schema-abandonment-v1.webp',
                        'image_alt' => 'تصویرسازی فردی کنار یک صندلی خالی',
                        'template' => 'schema_abandonment.php',
                    ],
                    2 => ['title' => 'بی‌اعتمادی / بدرفتاری؛ وقتی انتظار آسیب داریم', 'summary' => 'طرح‌وارهٔ شمارهٔ ۲؛ شناخت نشانه‌ها، مرزهای امن و راه‌های کمک.', 'label' => 'طرح‌وارهٔ ۲', 'format' => 'راهنما و تمرین', 'image' => '/assets/img/schema-mistrust-v1.webp', 'image_alt' => 'تصویرسازی مرزهای امن و اعتماد تدریجی', 'template' => 'schema_mistrust.php'],
                    3 => [
                        'title' => 'محرومیت هیجانی؛ وقتی انتظار نداریم شنیده شویم',
                        'summary' => 'شناخت نیاز به محبت، همدلی و حمایت، همراه با تمرین بیان یک نیاز مشخص.',
                        'label' => 'طرح‌وارهٔ ۳',
                        'format' => 'راهنما و تمرین',
                        'image' => '/assets/img/schema-emotional-deprivation-v1.webp',
                        'image_alt' => 'تصویرسازی فردی نشسته کنار جای خالی روی مبل',
                        'template' => 'schema_emotional_deprivation.php',
                    ],
                    4 => [
                        'title' => 'نقص / شرم؛ وقتی می‌ترسیم اگر دیده شویم، پس زده شویم',
                        'summary' => 'طرح‌وارهٔ شمارهٔ ۴؛ شناخت احساس نقص، تفاوت آن با یک اشتباه مشخص، و تمرین حرف‌زدن بدون برچسب کلی.',
                        'label' => 'طرح‌وارهٔ ۴',
                        'format' => 'راهنما و تمرین',
                        'image' => '/assets/img/schema-defectiveness-v1.webp',
                        'image_alt' => 'تصویرسازی فردی نشسته کنار نقابی که کنار گذاشته شده است',
                        'template' => 'schema_defectiveness.php',
                    ],
                    5 => [
                        'title' => 'انزوای اجتماعی / بیگانگی؛ وقتی میان جمع هم غریبه‌ایم',
                        'summary' => 'طرح‌وارهٔ شمارهٔ ۵؛ شناخت احساس متفاوت‌بودن و جدا ماندن از جمع، و تفاوت آن با تنهایی یا طرد واقعی.',
                        'label' => 'طرح‌وارهٔ ۵',
                        'format' => 'راهنما و تمرین',
                        'image' => '/assets/img/schema-social-isolation-v1.webp',
                        'image_alt' => 'تصویرسازی فردی نشسته کنار حلقه‌ای از صندلی‌ها، با یک صندلی خالی در کنارش',
                        'template' => 'schema_social_isolation.php',
                    ],
                ]],
            ],
        ],
    ];
}

function mana_learning_lesson_path(string $series, int $season, int $episode): string
{
    if ($series === 'schemas') return '/learn/schemas/' . $episode;
    return '/learn/' . $series . '/season-' . $season . '/episode-' . $episode;
}

function mana_schema_names(): array
{
    return [1 => 'رهاشدگی / بی‌ثباتی', 2 => 'بی‌اعتمادی / بدرفتاری', 3 => 'محرومیت هیجانی',
        4 => 'نقص / شرم', 5 => 'انزوای اجتماعی / بیگانگی', 6 => 'وابستگی / بی‌کفایتی',
        7 => 'آسیب‌پذیری نسبت به ضرر یا بیماری', 8 => 'گرفتاری / خود تحول‌نیافته', 9 => 'شکست',
        10 => 'استحقاق / بزرگ‌منشی', 11 => 'خویشتن‌داری / خودانضباطی ناکافی', 12 => 'اطاعت',
        13 => 'ایثار', 14 => 'تأییدطلبی / توجه‌طلبی', 15 => 'منفی‌گرایی / بدبینی',
        16 => 'بازداری هیجانی', 17 => 'معیارهای سرسختانه / عیب‌جویی افراطی', 18 => 'تنبیه‌گری'];
}

function mana_learning_fa_number(int $number): string
{
    return strtr((string) $number, ['0'=>'۰','1'=>'۱','2'=>'۲','3'=>'۳','4'=>'۴','5'=>'۵','6'=>'۶','7'=>'۷','8'=>'۸','9'=>'۹']);
}

function mana_learning_lessons(string $slug, array $series): array
{
    $lessons = [];
    $seasons = $series['seasons'];
    ksort($seasons, SORT_NUMERIC);
    foreach ($seasons as $seasonNumber => $season) {
        $episodes = $season['lessons'];
        ksort($episodes, SORT_NUMERIC);
        foreach ($episodes as $episodeNumber => $lesson) {
            $lessons[] = $lesson + [
                'season' => $seasonNumber,
                'episode' => $episodeNumber,
                'season_title' => $season['title'],
                'path' => mana_learning_lesson_path($slug, $seasonNumber, $episodeNumber),
            ];
        }
    }
    return $lessons;
}
