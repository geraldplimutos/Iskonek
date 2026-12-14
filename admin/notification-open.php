<?php
/** Marks the signed-in admin's notification (or all of them) as read, then opens the related report. */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: dashboard.php');
    exit;
}

$id = (int) ($_POST['id'] ?? 0);
$stmt = $pdo->prepare('UPDATE notifications SET is_read = TRUE WHERE user_id = ? AND is_read = FALSE' . ($id ? ' AND notification_id = ?' : '') . ' RETURNING report_id');
$stmt->execute($id ? [$_SESSION['user_id'], $id] : [$_SESSION['user_id']]);
$reportId = $id ? $stmt->fetchColumn() : null;

$back = basename(parse_url($_SERVER['HTTP_REFERER'] ?? '', PHP_URL_PATH) ?: '');
header('Location: ' . ($reportId ? 'reports.php?search=' . adminCode('RPT', $reportId) : (preg_match('/^[\w-]+\.php$/', $back) ? $back : 'dashboard.php')));
