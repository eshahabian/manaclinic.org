<?php
declare(strict_types=1);

require_once __DIR__ . '/learning.php';

function learning_sms_one_segment(string $body): string
{
    $body = trim($body);
    if (mb_strlen($body) <= 70) return $body;
    return rtrim(mb_substr($body, 0, 69)) . '…';
}

function learning_sms_new_episodes(): array
{
    $seriesNames = ['couples-therapy' => 'کاپل‌تراپی', 'schemas' => 'طرح‌واره‌ها'];
    // The first three episodes of each series were published before notifications.
    $existingEpisodes = ['1:1', '1:2', '1:3'];
    $catalog = mana_learning_catalog();
    $episodes = [];
    foreach ($seriesNames as $slug => $name) {
        // Unpublished lessons stay out of this list until their Friday 09:00 slot.
        foreach (mana_learning_lessons($slug, $catalog[$slug]) as $lesson) {
            $number = $lesson['season'] . ':' . $lesson['episode'];
            if (in_array($number, $existingEpisodes, true)
                || !mana_learning_lesson_public($lesson)
                || !is_file(__DIR__ . '/../pages/' . $lesson['template'])) {
                continue;
            }
            // One Persian SMS is 70 characters. Couples uses the lesson title;
            // schemas use the schema name. Both stay on a single segment.
            $topic = $slug === 'schemas'
                ? str_replace(' / ', ' و ', (string) (mana_schema_names()[(int) $lesson['episode']] ?? $name))
                : (string) $lesson['title'];
            $episodes[$slug . ':' . $number] = learning_sms_one_segment(
                $slug === 'schemas'
                    ? 'مانا کلینیک: طرح‌واره ' . $topic
                    : 'مانا کلینیک: کاپل‌تراپی؛ ' . $topic
            );
        }
    }
    return $episodes;
}

function learning_sms_recipient_query(): string
{
    return "SELECT id, phone FROM users WHERE COALESCE(is_disabled,0)=0
        AND (role='PATIENT' OR LOWER(username)='eshahabian')";
}

function learning_sms_episode_like(string $episode): string
{
    return '%"episode":"' . $episode . '"%';
}

function learning_sms_count(PDO $pdo, string $episode, array $statuses): int
{
    if ($statuses === []) return 0;
    $placeholders = implode(',', array_fill(0, count($statuses), '?'));
    $query = $pdo->prepare("SELECT COUNT(*) FROM sms_outbox
        WHERE kind='learning_publication' AND context_json LIKE ? AND status IN ($placeholders)");
    $query->execute(array_merge([learning_sms_episode_like($episode)], $statuses));
    return (int) $query->fetchColumn();
}

function learning_sms_queue_publications(PDO $pdo): void
{
    foreach (learning_sms_new_episodes() as $episode => $body) {
        try {
            learning_sms_queue_episode($pdo, $episode, $body);
        } catch (Throwable $exception) {
            error_log('Learning publication SMS failed for ' . $episode . ' (error ' . $exception->getCode() . ').');
        }
    }
}

function learning_sms_queue_episode(PDO $pdo, string $episode, string $body): void
{
    $key = 'learning-publication:' . $episode;
    $like = learning_sms_episode_like($episode);
    $schemaFirst = str_starts_with($episode, 'schemas:');
    $dueAt = $schemaFirst ? date('Y-m-d H:i:s', time() - 86400) : null;

    $pdo->prepare("UPDATE sms_outbox SET body=? WHERE kind='learning_publication'
        AND context_json LIKE ? AND status='PENDING' AND body<>?")->execute([$body, $like, $body]);
    if ($schemaFirst) {
        $pdo->prepare("UPDATE sms_outbox SET due_at=? WHERE kind='learning_publication'
            AND context_json LIKE ? AND status='PENDING' AND due_at>?")->execute([$dueAt, $like, $dueAt]);
    }

    $sent = learning_sms_count($pdo, $episode, ['SENT']);
    $waiting = learning_sms_count($pdo, $episode, ['PENDING', 'PROCESSING']);
    if ($sent > 0 || $waiting > 0) {
        if (sms_entity_previous($pdo, $key) === null) {
            sms_entity_save($pdo, $key, hash('sha256', $body), 'queued');
        }
        return;
    }

    $failed = learning_sms_count($pdo, $episode, ['FAILED', 'SKIPPED', 'UNKNOWN']);
    $previous = sms_entity_previous($pdo, $key);
    if ($failed > 0 && $previous !== null && $previous['fingerprint'] === hash('sha256', $body) && $previous['last_status'] === 'retried') {
        return;
    }
    if ($failed > 0) {
        $pdo->prepare("UPDATE sms_outbox SET body=?, status='PENDING', last_error=NULL, due_at=?
            WHERE kind='learning_publication' AND context_json LIKE ? AND status IN ('FAILED','SKIPPED','UNKNOWN')")
            ->execute([$body, $dueAt ?? date('Y-m-d H:i:s'), $like]);
        sms_entity_save($pdo, $key, hash('sha256', $body), 'retried');
        return;
    }
    if ($previous !== null) return;

    $recipients = [];
    foreach ($pdo->query(learning_sms_recipient_query()) as $row) {
        $phone = sms_iran_mobile((string) $row['phone']);
        if ($phone !== null) $recipients[$phone] = true;
    }
    if ($recipients === []) return;

    $pdo->beginTransaction();
    try {
        foreach (array_keys($recipients) as $phone) {
            sms_queue_extended($pdo, $phone, $body, 'learning_publication', $key . ':' . $phone, $dueAt, null, [
                'entity' => 'learning_publication',
                'episode' => $episode,
                'body_prepared' => true,
            ]);
        }
        sms_entity_save($pdo, $key, hash('sha256', $body), 'queued');
        $pdo->commit();
    } catch (Throwable $exception) {
        $pdo->rollBack();
        throw $exception;
    }
}

function learning_sms_job_valid(PDO $pdo, array $job, array $context): bool
{
    if (!isset(learning_sms_new_episodes()[$context['episode'] ?? ''])) return false;
    foreach ($pdo->query(learning_sms_recipient_query()) as $row) {
        if (sms_iran_mobile((string) $row['phone']) === $job['phone']) return true;
    }
    return false;
}
