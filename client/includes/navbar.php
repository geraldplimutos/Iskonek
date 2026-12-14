<?php
$user = currentUser();
$activePage = $activePage ?? '';
$links = ['home' => ['index.php', 'Home'], 'browse' => ['browse.php', 'Browse Reports']];
if ($user) $links += ['report' => ['report-new.php', 'Report an Item'], 'mine' => ['my-reports.php', 'My Reports']];
?>
<nav class="navbar navbar-expand-lg site-navbar">
    <div class="container">
        <?php require __DIR__ . '/../components/brand.php'; ?>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavigation"
                aria-controls="mainNavigation" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNavigation">
            <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-4">
                <?php foreach ($links as $key => [$href, $label]): ?>
                    <li class="nav-item"><a class="nav-link <?= $activePage === $key ? 'active' : '' ?>" href="<?= $href ?>"><?= $label ?></a></li>
                <?php endforeach; ?>

                <?php if ($user): ?>
                    <li class="nav-item">
                        <a class="nav-bell" href="notifications.php" aria-label="Notifications">
                            <i class="bi bi-bell-fill"></i>
                            <?php if ($unread = countUnread($user['id'])): ?><span class="nav-badge"><?= $unread ?></span><?php endif; ?>
                        </a>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="btn btn-nav dropdown-toggle" href="#" data-bs-toggle="dropdown" aria-expanded="false"><?= e($user['first_name']) ?></a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><span class="dropdown-item-text small"><strong><?= e($user['first_name'] . ' ' . $user['last_name']) ?></strong><br><?= e($user['program'] . ' ' . $user['section']) ?></span></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="my-reports.php">My Reports</a></li>
                            <li>
                                <form method="post" action="../auth/logout.php">
                                    <?= csrfField() ?>
                                    <button class="dropdown-item" type="submit">Log out</button>
                                </form>
                            </li>
                        </ul>
                    </li>
                <?php else: ?>
                    <li class="nav-item"><a class="nav-link <?= $activePage === 'login' ? 'active' : '' ?>" href="login.php">Log In</a></li>
                    <li class="nav-item"><a class="btn btn-nav" href="signup.php">Sign Up</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>
