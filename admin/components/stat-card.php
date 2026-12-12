
<?php
$statLabel = $statLabel ?? '';
$statValue = $statValue ?? '0';
$statIcon = $statIcon ?? 'bi-bar-chart';
$statColor = $statColor ?? 'maroon';
$statDescription = $statDescription ?? '';
$statTrend = $statTrend ?? null;
?>

<div class="stat-card">

    <div class="stat-card-top">

        <div>
            <p class="stat-label">
                <?= htmlspecialchars($statLabel) ?>
            </p>

            <h2 class="stat-value">
                <?= htmlspecialchars((string) $statValue) ?>
            </h2>
        </div>

        <div class="stat-icon stat-icon-<?= htmlspecialchars($statColor) ?>">
            <i class="bi <?= htmlspecialchars($statIcon) ?>"></i>
        </div>

    </div>

    <div class="stat-card-bottom">

        <?php if ($statTrend !== null): ?>
            <span class="stat-trend">
                <?= htmlspecialchars($statTrend) ?>
            </span>
        <?php endif; ?>

        <span class="stat-description">
            <?= htmlspecialchars($statDescription) ?>
        </span>

    </div>

</div>
