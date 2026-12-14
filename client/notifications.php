<?php
require __DIR__ . '/includes/init.php';
requireLogin();
$user = currentUser();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrfToken();
    markNotificationsRead($user['id']);
    redirect('notifications.php');
}

if (isset($_GET['read'])) {
    $reportId = markNotificationRead($user['id'], (int) $_GET['read']);
    redirect($reportId ? "report-view.php?id=$reportId" : 'notifications.php');
}

$pager = paginate(countNotifications($user['id']), pageParam());
$notifications = getNotifications($user['id'], $pager['perPage'], $pager['offset']);
$pagerNoun = 'notifications';
$pageTitle = 'Notifications | ISKONEK';
require __DIR__ . '/includes/header.php';
?>
<main>
    <section class="page-hero">
        <div class="container d-flex flex-wrap justify-content-between align-items-end gap-3">
            <div>
                <span class="eyebrow">UPDATES</span>
                <h1 class="page-title">Notifications</h1>
                <p class="page-intro">Updates about your reports.</p>
            </div>
            <?php if (countUnread($user['id'])): ?>
                <form method="post"><?= csrfField() ?><button class="btn btn-outline-brand" type="submit">Mark all as read</button></form>
            <?php endif; ?>
        </div>
    </section>

    <section class="page-section">
        <div class="container form-panel">
            <?php if (!$notifications): ?>
                <div class="empty-state"><i class="bi bi-bell"></i><h3>No notifications yet</h3><p>Updates about your reports will show up here.</p></div>
            <?php else: ?>
                <div class="panel p-0 overflow-hidden">
                    <?php foreach ($notifications as $note): ?>
                        <a class="note-item <?= $note['is_read'] ? '' : 'unread' ?>" href="notifications.php?read=<?= $note['id'] ?>">
                            <span class="note-dot"></span>
                            <span><?= e($note['message']) ?><small class="d-block text-muted fw-normal"><?= timeAgo($note['created_at']) ?></small></span>
                        </a>
                    <?php endforeach; ?>
                </div>
                <?php require __DIR__ . '/components/pagination.php'; ?>
            <?php endif; ?>
        </div>
    </section>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
