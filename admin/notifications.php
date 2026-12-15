<?php

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/includes/helpers.php';

$pageTitle = 'Notifications';
$activePage = 'notifications';
$topbarTitle = 'Notifications';
$topbarSubtitle = 'Send and review user notifications.';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $notificationId = (int) ($_POST['notification_id'] ?? 0);

    if ($action === 'save_notification') {
        $message = trim($_POST['message'] ?? '');
        $userId = (int) ($_POST['user_id'] ?? 0);
        $reportId = adminParseId($_POST['report_id'] ?? '');

        if ($message !== '' && $userId > 0) {
            try {
                if ($notificationId > 0) {
                    // Requirement 4: Update via stored procedure.
                    $pdo->prepare('CALL public.sp_update_notification(?, ?, ?, ?)')
                        ->execute([$notificationId, $userId, $reportId ?: null, $message]);
                    adminLog($pdo, 'Updated notification', 'notification', $notificationId);
                } else {
                    // Requirement 4: Create via stored procedure; notification_id returns as INOUT.
                    $insertNotification = $pdo->prepare('CALL public.sp_create_notification(?, ?, ?, CAST(? AS INTEGER))');
                    $insertNotification->execute([$userId, $reportId ?: null, $message, null]);
                    $newNotificationId = (int)$insertNotification->fetchColumn();
                    adminLog($pdo, 'Created notification', 'notification', $newNotificationId);
                }
                $_SESSION['success'] = 'Notification saved.';
            } catch (PDOException $error) {
                error_log('Notification save failed: ' . $error->getMessage());
                $_SESSION['error'] = 'The notification could not be saved. Check the recipient and report ID.';
            }
        } else {
            $_SESSION['error'] = 'Please choose a recipient and enter a message.';
        }
    }

    if ($action === 'toggle_read' && $notificationId > 0) {
        $pdo->prepare('UPDATE notifications SET is_read = NOT is_read WHERE notification_id = ?')->execute([$notificationId]);
        adminLog($pdo, 'Changed notification read state', 'notification', $notificationId);
        $_SESSION['success'] = 'Notification state updated.';
    }

    if ($action === 'delete_notification' && $notificationId > 0) {
        // Requirement 4: Delete via stored procedure (one notification by primary key).
        try {
            $pdo->prepare('CALL public.sp_delete_notification(?)')->execute([$notificationId]);
            adminLog($pdo, 'Deleted notification', 'notification', $notificationId);
            $_SESSION['success'] = 'Notification deleted.';
        } catch (PDOException $error) {
            error_log('Notification delete failed: ' . $error->getMessage());
            $_SESSION['error'] = 'The notification could not be deleted.';
        }
    }

    header('Location: notifications.php');
    exit;
}

$notifications = $pdo->query(
    'SELECT n.notification_id, n.user_id, n.report_id, n.message, n.is_read, n.created_at,
            u.full_name AS recipient
     FROM notifications n
     JOIN users u ON u.user_id = n.user_id
     ORDER BY n.notification_id DESC'
)->fetchAll();

$users = $pdo->query('SELECT user_id, full_name FROM users ORDER BY full_name')->fetchAll();

$totalNotifications = count($notifications);
$readNotifications = count(array_filter($notifications, fn($n) => $n['is_read']));
$unreadNotifications = $totalNotifications - $readNotifications;

require __DIR__ . '/includes/head.php';

?>

<div class="admin-layout">

    <?php require __DIR__ . '/includes/sidebar.php'; ?>

    <div class="admin-main">

        <?php require __DIR__ . '/includes/topbar.php'; ?>

        <main class="admin-content">

            <?php adminFlash(); ?>

            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
                <div>
                    <h2 class="h4 fw-bold mb-1">Notifications</h2>
                    <p class="text-muted mb-0">Send notices to users and track their read status.</p>
                </div>
                <button class="btn btn-danger" id="newNotificationBtn" data-bs-toggle="modal" data-bs-target="#notificationModal">
                    <i class="bi bi-plus-lg me-1"></i>New Notification
                </button>
            </div>

            <div class="row g-3 mb-4">
                <div class="col-6 col-xl-4">
                    <div class="card border-0 shadow-sm">
                        <div class="card-body d-flex justify-content-between align-items-center">
                            <div>
                                <small class="text-muted">Total Notifications</small>
                                <div class="h3 fw-bold mb-0"><?= $totalNotifications ?></div>
                            </div>
                            <i class="bi bi-bell fs-2 text-danger"></i>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-xl-4">
                    <div class="card border-0 shadow-sm">
                        <div class="card-body d-flex justify-content-between align-items-center">
                            <div>
                                <small class="text-muted">Read</small>
                                <div class="h3 fw-bold mb-0"><?= $readNotifications ?></div>
                            </div>
                            <i class="bi bi-envelope-open fs-2 text-danger"></i>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-xl-4">
                    <div class="card border-0 shadow-sm">
                        <div class="card-body d-flex justify-content-between align-items-center">
                            <div>
                                <small class="text-muted">Unread</small>
                                <div class="h3 fw-bold mb-0"><?= $unreadNotifications ?></div>
                            </div>
                            <i class="bi bi-envelope fs-2 text-danger"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-body border-bottom">
                    <div class="row g-2">
                        <div class="col-md-6">
                            <input id="notificationSearch" class="form-control" placeholder="Search recipient or message...">
                        </div>
                        <div class="col-md-6">
                            <select id="notificationStatusFilter" class="form-select">
                                <option value="">All statuses</option>
                                <option>Read</option>
                                <option>Unread</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Recipient</th>
                                <th>Message</th>
                                <th>Related Report</th>
                                <th>Date</th>
                                <th>Status</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="notificationsTableBody">
                            <?php foreach ($notifications as $n): ?>
                                <?php $status = $n['is_read'] ? 'Read' : 'Unread'; ?>
                                <tr data-notification-row data-status="<?= $status ?>">
                                    <td><?= adminEscape($n['recipient']) ?></td>
                                    <td><span class="text-muted small"><?= adminEscape($n['message']) ?></span></td>
                                    <td><?= $n['report_id'] ? adminEscape(adminCode('RPT', $n['report_id'])) : '—' ?></td>
                                    <td><?= adminDate($n['created_at']) ?></td>
                                    <td>
                                        <span class="badge <?= $n['is_read'] ? 'text-bg-success' : 'text-bg-secondary' ?> notification-status">
                                            <?= $status ?>
                                        </span>
                                    </td>
                                    <td class="text-end">
                                        <button
                                            class="btn btn-sm btn-outline-primary notification-edit-btn"
                                            data-bs-toggle="modal"
                                            data-bs-target="#notificationModal"
                                            data-notification-id="<?= adminEscape($n['notification_id']) ?>"
                                            data-user-id="<?= adminEscape($n['user_id']) ?>"
                                            data-report-id="<?= $n['report_id'] ? adminEscape(adminCode('RPT', $n['report_id'])) : '' ?>"
                                            data-message="<?= adminEscape($n['message']) ?>"
                                            title="Edit">
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                        <form method="post" action="notifications.php" class="d-inline">
                                            <?= csrfField() ?>
                                            <input type="hidden" name="action" value="toggle_read">
                                            <input type="hidden" name="notification_id" value="<?= adminEscape($n['notification_id']) ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-secondary" title="Toggle read state">
                                                <i class="bi bi-envelope-open"></i>
                                            </button>
                                        </form>
                                        <form method="post" action="notifications.php" class="d-inline">
                                            <?= csrfField() ?>
                                            <input type="hidden" name="action" value="delete_notification">
                                            <input type="hidden" name="notification_id" value="<?= adminEscape($n['notification_id']) ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div class="card-footer bg-white">
                    <small class="text-muted" id="notificationResultCount">Showing <?= $totalNotifications ?> notifications</small>
                </div>
            </div>

        </main>

        <div class="modal fade" id="notificationModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form class="modal-content" id="notificationForm" method="post" action="notifications.php">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="save_notification">
                    <input type="hidden" id="notificationId" name="notification_id">

                    <div class="modal-header">
                        <h5 class="modal-title">New Notification</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>

                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label" for="notificationUserId">Recipient</label>
                            <select class="form-select" id="notificationUserId" name="user_id" required>
                                <option value="">Select recipient</option>
                                <?php foreach ($users as $u): ?>
                                    <option value="<?= adminEscape($u['user_id']) ?>"><?= adminEscape($u['full_name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="notificationMessage">Message</label>
                            <textarea class="form-control" id="notificationMessage" name="message" rows="4" required></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="notificationReportId">Related Report ID</label>
                            <input class="form-control" id="notificationReportId" name="report_id" placeholder="e.g. RPT-0001 (optional)">
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button class="btn btn-light" type="button" data-bs-dismiss="modal">Cancel</button>
                        <button class="btn btn-danger" type="submit">Save</button>
                    </div>
                </form>
            </div>
        </div>

        <?php require __DIR__ . '/includes/footer.php'; ?>
