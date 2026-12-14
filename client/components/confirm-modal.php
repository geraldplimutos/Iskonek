<?php /* One confirmation dialog for every report action. Its text comes from the clicked button (see report-actions.js). */ ?>
<div class="modal fade" id="confirmModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content dialog-card" method="post" action="report-action.php">
            <?= csrfField() ?>
            <div class="modal-body text-center">
                <input type="hidden" name="id">
                <input type="hidden" name="action">
                <input type="hidden" name="return">
                <div class="dialog-icon"><i class="bi bi-question-lg"></i></div>
                <h4 data-fill="title"></h4>
                <p data-fill="message"></p>
                <div class="dialog-actions">
                    <button type="submit" class="btn btn-brand" data-fill="confirm"></button>
                    <button type="button" class="btn btn-outline-brand" data-bs-dismiss="modal">Cancel</button>
                </div>
            </div>
        </form>
    </div>
</div>
