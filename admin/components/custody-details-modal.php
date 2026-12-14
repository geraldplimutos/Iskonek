
<!-- CUSTODY DETAILS MODAL -->

<div
    class="modal fade"
    id="custodyDetailsModal"
    tabindex="-1"
    aria-labelledby="custodyDetailsModalLabel"
    aria-hidden="true"
>
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 rounded-3 shadow">

            <!-- HEADER -->
            <div class="modal-header px-4 py-3">
                <div>
                    <h5 class="modal-title fw-bold" id="custodyDetailsModalLabel">
                        Custody Details
                    </h5>
                    <small class="text-muted" id="detailCustodyId">CUS-0001</small>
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

                <!-- ITEM INFORMATION -->
                <div class="mb-4">
                    <h6 class="fw-bold mb-3">
                        <i class="bi bi-box-seam me-2 text-secondary"></i>
                        Item Information
                    </h6>

                    <div class="row g-3">

                        <div class="col-md-6">
                            <small class="text-muted d-block">Item Name</small>
                            <span class="fw-semibold custody-view-value" id="detailCustodyItem">-</span>
                            <input type="text" class="form-control form-control-sm custody-edit-field d-none" id="editCustodyItemName">
                        </div>

                        <div class="col-md-6">
                            <small class="text-muted d-block">Category</small>
                            <span class="custody-view-value" id="detailCustodyCategory">-</span>

                            <select class="form-select form-select-sm custody-edit-field d-none" id="editCustodyCategory">
                                <option value="Electronics">Electronics</option>
                                <option value="Personal Belongings">Personal Belongings</option>
                                <option value="Identification">Identification</option>
                                <option value="School Supplies">School Supplies</option>
                                <option value="Bags">Bags</option>
                                <option value="Accessories">Accessories</option>
                                <option value="Others">Others</option>
                            </select>
                        </div>

                        <div class="col-12">
                            <small class="text-muted d-block">Description</small>
                            <p class="mb-0 custody-view-value" id="detailCustodyDescription">No description provided.</p>
                            <textarea class="form-control form-control-sm custody-edit-field d-none" id="editCustodyDescription" rows="3"></textarea>
                        </div>

                    </div>
                </div>

                <hr class="my-4">

                <!-- RELATED REPORT -->
                <div class="mb-4">
                    <h6 class="fw-bold mb-3">
                        <i class="bi bi-file-earmark-text me-2 text-secondary"></i>
                        Related Report
                    </h6>

                    <div class="row g-3">

                        <div class="col-md-6">
                            <small class="text-muted d-block">Report ID</small>
                            <span class="custody-view-value" id="detailCustodyReportId">-</span>
                            <input type="text" class="form-control form-control-sm custody-edit-field d-none" id="editCustodyReportId">
                        </div>

                        <div class="col-md-6">
                            <small class="text-muted d-block">Date Received</small>
                            <span class="custody-view-value" id="detailCustodyDateReceived">-</span>
                            <input type="date" class="form-control form-control-sm custody-edit-field d-none" id="editCustodyDateReceived">
                        </div>

                    </div>
                </div>

                <hr class="my-4">

                <!-- CUSTODY INFORMATION -->
                <div class="mb-4">
                    <h6 class="fw-bold mb-3">
                        <i class="bi bi-building me-2 text-secondary"></i>
                        Custody Information
                    </h6>

                    <div class="row g-3">

                        <div class="col-md-6">
                            <small class="text-muted d-block">Received By</small>
                            <span class="custody-view-value" id="detailCustodyReceivedBy">-</span>
                            <input type="text" class="form-control form-control-sm custody-edit-field d-none" id="editCustodyReceivedBy">
                        </div>

                        <div class="col-md-6">
                            <small class="text-muted d-block">Storage Location</small>
                            <span class="custody-view-value" id="detailCustodyLocation">-</span>
                            <input type="text" class="form-control form-control-sm custody-edit-field d-none" id="editCustodyLocation">
                        </div>

                        <div class="col-md-6">
                            <small class="text-muted d-block mb-1">Custody Status</small>

                            <span
                                class="badge rounded-pill bg-success-subtle text-success"
                                id="detailCustodyStatus"
                            >
                                Available
                            </span>

                            <select
                                class="form-select form-select-sm d-none mt-2"
                                id="editCustodyStatus"
                            >
                                <option value="Available">Available</option>
                            </select>
                        </div>

                    </div>
                </div>

                <!-- CLAIM INFORMATION -->
                <div id="custodyClaimInformation" class="d-none">

                    <hr class="my-4">

                    <h6 class="fw-bold mb-3">
                        <i class="bi bi-person-check me-2 text-secondary"></i>
                        Claim Information
                    </h6>

                    <div class="row g-3">

                        <div class="col-md-6">
                            <small class="text-muted d-block">Claimant's Full Name</small>
                            <span id="detailCustodyClaimedBy">-</span>
                        </div>

                        <div class="col-md-6">
                            <small class="text-muted d-block">Student ID</small>
                            <span id="detailCustodyClaimantStudentId">-</span>
                        </div>

                        <div class="col-md-6">
                            <small class="text-muted d-block">Email</small>
                            <span id="detailCustodyClaimantEmail">-</span>
                        </div>

                        <div class="col-md-6">
                            <small class="text-muted d-block">Date Claimed</small>
                            <span id="detailCustodyDateClaimed">-</span>
                        </div>

                        <div class="col-12">
                            <small class="text-muted d-block">Release Remarks</small>
                            <p class="mb-0" id="detailCustodyReleaseRemarks">-</p>
                        </div>

                    </div>

                    <!-- PRINT RELEASE RECEIPT -->
<div class="mt-3">
    <button
        type="button"
        class="btn btn-outline-danger btn-sm"
        id="printCustodyReceiptBtn"
    >
        <i class="bi bi-printer me-1"></i>
        Print Release Receipt
    </button>
</div>
                </div>


<!-- CUSTODY ACTIVITY HISTORY -->

<div class="border-top pt-3 mt-4">

    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h6 class="fw-semibold mb-1">
                <i class="bi bi-clock-history me-2 text-danger"></i>
                Activity History
            </h6>

            <small class="text-muted">
                Track changes and activities for this item.
            </small>
        </div>

        <span class="badge bg-light text-dark border" id="custodyHistoryCount">
            0 Activities
        </span>
    </div>

    <!-- TIMELINE -->
    <div id="custodyHistoryTimeline">

        <div class="text-center py-4 text-muted" id="emptyCustodyHistory">
            <i class="bi bi-clock-history fs-3 d-block mb-2"></i>
            <small>No activity history available.</small>
        </div>

    </div>

</div>


                <!-- CLAIM FORM -->
                <div id="custodyClaimForm" class="d-none">

                    <hr class="my-4">

                    <h6 class="fw-bold mb-3">
                        <i class="bi bi-clipboard-check me-2 text-secondary"></i>
                        Record Item Release
                    </h6>

                    <p class="text-muted small mb-3">
                        Staff: complete these details with the claimant. The item is released after the receipt email is accepted.
                    </p>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="custodyClaimantName" class="form-label small fw-semibold">
                                Claimant's Full Name <span class="text-danger">*</span>
                            </label>
                            <input class="form-control" id="custodyClaimantName" maxlength="150"
                                   placeholder="Enter claimant's full name" required>
                        </div>

                        <div class="col-md-6">
                            <label for="custodyClaimantStudentId" class="form-label small fw-semibold">
                                Student ID <span class="text-danger">*</span>
                            </label>
                            <input class="form-control" id="custodyClaimantStudentId" maxlength="50"
                                   placeholder="Enter student ID" required>
                        </div>

                        <div class="col-md-6">
                            <label for="custodyClaimantEmail" class="form-label small fw-semibold">
                                Email for Receipt <span class="text-danger">*</span>
                            </label>
                            <input type="email" class="form-control" id="custodyClaimantEmail" maxlength="254"
                                   placeholder="name@example.com" required>
                        </div>

                        <div class="col-md-6">
                            <label for="custodyDateClaimed" class="form-label small fw-semibold">
                                Date Released <span class="text-danger">*</span>
                            </label>
                            <input type="date" class="form-control" id="custodyDateClaimed"
                                   value="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d') ?>" required>
                        </div>

                        <div class="col-12">
                            <label for="custodyReleaseRemarks" class="form-label small fw-semibold">
                                Release Remarks <span class="text-muted">(optional)</span>
                            </label>
                            <textarea class="form-control" id="custodyReleaseRemarks" rows="3" maxlength="1000"
                                      placeholder="Optional notes about the release"></textarea>
                        </div>
                    </div>
                </div>

            </div>

            <!-- FOOTER -->
            <div class="modal-footer px-4 py-3">

                <button
                    type="button"
                    class="btn btn-light border px-4"
                    data-bs-dismiss="modal"
                    id="closeCustodyDetailsBtn"
                >
                    Close
                </button>

                <button
                    type="button"
                    class="btn btn-light border px-4 d-none"
                    id="cancelCustodyEditBtn"
                >
                    Cancel
                </button>

                <button
                    type="button"
                    class="btn btn-danger px-4"
                    id="editCustodyFromDetailsBtn"
                >
                    <i class="bi bi-pencil-square me-1"></i>
                    Edit Details
                </button>

                <button
                    type="button"
                    class="btn btn-danger px-4 d-none"
                    id="saveCustodyChangesBtn"
                >
                    <i class="bi bi-check-lg me-1"></i>
                    Save Changes
                </button>

                <button
                    type="button"
                    class="btn btn-outline-danger px-4 d-none"
                    id="updateCustodyStatusBtn"
                >
                    <i class="bi bi-arrow-repeat me-1"></i>
                    Reopen Custody
                </button>

                <button
                    type="button"
                    class="btn btn-danger px-4 d-none"
                    id="confirmCustodyClaimBtn"
                >
                    <i class="bi bi-envelope-check me-1"></i>
                    Confirm Release and Email Receipt
                </button>

            </div>

        </div>
    </div>
</div>
