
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

        <a class="topbar-icon-button position-relative"
           href="notifications.php"
           title="Notifications"
           aria-label="Notifications<?= $adminUnreadCount > 0 ? ', ' . $adminUnreadCount . ' unread' : '' ?>">
            <i class="bi bi-bell"></i>
            <?php if ($adminUnreadCount > 0): ?>
                <span class="notification-indicator" aria-hidden="true"></span>
                <span class="visually-hidden"><?= $adminUnreadCount ?> unread notifications</span>
            <?php endif; ?>
        </a>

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
