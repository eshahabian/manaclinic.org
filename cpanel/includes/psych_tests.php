<?php
declare(strict_types=1);
require_once __DIR__ . '/bdi.php';
require_once __DIR__ . '/psych_assessments.php';

/**
 * فهرست آزمون‌های روانشناسی — دادهٔ اولیه تا محتوا از طرف شما جایگزین شود.
 */
function psych_tests_catalog(): array
{
    $tests = [
        [
            'slug' => 'bdi',
            'title' => 'پرسشنامه افسردگی بک',
            'abbr' => 'BDI-II',
            'category' => 'خلقی',
            'description' => 'بررسی شدت نشانه‌های افسردگی در دو هفته اخیر.',
            'duration' => '۵–۱۰ دقیقه',
            'ready' => psych_assessment_enabled('bdi') && bdi_licensed_form() !== null,
        ],
        [
            'slug' => 'bai',
            'title' => 'پرسشنامه اضطراب بک',
            'abbr' => 'BAI',
            'category' => 'اضطراب',
            'description' => 'ارزیابی شدت علائم جسمی و روانی اضطراب.',
            'duration' => '۵–۱۰ دقیقه',
            'ready' => false,
        ],
        [
            'slug' => 'dass-21',
            'title' => 'مقیاس افسردگی، اضطراب و استرس',
            'abbr' => 'DASS-21',
            'category' => 'غربالگری',
            'description' => 'سه بعد افسردگی، اضطراب و استرس را هم‌زمان می‌سنجد.',
            'duration' => '۵ دقیقه',
            'ready' => false,
        ],
        [
            'slug' => 'ghq',
            'title' => 'پرسشنامه سلامت عمومی',
            'abbr' => 'GHQ-28',
            'category' => 'سلامت عمومی',
            'description' => 'غربالگری وضعیت روانی و علائم ناراحتی در چند هفته اخیر.',
            'duration' => '۱۰ دقیقه',
            'ready' => false,
        ],
        [
            'slug' => 'scl-90',
            'title' => 'فهرست علائم SCL-90',
            'abbr' => 'SCL-90-R',
            'category' => 'علائم',
            'description' => 'بررسی طیف علائم روانی از اضطراب تا افسردگی و وسواس.',
            'duration' => '۱۵–۲۰ دقیقه',
            'ready' => false,
        ],
        [
            'slug' => 'pss',
            'title' => 'مقیاس استرس ادراک‌شده',
            'abbr' => 'PSS-10',
            'category' => 'استرس',
            'description' => 'میزان استرس درک‌شده در یک ماه گذشته.',
            'duration' => '۵ دقیقه',
            'ready' => false,
        ],
        [
            'slug' => 'neo',
            'title' => 'پرسشنامه شخصیت پنج‌گانه',
            'abbr' => 'NEO-FFI',
            'category' => 'شخصیت',
            'description' => 'پروفایل شخصیت بر پایهٔ پنج عامل اصلی (بیگ فایو).',
            'duration' => '۱۵ دقیقه',
            'ready' => false,
        ],
        [
            'slug' => 'swls',
            'title' => 'مقیاس رضایت از زندگی',
            'abbr' => 'SWLS',
            'category' => 'رفاه ذهنی',
            'description' => 'سنجش میزان رضایت کلی فرد از زندگی.',
            'duration' => '۲ دقیقه',
            'ready' => false,
        ],
        [
            'slug' => 'mmpi',
            'title' => 'آزمون شخصیت مینه‌سوتا',
            'abbr' => 'MMPI-2',
            'category' => 'بالینی',
            'description' => 'ارزیابی جامع شخصیت و علائم روانی؛ تفسیر تخصصی لازم دارد.',
            'duration' => '۶۰–۹۰ دقیقه',
            'ready' => false,
        ],
        [
            'slug' => 'ybocs',
            'title' => 'مقیاس وسواس ییل-براون',
            'abbr' => 'Y-BOCS',
            'category' => 'وسواس',
            'description' => 'سنجش شدت افکار و اعمال اجباری (وسواس).',
            'duration' => '۱۰ دقیقه',
            'ready' => false,
        ],
        [
            'slug' => 'couples',
            'title' => 'آزمون زوج‌درمانی',
            'abbr' => 'میان ما',
            'category' => 'رابطه',
            'description' => 'آزمون شناخت زوجین در سایت میان ما.',
            'duration' => '',
            'external_url' => 'https://miyanema.ir/',
            'ready' => false,
        ],
    ];
    foreach ($tests as &$item) {
        $item['image'] = '/assets/img/tests/' . $item['slug'] . '.webp';
        if (!empty($item['external_url'])) {
            $item['enabled'] = false;
            $item['ready'] = false;
            continue;
        }
        $item['enabled'] = psych_assessment_enabled($item['slug']);
        $item['ready'] = $item['enabled'] && ($item['slug'] === 'bdi'
            ? bdi_licensed_form() !== null : psych_assessment_form($item['slug']) !== null);
    }
    unset($item);
    return $tests;
}

function psych_test_by_slug(string $slug): ?array
{
    foreach (psych_tests_catalog() as $test) {
        if ($test['slug'] === $slug) {
            return $test;
        }
    }

    return null;
}

function should_show_tests_sidebar(): bool
{
    if (!empty($GLOBALS['hideTestsSidebar'])) {
        return false;
    }

    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $base = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/\\');
    if ($base && $base !== '/' && str_starts_with($path, $base)) {
        $path = substr($path, strlen($base)) ?: '/';
    }

    return !preg_match(
        '#/(admin|doctor|secretary|dashboard|login|register|change-password|install|logout)(/|$)#',
        $path
    );
}
