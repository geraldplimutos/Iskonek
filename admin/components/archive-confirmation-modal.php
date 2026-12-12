
<!-- ARCHIVE CONFIRMATION MODAL -->

<div class="modal fade" id="archiveConfirmationModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow">

            <div class="modal-body text-center p-4">

                <i class="bi bi-archive text-warning fs-1"></i>

                <h5 class="fw-bold mt-3">Archive Record?</h5>

                <p class="text-muted small mb-4">
                    This record will be moved to the Archive section.
                    You can restore it later.
                </p>

                <div class="d-flex gap-2">
                    <button
                        type="button"
                        class="btn btn-light flex-grow-1"
                        data-bs-dismiss="modal"
                    >
                        Cancel
                    </button>

                    <button
                        type="button"
                        class="btn btn-warning flex-grow-1"
                        id="confirmArchiveRecordBtn"
                    >
                        Archive
                    </button>
                </div>

            </div>
        </div>
    </div>
</div>


<!-- RESTORE CONFIRMATION MODAL -->

<div class="modal fade" id="restoreConfirmationModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow">

            <div class="modal-body text-center p-4">

                <i class="bi bi-arrow-counterclockwise text-success fs-1"></i>

                <h5 class="fw-bold mt-3">Restore Record?</h5>

                <p class="text-muted small mb-4">
                    This record will be returned to the History section.
                </p>

                <div class="d-flex gap-2">
                    <button
                        type="button"
                        class="btn btn-light flex-grow-1"
                        data-bs-dismiss="modal"
                    >
                        Cancel
                    </button>

                    <button
                        type="button"
                        class="btn btn-success flex-grow-1"
                        id="confirmRestoreRecordBtn"
                    >
                        Restore
                    </button>
                </div>

            </div>
        </div>
    </div>
</div>
