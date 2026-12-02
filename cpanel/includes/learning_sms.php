<?php
declare(strict_types=1);

require_once __DIR__ . '/learning.php';

function learning_sms_new_episodes(): array
{
    $seriesNames = ['couples-therapy' => 'کاپل‌تراپی', 'schemas' => 'طرح‌واره‌ها'];
    // The first three episodes of each series were published before notifications.
    $existingEpisodes = ['1:1', '1:2', '1:3'];
    $catalog = mana_learning_catalog();
    $episodes = [];
    foreach ($seriesNames as $slug => $name) {
        foreach (mana_learning_lessons($slug, $catalog[$slug]) as $lesson) {
            $number = $lesson['season'] . ':' . $lesson['episode'];
            if (in_array($number, $existingEpisodes, true)
                || !is_file(__DIR__ . '/../pages/' . $lesson['template'])) {
                continue;
            }
            $episodes[$slug . ':' . $number] =
                'قسمت جدید «' . $name . '» با موضوع «' . $lesson['title'] . '» در سایت کلینیک مانا منتشر شد.';
        }
    }
    return $episodes;
}

function learning_sms_recipient_query(): string
{
    return "SELECT id, phone FROM users WHERE COALESCE(is_disabled,0)=0
        AND (role='PATIENT' OR LOWER(username)='eshahabian')";
}

function learning_sms_queue_publications(PDO $pdo): void
{
    foreach (learning_sms_new_episodes() as $episode => $body) {
        $key = 'learning-publication:' . $episode;
        if (sms_entity_previous($pdo, $key) !== null) continue;

        $recipients = [];
        foreach ($pdo->query(learning_sms_recipient_query()) as $row) {
            $phone = sms_iran_mobile((string) $row['phone']);
            if ($phone !== null) $recipients[$phone][] = (string) $row['id'];
        }

        $pdo->beginTransaction();
        try {
            foreach ($recipients as $phone => $ids) {
                sms_queue_extended($pdo, $phone, $body, 'learning_publication', $key . ':' . $phone, null, null, [
                    'entity' => 'learning_publication',
                    'episode' => $episode,
                    'recipients' => $ids,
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
}

function learning_sms_job_valid(PDO $pdo, array $job, array $context): bool
{
    if (!isset(learning_sms_new_episodes()[$context['episode'] ?? ''])) return false;
    $ids = $context['recipients'] ?? [];
    if ($ids === []) return false;
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $query = $pdo->prepare(learning_sms_recipient_query() . " AND id IN ($placeholders)");
    $query->execute($ids);
    foreach ($query as $row) {
        if (sms_iran_mobile((string) $row['phone']) === $job['phone']) return true;
    }
    return false;
}
