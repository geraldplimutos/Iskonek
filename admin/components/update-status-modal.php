
<!-- UPDATE REPORT STATUS MODAL -->

<div
    class="modal fade"
    id="updateStatusModal"
    tabindex="-1"
    aria-labelledby="updateStatusModalLabel"
    aria-hidden="true"
>
    <div class="modal-dialog modal-dialog-centered">

        <div class="modal-content border-0 rounded-3 shadow">

            <!-- HEADER -->
            <div class="modal-header px-4 py-3">

                <div>
                    <h5 class="modal-title fw-bold" id="updateStatusModalLabel">
                        Update Report Status
                    </h5>

                    <small class="text-muted" id="statusReportId">
                        Report ID
                    </small>
                </div>

                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="modal"
                    aria-label="Close"
                ></button>

            </div>

            <!-- FORM -->
            <form id="updateStatusForm">

                <div class="modal-body p-4">

                    <input type="hidden" id="statusReportInputId">

                    <div class="mb-3">

                        <label for="reportStatusSelect" class="form-label fw-semibold small">
                            Select New Status
                        </label>

                        <select
                            class="form-select"
                            id="reportStatusSelect"
                            required
                        >
                            <option value="Active">Active</option>
                            <option value="In Custody">In Custody</option>
                            <option value="Resolved">Resolved</option>
                        </select>

                    </div>

                    <div class="alert alert-info d-flex gap-2 align-items-start mb-0">

                        <i class="bi bi-info-circle mt-1"></i>

                        <small>
                            Updating the status changes how this report is tracked
                            in the admin panel. It does not change the Lost or Found
                            report type.
                        </small>

                    </div>

                </div>

                <!-- FOOTER -->
                <div class="modal-footer px-4 py-3">

                    <button
                        type="button"
                        class="btn btn-light border"
                        data-bs-dismiss="modal"
                    >
                        Cancel
                    </button>

                    <button
                        type="submit"
                        class="btn btn-maroon px-4"
                    >
                        <i class="bi bi-check-lg me-1"></i>
                        Save Status
                    </button>

                </div>

            </form>

        </div>

    </div>
</div>
