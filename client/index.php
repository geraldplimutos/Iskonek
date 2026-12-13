<?php
require __DIR__ . '/includes/init.php';
$pageTitle = 'ISKONEK | PUP Sto. Tomas Lost and Found';
$activePage = 'home';
$recentItems = array_slice(getBrowsableReports(), 0, 4);

$steps = [
    ['bi-search', 'Browse reports', 'Check the latest lost and found reports submitted by the PUP community.'],
    ['bi-clipboard-plus', 'Submit a report', 'Share the details of an item you lost or found so others can identify it.'],
    ['bi-handshake', 'Reconnect', 'Coordinate with the rightful owner or visit the FaMO office to get the item back.'],
];
require __DIR__ . '/includes/header.php';
?>
<main>
    <section class="hero-section">
        <div class="container">
            <div class="row align-items-center g-5">
                <div class="col-lg-6">
                    <span class="eyebrow">PUP STO. TOMAS LOST & FOUND</span>
                    <h1 class="hero-title">Lost something?<br><span>Found something?</span></h1>
                    <p class="hero-description">
                        ISKONEK helps the PUP community reconnect lost belongings with their rightful owners.
                        Browse reported items or submit a report in just a few steps.
                    </p>
                    <div class="hero-actions">
                        <a href="browse.php" class="btn btn-brand btn-lg">Browse reports</a>
                        <a href="report-new.php" class="btn btn-outline-brand btn-lg" <?= guestAttr() ?>>Report an item</a>
                    </div>
                </div>

                <div class="col-lg-6">
                    <div class="recent-heading">
                        <div>
                            <span class="section-kicker">RECENT ACTIVITY</span>
                            <h2 class="section-title">Recently reported items</h2>
                        </div>
                        <a class="text-link" href="browse.php">View all <i class="bi bi-arrow-up-right"></i></a>
                    </div>
                    <div class="row g-3">
                        <?php foreach ($recentItems as $item): ?>
                            <div class="col-sm-6"><?php require __DIR__ . '/components/item-card.php'; ?></div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="how-section">
        <div class="container">
            <div class="section-heading text-center">
                <span class="section-kicker">GET STARTED</span>
                <h2 class="section-title">A simpler way to reunite with your things</h2>
                <p class="section-subtitle">Three simple steps to help lost belongings find their way home.</p>
            </div>
            <div class="row g-4">
                <?php foreach ($steps as $i => [$icon, $title, $text]): ?>
                    <div class="col-md-4">
                        <article class="step-card">
                            <div class="step-icon"><i class="bi <?= $icon ?>"></i></div>
                            <span class="step-number">0<?= $i + 1 ?></span>
                            <h3><?= $title ?></h3>
                            <p><?= $text ?></p>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <section class="cta-section">
        <div class="container">
            <div class="cta-panel">
                <div>
                    <span class="section-kicker">MAKE A DIFFERENCE</span>
                    <h2>Have you found something on campus?</h2>
                    <p>A quick report could help a fellow Iskolar recover something important.</p>
                </div>
                <a href="report-new.php?type=found" class="btn btn-light btn-lg" <?= guestAttr() ?>>Report an item <i class="bi bi-arrow-right ms-1"></i></a>
            </div>
        </div>
    </section>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
