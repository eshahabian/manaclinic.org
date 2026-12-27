<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/doctor_panel.php';
require_once __DIR__ . '/../../includes/staff_board.php';

$ctx = require_doctor_profile($pdo);
$user = $ctx['user'];
if (!staff_board_can_access($user)) {
    flash_set('error', 'دسترسی به یادداشت مشترک مجاز نیست.');
    redirect('/doctor/appointments');
}
$html = staff_board_render($pdo, $user, [
    'filter' => trim((string) ($_GET['filter'] ?? 'open')),
    'path' => '/doctor/staff-board',
]);
$pageScripts = staff_board_scripts();
render_doctor_page('یادداشت مشترک', $html);
