<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/meeting_minutes.php';

[$panelRole, $panelFile, $renderMeetingMinutes] = match ($path) {
    '/secretary/meeting-minutes' => ['SECRETARY', 'secretary_panel.php', 'render_secretary_page'],
    '/accountant/meeting-minutes' => ['ACCOUNTANT', 'accountant.php', 'render_accountant_page'],
    '/doctor/meeting-minutes' => ['DOCTOR', 'doctor_panel.php', 'render_doctor_page'],
};
$user = require_login();
if (($user['role'] ?? '') !== $panelRole
    || ($method === 'GET' && !meeting_minutes_can_read($pdo, $user))
    || ($method === 'POST' && !meeting_minutes_can_write($pdo, $user))) {
    http_response_code(403);
    header('Cache-Control: no-store');
    header('Content-Type: text/plain; charset=utf-8');
    exit('شما به این بخش از برنامه دسترسی ندارید.');
}

require_once __DIR__ . '/../includes/' . $panelFile;
$userId = (string) $user['id'];
require __DIR__ . '/staff_meeting_minutes.php';
