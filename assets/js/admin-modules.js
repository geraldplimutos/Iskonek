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

    // Users: search/filter and profile editing (forms post to users.php).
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
            if (!view) return;
            const d = view.dataset;
            $('#userId').value = d.userId || '';
            $('#userName').value = d.name || '';
            $('#userEmail').value = d.email || '';
            $('#userRole').value = d.role || 'Student';
            $('#userStatus').value = d.status || 'Active';
            text($('.modal-title', $('#userModal')), 'Edit User');
        });
    }

    // Notifications: search/filter and editing (forms post to notifications.php).
    const notificationsBody = $('#notificationsTableBody');
    if (notificationsBody) {
        const search = $('#notificationSearch'), status = $('#notificationStatusFilter');
        const apply = () => {
            let visible = 0;
            $$('[data-notification-row]', notificationsBody).forEach(row => {
                const match = row.textContent.toLowerCase().includes((search?.value || '').toLowerCase())
                    && (!status?.value || row.dataset.status === status.value);
                row.hidden = !match; if (match) visible++;
            });
            text($('#notificationResultCount'), `Showing ${visible} notifications`);
        };
        [search, status].forEach(el => el?.addEventListener('input', apply));
        $('#newNotificationBtn')?.addEventListener('click', () => {
            $('#notificationForm')?.reset();
            text($('.modal-title', $('#notificationModal')), 'New Notification');
        });
        notificationsBody.addEventListener('click', event => {
            const edit = event.target.closest('.notification-edit-btn');
            if (!edit) return;
            const d = edit.dataset;
            $('#notificationId').value = d.notificationId || '';
            $('#notificationUserId').value = d.userId || '';
            $('#notificationMessage').value = d.message || '';
            $('#notificationReportId').value = d.reportId || '';
            text($('.modal-title', $('#notificationModal')), 'Edit Notification');
        });
    }

    // Settings: interface preferences persist in the browser; the admin profile + password post to the backend.
    const settingsForm = $('#adminSettingsForm');
    if (settingsForm) {
        const key = 'iskonek_admin_settings_v1';
        const isLocalField = id => id && !id.startsWith('admin');
        const saved = readStore(key, null);
        if (saved) Object.entries(saved).forEach(([id, value]) => {
            if (!isLocalField(id)) return;
            const field = document.getElementById(id); if (field) field.type === 'checkbox' ? field.checked = Boolean(value) : field.value = value;
        });
        settingsForm.addEventListener('submit', () => {
            const values = {};
            $$('input, textarea, select', settingsForm).forEach(field => {
                if (isLocalField(field.id)) values[field.id] = field.type === 'checkbox' ? field.checked : field.value;
            });
            writeStore(key, values);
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


// User management: require an initial password only when creating a new account.
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('userForm');
    if (!form) return;
    const password = document.getElementById('userPassword');
    const title = document.getElementById('userModalTitle');
    const save = document.getElementById('userSaveBtn');
    const help = document.getElementById('userPasswordHelp');
    const reset = () => {
        form.reset();
        document.getElementById('userId').value = '';
        password.required = true;
        title.textContent = 'Add User';
        save.textContent = 'Create Account';
        help.textContent = 'Required for a new account (at least 8 characters). The new administrator signs in with this email and password.';
    };
    document.getElementById('addUserBtn')?.addEventListener('click', reset);
    document.querySelectorAll('.user-view-btn').forEach(button => {
        button.addEventListener('click', () => {
            password.required = false;
            password.value = '';
            title.textContent = 'Edit User';
            save.textContent = 'Save Changes';
            help.textContent = 'Leave blank to keep the current password. Enter at least 8 characters to reset it.';
        });
    });
});
