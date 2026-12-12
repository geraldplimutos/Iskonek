
<?php
$navigationGroups = [
    'Overview' => [
        [
            'id' => 'dashboard',
            'label' => 'Dashboard',
            'icon' => 'bi-grid-1x2-fill',
            'url' => 'dashboard.php'
        ],
        [
            'id' => 'analytics',
            'label' => 'Analytics',
            'icon' => 'bi-bar-chart-line',
            'url' => 'analytics.php'
        ]
    ],

    'Item Management' => [
        [
            'id' => 'reports',
            'label' => 'Reports',
            'icon' => 'bi-clipboard2-check',
            'url' => 'reports.php'
        ],
        [
            'id' => 'custody',
            'label' => 'Item Custody',
            'icon' => 'bi-box-seam',
            'url' => 'item-custody.php'
        ],
        [
            'id' => 'claims',
            'label' => 'Claim Verification',
            'icon' => 'bi-shield-check',
            'url' => 'claim-verification.php'
        ],
        [
            'id' => 'history',
            'label' => 'History & Archives',
            'icon' => 'bi-clock-history',
            'url' => 'history.php'
        ]
    ],

    'User Management' => [
        [
            'id' => 'users',
            'label' => 'Students & Users',
            'icon' => 'bi-people',
            'url' => 'users.php'
        ],
        [
            'id' => 'notifications',
            'label' => 'Notifications',
            'icon' => 'bi-bell',
            'url' => 'notifications.php'
        ]
    ],

    'System' => [
        [
            'id' => 'activity-logs',
            'label' => 'Activity Logs',
            'icon' => 'bi-journal-text',
            'url' => 'activity-logs.php'
        ],
        [
            'id' => 'settings',
            'label' => 'Settings',
            'icon' => 'bi-gear',
            'url' => 'settings.php'
        ]
    ]
];
?>

<!-- Mobile sidebar backdrop -->
<div class="admin-sidebar-backdrop" id="sidebarBackdrop"></div>

<aside class="admin-sidebar" id="adminSidebar">

    <!-- Brand -->
    <div class="sidebar-brand">
        <a href="dashboard.php" class="brand-link">
            <span class="brand-icon">
                <i class="bi bi-search"></i>
            </span>

            <span class="brand-text">
                ISKONEK
                <small>ADMIN PANEL</small>
            </span>
        </a>

        <button class="sidebar-close d-lg-none"
                id="sidebarClose"
                type="button"
                aria-label="Close sidebar">
            <i class="bi bi-x-lg"></i>
        </button>
    </div>

    <!-- Navigation -->
    <nav class="sidebar-navigation">

        <?php foreach ($navigationGroups as $groupName => $links): ?>

            <div class="sidebar-group">

                <div class="sidebar-group-title">
                    <?= htmlspecialchars($groupName) ?>
                </div>

                <?php foreach ($links as $link): ?>

                    <a href="<?= htmlspecialchars($link['url']) ?>"
                       class="sidebar-link <?= $activePage === $link['id'] ? 'active' : '' ?>">

                        <i class="bi <?= htmlspecialchars($link['icon']) ?>"></i>

                        <span>
                            <?= htmlspecialchars($link['label']) ?>
                        </span>

                        <?php if ($link['id'] === 'notifications'): ?>
                            <span class="sidebar-badge">3</span>
                        <?php endif; ?>

                    </a>

                <?php endforeach; ?>

            </div>

        <?php endforeach; ?>

    </nav>

    <!-- Sidebar Footer -->
    <div class="sidebar-footer">
        <div class="sidebar-admin-avatar">A</div>

        <div class="sidebar-admin-info">
            <strong>Administrator</strong>
            <small>System Admin</small>
        </div>

        <a href="../login.php"
           class="sidebar-logout"
           title="Log out">
            <i class="bi bi-box-arrow-right"></i>
        </a>
    </div>

</aside>
