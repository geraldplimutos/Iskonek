<?php
$pageTitle = 'ISKONEK | PUP Lost and Found';
$activePage = 'home';

// Temporary sample data. Replace this array with database results later.
$recentItems = [
    [
        'name' => 'Black Wireless Earbuds',
        'description' => 'Found near the library entrance.',
        'status' => 'Found',
        'date' => 'December 11, 2026',
        'location' => 'PUP Sta. Mesa',
        'image' => null,
    ],
    [
        'name' => 'Student ID Holder',
        'description' => 'Black ID holder with a red strap.',
        'status' => 'Lost',
        'date' => 'December 10, 2026',
        'location' => 'Main Building',
        'image' => null,
    ],
];

require __DIR__ . '/includes/header.php';
?>

<main>
    <section class="hero-section">
        <div class="container">
            <div class="row align-items-center g-5">
                <div class="col-lg-6">
                    <span class="eyebrow">PUP COMMUNITY LOST & FOUND</span>
                    <h1 class="hero-title">Lost something?<br><span>Found something?</span></h1>
                    <p class="hero-description">
                        ISKONEK helps the PUP community reconnect lost belongings with their rightful owners.
                        Browse reported items or submit a report in just a few steps.
                    </p>

<div class="hero-actions">

    <a href="browse.php" class="btn btn-brand btn-lg">
        Browse reports
    </a>

    <a href="#" class="btn btn-outline-brand btn-lg" data-login-required>
        Report an item
    </a>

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
                            <div class="col-sm-6">
                                <?php require __DIR__ . '/components/item-card.php'; ?>
                            </div>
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
                <div class="col-md-4">
                    <article class="step-card">
                        <div class="step-icon"><i class="bi bi-search"></i></div>
                        <span class="step-number">01</span>
                        <h3>Browse reports</h3>
                        <p>Check the latest lost and found reports submitted by the PUP community.</p>
                    </article>
                </div>
                <div class="col-md-4">
                    <article class="step-card">
                        <div class="step-icon"><i class="bi bi-clipboard-plus"></i></div>
                        <span class="step-number">02</span>
                        <h3>Submit a report</h3>
                        <p>Share the details of an item you lost or found so others can identify it.</p>
                    </article>
                </div>
                <div class="col-md-4">
                    <article class="step-card">
                        <div class="step-icon"><i class="bi bi-handshake"></i></div>
                        <span class="step-number">03</span>
                        <h3>Reconnect</h3>
                        <p>Coordinate with the rightful owner and help return the item safely.</p>
                    </article>
                </div>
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
                <a href="report.php" class="btn btn-light btn-lg">Report an item <i class="bi bi-arrow-right ms-1"></i></a>
            </div>
        </div>
    </section>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>