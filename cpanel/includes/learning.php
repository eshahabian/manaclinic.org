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
                    6 => [
                        'title' => 'وقتی فشار بیرون، وسط رابطه می‌نشیند',
                        'summary' => 'درس فصل اول، قسمت ششم؛ فشاری که بیرون از خانه تجربه می‌شود می‌تواند وارد گفت‌وگو شود، بی‌آنکه طرف مقابل سازندهٔ آن فشار باشد.',
                        'label' => 'قسمت ششم',
                        'format' => 'راهنما و تمرین',
                        'image' => '/assets/img/couples-outside-episode6-v1.webp',
                        'image_alt' => 'تصویرسازی دو نفر؛ موجی تیره از بیرون به یکی نزدیک شده و دیگری روبه‌رویش نشسته است',
                        'caption' => 'فشاری که بیرون از خانه است، همیشه با قصد طرف مقابل یکی نیست.',
                        'template' => 'couples_episode_six.php',
                    ],
                    7 => [
                        'title' => 'وقتی معلوم نیست برای چه می‌مانیم',
                        'summary' => 'درس فصل اول، قسمت هفتم؛ ماندن وقتی دلیلش گم شده، و فرق آن با «بیشتر تلاش کن» یا احساس تنبیه.',
                        'label' => 'قسمت هفتم',
                        'format' => 'راهنما و تمرین',
                        'image' => '/assets/img/couples-stay-episode7-v1.webp',
                        'image_alt' => 'تصویرسازی دو نفر که نخی میان دست‌هایشان مانده و هیچ‌کدام آن را نمی‌کشند',
                        'caption' => 'ماندن، با بیشتر تلاش‌کردن یا احساس تنبیه‌شدن یکی نیست.',
                        'template' => 'couples_episode_seven.php',
                        'publish_at' => '2026-12-25 09:00:00',
                    ],
                    8 => [
                        'title' => 'وقتی می‌خواهیم عزیز باشیم',
                        'summary' => 'درس فصل اول، قسمت هشتم؛ نیاز به عزیز بودن، و دفاعی که پیش از شنیده‌شدن جلو می‌آید.',
                        'label' => 'قسمت هشتم',
                        'format' => 'راهنما و تمرین',
                        'image' => '/assets/img/couples-precious-episode8-v1.webp',
                        'image_alt' => 'تصویرسازی یک نفر که فنجانی را پیش می‌آورد و دیگری سپری کاغذی را پایین می‌آورد',
                        'caption' => 'عزیز بودن، از پشت سپرِ دفاع شنیده نمی‌شود.',
                        'template' => 'couples_episode_eight.php',
                        'publish_at' => '2027-01-01 09:00:00',
                    ],
                    9 => [
                        'title' => 'وقتی رابطه به انتخاب تازه می‌رسد',
                        'summary' => 'درس فصل اول، قسمت نهم؛ فرق بردنِ بحث با انتخابی که برای ادامه یا تغییر رابطه لازم است.',
                        'label' => 'قسمت نهم',
                        'format' => 'راهنما و تمرین',
                        'image' => '/assets/img/couples-choice-episode9-v1.webp',
                        'image_alt' => 'تصویرسازی دو نفر کنار دو راه روشن در باغی آرام',
                        'caption' => 'انتخابِ رابطه، با بردنِ بحث یکی نیست.',
                        'template' => 'couples_episode_nine.php',
                        'publish_at' => '2027-01-08 09:00:00',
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
                    6 => [
                        'title' => 'وابستگی / بی‌کفایتی؛ وقتی از پس کار روزمره برنمی‌آییم',
                        'summary' => 'طرح‌وارهٔ شمارهٔ ۶؛ شناخت این باور که بدون کمک زیاد از پس کار روزمره برنمی‌آییم، و تفاوت آن با یک نیاز مشخص به کمک.',
                        'label' => 'طرح‌وارهٔ ۶',
                        'format' => 'راهنما و تمرین',
                        'image' => '/assets/img/schema-dependence-v1.webp',
                        'image_alt' => 'تصویرسازی فردی که برای ماندن استوار، دستش را به صندلی کناری تکیه داده است',
                        'template' => 'schema_dependence.php',
                    ],
                    7 => [
                        'title' => 'آسیب‌پذیری نسبت به ضرر یا بیماری؛ وقتی فاجعه را نزدیک می‌بینیم',
                        'summary' => 'طرح‌وارهٔ شمارهٔ ۷؛ شناخت انتظار فاجعهٔ قریب‌الوقوع، و تفاوت آن با یک احتیاط واقع‌بینانه.',
                        'label' => 'طرح‌وارهٔ ۷',
                        'format' => 'راهنما و تمرین',
                        'image' => '/assets/img/schema-vulnerability-v1.webp',
                        'image_alt' => 'تصویرسازی فردی زیر چتری کاغذی، در اتاقی که بیشترش گرم و آرام است',
                        'template' => 'schema_vulnerability.php',
                        'publish_at' => '2026-12-25 09:00:00',
                    ],
                    8 => [
                        'title' => 'گرفتاری / خود تحول‌نیافته؛ وقتی جدا بودن، گناه حس می‌شود',
                        'summary' => 'طرح‌وارهٔ شمارهٔ ۸؛ شناخت درآمیختگی با دیگری، و تفاوت آن با صمیمیت یا یک ترجیح شخصی.',
                        'label' => 'طرح‌وارهٔ ۸',
                        'format' => 'راهنما و تمرین',
                        'image' => '/assets/img/schema-enmeshment-v1.webp',
                        'image_alt' => 'تصویرسازی دو شنل کاغذی که به هم پیوسته‌اند، کنار صندلی خالی با یک فنجان جدا',
                        'template' => 'schema_enmeshment.php',
                        'publish_at' => '2027-01-01 09:00:00',
                    ],
                    9 => [
                        'title' => 'شکست؛ وقتی یک ناتوانی، همهٔ ما را تعریف می‌کند',
                        'summary' => 'طرح‌وارهٔ شمارهٔ ۹؛ شناخت باور شکست‌خوردگی در مقایسه با دیگران، و تفاوت آن با یک عقب‌ماندگی مشخص.',
                        'label' => 'طرح‌وارهٔ ۹',
                        'format' => 'راهنما و تمرین',
                        'image' => '/assets/img/schema-failure-v1.webp',
                        'image_alt' => 'تصویرسازی فردی کنار نردبانی کوتاه، با یک پله در دسترس',
                        'template' => 'schema_failure.php',
                        'publish_at' => '2027-01-08 09:00:00',
                    ],
                    10 => [
                        'title' => 'استحقاق / بزرگ‌منشی؛ وقتی قاعده برای ما فرق دارد',
                        'summary' => 'طرح‌وارهٔ شمارهٔ ۱۰؛ شناخت انتظار مستثنی‌بودن از قاعدهٔ متقابل، و تفاوت آن با حرمتِ خود.',
                        'label' => 'طرح‌وارهٔ ۱۰',
                        'format' => 'راهنما و تمرین',
                        'image' => '/assets/img/schema-entitlement-v1.webp',
                        'image_alt' => 'تصویرسازی میز گرد با جایگاه‌های برابر و یک نشیمن کمی بلندتر',
                        'template' => 'schema_entitlement.php',
                        'publish_at' => '2027-01-15 09:00:00',
                    ],
                    11 => [
                        'title' => 'خویشتن‌داری / خودانضباطی ناکافی؛ وقتی تحملِ یک قدم سخت است',
                        'summary' => 'طرح‌وارهٔ شمارهٔ ۱۱؛ شناخت رهاکردن هدف به‌خاطر ناکامی، و تفاوت آن با خستگی یا یک لغزش.',
                        'label' => 'طرح‌وارهٔ ۱۱',
                        'format' => 'راهنما و تمرین',
                        'image' => '/assets/img/schema-self-control-v1.webp',
                        'image_alt' => 'تصویرسازی دستی که روی کار کاغذی مانده، در حالی که جرقه‌ای طلایی کنار میز است',
                        'template' => 'schema_self_control.php',
                        'publish_at' => '2027-01-22 09:00:00',
                    ],
                    12 => [
                        'title' => 'اطاعت؛ وقتی برای آرام ماندن، خواسته را پس می‌زنیم',
                        'summary' => 'طرح‌وارهٔ شمارهٔ ۱۲؛ شناخت واگذاری انتخاب از ترس خشم یا طرد، و تفاوت آن با سازش یا موقعیت ناامن.',
                        'label' => 'طرح‌وارهٔ ۱۲',
                        'format' => 'راهنما و تمرین',
                        'image' => '/assets/img/schema-subjugation-v1.webp',
                        'image_alt' => 'تصویرسازی فردی که فنجان خودش را کنار گذاشته و فنجان بزرگ‌تری را به سمت صندلی خالی می‌برد',
                        'template' => 'schema_subjugation.php',
                        'publish_at' => '2027-01-29 09:00:00',
                    ],
                    13 => [
                        'title' => 'ایثار؛ وقتی مراقبت از دیگری، جای خودمان را می‌گیرد',
                        'summary' => 'طرح‌وارهٔ شمارهٔ ۱۳؛ شناخت دادنِ بیش از توان برای پرهیز از گناه، و تفاوت آن با سخاوتِ انتخاب‌شده.',
                        'label' => 'طرح‌وارهٔ ۱۳',
                        'format' => 'راهنما و تمرین',
                        'image' => '/assets/img/schema-self-sacrifice-v1.webp',
                        'image_alt' => 'تصویرسازی فردی که پتو را به صندلی خالی می‌دهد، در حالی که پتوی تا شده‌ای کنار خودش مانده است',
                        'template' => 'schema_self_sacrifice.php',
                        'publish_at' => '2027-02-05 09:00:00',
                    ],
                    14 => [
                        'title' => 'تأییدطلبی / توجه‌طلبی؛ وقتی انتخاب، به تأیید دیگران بند است',
                        'summary' => 'طرح‌وارهٔ شمارهٔ ۱۴؛ شناخت وابسته‌کردن انتخاب به تحسین، و تفاوت آن با شنیدن یک بازخورد مشخص.',
                        'label' => 'طرح‌وارهٔ ۱۴',
                        'format' => 'راهنما و تمرین',
                        'image' => '/assets/img/schema-approval-seeking-v1.webp',
                        'image_alt' => 'تصویرسازی فردی که نقاب لبخند را کمی دور از صورت نگه داشته و به حلقهٔ صندلی‌ها نگاه می‌کند',
                        'template' => 'schema_approval.php',
                        'publish_at' => '2027-02-12 09:00:00',
                    ],
                    15 => [
                        'title' => 'منفی‌گرایی / بدبینی؛ وقتی خطر، بقیهٔ تصویر را پاک می‌کند',
                        'summary' => 'طرح‌وارهٔ شمارهٔ ۱۵؛ شناخت ماندن روی جنبهٔ منفی، و تفاوت آن با دیدن یک خطر واقعی.',
                        'label' => 'طرح‌وارهٔ ۱۵',
                        'format' => 'راهنما و تمرین',
                        'image' => '/assets/img/schema-negativity-v1.webp',
                        'image_alt' => 'تصویرسازی فردی کنار پنجره که به ابری کوچک نگاه می‌کند، در حالی که چراغ و گیاه اتاق روشن‌اند',
                        'template' => 'schema_negativity.php',
                        'publish_at' => '2027-02-19 09:00:00',
                    ],
                    16 => [
                        'title' => 'بازداری هیجانی؛ وقتی احساس، پیش از رسیدنش نگه داشته می‌شود',
                        'summary' => 'طرح‌وارهٔ شمارهٔ ۱۶؛ شناخت نگه‌داشتن احساس و حرف خودانگیخته، و تفاوت آن با حریم یا وقارِ انتخاب‌شده.',
                        'label' => 'طرح‌وارهٔ ۱۶',
                        'format' => 'راهنما و تمرین',
                        'image' => '/assets/img/schema-inhibition-v1.webp',
                        'image_alt' => 'تصویرسازی فردی با دست‌های آرام روی زانو، کنار پنجره‌ای کوچک از نور گرم',
                        'template' => 'schema_inhibition.php',
                        'publish_at' => '2027-02-26 09:00:00',
                    ],
                    17 => [
                        'title' => 'معیارهای سرسختانه / عیب‌جویی افراطی؛ وقتی خوب، هیچ‌وقت کافی نیست',
                        'summary' => 'طرح‌وارهٔ شمارهٔ ۱۷؛ شناخت معیار درونی بسیار سخت، و تفاوت آن با اهمیت‌دادن به کیفیت کار.',
                        'label' => 'طرح‌وارهٔ ۱۷',
                        'format' => 'راهنما و تمرین',
                        'image' => '/assets/img/schema-standards-v1.webp',
                        'image_alt' => 'تصویرسازی فردی که فنجانی را با خط‌کشی طلایی اندازه می‌گیرد، کنار فنجانی که از قبل درست است',
                        'template' => 'schema_standards.php',
                        'publish_at' => '2027-03-05 09:00:00',
                    ],
                    18 => [
                        'title' => 'تنبیه‌گری؛ وقتی اشتباه، مستحق مجازات سخت است',
                        'summary' => 'طرح‌وارهٔ شمارهٔ ۱۸؛ شناخت انتظار مجازات سخت برای خطا، و تفاوت آن با یک پیامد متناسب.',
                        'label' => 'طرح‌وارهٔ ۱۸',
                        'format' => 'راهنما و تمرین',
                        'image' => '/assets/img/schema-punitiveness-v1.webp',
                        'image_alt' => 'تصویرسازی فنجانی ترک‌خورده کنار سوزن و نخ، و سنگی که هنوز پایین نیامده است',
                        'template' => 'schema_punitiveness.php',
                        'publish_at' => '2027-03-12 09:00:00',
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

function mana_learning_clock(?DateTimeImmutable $now = null): DateTimeImmutable
{
    return $now ?? new DateTimeImmutable('now', new DateTimeZone('Asia/Tehran'));
}

/** publish_at is Asia/Tehran local time. Empty means the lesson is already public. */
function mana_learning_lesson_public(array $lesson, ?DateTimeImmutable $now = null): bool
{
    $publishAt = trim((string) ($lesson['publish_at'] ?? ''));
    if ($publishAt === '') return true;
    $when = new DateTimeImmutable($publishAt, new DateTimeZone('Asia/Tehran'));
    return mana_learning_clock($now) >= $when;
}

function mana_learning_publish_label(string $publishAt): string
{
    $when = new DateTimeImmutable($publishAt, new DateTimeZone('Asia/Tehran'));
    $weekdays = ['یکشنبه', 'دوشنبه', 'سه‌شنبه', 'چهارشنبه', 'پنجشنبه', 'جمعه', 'شنبه'];
    $dayName = $weekdays[(int) $when->format('w')];
    $date = function_exists('to_jalali_label') ? to_jalali_label($when->format('Y-m-d')) : $when->format('Y-m-d');
    return $dayName . ' ' . $date . '، ساعت ۹ صبح';
}

function mana_learning_lesson_nav(string $series, int $season, int $episode): string
{
    $item = mana_learning_catalog()[$series] ?? null;
    if ($item === null) return '';
    $lessons = mana_learning_lessons($series, $item, false);
    $index = null;
    foreach ($lessons as $i => $lesson) {
        if ((int) $lesson['season'] === $season && (int) $lesson['episode'] === $episode) {
            $index = $i;
            break;
        }
    }
    if ($index === null) return '';
    $archive = $series === 'schemas' ? '/learn/schemas' : '/learn/' . $series;
    $archiveLabel = $series === 'schemas' ? 'فهرست ۱۸ طرح‌واره' : 'فهرست قسمت‌ها';
    $html = '<nav class="learning-lesson-nav">';
    if ($index > 0 && mana_learning_lesson_public($lessons[$index - 1])) {
        $prev = $lessons[$index - 1];
        $html .= '<a href="' . e(url($prev['path'])) . '">' . e($prev['label']) . '</a>';
    }
    $html .= '<a href="' . e(url($archive)) . '">' . e($archiveLabel) . '</a>';
    if (isset($lessons[$index + 1]) && mana_learning_lesson_public($lessons[$index + 1])) {
        $next = $lessons[$index + 1];
        $html .= '<a href="' . e(url($next['path'])) . '">' . e($next['label']) . '</a>';
    }
    return $html . '</nav>';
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

function mana_learning_lessons(string $slug, array $series, bool $onlyPublic = true, ?DateTimeImmutable $now = null): array
{
    $lessons = [];
    $seasons = $series['seasons'];
    ksort($seasons, SORT_NUMERIC);
    foreach ($seasons as $seasonNumber => $season) {
        $episodes = $season['lessons'];
        ksort($episodes, SORT_NUMERIC);
        foreach ($episodes as $episodeNumber => $lesson) {
            $row = $lesson + [
                'season' => $seasonNumber,
                'episode' => $episodeNumber,
                'season_title' => $season['title'],
                'path' => mana_learning_lesson_path($slug, $seasonNumber, $episodeNumber),
            ];
            if ($onlyPublic && !mana_learning_lesson_public($row, $now)) continue;
            $lessons[] = $row;
        }
    }
    return $lessons;
}
