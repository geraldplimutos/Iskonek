<?php
$activePage = $activePage ?? '';
$isAuthPage = in_array($activePage, ['login', 'signup'], true);
$navActionUrl = $activePage === 'login' ? 'signup.php' : 'login.php';
$navActionLabel = $activePage === 'login' ? 'Sign-Up' : 'Login';
?>
<nav class="navbar navbar-expand-lg site-navbar">
    <div class="container">
        <a class="navbar-brand" href="index.php" aria-label="ISKONEK home">
            <span>ISKO</span>NEK
        </a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse"
                data-bs-target="#mainNavigation" aria-controls="mainNavigation"
                aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNavigation">
            <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-4">
                <li class="nav-item">
                    <a class="nav-link <?= $activePage === 'home' ? 'active' : '' ?>" href="index.php">Home</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $activePage === 'browse' ? 'active' : '' ?>" href="browse.php">Browse Reports</a>
                </li>

                <li class="nav-item ms-lg-2">
                    <a class="btn btn-nav" href="<?= htmlspecialchars($navActionUrl) ?>">
                        <?= htmlspecialchars($navActionLabel) ?>
                    </a>
                </li>
            </ul>
        </div>
    </div>
</nav>
