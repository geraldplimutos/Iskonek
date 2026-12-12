/**
 * ISKONEK admin page modules.
 * Page-specific handlers are initialized only when their page elements exist.
 * Demo changes are browser-local; replace with API/database requests later.
 */
(() => {
    'use strict';

    const $ = (selector, root = document) => root.querySelector(selector);
    const $$ = (selector, root = document) => [...root.querySelectorAll(selector)];
    const text = (element, value) => { if (element) element.textContent = value; };
    const readStore = (key, fallback = {}) => {
        try { return JSON.parse(localStorage.getItem(key)) ?? fallback; }
        catch { return fallback; }
    };
    const writeStore = (key, value) => localStorage.setItem(key, JSON.stringify(value));
    const closeModal = element => window.bootstrap?.Modal.getInstance(element)?.hide();

    // Users: search/filter, profile editing and client-side account status toggle.
    const usersBody = $('#usersTableBody');
    if (usersBody) {
        const search = $('#userSearch'), role = $('#userRoleFilter'), status = $('#userStatusFilter');
        const apply = () => {
            let visible = 0;
            $$('[data-user-row]', usersBody).forEach(row => {
                const match = `${row.textContent} ${row.dataset.userId}`.toLowerCase().includes((search?.value || '').toLowerCase())
                    && (!role?.value || row.dataset.role === role.value)
                    && (!status?.value || row.dataset.status === status.value);
                row.hidden = !match; if (match) visible++;
            });
            text($('#userResultCount'), `Showing ${visible} users`);
        };
        [search, role, status].forEach(el => el?.addEventListener('input', apply));
        $('#addUserBtn')?.addEventListener('click', () => {
            $('#userForm')?.reset(); $('#userId').value = '';
            text($('.modal-title', $('#userModal')), 'Add User');
        });
        usersBody.addEventListener('click', event => {
            const view = event.target.closest('.user-view-btn');
            const toggle = event.target.closest('.user-toggle-btn');
            if (view) {
                const d = view.dataset;
                $('#userId').value = d.userId || '';
                $('#userName').value = d.name || '';
                $('#userEmail').value = d.email || '';
                $('#userStudentId').value = d.studentId || '';
                $('#userRole').value = d.role || 'Student';
                $('#userStatus').value = d.status || 'Active';
                text($('.modal-title', $('#userModal')), 'Edit User');
            }
            if (toggle) {
                const row = toggle.closest('[data-user-row]');
                const badge = $('.user-status', row);
                const next = row.dataset.status === 'Active' ? 'Inactive' : 'Active';
                row.dataset.status = next; badge.textContent = next;
                badge.className = `badge user-status ${next === 'Active' ? 'text-bg-success' : 'text-bg-secondary'}`;
                const viewButton = $('.user-view-btn', row);
                if (viewButton) viewButton.dataset.status = next;
                apply();
            }
        });
        $('#userForm')?.addEventListener('submit', event => {
            event.preventDefault();
            const id = $('#userId').value;
            let row = id ? $(`[data-user-row][data-user-id="${CSS.escape(id)}"]`, usersBody) : null;
            const name = $('#userName').value.trim(), email = $('#userEmail').value.trim();
            const studentId = $('#userStudentId').value.trim(), newRole = $('#userRole').value, newStatus = $('#userStatus').value;
            if (!name || !email) return;
            if (!row) {
                row = document.createElement('tr');
                row.dataset.userRow = ''; row.dataset.userId = `USR-${Date.now()}`;
                row.innerHTML = '<td></td><td></td><td></td><td></td><td><span class="badge user-status"></span></td><td class="text-end"><button class="btn btn-sm btn-outline-primary user-view-btn" data-bs-toggle="modal" data-bs-target="#userModal"><i class="bi bi-pencil"></i></button> <button class="btn btn-sm btn-outline-secondary user-toggle-btn"><i class="bi bi-person-check"></i></button></td>';
                usersBody.prepend(row);
            }
            const cells = row.cells;
            cells[0].innerHTML = '';
            const nameEl = document.createElement('div'); nameEl.className = 'fw-semibold'; nameEl.textContent = name;
            const emailEl = document.createElement('small'); emailEl.className = 'text-muted'; emailEl.textContent = email;
            cells[0].append(nameEl, emailEl); cells[1].textContent = studentId || '—';
            cells[2].textContent = newRole; row.dataset.role = newRole; row.dataset.status = newStatus;
            const badge = $('.user-status', row); badge.textContent = newStatus;
            badge.className = `badge user-status ${newStatus === 'Active' ? 'text-bg-success' : 'text-bg-secondary'}`;
            const button = $('.user-view-btn', row);
            Object.assign(button.dataset, { userId: row.dataset.userId, name, email, studentId, role: newRole, status: newStatus });
            closeModal($('#userModal')); apply();
        });
    }

    // Notifications: search/filter, edit sample announcement, publish state and read marker.
    const notificationsBody = $('#notificationsTableBody');
    if (notificationsBody) {
        const search = $('#notificationSearch'), status = $('#notificationStatusFilter'), audience = $('#notificationAudienceFilter');
        const apply = () => {
            let visible = 0;
            $$('[data-notification-row]', notificationsBody).forEach(row => {
                const match = row.textContent.toLowerCase().includes((search?.value || '').toLowerCase())
                    && (!status?.value || row.dataset.status === status.value)
                    && (!audience?.value || row.dataset.audience === audience.value);
                row.hidden = !match; if (match) visible++;
            });
            text($('#notificationResultCount'), `Showing ${visible} notifications`);
        };
        [search, status, audience].forEach(el => el?.addEventListener('input', apply));
        $('#newNotificationBtn')?.addEventListener('click', () => {
            $('#notificationForm')?.reset();
            $('#notificationForm').dataset.rowIndex = '';
            text($('.modal-title', $('#notificationModal')), 'Create Announcement');
        });
        notificationsBody.addEventListener('click', event => {
            const edit = event.target.closest('.notification-edit-btn');
            const toggle = event.target.closest('.notification-toggle-btn');
            const read = event.target.closest('.notification-read-btn');
            if (edit) {
                const d = edit.dataset;
                $('#notificationTitle').value = d.title || '';
                $('#notificationMessage').value = d.message || '';
                $('#notificationAudience').value = d.audience || 'All Users';
                $('#notificationType').value = d.type || 'Announcement';
                $('#notificationForm').dataset.rowIndex = [...notificationsBody.rows].indexOf(edit.closest('tr'));
                text($('.modal-title', $('#notificationModal')), 'Edit Announcement');
            }
            if (toggle) {
                const row = toggle.closest('[data-notification-row]');
                const next = row.dataset.status === 'Published' ? 'Draft' : 'Published';
                row.dataset.status = next; const badge = $('.notification-status', row);
                badge.textContent = next; badge.className = `badge notification-status ${next === 'Published' ? 'text-bg-success' : 'text-bg-secondary'}`;
                const button = $('.notification-edit-btn', row); if (button) button.dataset.status = next;
                apply();
            }
            if (read) {
                read.classList.toggle('btn-outline-success'); read.classList.toggle('btn-success');
                read.title = read.classList.contains('btn-success') ? 'Marked as read' : 'Mark as read';
            }
        });
        $('#notificationForm')?.addEventListener('submit', event => {
            event.preventDefault();
            const index = $('#notificationForm').dataset.rowIndex;
            let row = index === '' ? null : notificationsBody.rows[Number(index)];
            const title = $('#notificationTitle').value.trim(), message = $('#notificationMessage').value.trim();
            const aud = $('#notificationAudience').value, type = $('#notificationType').value;
            if (!title || !message) return;
            if (!row) {
                row = document.createElement('tr'); row.dataset.notificationRow = ''; row.dataset.status = 'Draft';
                row.innerHTML = '<td></td><td></td><td></td><td></td><td><span class="badge text-bg-secondary notification-status">Draft</span></td><td class="text-end"><button class="btn btn-sm btn-outline-primary notification-edit-btn" data-bs-toggle="modal" data-bs-target="#notificationModal"><i class="bi bi-pencil"></i></button> <button class="btn btn-sm btn-outline-secondary notification-toggle-btn"><i class="bi bi-arrow-repeat"></i></button> <button class="btn btn-sm btn-outline-success notification-read-btn"><i class="bi bi-envelope-open"></i></button></td>';
                notificationsBody.prepend(row);
            }
            row.cells[0].innerHTML = '';
            const titleEl = document.createElement('div'); titleEl.className = 'fw-semibold'; titleEl.textContent = title;
            const messageEl = document.createElement('small'); messageEl.className = 'text-muted'; messageEl.textContent = message;
            row.cells[0].append(titleEl, messageEl); row.cells[1].textContent = aud; row.cells[2].textContent = type;
            row.dataset.audience = aud; row.dataset.status = row.dataset.status || 'Draft';
            const button = $('.notification-edit-btn', row); Object.assign(button.dataset, { title, message, audience: aud, type, status: row.dataset.status });
            closeModal($('#notificationModal')); apply();
        });
    }

    // Settings: browser-local prototype persistence; backend must enforce security settings.
    const settingsForm = $('#adminSettingsForm');
    if (settingsForm) {
        const key = 'iskonek_admin_settings_v1';
        const saved = readStore(key, null);
        if (saved) Object.entries(saved).forEach(([id, value]) => {
            const field = document.getElementById(id); if (field) field.type === 'checkbox' ? field.checked = Boolean(value) : field.value = value;
        });
        settingsForm.addEventListener('submit', event => {
            event.preventDefault();
            const values = {};
            $$('input, textarea, select', settingsForm).forEach(field => {
                if (field.id) values[field.id] = field.type === 'checkbox' ? field.checked : field.value;
            });
            writeStore(key, values);
            const button = $('button[type="submit"]', settingsForm);
            if (button) { const original = button.innerHTML; button.innerHTML = '<i class="bi bi-check2 me-1"></i>Saved locally'; button.disabled = true; setTimeout(() => { button.innerHTML = original; button.disabled = false; }, 1600); }
        });
    }

    // Activity log filtering.
    const activityBody = $('#activityTableBody');
    if (activityBody) {
        const search = $('#activitySearch'), category = $('#activityCategoryFilter');
        const apply = () => {
            let visible = 0;
            $$('[data-activity-row]', activityBody).forEach(row => {
                const match = row.textContent.toLowerCase().includes((search?.value || '').toLowerCase())
                    && (!category?.value || row.dataset.category === category.value);
                row.hidden = !match; if (match) visible++;
            });
            text($('#activityResultCount'), `Showing ${visible} activities`);
        };
        search?.addEventListener('input', apply); category?.addEventListener('change', apply);
        $('#clearActivityFilters')?.addEventListener('click', () => { search.value = ''; category.value = ''; apply(); });
    }
})();
