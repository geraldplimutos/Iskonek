<?php
/* Previous / Next controls. Expects $pager (from paginate() or reportsPage()) and optional $pagerNoun. */
$noun = $pagerNoun ?? 'reports';
if (($pager['total'] ?? 0) < 1) return;
?>
<nav class="d-flex flex-wrap justify-content-between align-items-center gap-3 mt-4" aria-label="Pagination">
    <small class="text-muted">Page <?= $pager['page'] ?> of <?= $pager['pages'] ?> &middot; <?= number_format($pager['total']) ?> <?= e($noun) ?></small>
    <div class="d-flex gap-2">
        <?php if ($pager['page'] > 1): ?>
            <a class="btn btn-outline-brand btn-sm" href="<?= e(pageUrl($pager['page'] - 1)) ?>" rel="prev"><i class="bi bi-chevron-left"></i> Previous</a>
        <?php else: ?>
            <span class="btn btn-outline-brand btn-sm disabled" aria-disabled="true"><i class="bi bi-chevron-left"></i> Previous</span>
        <?php endif; ?>
        <?php if ($pager['page'] < $pager['pages']): ?>
            <a class="btn btn-outline-brand btn-sm" href="<?= e(pageUrl($pager['page'] + 1)) ?>" rel="next">Next <i class="bi bi-chevron-right"></i></a>
        <?php else: ?>
            <span class="btn btn-outline-brand btn-sm disabled" aria-disabled="true">Next <i class="bi bi-chevron-right"></i></span>
        <?php endif; ?>
    </div>
</nav>
