<?php
declare(strict_types=1);

$slug = (string) ($_GET['slug'] ?? '');
$stmt = $pdo->prepare("
  SELECT a.*, u.name AS author_name
  FROM articles a
  JOIN users u ON u.id = a.author_id
  WHERE a.slug = ? AND a.published = 1
");
$stmt->execute([$slug]);
$article = $stmt->fetch();
if ($article) {
    $article['author_name'] = article_public_author_name($article);
}
if (!$article) {
    http_response_code(404);
    $pageTitle = 'یافت نشد';
    $pageRobots = 'noindex,follow';
    require __DIR__ . '/404.php';
    exit;
}

$pageTitle = $article['title'];
$research = service_research_source((string) $article['id']);
$sourceUrl = $research ? 'https://pubmed.ncbi.nlm.nih.gov/' . $research['pmid'] . '/' : null;
$articleAuthorProfile = null;
$authorProfileStmt = $pdo->prepare('SELECT dp.id, u.name FROM doctor_profiles dp JOIN users u ON u.id = dp.user_id WHERE dp.user_id = ? AND dp.is_active = 1 AND dp.is_approved = 1 AND u.is_disabled = 0 LIMIT 1');
$authorProfileStmt->execute([$article['author_id']]);
$authorProfileCandidate = $authorProfileStmt->fetch();
if ($authorProfileCandidate && trim((string) $authorProfileCandidate['name']) === trim((string) $article['author_name'])) {
    $articleAuthorProfile = $authorProfileCandidate;
}
$pageDescription = trim((string) ($article['excerpt'] ?: mb_substr(strip_tags((string) $article['content']), 0, 160)));
$pageKeywords = 'مانا کلینیک, ' . $article['title'] . ', روانشناسی, ' . $article['author_name'];
$pageCanonical = url('/articles/' . $article['slug']);
$pageOgType = 'article';
if (!empty($article['cover_url'])) {
    $pageImage = seo_absolute_url(url((string) $article['cover_url']));
}
$pageJsonLd = [
    '@type' => 'Article',
    'headline' => $article['title'],
    'description' => $pageDescription,
    'inLanguage' => 'fa-IR',
    'datePublished' => $article['published_at'] ?? null,
    'dateModified' => $article['updated_at'] ?? ($article['published_at'] ?? null),
    'author' => [
        '@type' => 'Person',
        'name' => $article['author_name'],
    ],
    'publisher' => [
        '@type' => 'Organization',
        'name' => 'مانا کلینیک',
        'url' => seo_absolute_url('/'),
    ],
    'mainEntityOfPage' => seo_absolute_url($pageCanonical),
];
if ($research) {
    unset($pageJsonLd['author']);
    $pageJsonLd['citation'] = $sourceUrl;
}
$pageJsonLdGraph = [
    '@graph' => [
        $pageJsonLd,
        [
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'خانه', 'item' => seo_absolute_url('/')],
                ['@type' => 'ListItem', 'position' => 2, 'name' => 'مقالات', 'item' => seo_absolute_url('/articles')],
                ['@type' => 'ListItem', 'position' => 3, 'name' => $article['title'], 'item' => seo_absolute_url($pageCanonical)],
            ],
        ],
    ],
];
if ($articleAuthorProfile) {
    $pageJsonLdGraph['@graph'][0]['author']['url'] = seo_absolute_url('/doctors/' . $articleAuthorProfile['id']);
}
$pageJsonLd = $pageJsonLdGraph;
if (!empty($article['cover_url'])) {
    $pageJsonLd['@graph'][0]['image'] = seo_absolute_url(url((string) $article['cover_url']));
}

$articleTopics = clinic_article_topics($article);
$matchDoctors = [];
foreach ($articleTopics as $tk) {
    foreach (clinic_doctors_by_focus($pdo, $tk) as $doc) {
        $did = (string) ($doc['id'] ?? '');
        if ($did !== '' && !isset($matchDoctors[$did])) {
            $matchDoctors[$did] = $doc;
        }
    }
}
$matchDoctors = array_slice(array_values($matchDoctors), 0, 6);
$primaryTopic = $articleTopics[0] ?? '';
$topicMeta = $primaryTopic !== '' ? clinic_issue_topic($primaryTopic) : null;
$matchHref = $primaryTopic !== '' ? clinic_doctors_href(['focus' => $primaryTopic]) : url('/doctors');
$matchHeading = $topicMeta ? ('متخصصان «' . $topicMeta['label'] . '»') : 'متخصصان مانا کلینیک';
$relatedArts = [];
if ($primaryTopic !== '') {
    foreach (clinic_articles_for_topic($pdo, $primaryTopic, 5) as $rel) {
        if ((string) ($rel['slug'] ?? '') !== $slug) {
            $relatedArts[] = $rel;
        }
        if (count($relatedArts) >= 3) {
            break;
        }
    }
}

ob_start();
?>
<article class="container-page section" itemscope itemtype="https://schema.org/Article">
  <a href="<?= e(url('/articles')) ?>" style="color:var(--primary);font-size:.9rem">← بازگشت به مقالات</a>
  <h1 style="margin-top:1rem;max-width:48rem;line-height:1.4" itemprop="headline"><?= e($article['title']) ?></h1>
  <div style="margin-top:1rem;display:flex;flex-wrap:wrap;gap:.75rem;align-items:center">
    <?php if ($research): ?>
      <span class="badge">خلاصهٔ فارسی پژوهش</span>
    <?php elseif ($articleAuthorProfile): ?>
      <a class="badge" itemprop="author" href="<?= e(url('/doctors/' . $articleAuthorProfile['id'])) ?>"><?= e($article['author_name']) ?></a>
    <?php else: ?>
      <span class="badge" itemprop="author"><?= e($article['author_name']) ?></span>
    <?php endif; ?>
    <?php if (!empty($article['published_at'])): ?>
      <time class="muted" style="font-size:.85rem" datetime="<?= e(date('c', strtotime((string) $article['published_at']))) ?>" itemprop="datePublished">
        <?= e(format_fa_datetime((string) $article['published_at'])) ?>
      </time>
    <?php endif; ?>
  </div>
  <?php if ($articleTopics !== []): ?>
    <p class="article-topics">
      <?php foreach ($articleTopics as $tk): ?>
        <?php $t = clinic_issue_topic($tk); ?>
        <?php if ($t): ?>
          <a class="dir-chip" href="<?= e(url('/issues/' . $tk)) ?>"><?= e($t['label']) ?></a>
        <?php endif; ?>
      <?php endforeach; ?>
    </p>
  <?php endif; ?>
  <?= clinic_funnel_cta_html($matchHref, $topicMeta) ?>
  <?php if (!empty($article['cover_url'])): ?>
    <img class="article-hero-media" src="<?= e(url((string) $article['cover_url'])) ?>" alt="<?= e($article['title']) ?>" itemprop="image">
  <?php endif; ?>
  <?php if (!empty($article['video_url'])): ?>
    <video class="article-hero-media" src="<?= e(url((string) $article['video_url'])) ?>" controls playsinline></video>
  <?php endif; ?>
  <div class="panel article-body" style="margin-top:2rem;max-width:48rem;line-height:1.9" itemprop="articleBody">
    <?= rich_html_for_display($article['content']) ?>
    <?php if ($research): ?>
      <p>این مطلب خلاصه و بازنویسی فارسی چکیدهٔ پژوهش است. مثال‌ها برای توضیح موضوع اضافه شده‌اند.</p>
      <p><a href="<?= e($sourceUrl) ?>">منبع پژوهش در PubMed (<?= (int) $research['year'] ?>، شناسهٔ <?= (int) $research['pmid'] ?>)</a></p>
      <p><a href="<?= e(url($research['path'])) ?>"><?= e($research['link']) ?></a></p>
    <?php endif; ?>
  </div>
  <?php $serviceKeys = article_service_tags($article); ?>
  <?php if ($serviceKeys !== []): ?>
    <section class="clinic-match" aria-labelledby="article-services-title">
      <h2 id="article-services-title">خدمات مرتبط با این مقاله</h2>
      <p>برای مقایسه روش‌های مشاوره و انتخاب جلسه، <a href="<?= e(url('/services')) ?>">راهنمای خدمات روانشناسی مانا</a> را ببینید.</p>
      <?php foreach ($serviceKeys as $key): ?>
        <a class="doctor-chip" href="<?= e(url('/services/' . $key)) ?>"><?= e(article_service_tag_options()[$key]) ?></a>
      <?php endforeach; ?>
    </section>
  <?php endif; ?>
  <?= clinic_related_block_html($matchDoctors, $matchHeading, $matchHref) ?>
  <?php if ($relatedArts !== []): ?>
    <section class="clinic-match" aria-labelledby="rel-arts-h">
      <h2 id="rel-arts-h">مقالات نزدیک به همین موضوع</h2>
      <div class="grid-2">
        <?php foreach ($relatedArts as $rel): ?>
          <?= clinic_article_card_html($rel) ?>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endif; ?>
</article>
<?php
$content = ob_get_clean();
require __DIR__ . '/../includes/layout.php';
