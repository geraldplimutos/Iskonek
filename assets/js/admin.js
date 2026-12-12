
document.addEventListener('DOMContentLoaded', function () {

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

    // Close mobile sidebar after selecting a navigation link.
    document.querySelectorAll('.sidebar-link').forEach(link => {
        link.addEventListener('click', function () {
            if (window.innerWidth < 992) {
                closeSidebar();
            }
        });
    });

    // Reset mobile sidebar state when returning to desktop.
    window.addEventListener('resize', function () {
        if (window.innerWidth >= 992) {
            closeSidebar();
        }
    });

});


    // ==========================================
    // REPORT DETAILS MODAL
    // ==========================================

    const reportButtons = document.querySelectorAll('.view-report-btn');

    reportButtons.forEach(button => {

        button.addEventListener('click', function () {

            const data = this.dataset;

            // Basic information
            document.getElementById('detailReportId').textContent = data.id || '';
            document.getElementById('detailId').textContent = data.id || '-';
            document.getElementById('detailItem').textContent = data.item || '-';

            // Type
            const detailType = document.getElementById('detailType');

            detailType.textContent = data.type || '-';
            detailType.className = 'report-type ' + (data.type || '').toLowerCase();

            document.getElementById('detailTypeText').textContent = data.type || '-';

            // Category
            document.getElementById('detailCategory').textContent = data.category || '-';
            document.getElementById('detailCategoryText').textContent = data.category || '-';

            // Other report details
            document.getElementById('detailLocation').textContent = data.location || '-';
            document.getElementById('detailDate').textContent = data.date || '-';
            document.getElementById('detailReporter').textContent = data.reporter || '-';
            document.getElementById('detailContact').textContent = data.contact || 'Not provided';

            // Description
            document.getElementById('detailDescription').textContent =
                data.description || 'No description provided.';

            // Status
            const detailStatus = document.getElementById('detailStatus');

            detailStatus.textContent = data.status || '-';
            detailStatus.className = 'status-badge ' +
                (data.status || '').toLowerCase().replace(/\s+/g, '-');

            document.getElementById('detailStatusText').textContent = data.status || '-';

            // Item image
            const image = document.getElementById('detailImage');
            const placeholder = document.getElementById('detailImagePlaceholder');

            if (data.image) {
                image.src = data.image;
                image.classList.remove('d-none');
                placeholder.classList.add('d-none');

                image.onerror = function () {
                    image.classList.add('d-none');
                    placeholder.classList.remove('d-none');
                };
            } else {
                image.src = '';
                image.classList.add('d-none');
                placeholder.classList.remove('d-none');
            }

        });


    // ==========================================
    // EDIT REPORT
    // ==========================================

    const editReportButtons = document.querySelectorAll('.edit-report-btn');
    const editReportForm = document.getElementById('editReportForm');

    // Populate edit modal
    editReportButtons.forEach(button => {

        button.addEventListener('click', function () {

            const data = this.dataset;

            document.getElementById('editReportId').textContent = data.id;
            document.getElementById('editId').value = data.id;

            document.getElementById('editItem').value = data.item || '';
            document.getElementById('editCategory').value = data.category || '';
            document.getElementById('editDescription').value = data.description || '';
            document.getElementById('editImage').value = data.image || '';

            document.getElementById('editLocation').value = data.location || '';
            document.getElementById('editDate').value = data.date || '';

            document.getElementById('editReporter').value = data.reporter || '';
            document.getElementById('editContact').value = data.contact || '';

        });

    });

    // Save edited report
    editReportForm?.addEventListener('submit', function (event) {

        event.preventDefault();

        const reportId = document.getElementById('editId').value;

        const updatedData = {
            item: document.getElementById('editItem').value.trim(),
            category: document.getElementById('editCategory').value.trim(),
            description: document.getElementById('editDescription').value.trim(),
            image: document.getElementById('editImage').value.trim(),
            location: document.getElementById('editLocation').value.trim(),
            date: document.getElementById('editDate').value,
            reporter: document.getElementById('editReporter').value.trim(),
            contact: document.getElementById('editContact').value.trim()
        };

        // Find the corresponding report row
        const reportButton = document.querySelector(
            `.view-report-btn[data-id="${CSS.escape(reportId)}"]`
        );

        if (!reportButton) {
            alert('Unable to find this report.');
            return;
        }

        const row = reportButton.closest('tr');

        // Update View button data
        Object.entries(updatedData).forEach(([key, value]) => {
            reportButton.dataset[key] = value;
        });

        // Update Edit button data
        const editButton = row.querySelector('.edit-report-btn');

        if (editButton) {
            Object.entries(updatedData).forEach(([key, value]) => {
                editButton.dataset[key] = value;
            });
        }

        // Update visible table information
        const itemCell = row.cells[1];

        itemCell.querySelector('.report-item-name').textContent = updatedData.item;

        const categoryText = itemCell.querySelector('small');

        if (categoryText) {
            categoryText.textContent = updatedData.category;
        }

        row.cells[3].textContent = updatedData.location;

        // Format date for display
        if (updatedData.date) {
            const date = new Date(updatedData.date + 'T00:00:00');

            row.cells[4].textContent = date.toLocaleDateString('en-US', {
                month: 'short',
                day: '2-digit',
                year: 'numeric'
            });
        }

        row.cells[5].textContent = updatedData.reporter;

        // Close modal
        const modalElement = document.getElementById('editReportModal');
        const modalInstance = bootstrap.Modal.getInstance(modalElement);

        modalInstance?.hide();

        alert('Report details updated successfully.');

    });

    

    });


    // ==========================================
    // UPDATE REPORT STATUS
    // ==========================================

    const updateStatusButtons = document.querySelectorAll('.update-status-btn');
    const updateStatusForm = document.getElementById('updateStatusForm');

    // Populate status modal
    updateStatusButtons.forEach(button => {

        button.addEventListener('click', function () {

            const data = this.dataset;

            document.getElementById('statusReportId').textContent = data.id;
            document.getElementById('statusReportInputId').value = data.id;
            document.getElementById('reportStatusSelect').value = data.status;

        });

    });

    // Save new status
    updateStatusForm?.addEventListener('submit', function (event) {

        event.preventDefault();

        const reportId = document.getElementById('statusReportInputId').value;
        const newStatus = document.getElementById('reportStatusSelect').value;

        const reportButton = Array.from(
            document.querySelectorAll('.view-report-btn')
        ).find(button => button.dataset.id === reportId);

        if (!reportButton) {
            alert('Unable to find this report.');
            return;
        }

        const row = reportButton.closest('tr');

        // Update View button status
        reportButton.dataset.status = newStatus;

        // Update Edit button status data, if available
        const editButton = row.querySelector('.edit-report-btn');

        if (editButton) {
            editButton.dataset.status = newStatus;
        }

        // Update status button data
        const statusButton = row.querySelector('.update-status-btn');

        if (statusButton) {
            statusButton.dataset.status = newStatus;
        }

        // Update visible status badge
        const statusBadge = row.querySelector('.report-status-badge');

        if (statusBadge) {

            statusBadge.textContent = newStatus;

            statusBadge.className = 'status-badge report-status-badge ' +
                newStatus.toLowerCase().replace(/\s+/g, '-');

        }

        // Close modal
        const modalElement = document.getElementById('updateStatusModal');
        const modalInstance = bootstrap.Modal.getInstance(modalElement);

        modalInstance?.hide();

        alert('Report status updated successfully.');

    });




