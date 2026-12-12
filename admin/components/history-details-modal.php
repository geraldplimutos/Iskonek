
<!-- ==========================================
     HISTORY RECORD DETAILS MODAL
========================================== -->

<div
    class="modal fade"
    id="historyDetailsModal"
    tabindex="-1"
    aria-labelledby="historyDetailsModalLabel"
    aria-hidden="true"
>

    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">

        <div class="modal-content border-0 shadow">

            <!-- HEADER -->
            <div class="modal-header">

                <div>
                    <h5 class="modal-title fw-bold" id="historyDetailsModalLabel">
                        Historical Record Details
                    </h5>

                    <small class="text-muted">
                        Review previously handled report information.
                    </small>
                </div>

                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="modal"
                    aria-label="Close"
                ></button>

            </div>


            <!-- BODY -->
            <div class="modal-body p-4">

                <div class="d-flex justify-content-between align-items-center mb-4">

                    <div>
                        <small class="text-muted d-block">Report ID</small>
                        <h5 class="fw-bold text-danger mb-0" id="historyDetailReportId">
                            -
                        </h5>
                    </div>

                    <span class="badge bg-secondary-subtle text-secondary" id="historyDetailStatus">
                        -
                    </span>

                </div>


                <!-- ITEM INFORMATION -->
                <h6 class="fw-semibold mb-3">
                    <i class="bi bi-box-seam text-danger me-2"></i>
                    Item Information
                </h6>

                <div class="row g-3 mb-4">

                    <div class="col-md-6">
                        <small class="text-muted d-block">Item Name</small>
                        <span class="fw-semibold" id="historyDetailItem">-</span>
                    </div>

                    <div class="col-md-6">
                        <small class="text-muted d-block">Category</small>
                        <span id="historyDetailCategory">-</span>
                    </div>

                    <div class="col-md-6">
                        <small class="text-muted d-block">Report Type</small>
                        <span id="historyDetailType">-</span>
                    </div>

                    <div class="col-md-6">
                        <small class="text-muted d-block">Location</small>
                        <span id="historyDetailLocation">-</span>
                    </div>

                </div>


                <hr>


                <!-- REPORT INFORMATION -->
                <h6 class="fw-semibold mb-3">
                    <i class="bi bi-file-earmark-text text-danger me-2"></i>
                    Report Information
                </h6>

                <div class="row g-3 mb-4">

                    <div class="col-md-6">
                        <small class="text-muted d-block">Reporter</small>
                        <span id="historyDetailReporter">-</span>
                    </div>

                    <div class="col-md-6">
                        <small class="text-muted d-block">Date Reported</small>
                        <span id="historyDetailDateReported">-</span>
                    </div>

                </div>


                <hr>


                <!-- HANDLING INFORMATION -->
                <h6 class="fw-semibold mb-3">
                    <i class="bi bi-clipboard-check text-danger me-2"></i>
                    Handling Information
                </h6>

                <div class="row g-3 mb-3">

                    <div class="col-md-6">
                        <small class="text-muted d-block">Date Handled / Archived</small>
                        <span id="historyDetailDateHandled">-</span>
                    </div>

                    <div class="col-md-6">
                        <small class="text-muted d-block">Handled By</small>
                        <span id="historyDetailHandledBy">-</span>
                    </div>

                    <div class="col-12">

                        <small class="text-muted d-block mb-1">
                            Administrative Remarks
                        </small>

                        <div class="bg-light rounded-3 p-3" id="historyDetailRemarks">
                            -
                        </div>

                    </div>

                </div>

            </div>


            <!-- FOOTER -->
            <div class="modal-footer">

                <button
                    type="button"
                    class="btn btn-secondary"
                    data-bs-dismiss="modal"
                >
                    Close
                </button>

            </div>

        </div>

    </div>

</div>
