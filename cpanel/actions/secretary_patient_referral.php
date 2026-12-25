<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/user_referral.php';
require_once __DIR__ . '/../includes/secretary_patient.php';

$actor = require_login(['SECRETARY']);
csrf_verify();

$id = trim((string) ($_GET['id'] ?? ''));
$referral = user_referral_normalize((string) post('referral_source'));
$back = $id !== '' ? '/secretary/patients/' . rawurlencode($id) : '/secretary/patients';
if ($id === '' || $referral === null) {
    flash_set('error', 'معرف را انتخاب کنید.');
    redirect($back);
}

ensure_user_referral_schema($pdo);
$pdo->beginTransaction();
try {
    $stmt = $pdo->prepare("SELECT referral_source FROM users WHERE id=? AND role='PATIENT' LIMIT 1 FOR UPDATE");
    $stmt->execute([$id]);
    $patient = $stmt->fetch();
    if (!$patient || !user_referral_save($pdo, $id, $referral)) {
        $pdo->rollBack();
        flash_set('error', 'معرف ذخیره نشد.');
        redirect($back);
    }
    if (user_referral_normalize((string) ($patient['referral_source'] ?? '')) !== $referral) {
        secretary_claim_unknown_patient($pdo, $id, $actor);
    }
    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    throw $e;
}

flash_set('success', 'معرف ذخیره شد.');
redirect($back);
