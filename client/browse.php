<?php
require __DIR__ . '/includes/init.php';
$pageTitle = 'Browse Reports | ISKONEK';
$activePage = 'browse';
$pageScripts = ['browse'];

// Filters come from the query string; PostgreSQL does the filtering, sorting and paging.
$q = clipText(trim((string) ($_GET['q'] ?? '')), 100);
$type = in_array($_GET['type'] ?? '', ['Lost', 'Found'], true) ? $_GET['type'] : '';
$category = array_key_exists($_GET['category'] ?? '', CATEGORIES) ? $_GET['category'] : '';
$sort = array_key_exists($_GET['sort'] ?? '', REPORT_SORTS) ? $_GET['sort'] : 'newest';
$pager = reportsPage(['q' => $q, 'type' => $type, 'category' => $category, 'sort' => $sort], pageParam());
$items = $pager['rows'];
$chipUrl = function (string $value) use ($q, $category, $sort): string {
    $params = array_filter(['q' => $q, 'category' => $category, 'sort' => $sort !== 'newest' ? $sort : '', 'type' => $value]);
    return 'browse.php' . ($params ? '?' . http_build_query($params) : '');
};
$hasFilters = $q !== '' || $type !== '' || $category !== '';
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
            <form method="get" action="browse.php" id="browseForm">
            <input type="hidden" name="type" value="<?= e($type) ?>">
            <div class="browse-toolbar">
                <div class="search-wrap">
                    <i class="bi bi-search" aria-hidden="true"></i>
                    <input type="search" id="itemSearch" name="q" value="<?= e($q) ?>" maxlength="100" class="form-control" placeholder="Search item, brand, color, location..." aria-label="Search reports">
                </div>
                <a href="report-new.php" class="btn btn-brand report-button" <?= guestAttr() ?>><i class="bi bi-plus-lg me-1"></i> Report an item</a>
            </div>

            <div class="filter-row">
                <div class="d-flex flex-wrap gap-2" role="group" aria-label="Filter by type">
                    <a class="filter-chip text-decoration-none <?= $type === '' ? 'active' : '' ?>" href="<?= e($chipUrl('')) ?>">All reports</a>
                    <a class="filter-chip text-decoration-none <?= $type === 'Lost' ? 'active' : '' ?>" href="<?= e($chipUrl('Lost')) ?>">Lost items</a>
                    <a class="filter-chip text-decoration-none <?= $type === 'Found' ? 'active' : '' ?>" href="<?= e($chipUrl('Found')) ?>">Found items</a>
                </div>
                <select id="categoryFilter" name="category" class="form-select filter-select" aria-label="Filter by category">
                    <option value="">All categories</option>
                    <?php foreach (array_keys(CATEGORIES) as $name): ?><option <?= $name === $category ? 'selected' : '' ?>><?= e($name) ?></option><?php endforeach; ?>
                </select>
            </div>

            <div class="results-heading">
                <div>
                    <h2>Recent reports</h2>
                    <p><span id="resultCount"><?= number_format($pager['total']) ?></span> reports available</p>
                </div>
                <select id="sortItems" name="sort" class="form-select filter-select" aria-label="Sort reports">
                    <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest first</option>
                    <option value="oldest" <?= $sort === 'oldest' ? 'selected' : '' ?>>Oldest first</option>
                    <option value="az" <?= $sort === 'az' ? 'selected' : '' ?>>Name: A to Z</option>
                </select>
            </div>
            <noscript><button type="submit" class="btn btn-brand mb-3">Apply filters</button></noscript>
            </form>

            <div class="row g-4" id="itemGrid">
                <?php foreach ($items as $item): ?>
                    <div class="col-sm-6 col-lg-4">
                        <?php require __DIR__ . '/components/item-card.php'; ?>
                    </div>
                <?php endforeach; ?>
            </div>

            <?php require __DIR__ . '/components/pagination.php'; ?>

            <div class="empty-state <?= $items ? 'd-none' : '' ?>" id="emptyState">
                <i class="bi bi-search"></i>
                <h3>No matching reports</h3>
                <p>Try another keyword or change the selected filters.</p>
                <a href="browse.php" class="btn btn-outline-brand" id="clearFilters">Clear filters</a>
            </div>
        </div>
    </section>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
