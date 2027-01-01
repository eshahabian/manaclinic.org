<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/learning.php';
require_once __DIR__ . '/../includes/learning_views.php';
require_once __DIR__ . '/../includes/seo.php';
$learningSeries = $learningSeries ?? 'couples-therapy';
$learningSeason = $learningSeason ?? 1;
$learningEpisode = $learningEpisode ?? 1;
$catalog = mana_learning_catalog();
$series = $catalog[$learningSeries] ?? null;
$lesson = $series['seasons'][$learningSeason]['lessons'][$learningEpisode] ?? null;
if ($lesson === null || !mana_learning_lesson_public($lesson)) {
    http_response_code(404);
    require __DIR__ . '/404.php';
    return;
}
$lessonPath = mana_learning_lesson_path($learningSeries, $learningSeason, $learningEpisode);
$pageOgType = 'article';
$pageJsonLd = [
    '@graph' => [
        [
            '@type' => 'Article',
            'headline' => $lesson['title'],
            'description' => $lesson['summary'],
            'inLanguage' => 'fa-IR',
            'mainEntityOfPage' => seo_absolute_url($lessonPath),
            'image' => seo_absolute_url($lesson['image']),
            'publisher' => [
                '@type' => 'Organization',
                'name' => 'Mana Clinic',
            ],
        ],
        [
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                [
                    '@type' => 'ListItem',
                    'position' => 1,
                    'name' => 'خانه',
                    'item' => seo_absolute_url('/'),
                ],
                [
                    '@type' => 'ListItem',
                    'position' => 2,
                    'name' => 'یادگیری با مانا',
                    'item' => seo_absolute_url('/learn'),
                ],
                [
                    '@type' => 'ListItem',
                    'position' => 3,
                    'name' => $series['title'],
                    'item' => seo_absolute_url('/learn/' . $learningSeries),
                ],
                [
                    '@type' => 'ListItem',
                    'position' => 4,
                    'name' => $lesson['title'],
                    'item' => seo_absolute_url($lessonPath),
                ],
            ],
        ],
    ],
];
$learningViewBadge = mana_learning_view_badge(mana_learning_views($pdo, current_user(), $lessonPath), $lessonPath);
// Template names come only from the server-owned catalogue, never a request path.
require __DIR__ . '/' . $lesson['template'];
