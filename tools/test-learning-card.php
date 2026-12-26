<?php
declare(strict_types=1);

// Run: php tools/test-learning-card.php
require_once __DIR__ . '/../cpanel/includes/learning.php';
require_once __DIR__ . '/../cpanel/includes/learning_card_action.php';

// Minimal view helpers; this fixture does not connect to a clinic database.
function e(string $value): string { return htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); }
function url(string $path): string { return $path; }
function mana_learning_view_badge($counts, string $path): string { return ''; }
function check_card(bool $ok, string $reason): void {
    if (!$ok) throw new RuntimeException($reason);
}

// Exercise the actual archive episode row in isolation; production data,
// layout and view counting are not needed to render this one template row.
$page = file_get_contents(__DIR__ . '/../cpanel/pages/learning.php');
check_card(is_string($page), 'Archive template not readable');
$rows = array_values(array_filter(explode("\n", $page), static function (string $line): bool {
    return str_contains($line, '<li>') && str_contains($line, 'mana_learning_card_action($lesson,');
}));
check_card(count($rows) === 1, 'Expected one archive episode row');
$row = $rows[0];
function render_card(string $row, array $lesson, bool $lessonPublic, string $seriesSlug): string {
    $learningViewCounts = null;
    ob_start();
    // Execute only the known repository-owned template row (not external/user HTML).
    eval('?>' . $row);
    return (string) ob_get_clean();
}

$catalog = mana_learning_catalog();
$seriesSlug = 'couples-therapy';
$lessons = mana_learning_lessons($seriesSlug, $catalog[$seriesSlug], false);
$before = new DateTimeImmutable('2026-12-26 20:46:00', new DateTimeZone('Asia/Tehran'));
$after = new DateTimeImmutable('2027-01-08 09:00:00', new DateTimeZone('Asia/Tehran'));
foreach ($lessons as $lesson) {
    $ep = $lesson['episode'];
    if ($ep < 7 || $ep > 9) continue;
    $public = mana_learning_lesson_public($lesson, $before);
    check_card($public === ($ep === 7), 'Incorrect publish status: ' . $ep);
    $card = render_card($row, $lesson, $public, $seriesSlug);
    check_card(str_contains($card, '<img src="' . $lesson['image'] . '"'), 'Thumbnail missing: ' . $ep);
    if ($public) {
        check_card(str_contains($card, '<a class="learning-episode" href="' . $lesson['path'] . '">'), 'Published lesson not clickable');
        check_card(str_contains($card, 'خواندن درس ←'), 'Published reading action missing');
        continue;
    }
    check_card(str_contains($card, '<div class="learning-episode">'), 'Future card must be disabled: ' . $ep);
    check_card(!str_contains($card, '<a ') && !str_contains($card, 'learning-link'), 'Future card contains a link/CTA: ' . $ep);
    check_card(str_contains($card, e(mana_learning_publish_label($lesson['publish_at']))), 'Future date missing: ' . $ep);
    check_card(mana_learning_lesson_public($lesson, $after), 'Future lesson did not publish on schedule: ' . $ep);
    $published = render_card($row, $lesson, true, $seriesSlug);
    check_card(str_contains($published, '<a class="learning-episode"'), 'Published link missing: ' . $ep);
    check_card(str_contains($published, 'خواندن درس ←'), 'Reading action missing after publication: ' . $ep);

    $other = render_card($row, $lesson, false, 'other');
    check_card(!str_contains($other, '<img ') && !str_contains($other, '<a '), 'Other series future card changed');
}
echo "Learning card checks passed\n";
