<?php
/* Handles "mark as found/claimed" and "undo". Only the owner of a report may change it. */
require __DIR__ . '/includes/init.php';
requireLogin();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrfToken();
}

$id = (int) ($_POST['id'] ?? 0);
$report = getReport($id);
$back = ($_POST['return'] ?? '') === 'view' ? "report-view.php?id=$id" : 'my-reports.php';
$action = $_POST['action'] ?? '';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$report || (int)$report['user_id'] !== (int)currentUser()['id']) {
    setFlash('danger', 'You can only update your own reports.');
} elseif ($action === 'resolve' && $report['custody'] === 'at_famo') {
    setFlash('warning', 'FaMO is holding this item. They will mark it as claimed once the owner picks it up.');
} elseif ($action === 'resolve' && !isResolved($report)) {
    setReportStatus($id, 'Completed', (int)currentUser()['id']);
    setFlash('success', 'Report updated. It will stay in Browse for ' . RESOLVED_VISIBLE_HOURS . ' hours, and you can undo it until then.');
} elseif ($action === 'reopen' && canUndo($report)) {
    setReportStatus($id, 'Open', (int)currentUser()['id']);
    setFlash('success', 'Report reopened. It is back in Browse.');
} else {
    setFlash('warning', 'That change is not available for this report.');
}
redirect($back);
