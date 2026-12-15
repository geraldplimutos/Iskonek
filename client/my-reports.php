<?php
require __DIR__ . '/includes/init.php';
requireLogin();
$pager = paginate(countUserReports(currentUser()['id']), pageParam());
$reports = getUserReports(currentUser()['id'], $pager['perPage'], $pager['offset']);
$return = 'mine';

$pageTitle = 'My Reports | ISKONEK';
$activePage = 'mine';
$pageScripts = ['report-actions'];
require __DIR__ . '/includes/header.php';
?>
<main>
    <section class="page-hero">
        <div class="container d-flex flex-wrap justify-content-between align-items-end gap-3">
            <div>
                <span class="eyebrow">YOUR POSTS</span>
                <h1 class="page-title">My reports</h1>
                <p class="page-intro">Mark an item as found or claimed once it is settled. You can undo it while the report is still in Browse.</p>
            </div>
            <a href="report-new.php" class="btn btn-brand"><i class="bi bi-plus-lg me-1"></i> Report an item</a>
        </div>
    </section>

    <section class="page-section">
        <div class="container">
            <?php if (!$reports): ?>
                <div class="empty-state"><i class="bi bi-clipboard"></i><h3>No reports yet</h3><p>Reports you post will show up here.</p>
                    <a href="report-new.php" class="btn btn-brand">Report an item</a></div>
            <?php else: ?>
                <div class="panel p-0 table-responsive">
                    <table class="table align-middle mb-0">
                        <thead><tr><th>Item</th><th>Type</th><th>Status</th><th>Posted</th><th class="text-end">Actions</th></tr></thead>
                        <tbody>
                        <?php foreach ($reports as $report): ?>
                            <tr>
                                <td><strong><?= e($report['name']) ?></strong><small class="d-block text-muted"><?= e($report['category']) ?></small></td>
                                <td><span class="status-pill status-<?= strtolower($report['type']) ?> position-static"><?= e($report['type']) ?></span></td>
                                <td>
                                    <div class="item-states mb-0"><?= stateBadges($report) ?></div>
                                    <?php if (canUndo($report)): ?><small class="text-muted">Leaves Browse in about <?= hoursLeft($report) ?> hr</small><?php endif; ?>
                                </td>
                                <td class="text-nowrap"><?= timeAgo($report['created_at']) ?></td>
                                <td class="text-end text-nowrap">
                                    <a class="btn btn-sm btn-outline-brand" href="report-view.php?id=<?= $report['id'] ?>">View</a>
                                    <?php require __DIR__ . '/components/report-actions.php'; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php require __DIR__ . '/components/pagination.php'; ?>
            <?php endif; ?>
        </div>
    </section>
</main>
<?php require __DIR__ . '/components/confirm-modal.php'; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
