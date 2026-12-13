<?php
$itemName = $item['name'] ?? 'Untitled item';
$itemDescription = $item['description'] ?? '';
$itemStatus = $item['status'] ?? 'Lost';
$itemReportStatus = $item['report_status'] ?? '';
$itemDate = $item['date'] ?? '';
$itemLocation = $item['location'] ?? '';
$itemImage = $item['image'] ?? null;
$itemCategory = $item['category'] ?? '';
$itemReporter = $item['reporter'] ?? '';
$itemId = $item['id'] ?? '';

$isLoggedIn = isset($_SESSION['user_id']);
$isBrowsePage = ($activePage ?? '') === 'browse';
?>
<article class="item-card h-100">
    <div class="item-image <?= $itemImage ? '' : 'item-image-placeholder' ?>">
        <?php if ($itemImage): ?>
            <img src="<?= htmlspecialchars($itemImage) ?>" alt="<?= htmlspecialchars($itemName) ?>">
        <?php else: ?>
            <i class="bi bi-image" aria-hidden="true"></i>
            <span>Item photo</span>
        <?php endif; ?>
        <span class="status-pill <?= strtolower($itemStatus) === 'found' ? 'status-found' : 'status-lost' ?>">
            <?= htmlspecialchars($itemStatus) ?>
        </span>
    </div>
    <div class="item-card-body">
        <?php if ($itemCategory): ?>
            <span class="item-category"><?= htmlspecialchars($itemCategory) ?></span>
        <?php endif; ?>
        <h3><?= htmlspecialchars($itemName) ?></h3>
        <p class="item-description"><?= htmlspecialchars($itemDescription) ?></p>
        <div class="item-meta">
            <span><i class="bi bi-geo-alt"></i> <?= htmlspecialchars($itemLocation) ?></span>
            <span><i class="bi bi-calendar3"></i> <?= htmlspecialchars($itemDate) ?></span>
        </div>
        <a href="#"
            class="btn btn-item w-100"
            data-report-id="<?= htmlspecialchars($itemId) ?>"
            data-name="<?= htmlspecialchars($itemName) ?>"
            data-type="<?= htmlspecialchars($itemStatus) ?>"
            data-status="<?= htmlspecialchars($itemReportStatus) ?>"
            data-category="<?= htmlspecialchars($itemCategory) ?>"
            data-location="<?= htmlspecialchars($itemLocation) ?>"
            data-date="<?= htmlspecialchars($itemDate) ?>"
            data-description="<?= htmlspecialchars($itemDescription) ?>"
            data-reporter="<?= htmlspecialchars($itemReporter) ?>"
            data-image="<?= htmlspecialchars($itemImage ?? '') ?>"
            <?= $isLoggedIn ? 'data-bs-toggle="modal" data-bs-target="#itemDetailsModal"' : 'data-login-required' ?>>
            View item
            <i class="bi bi-arrow-right ms-1"></i>
        </a>
    </div>
</article>