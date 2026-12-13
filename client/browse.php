<?php
require __DIR__ . '/includes/init.php';
$pageTitle = 'Browse Reports | ISKONEK';
$activePage = 'browse';
$pageScripts = ['browse'];
$items = getBrowsableReports();
require __DIR__ . '/includes/header.php';
?>
<main>
    <section class="page-hero">
        <div class="container">
            <span class="eyebrow">ISKONEK ITEM DIRECTORY</span>
            <h1 class="page-title">Browse reports</h1>
            <p class="page-intro">Search through reported lost and found items across PUP Sto. Tomas. Resolved reports stay visible for <?= RESOLVED_VISIBLE_HOURS ?> hours.</p>
        </div>
    </section>

    <section class="page-section">
        <div class="container">
            <div class="browse-toolbar">
                <div class="search-wrap">
                    <i class="bi bi-search" aria-hidden="true"></i>
                    <input type="search" id="itemSearch" class="form-control" placeholder="Search item, brand, color, location..." aria-label="Search reports">
                </div>
                <a href="report-new.php" class="btn btn-brand report-button" <?= guestAttr() ?>><i class="bi bi-plus-lg me-1"></i> Report an item</a>
            </div>

            <div class="filter-row">
                <div class="d-flex flex-wrap gap-2" role="group" aria-label="Filter by type">
                    <button class="filter-chip active" type="button" data-type="all">All reports</button>
                    <button class="filter-chip" type="button" data-type="Lost">Lost items</button>
                    <button class="filter-chip" type="button" data-type="Found">Found items</button>
                </div>
                <select id="categoryFilter" class="form-select filter-select" aria-label="Filter by category">
                    <option value="">All categories</option>
                    <?php foreach (array_keys(CATEGORIES) as $category): ?><option><?= e($category) ?></option><?php endforeach; ?>
                </select>
            </div>

            <div class="results-heading">
                <div>
                    <h2>Recent reports</h2>
                    <p><span id="resultCount"><?= count($items) ?></span> reports available</p>
                </div>
                <select id="sortItems" class="form-select filter-select" aria-label="Sort reports">
                    <option value="newest">Newest first</option>
                    <option value="oldest">Oldest first</option>
                    <option value="az">Name: A to Z</option>
                </select>
            </div>

            <div class="row g-4" id="itemGrid">
                <?php foreach ($items as $item): ?>
                    <div class="col-sm-6 col-lg-4" data-type="<?= e($item['type']) ?>" data-category="<?= e($item['category']) ?>"
                         data-name="<?= e(strtolower($item['name'])) ?>" data-date="<?= strtotime($item['created_at']) ?>"
                         data-search="<?= e(strtolower(implode(' ', [$item['name'], $item['brand'], $item['color'], $item['description'], $item['location'], $item['category']]))) ?>">
                        <?php require __DIR__ . '/components/item-card.php'; ?>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="empty-state d-none" id="emptyState">
                <i class="bi bi-search"></i>
                <h3>No matching reports</h3>
                <p>Try another keyword or change the selected filters.</p>
                <button type="button" class="btn btn-outline-brand" id="clearFilters">Clear filters</button>
            </div>
        </div>
    </section>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
