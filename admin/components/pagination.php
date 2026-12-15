<?php
/* Previous / Next controls for admin tables. Expects $pager (from paginate()) and optional $pagerNoun. */
$noun = $pagerNoun ?? 'records';
if (($pager['total'] ?? 0) < 1) return;
$first = $pager['offset'] + 1;
$last = min($pager['offset'] + $pager['perPage'], $pager['total']);
?>
<nav class="d-flex flex-wrap justify-content-between align-items-center gap-2 px-3 py-3 border-top" aria-label="<?= adminEscape(ucfirst($noun)) ?> pagination">
    <small class="text-muted">Showing <?= number_format($first) ?>&ndash;<?= number_format($last) ?> of <?= number_format($pager['total']) ?> <?= adminEscape($noun) ?> &middot; Page <?= $pager['page'] ?> of <?= $pager['pages'] ?></small>
    <ul class="pagination pagination-sm mb-0">
        <li class="page-item <?= $pager['page'] <= 1 ? 'disabled' : '' ?>">
            <a class="page-link" href="<?= adminEscape($pager['page'] <= 1 ? '#' : pageUrl($pager['page'] - 1)) ?>" rel="prev">Previous</a>
        </li>
        <li class="page-item <?= $pager['page'] >= $pager['pages'] ? 'disabled' : '' ?>">
            <a class="page-link" href="<?= adminEscape($pager['page'] >= $pager['pages'] ? '#' : pageUrl($pager['page'] + 1)) ?>" rel="next">Next</a>
        </li>
    </ul>
</nav>
