<?php
require __DIR__ . '/includes/init.php';
requireLogin();

$report = getReport((int) ($_GET['id'] ?? 0));
$isOwner = $report && (int)$report['user_id'] === (int)currentUser()['id'];
$reportPhotoUrl = $report ? reportPhotoUrl($report['photo'] ?? null) : '';
if (!$report || (!isBrowsable($report) && !$isOwner)) {
    $report = null;
    http_response_code(404);
} else {
    if (isResolved($report)) {
        $note = canUndo($report) ? 'This report is resolved. It will leave Browse in about ' . hoursLeft($report) . ' hour(s).' : 'This report is resolved and archived.';
    } elseif ($report['type'] === 'Lost') {
        $note = 'Did you find this item? Contact the owner if they shared contact details, or bring it to the FaMO office.';
    } elseif ($report['custody'] === 'at_famo') {
        $note = 'This item is at the FaMO office. If it is yours, go to FaMO and describe the item to claim it.';
    } else {
        $note = 'The finder still has this item and will bring it to FaMO. If it is yours, contact the finder if they shared contact details, or ask at the FaMO office.';
    }
    $details = ['Category' => $report['category'], 'Brand' => $report['brand'] ?: 'No brand', 'Color' => $report['color'],
        'Location' => $report['location'], 'Date ' . strtolower($report['type']) => fmtDate($report['date_occurred'])];
}

$return = 'view';
$pageTitle = ($report ? $report['name'] : 'Report not found') . ' | ISKONEK';
$pageScripts = ['report-actions'];
require __DIR__ . '/includes/header.php';
?>
<main class="page-section">
    <div class="container">
        <a href="browse.php" class="text-link d-inline-block mb-4"><i class="bi bi-arrow-left"></i> Back to Browse</a>

        <?php if (!$report): ?>
            <div class="empty-state"><i class="bi bi-search"></i><h3>Report not found</h3><p>This report does not exist or is no longer available.</p>
                <a href="browse.php" class="btn btn-brand">Browse reports</a></div>
        <?php else: ?>
            <div class="row g-5">
                <div class="col-lg-5">
                    <div class="detail-photo">
                        <?php if ($reportPhotoUrl): ?><img src="<?= e($reportPhotoUrl) ?>" alt="<?= e($report['name']) ?>">
                        <?php else: ?><i class="bi bi-image fs-1"></i><span class="small">No photo</span><?php endif; ?>
                    </div>
                </div>

                <div class="col-lg-7">
                    <div class="item-states">
                        <span class="status-pill status-<?= strtolower($report['type']) ?> position-static"><?= e($report['type']) ?> item</span>
                        <?= stateBadges($report) ?>
                    </div>
                    <h1 class="page-title fs-2"><?= e($report['name']) ?></h1>
                    <p class="text-muted"><?= e($report['reporter_name']) ?> reported this item as <?= strtolower($report['type']) ?> · <?= timeAgo($report['created_at']) ?></p>

                    <dl class="detail-list row">
                        <?php foreach ($details as $label => $value): ?>
                            <div class="col-sm-6"><dt><?= e($label) ?></dt><dd><?= e($value) ?></dd></div>
                        <?php endforeach; ?>
                        <div class="col-12"><dt>Description</dt><dd><?= nl2br(e($report['description'])) ?></dd></div>
                    </dl>

                    <div class="alert alert-light border small"><i class="bi bi-info-circle me-1"></i> <?= e($note) ?></div>

                    <h2 class="h6 fw-bold mt-4">Reported by</h2>
                    <div class="reporter-box">
                        <div class="avatar"><?= e(strtoupper($report['reporter_name'][0])) ?></div>
                        <div>
                            <strong><?= e($report['reporter_name']) ?></strong>
                            <div class="small text-muted"><?= e($report['reporter_program'] . ' ' . $report['reporter_section']) ?></div>
                            <?php if ($report['show_email']): ?><div class="small"><i class="bi bi-envelope"></i> <a href="mailto:<?= e($report['reporter_email']) ?>"><?= e($report['reporter_email']) ?></a></div><?php endif; ?>
                            <?php if ($report['show_contact']): ?><div class="small"><i class="bi bi-telephone"></i> <?= e($report['reporter_contact']) ?></div><?php endif; ?>
                            <?php if (!$report['show_email'] && !$report['show_contact']): ?><div class="small text-muted">No contact details shared.</div><?php endif; ?>
                        </div>
                    </div>

                    <?php if ($isOwner): ?>
                        <div class="mt-4"><?php require __DIR__ . '/components/report-actions.php'; ?></div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</main>
<?php require __DIR__ . '/components/confirm-modal.php'; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
