<?php
/* Owner-only button for a report. Expects $report and $return ('view' or 'mine'). Shows nothing for other users. */
if (!currentUser() || $report['user_id'] !== currentUser()['id']) return;

$done = $report['type'] === 'Lost' ? 'found' : 'claimed';
$action = !isResolved($report) ? 'resolve' : (canUndo($report) ? 'reopen' : null);
if (!$action || ($action === 'resolve' && $report['custody'] === 'at_famo')) return;

[$title, $message, $confirm, $class, $label, $icon] = [
    'resolve' => ["Mark as $done?", "This report will be marked as $done and will disappear from Browse after " . RESOLVED_VISIBLE_HOURS . ' hours. You can undo this until then.',
        "Yes, mark as $done", 'btn-success', "Mark as $done", 'bi-check-circle'],
    'reopen'  => ['Undo and reopen this report?', 'It will go back to Browse as "' . STATUS_LABELS[$report['type']]['Open'] . '".',
        'Yes, reopen it', 'btn-outline-secondary', 'Undo', 'bi-arrow-counterclockwise'],
][$action];
?>
<button type="button" class="btn btn-sm <?= $class ?>" data-bs-toggle="modal" data-bs-target="#confirmModal"
        data-id="<?= $report['id'] ?>" data-action="<?= $action ?>" data-return="<?= $return ?>"
        data-title="<?= e($title) ?>" data-message="<?= e($message) ?>" data-confirm="<?= e($confirm) ?>">
    <i class="bi <?= $icon ?>"></i> <?= e($label) ?>
</button>
