<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/seo.php';
require_once __DIR__ . '/../includes/psych_tests.php';
require_once __DIR__ . '/../includes/learning.php';

header('Content-Type: application/xml; charset=utf-8');

$urls = [
    ['loc' => seo_absolute_url('/guides/first-therapy-session'), 'priority' => '0.7', 'changefreq' => 'monthly'],
    ['loc' => seo_absolute_url('/'), 'priority' => '1.0', 'changefreq' => 'daily'],
    ['loc' => seo_absolute_url('/doctors'), 'priority' => '0.9', 'changefreq' => 'weekly'],
    ['loc' => seo_absolute_url('/articles'), 'priority' => '0.9', 'changefreq' => 'daily'],
    ['loc' => seo_absolute_url('/assistant'), 'priority' => '0.8', 'changefreq' => 'weekly'],
    ['loc' => seo_absolute_url('/tests'), 'priority' => '0.7', 'changefreq' => 'monthly'],
    ['loc' => seo_absolute_url('/about'), 'priority' => '0.6', 'changefreq' => 'monthly'],
    ['loc' => seo_absolute_url('/services'), 'priority' => '0.85', 'changefreq' => 'weekly'],
    ['loc' => seo_absolute_url('/services/individual'), 'priority' => '0.8', 'changefreq' => 'monthly'],
    ['loc' => seo_absolute_url('/services/couples'), 'priority' => '0.8', 'changefreq' => 'monthly'],
    ['loc' => seo_absolute_url('/services/child'), 'priority' => '0.8', 'changefreq' => 'monthly'],
    ['loc' => seo_absolute_url('/services/premarital'), 'priority' => '0.8', 'changefreq' => 'monthly'],
    ['loc' => seo_absolute_url('/services/family'), 'priority' => '0.8', 'changefreq' => 'monthly'],
    ['loc' => seo_absolute_url('/services/assessments'), 'priority' => '0.75', 'changefreq' => 'monthly'],
    ['loc' => seo_absolute_url('/services/workshops'), 'priority' => '0.8', 'changefreq' => 'weekly'],
    ['loc' => seo_absolute_url('/faq'), 'priority' => '0.7', 'changefreq' => 'monthly'],
    ['loc' => seo_absolute_url('/rules'), 'priority' => '0.7', 'changefreq' => 'monthly'],
    ['loc' => seo_absolute_url('/contact'), 'priority' => '0.8', 'changefreq' => 'monthly'],
    ['loc' => seo_absolute_url('/collaborate'), 'priority' => '0.6', 'changefreq' => 'monthly'],
    ['loc' => seo_absolute_url('/issues'), 'priority' => '0.85', 'changefreq' => 'weekly'],
];

$urls[] = ['loc' => seo_absolute_url('/learn'), 'priority' => '0.8', 'changefreq' => 'weekly'];
foreach (mana_learning_catalog() as $learningSlug => $learningSeries) {
    $urls[] = ['loc' => seo_absolute_url('/learn/' . $learningSlug), 'priority' => '0.7', 'changefreq' => 'weekly'];
    foreach (mana_learning_lessons($learningSlug, $learningSeries) as $learningLesson) {
        $urls[] = ['loc' => seo_absolute_url($learningLesson['path']), 'priority' => '0.7', 'changefreq' => 'monthly'];
    }
}

if (function_exists('clinic_issue_topics')) {
    foreach (array_keys(clinic_issue_topics()) as $issueKey) {
        $urls[] = [
            'loc' => seo_absolute_url('/issues/' . $issueKey),
            'priority' => '0.8',
            'changefreq' => 'weekly',
        ];
    }
}

try {
    $articles = $pdo->query("
      SELECT slug, DATE_FORMAT(COALESCE(published_at, created_at), '%Y-%m-%d') AS lastmod
      FROM articles
      WHERE published = 1
      ORDER BY published_at DESC
    ")->fetchAll();
    foreach ($articles as $a) {
        $urls[] = [
            'loc' => seo_absolute_url('/articles/' . $a['slug']),
            'priority' => '0.8',
            'changefreq' => 'weekly',
            'lastmod' => $a['lastmod'],
        ];
    }
} catch (Throwable $e) {
    // فهرست مقالات را خالی می‌گذاریم تا نقشه سایت کل سایت را از کار نیندازد
}

try {
    $doctors = $pdo->query("
      SELECT id FROM doctor_profiles WHERE is_active=1 AND is_approved=1
    ")->fetchAll();
    foreach ($doctors as $d) {
        $urls[] = [
            'loc' => seo_absolute_url('/doctors/' . $d['id']),
            'priority' => '0.7',
            'changefreq' => 'weekly',
        ];
    }
} catch (Throwable $e) {
}

foreach (psych_tests_catalog() as $test) {
    if (empty($test['ready']) || !empty($test['external_url'])) {
        continue;
    }
    $urls[] = [
        'loc' => seo_absolute_url('/tests/' . $test['slug']),
        'priority' => '0.5',
        'changefreq' => 'monthly',
    ];
}

foreach (\ManaCms\studio(\ManaCms\state())['documents'] as $studioPath => $studioDocument) {
    if (!$studioDocument['native'] && !$studioDocument['trashed'] && $studioDocument['live'] !== null && $studioDocument['live']['seo']['indexing'] !== 'noindex') {
        $urls[] = ['loc' => seo_absolute_url($studioPath), 'priority' => '0.6', 'changefreq' => 'monthly'];
    }
}
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
<?php foreach ($urls as $u): ?>
  <url>
    <loc><?= htmlspecialchars((string) $u['loc'], ENT_XML1 | ENT_QUOTES, 'UTF-8') ?></loc>
    <?php if (!empty($u['lastmod'])): ?><lastmod><?= htmlspecialchars((string) $u['lastmod'], ENT_XML1 | ENT_QUOTES, 'UTF-8') ?></lastmod><?php endif; ?>
    <changefreq><?= htmlspecialchars((string) $u['changefreq'], ENT_XML1 | ENT_QUOTES, 'UTF-8') ?></changefreq>
    <priority><?= htmlspecialchars((string) $u['priority'], ENT_XML1 | ENT_QUOTES, 'UTF-8') ?></priority>
  </url>
<?php endforeach; ?>
</urlset>
