<?php /* One report card. Expects $item. Guests get the login modal instead of the details page. */ $photoUrl = reportPhotoUrl($item['photo'] ?? null); ?>
<article class="item-card h-100 <?= isResolved($item) ? 'is-resolved' : '' ?>">
    <div class="item-image <?= $photoUrl ? '' : 'item-image-placeholder' ?>">
        <?php if ($photoUrl): ?>
            <img src="<?= e($photoUrl) ?>" alt="<?= e($item['name']) ?>" loading="lazy">
        <?php else: ?>
            <i class="bi bi-image" aria-hidden="true"></i><span>No photo</span>
        <?php endif; ?>
        <span class="status-pill status-<?= strtolower($item['type']) ?>"><?= e($item['type']) ?></span>
    </div>
    <div class="item-card-body">
        <span class="item-category"><?= e($item['category']) ?></span>
        <h3><?= e($item['name']) ?></h3>
        <p class="item-description"><?= e($item['description']) ?></p>
        <div class="item-states"><?= stateBadges($item) ?></div>
        <div class="item-meta">
            <span><i class="bi bi-geo-alt"></i> <?= e($item['location']) ?></span>
            <span><i class="bi bi-calendar3"></i> <?= fmtDate($item['date_occurred']) ?></span>
            <span><i class="bi bi-person"></i> <?= e(reporterLine($item)) ?></span>
        </div>
        <a href="report-view.php?id=<?= $item['id'] ?>" class="btn btn-item w-100" <?= guestAttr() ?>>
            View item <i class="bi bi-arrow-right ms-1"></i>
        </a>
    </div>
</article>
