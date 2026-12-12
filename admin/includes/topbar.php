
<?php
$topbarTitle = $topbarTitle ?? $pageTitle ?? 'Dashboard';
$topbarSubtitle = $topbarSubtitle ?? 'Welcome to ISKONEK Administration.';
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

        <button class="topbar-icon-button"
                type="button"
                title="Notifications"
                aria-label="Notifications">
            <i class="bi bi-bell"></i>
            <span class="notification-indicator"></span>
        </button>

        <div class="topbar-divider"></div>

        <div class="topbar-profile">
            <div class="topbar-avatar">A</div>

            <div class="topbar-profile-info">
                <strong>Administrator</strong>
                <small>System Admin</small>
            </div>
        </div>

    </div>

</header>
