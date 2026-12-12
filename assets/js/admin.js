
document.addEventListener('DOMContentLoaded', function () {

    // ==========================================
    // ADMIN SIDEBAR
    // ==========================================

    const sidebar = document.getElementById('adminSidebar');
    const backdrop = document.getElementById('sidebarBackdrop');
    const toggleButton = document.getElementById('sidebarToggle');
    const closeButton = document.getElementById('sidebarClose');

    function openSidebar() {
        sidebar?.classList.add('show');
        backdrop?.classList.add('show');
        document.body.style.overflow = 'hidden';
    }

    function closeSidebar() {
        sidebar?.classList.remove('show');
        backdrop?.classList.remove('show');
        document.body.style.overflow = '';
    }

    toggleButton?.addEventListener('click', openSidebar);
    closeButton?.addEventListener('click', closeSidebar);
    backdrop?.addEventListener('click', closeSidebar);

    window.addEventListener('resize', function () {
        if (window.innerWidth >= 992) {
            closeSidebar();
        }
    });


    // ==========================================
    // SHARED HELPERS
    // ==========================================

    function getLocalDateValue() {
        const date = new Date();
        const year = date.getFullYear();
        const month = String(date.getMonth() + 1).padStart(2, '0');
        const day = String(date.getDate()).padStart(2, '0');

        return `${year}-${month}-${day}`;
    }

    function formatCustodyDate(dateValue) {
        if (!dateValue) return '-';

        const date = new Date(`${dateValue}T00:00:00`);

        if (Number.isNaN(date.getTime())) {
            return dateValue;
        }

        return date.toLocaleDateString('en-PH', {
            year: 'numeric',
            month: 'short',
            day: 'numeric'
        });
    }

    function escapeHTML(value) {
        return String(value ?? '').replace(/[&<>"']/g, function (character) {
            return {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            }[character];
        });
    }


    // ==========================================
    // REPORTS MANAGEMENT
    // ==========================================

    // VIEW REPORT DETAILS

    document.addEventListener('click', function (event) {
        const button = event.target.closest('.view-report-btn');

        if (!button) return;

        const data = button.dataset;

        const fields = {
            reportId: data.reportId,
            item: data.item,
            type: data.type,
            category: data.category,
            location: data.location,
            date: data.date,
            reporter: data.reporter,
            status: data.status,
            description: data.description,
            contact: data.contact
        };

        Object.entries(fields).forEach(([key, value]) => {
            const element = document.getElementById(`detail${key.charAt(0).toUpperCase()}${key.slice(1)}`);

            if (element) {
                element.textContent = value || '-';
            }
        });
    });


    // EDIT REPORT

    document.addEventListener('click', function (event) {
        const button = event.target.closest('.edit-report-btn');

        if (!button) return;

        const data = button.dataset;

        const fields = {
            editReportId: data.reportId,
            editItemName: data.item,
            editCategory: data.category,
            editLocation: data.location,
            editReportDate: data.date,
            editReporterName: data.reporter,
            editDescription: data.description,
            editContact: data.contact,
            editReportType: data.type,
            editReportStatus: data.status
        };

        Object.entries(fields).forEach(([id, value]) => {
            const element = document.getElementById(id);

            if (element) {
                element.value = value || '';
            }
        });
    });


    // ARCHIVE REPORT

    document.addEventListener('click', function (event) {
        const button = event.target.closest('.archive-report-btn');

        if (!button) return;

        if (!confirm('Are you sure you want to archive this report?')) {
            return;
        }

        const row = button.closest('tr');
        if (!row) return;

        const statusBadge = row.querySelector('.report-status-badge');

        if (statusBadge) {
            statusBadge.textContent = 'Archived';
            statusBadge.className = 'badge bg-secondary-subtle text-secondary report-status-badge';
        }

        row.dataset.archived = 'true';

        button.classList.add('d-none');

        const restoreButton = row.querySelector('.restore-report-btn');
        restoreButton?.classList.remove('d-none');
    });


    // RESTORE REPORT

    document.addEventListener('click', function (event) {
        const button = event.target.closest('.restore-report-btn');

        if (!button) return;

        if (!confirm('Restore this report?')) {
            return;
        }

        const row = button.closest('tr');
        if (!row) return;

        const statusBadge = row.querySelector('.report-status-badge');

        if (statusBadge) {
            statusBadge.textContent = 'Active';
            statusBadge.className = 'badge bg-success-subtle text-success report-status-badge';
        }

        row.dataset.archived = 'false';

        button.classList.add('d-none');

        const archiveButton = row.querySelector('.archive-report-btn');
        archiveButton?.classList.remove('d-none');
    });


    // DELETE REPORT

    document.addEventListener('click', function (event) {
        const button = event.target.closest('.delete-report-btn');

        if (!button) return;

        if (!confirm('Are you sure you want to permanently delete this report from the current view?')) {
            return;
        }

        button.closest('tr')?.remove();
    });


    // ==========================================
    // CUSTODY HISTORY
    // ==========================================

    function getCustodyHistory(button) {
        try {
            return JSON.parse(button.dataset.history || '[]');
        } catch (error) {
            return [];
        }
    }

    function renderCustodyHistory(button) {
        const timeline = document.getElementById('custodyHistoryTimeline');
        const count = document.getElementById('custodyHistoryCount');

        if (!timeline) return;

        const history = getCustodyHistory(button);

        timeline.innerHTML = '';

        if (count) {
            count.textContent =
                `${history.length} ${history.length === 1 ? 'Activity' : 'Activities'}`;
        }

        if (history.length === 0) {
            timeline.innerHTML = `
                <div class="text-center py-4 text-muted">
                    <i class="bi bi-clock-history fs-3 d-block mb-2"></i>
                    <small>No activity history available.</small>
                </div>
            `;
            return;
        }

        const icons = {
            created: 'bi-plus-circle',
            updated: 'bi-pencil-square',
            status: 'bi-arrow-repeat',
            claimed: 'bi-box-arrow-up-right'
        };

        history.slice().reverse().forEach(activity => {
            const item = document.createElement('div');
            item.className = 'custody-history-item';

            const iconWrapper = document.createElement('div');
            iconWrapper.className = 'custody-history-icon';

            const icon = document.createElement('i');
            icon.className = `bi ${icons[activity.type] || 'bi-activity'}`;

            iconWrapper.appendChild(icon);

            const content = document.createElement('div');
            content.className = 'custody-history-content';

            const title = document.createElement('div');
            title.className = 'custody-history-title';
            title.textContent = activity.title || 'Activity';

            const description = document.createElement('div');
            description.className = 'custody-history-description';
            description.textContent = activity.description || '';

            const meta = document.createElement('div');
            meta.className = 'custody-history-meta';

            const timestamp = activity.timestamp
                ? new Date(activity.timestamp).toLocaleString()
                : '-';

            meta.textContent =
                `${activity.performedBy || 'Administrator'} • ${timestamp}`;

            content.append(title, description, meta);
            item.append(iconWrapper, content);

            timeline.appendChild(item);
        });
    }

    function addCustodyHistory(button, type, title, description) {
        if (!button) return;

        const history = getCustodyHistory(button);

        history.push({
            type: type,
            title: title,
            description: description,
            performedBy: 'Administrator',
            timestamp: new Date().toISOString()
        });

        button.dataset.history = JSON.stringify(history);

        if (activeCustodyButton === button) {
            renderCustodyHistory(button);
        }
    }


    // ==========================================
    // CUSTODY SUMMARY COUNTERS
    // ==========================================

    function updateCustodyCount() {
        const rows = document.querySelectorAll('#custodyTableBody tr');

        let available = 0;
        let claimed = 0;
        let disposed = 0;

        rows.forEach(row => {
            const button = row.querySelector('.view-custody-btn');

            if (!button) return;

            const status = button.dataset.status;

            if (status === 'Available') available++;
            if (status === 'Claimed') claimed++;
            if (status === 'Disposed') disposed++;
        });

        const totalElement = document.getElementById('totalCustodyCount');
        const availableElement = document.getElementById('availableCustodyCount');
        const claimedElement = document.getElementById('claimedCustodyCount');
        const disposedElement = document.getElementById('disposedCustodyCount');

        if (totalElement) totalElement.textContent = rows.length;
        if (availableElement) availableElement.textContent = available;
        if (claimedElement) claimedElement.textContent = claimed;
        if (disposedElement) disposedElement.textContent = disposed;
    }

    function updateCustodyStatusCounts(oldStatus, newStatus) {
        updateCustodyCount();
    }


    // ==========================================
    // CUSTODY STATUS BADGE
    // ==========================================

    function getCustodyStatusClass(status) {
        const classes = {
            Available: 'bg-success-subtle text-success',
            Claimed: 'bg-primary-subtle text-primary',
            Disposed: 'bg-secondary-subtle text-secondary'
        };

        return classes[status] || 'bg-light text-dark';
    }

    function updateCustodyStatusBadge(element, status) {
        if (!element) return;

        element.textContent = status;
        element.className = `badge ${getCustodyStatusClass(status)}`;
    }


    // ==========================================
    // ADD CUSTODY RECORD
    // ==========================================

    const addCustodyForm = document.getElementById('addCustodyForm');

    addCustodyForm?.addEventListener('submit', function (event) {
        event.preventDefault();

        if (!addCustodyForm.checkValidity()) {
            addCustodyForm.reportValidity();
            return;
        }

        const formData = Object.fromEntries(
            new FormData(addCustodyForm).entries()
        );

        const tableBody = document.getElementById('custodyTableBody');

        if (!tableBody) return;

        const existingIds = Array.from(
            document.querySelectorAll('.custody-id')
        ).map(element => Number(element.dataset.sequence || 0));

        const nextSequence = Math.max(0, ...existingIds) + 1;

        const custodyId = `CUS-${String(nextSequence).padStart(4, '0')}`;

        const receivedDate = formData.date_received || getLocalDateValue();

        const row = document.createElement('tr');

        row.innerHTML = `
            <td>
                <span
                    class="fw-semibold text-danger custody-id"
                    data-sequence="${nextSequence}"
                >${custodyId}</span>
            </td>

            <td>
                <div class="fw-semibold">${escapeHTML(formData.item_name)}</div>
                <small class="text-muted">${escapeHTML(formData.category)}</small>
            </td>

            <td>${escapeHTML(formData.report_id || '-')}</td>

            <td>${formatCustodyDate(receivedDate)}</td>

            <td>${escapeHTML(formData.storage_location)}</td>

            <td>
                <span class="badge bg-success-subtle text-success custody-row-status">
                    Available
                </span>
            </td>

            <td>
                <button
                    type="button"
                    class="btn btn-sm btn-outline-danger view-custody-btn"
                    data-bs-toggle="modal"
                    data-bs-target="#custodyDetailsModal"
                    data-custody-id="${custodyId}"
                    data-report-id="${escapeHTML(formData.report_id)}"
                    data-item-name="${escapeHTML(formData.item_name)}"
                    data-category="${escapeHTML(formData.category)}"
                    data-description="${escapeHTML(formData.description)}"
                    data-date-received="${receivedDate}"
                    data-received-by="${escapeHTML(formData.received_by)}"
                    data-storage-location="${escapeHTML(formData.storage_location)}"
                    data-status="Available"
                    data-claimed-by=""
                    data-claimant-student-id=""
                    data-date-claimed=""
                    data-release-remarks=""
                    data-history="[]"
                >
                    <i class="bi bi-eye"></i>
                    View
                </button>
            </td>
        `;

        tableBody.prepend(row);

        const viewButton = row.querySelector('.view-custody-btn');

        addCustodyHistory(
            viewButton,
            'created',
            'Custody Record Created',
            `A new custody record was created for ${formData.item_name}.`
        );

        updateCustodyCount();

        const modalElement = document.getElementById('addCustodyModal');
        const modalInstance = bootstrap.Modal.getInstance(modalElement);

        modalInstance?.hide();

        addCustodyForm.reset();

        const dateField = document.getElementById('custodyDateReceived');

        if (dateField) {
            dateField.value = getLocalDateValue();
        }
    });


    // ==========================================
    // ACTIVE CUSTODY RECORD
    // ==========================================

    let activeCustodyButton = null;


    // ==========================================
    // VIEW CUSTODY DETAILS
    // ==========================================

    document.addEventListener('click', function (event) {
        const button = event.target.closest('.view-custody-btn');

        if (!button) return;

        activeCustodyButton = button;

        const data = button.dataset;

        const fields = {
            detailCustodyId: data.custodyId,
            detailCustodyItem: data.itemName,
            detailCustodyCategory: data.category,
            detailCustodyDescription: data.description,
            detailCustodyReportId: data.reportId,
            detailCustodyDateReceived: formatCustodyDate(data.dateReceived),
            detailCustodyReceivedBy: data.receivedBy,
            detailCustodyLocation: data.storageLocation
        };

        Object.entries(fields).forEach(([id, value]) => {
            const element = document.getElementById(id);

            if (element) {
                element.textContent = value || '-';
            }
        });

        const statusBadge = document.getElementById('detailCustodyStatus');

        updateCustodyStatusBadge(statusBadge, data.status || 'Available');

        const claimInformation = document.getElementById('custodyClaimInformation');

        const printButton = document.getElementById('printCustodyReceiptBtn');

        if (data.status === 'Claimed') {
            claimInformation?.classList.remove('d-none');
            printButton?.classList.remove('d-none');
        } else {
            claimInformation?.classList.add('d-none');
            printButton?.classList.add('d-none');
        }

        const claimFields = {
            detailCustodyClaimedBy: data.claimedBy,
            detailCustodyClaimantStudentId: data.claimantStudentId,
            detailCustodyDateClaimed: formatCustodyDate(data.dateClaimed),
            detailCustodyReleaseRemarks: data.releaseRemarks
        };

        Object.entries(claimFields).forEach(([id, value]) => {
            const element = document.getElementById(id);

            if (element) {
                element.textContent = value || '-';
            }
        });

        const claimForm = document.getElementById('custodyClaimForm');

        claimForm?.classList.add('d-none');

        const claimName = document.getElementById('custodyClaimantName');
        const claimStudentId = document.getElementById('custodyClaimantStudentId');
        const claimDate = document.getElementById('custodyDateClaimed');
        const claimRemarks = document.getElementById('custodyReleaseRemarks');

        if (claimName) claimName.value = data.claimedBy || '';
        if (claimStudentId) claimStudentId.value = data.claimantStudentId || '';
        if (claimDate) claimDate.value = data.dateClaimed || getLocalDateValue();
        if (claimRemarks) claimRemarks.value = data.releaseRemarks || '';

        const statusSelect = document.getElementById('editCustodyStatus');

        if (statusSelect) {
            statusSelect.value = data.status || 'Available';
            statusSelect.classList.add('d-none');
        }

        const statusButton = document.getElementById('updateCustodyStatusBtn');

        if (statusButton) {
            statusButton.innerHTML = `
                <i class="bi bi-arrow-repeat me-1"></i>
                Update Status
            `;
        }

        setCustodyEditMode(false);

        renderCustodyHistory(button);
    });


    // ==========================================
    // CUSTODY EDIT MODE
    // ==========================================

    function setCustodyEditMode(isEditing) {
        document.querySelectorAll('#custodyDetailsModal .custody-view-value')
            .forEach(element => {
                element.classList.toggle('d-none', isEditing);
            });

        document.querySelectorAll('#custodyDetailsModal .custody-edit-field')
            .forEach(element => {
                element.classList.toggle('d-none', !isEditing);
            });

        document.getElementById('editCustodyStatus')
            ?.classList.add('d-none');

        document.getElementById('custodyClaimForm')
            ?.classList.add('d-none');

        document.getElementById('editCustodyFromDetailsBtn')
            ?.classList.toggle('d-none', isEditing);

        document.getElementById('saveCustodyChangesBtn')
            ?.classList.toggle('d-none', !isEditing);

        document.getElementById('cancelCustodyEditBtn')
            ?.classList.toggle('d-none', !isEditing);

        document.getElementById('closeCustodyDetailsBtn')
            ?.classList.toggle('d-none', isEditing);

        document.getElementById('updateCustodyStatusBtn')
            ?.classList.toggle('d-none', isEditing);

        document.getElementById('confirmCustodyClaimBtn')
            ?.classList.add('d-none');
    }

    function populateCustodyEditFields(data) {
        const fields = {
            editCustodyItemName: data.itemName,
            editCustodyCategory: data.category,
            editCustodyDescription: data.description,
            editCustodyReportId: data.reportId,
            editCustodyDateReceived: data.dateReceived,
            editCustodyReceivedBy: data.receivedBy,
            editCustodyLocation: data.storageLocation
        };

        Object.entries(fields).forEach(([id, value]) => {
            const element = document.getElementById(id);

            if (element) {
                element.value = value || '';
            }
        });
    }


    // EDIT BUTTON

    document.getElementById('editCustodyFromDetailsBtn')
        ?.addEventListener('click', function () {

            if (!activeCustodyButton) return;

            populateCustodyEditFields(activeCustodyButton.dataset);

            setCustodyEditMode(true);
        });


    // CANCEL EDIT

    document.getElementById('cancelCustodyEditBtn')
        ?.addEventListener('click', function () {

            if (!activeCustodyButton) return;

            populateCustodyEditFields(activeCustodyButton.dataset);

            setCustodyEditMode(false);
        });


    // SAVE EDIT

    document.getElementById('saveCustodyChangesBtn')
        ?.addEventListener('click', function () {

            if (!activeCustodyButton) return;

            const updatedData = {
                itemName: document.getElementById('editCustodyItemName')?.value.trim(),
                category: document.getElementById('editCustodyCategory')?.value,
                description: document.getElementById('editCustodyDescription')?.value.trim(),
                reportId: document.getElementById('editCustodyReportId')?.value.trim(),
                dateReceived: document.getElementById('editCustodyDateReceived')?.value,
                receivedBy: document.getElementById('editCustodyReceivedBy')?.value.trim(),
                storageLocation: document.getElementById('editCustodyLocation')?.value.trim()
            };

            if (
                !updatedData.itemName ||
                !updatedData.category ||
                !updatedData.dateReceived ||
                !updatedData.receivedBy ||
                !updatedData.storageLocation
            ) {
                alert('Please complete all required fields.');
                return;
            }

            const button = activeCustodyButton;

            Object.entries(updatedData).forEach(([key, value]) => {
                button.dataset[key] = value;
            });

            const row = button.closest('tr');

            if (row) {
                const cells = row.querySelectorAll('td');

                if (cells[1]) {
                    cells[1].innerHTML = `
                        <div class="fw-semibold">${escapeHTML(updatedData.itemName)}</div>
                        <small class="text-muted">${escapeHTML(updatedData.category)}</small>
                    `;
                }

                if (cells[2]) {
                    cells[2].textContent = updatedData.reportId || '-';
                }

                if (cells[3]) {
                    cells[3].textContent = formatCustodyDate(updatedData.dateReceived);
                }

                if (cells[4]) {
                    cells[4].textContent = updatedData.storageLocation;
                }
            }

            const detailFields = {
                detailCustodyItem: updatedData.itemName,
                detailCustodyCategory: updatedData.category,
                detailCustodyDescription: updatedData.description,
                detailCustodyReportId: updatedData.reportId,
                detailCustodyDateReceived: formatCustodyDate(updatedData.dateReceived),
                detailCustodyReceivedBy: updatedData.receivedBy,
                detailCustodyLocation: updatedData.storageLocation
            };

            Object.entries(detailFields).forEach(([id, value]) => {
                const element = document.getElementById(id);

                if (element) {
                    element.textContent = value || '-';
                }
            });

            addCustodyHistory(
                button,
                'updated',
                'Custody Record Updated',
                `Updated the information for ${updatedData.itemName}.`
            );

            setCustodyEditMode(false);
        });


    // ==========================================
    // UPDATE CUSTODY STATUS
    // ==========================================

    document.getElementById('updateCustodyStatusBtn')
        ?.addEventListener('click', function () {

            if (!activeCustodyButton) return;

            const statusSelect = document.getElementById('editCustodyStatus');

            if (!statusSelect) return;

            if (statusSelect.classList.contains('d-none')) {
                statusSelect.value = activeCustodyButton.dataset.status || 'Available';
                statusSelect.classList.remove('d-none');

                this.innerHTML = `
                    <i class="bi bi-check-circle me-1"></i>
                    Save Status
                `;

                return;
            }

            const oldStatus = activeCustodyButton.dataset.status || 'Available';
            const newStatus = statusSelect.value;

            if (oldStatus === newStatus) {
                statusSelect.classList.add('d-none');

                this.innerHTML = `
                    <i class="bi bi-arrow-repeat me-1"></i>
                    Update Status
                `;

                return;
            }

            if (!confirm(`Change custody status from ${oldStatus} to ${newStatus}?`)) {
                return;
            }

            activeCustodyButton.dataset.status = newStatus;

            const row = activeCustodyButton.closest('tr');
            const rowBadge = row?.querySelector('.custody-row-status');

            updateCustodyStatusBadge(
                document.getElementById('detailCustodyStatus'),
                newStatus
            );

            updateCustodyStatusBadge(rowBadge, newStatus);

            updateCustodyStatusCounts(oldStatus, newStatus);

            addCustodyHistory(
                activeCustodyButton,
                'status',
                'Custody Status Updated',
                `Status changed from ${oldStatus} to ${newStatus}.`
            );

            const claimInformation = document.getElementById('custodyClaimInformation');
            const claimForm = document.getElementById('custodyClaimForm');
            const printButton = document.getElementById('printCustodyReceiptBtn');

            if (newStatus === 'Claimed') {
                claimForm?.classList.remove('d-none');

                document.getElementById('custodyDateClaimed').value =
                    activeCustodyButton.dataset.dateClaimed || getLocalDateValue();

                this.classList.add('d-none');

                document.getElementById('confirmCustodyClaimBtn')
                    ?.classList.remove('d-none');

                statusSelect.classList.add('d-none');

                printButton?.classList.remove('d-none');

            } else {
                claimInformation?.classList.add('d-none');
                claimForm?.classList.add('d-none');
                printButton?.classList.add('d-none');

                if (newStatus === 'Available') {
                    activeCustodyButton.dataset.claimedBy = '';
                    activeCustodyButton.dataset.claimantStudentId = '';
                    activeCustodyButton.dataset.dateClaimed = '';
                    activeCustodyButton.dataset.releaseRemarks = '';

                    document.getElementById('custodyClaimantName').value = '';
                    document.getElementById('custodyClaimantStudentId').value = '';
                    document.getElementById('custodyDateClaimed').value = getLocalDateValue();
                    document.getElementById('custodyReleaseRemarks').value = '';
                }

                statusSelect.classList.add('d-none');

                this.classList.remove('d-none');

                this.innerHTML = `
                    <i class="bi bi-arrow-repeat me-1"></i>
                    Update Status
                `;

                document.getElementById('confirmCustodyClaimBtn')
                    ?.classList.add('d-none');
            }
        });


    // ==========================================
    // CONFIRM ITEM CLAIM / RELEASE
    // ==========================================

    document.getElementById('confirmCustodyClaimBtn')
        ?.addEventListener('click', function () {

            if (!activeCustodyButton) return;

            const claimantName = document.getElementById('custodyClaimantName')?.value.trim();
            const claimantStudentId = document.getElementById('custodyClaimantStudentId')?.value.trim();
            const dateClaimed = document.getElementById('custodyDateClaimed')?.value;
            const releaseRemarks = document.getElementById('custodyReleaseRemarks')?.value.trim();

            if (!claimantName || !claimantStudentId || !dateClaimed) {
                alert('Please complete the claimant name, student ID, and release date.');
                return;
            }

            if (!confirm(`Confirm release of this item to ${claimantName}?`)) {
                return;
            }

            const button = activeCustodyButton;

            button.dataset.status = 'Claimed';
            button.dataset.claimedBy = claimantName;
            button.dataset.claimantStudentId = claimantStudentId;
            button.dataset.dateClaimed = dateClaimed;
            button.dataset.releaseRemarks = releaseRemarks;

            updateCustodyStatusBadge(
                document.getElementById('detailCustodyStatus'),
                'Claimed'
            );

            const row = button.closest('tr');

            updateCustodyStatusBadge(
                row?.querySelector('.custody-row-status'),
                'Claimed'
            );

            document.getElementById('detailCustodyClaimedBy').textContent = claimantName;
            document.getElementById('detailCustodyClaimantStudentId').textContent = claimantStudentId;
            document.getElementById('detailCustodyDateClaimed').textContent = formatCustodyDate(dateClaimed);
            document.getElementById('detailCustodyReleaseRemarks').textContent = releaseRemarks || '-';

            document.getElementById('custodyClaimInformation')
                ?.classList.remove('d-none');

            document.getElementById('printCustodyReceiptBtn')
                ?.classList.remove('d-none');

            document.getElementById('custodyClaimForm')
                ?.classList.add('d-none');

            document.getElementById('confirmCustodyClaimBtn')
                ?.classList.add('d-none');

            document.getElementById('updateCustodyStatusBtn')
                ?.classList.remove('d-none');

            document.getElementById('updateCustodyStatusBtn').innerHTML = `
                <i class="bi bi-arrow-repeat me-1"></i>
                Update Status
            `;

            updateCustodyCount();

            addCustodyHistory(
                button,
                'claimed',
                'Item Released to Claimant',
                `Item released to ${claimantName} (Student ID: ${claimantStudentId}).`
            );
        });


    // ==========================================
// PRINT CUSTODY RELEASE RECEIPT
// ==========================================

document.getElementById('printCustodyReceiptBtn')
    ?.addEventListener('click', function () {

        const receiptArea = document.getElementById(
            'custodyReceiptPrintArea'
        );

        if (!receiptArea) {
            alert('Receipt template could not be found.');
            return;
        }

        window.print();
    });


    // ==========================================
    // INITIALIZE CUSTODY PAGE
    // ==========================================

    updateCustodyCount();

    const initialDateField = document.getElementById('custodyDateReceived');

    if (initialDateField && !initialDateField.value) {
        initialDateField.value = getLocalDateValue();
    }

    const initialClaimDate = document.getElementById('custodyDateClaimed');

    if (initialClaimDate && !initialClaimDate.value) {
        initialClaimDate.value = getLocalDateValue();
    }

});
