<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/workshop_media.php';
require_once __DIR__ . '/../includes/workshops.php';

$user = require_workshop_editor();
ensure_workshop_media_schema($pdo);
$action = post('action');
$workshopId = post('workshop_id');

if ($workshopId === '') {
    flash_set('error', 'کارگاه یافت نشد.');
    redirect('/secretary/workshops');
}

$back = post('back') === 'list'
    ? '/secretary/workshops'
    : '/secretary/workshops?edit=' . urlencode($workshopId) . '#workshop-form';

if ($action === 'upload') {
    try {
        $kind = post('kind');
        $title = trim(post('title'));
        $description = trim(post('description')) ?: null;
        $file = $_FILES['media_file'] ?? [];
        workshop_media_save_upload($pdo, $workshopId, null, $kind, $title, $description, $file);
        $pdo->prepare('UPDATE workshops SET updated_by_user_id=? WHERE id=?')->execute([$user['id'], $workshopId]);
        staff_log_action($pdo, (string) $user['id'], 'workshop_media_upload', 'workshop', $workshopId);
        flash_set('success', 'فایل با موفقیت اضافه شد.');
    } catch (RuntimeException $e) {
        flash_set('error', $e->getMessage());
    }
    redirect($back);
}

if ($action === 'delete') {
    $itemId = post('item_id');
    try {
        $item = workshop_media_get($pdo, $itemId);
        if (!$item || (string) $item['workshop_id'] !== $workshopId) {
            throw new RuntimeException('فایل این کارگاه پیدا نشد.');
        }
        workshop_media_delete($pdo, $itemId, null);
        $pdo->prepare('UPDATE workshops SET updated_by_user_id=? WHERE id=?')->execute([$user['id'], $workshopId]);
        if ($user['role'] === 'SECRETARY') {
            workshop_media_log_secretary_action($pdo, $user, 'workshop_media_delete', $item);
        } else {
            staff_log_action($pdo, (string) $user['id'], 'workshop_media_delete', 'workshop', $workshopId);
        }
        flash_set('success', 'فایل حذف شد.');
    } catch (RuntimeException $e) {
        flash_set('error', $e->getMessage());
    }
    redirect($back);
}

flash_set('error', 'درخواست نامعتبر است.');
redirect($back);
