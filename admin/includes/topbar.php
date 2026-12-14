
<?php
$topbarTitle = $topbarTitle ?? $pageTitle ?? 'Dashboard';
$topbarSubtitle = $topbarSubtitle ?? 'Welcome to ISKONEK Administration.';
$adminUnreadCount = function_exists('adminUnreadNotificationCount') ? adminUnreadNotificationCount($pdo) : 0;
$adminDisplayName = $_SESSION['full_name'] ?? 'Administrator';
$adminInitial = function_exists('mb_substr') ? mb_strtoupper(mb_substr($adminDisplayName, 0, 1)) : strtoupper(substr($adminDisplayName, 0, 1));
?>

<header class="admin-topbar">

    <div class="topbar-left">

        <button class="sidebar-toggle d-lg-none"
                id="sidebarToggle"
                type="button"
                aria-label="Open sidebar">
            <i class="bi bi-list"></i>
        </button>

        <div>
            <h1><?= htmlspecialchars($topbarTitle) ?></h1>
            <p><?= htmlspecialchars($topbarSubtitle) ?></p>
        </div>

    </div>

    <div class="topbar-right">

        <div class="dropdown">
            <button class="topbar-icon-button" type="button" data-bs-toggle="dropdown" aria-expanded="false"
                    aria-label="Notifications<?= $adminUnreadCount ? ', ' . $adminUnreadCount . ' unread' : '' ?>">
                <i class="bi bi-bell"></i>
                <?php if ($adminUnreadCount): ?><span class="notification-indicator"><?= $adminUnreadCount > 9 ? '9+' : $adminUnreadCount ?></span><?php endif; ?>
            </button>
            <div class="dropdown-menu dropdown-menu-end notification-menu p-0">
                <div class="d-flex justify-content-between align-items-center px-3 py-2 border-bottom">
                    <strong class="small">Notifications</strong>
                    <?php if ($adminUnreadCount): ?>
                        <form method="post" action="notification-open.php"><?= csrfField() ?><button class="btn btn-link btn-sm p-0 text-danger">Mark all as read</button></form>
                    <?php endif; ?>
                </div>
                <?php foreach (adminBellNotifications($pdo) as $note): ?>
                    <form method="post" action="notification-open.php">
                        <?= csrfField() ?><input type="hidden" name="id" value="<?= (int)$note['notification_id'] ?>">
                        <button class="dropdown-item notification-item"><?= adminEscape($note['message']) ?><small><?= adminDate($note['created_at'], 'M d, g:i A') ?></small></button>
                    </form>
                <?php endforeach; ?>
                <?php if (!$adminUnreadCount): ?><p class="text-muted small text-center m-0 py-4">You're all caught up.</p><?php endif; ?>
            </div>
        </div>

        <div class="topbar-divider"></div>

        <div class="topbar-profile">
            <div class="topbar-avatar"><?= adminEscape($adminInitial) ?></div>

            <div class="topbar-profile-info">
                <strong><?= adminEscape($adminDisplayName) ?></strong>
                <small>Administrator</small>
            </div>
        </div>

    </div>

</header>
