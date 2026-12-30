document.addEventListener('DOMContentLoaded', () => {
    const manager = document.getElementById('userManager');
    if (!manager) return;

    const apiUrl = manager.dataset.apiUrl;
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
    const usersTable = document.getElementById('usersTable');
    const searchInput = document.getElementById('q');
    const roleFilter = document.getElementById('roleFilter');
    const statusFilter = document.getElementById('statusFilter');
    const filterForm = document.getElementById('userFilters');
    const message = document.getElementById('usersMessage');
    const count = document.getElementById('usersCount');
    const pagination = document.getElementById('usersPagination');
    const createForm = document.getElementById('createUserForm');
    const editDialog = document.getElementById('userEditDialog');
    const editForm = document.getElementById('editUserForm');
    let currentPage = Number(manager.dataset.currentPage) || 1;
    let searchTimer;

    function showMessage(text, isError = false) {
        message.hidden = true;
        if (text) {
            window.SkillBridgeToast.show(text, isError ? 'error' : 'success', {
                autohide: !isError,
            });
        }
    }

    async function request(url, options = {}) {
        const headers = new Headers(options.headers || {});
        headers.set('Accept', 'application/json');
        if (csrfToken) headers.set('X-CSRF-TOKEN', csrfToken);
        if (options.body) headers.set('Content-Type', 'application/json');

        const response = await fetch(url, {
            ...options,
            headers,
            credentials: 'same-origin',
        });

        let body = null;
        if (response.status !== 204) {
            const text = await response.text();
            if (text) {
                try {
                    body = JSON.parse(text);
                } catch {
                    throw new Error('The server returned an invalid response.');
                }
            }
        }

        if (!response.ok) {
            const validationErrors = body?.errors ? Object.values(body.errors).flat().join(' ') : '';
            throw new Error(validationErrors || body?.message || `Request failed (${response.status}).`);
        }

        return body;
    }

    function addCell(row, value, className = '', label = '') {
        const cell = document.createElement('td');
        if (className) cell.className = className;
        if (label) cell.dataset.label = label;
        cell.textContent = value;
        row.appendChild(cell);
        return cell;
    }

    function addAction(container, user, label, icon, action, danger = false) {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = `b sm icon-action${danger ? ' b-danger' : ''}`;
        button.setAttribute('aria-label', `${label} ${user.name}`);
        button.title = `${label} ${user.name}`;
        button.innerHTML = `<i class="fa-solid ${icon}" aria-hidden="true"></i>`;
        button.addEventListener('click', action);
        container.appendChild(button);
    }

    function displayUsers(users) {
        usersTable.replaceChildren();

        if (!users.length) {
            const row = document.createElement('tr');
            const cell = addCell(row, 'No users found.');
            cell.colSpan = 7;
            cell.className = 'mu';
            usersTable.appendChild(row);
            return;
        }

        users.forEach((user) => {
            const row = document.createElement('tr');
            const userCell = document.createElement('td');
            userCell.dataset.label = 'User';
            const name = document.createElement('b');
            name.textContent = user.name;
            const email = document.createElement('span');
            email.className = 'xs mu';
            email.textContent = user.email;
            userCell.append(name, document.createElement('br'), email);
            row.appendChild(userCell);

            addCell(row, user.role, '', 'Role');
            addCell(row, user.is_active ? 'Active' : 'Suspended', '', 'Status');
            addCell(row, String(user.listings_count), '', 'Listings');
            addCell(row, String(user.exchanges_count), '', 'Exchanges');
            addCell(row, user.created_at ? new Date(user.created_at).toLocaleDateString() : '—', '', 'Joined');

            const actionsCell = document.createElement('td');
            actionsCell.className = 'user-actions-cell';
            actionsCell.dataset.label = 'Actions';
            if (!user.is_self) {
                const actions = document.createElement('div');
                actions.className = 'actions user-actions';
                addAction(actions, user, 'Edit', 'fa-pen', () => openEditDialog(user));
                addAction(
                    actions,
                    user,
                    user.is_active ? 'Suspend' : 'Activate',
                    user.is_active ? 'fa-user-slash' : 'fa-user-check',
                    () => updateUser(user.id, { is_active: !user.is_active }),
                );
                addAction(
                    actions,
                    user,
                    user.role === 'admin' ? 'Make student' : 'Make admin',
                    'fa-user-shield',
                    () => updateUser(user.id, { role: user.role === 'admin' ? 'student' : 'admin' }),
                );
                addAction(actions, user, 'Delete', 'fa-trash', () => deleteUser(user), true);
                actionsCell.appendChild(actions);
            }
            row.appendChild(actionsCell);
            usersTable.appendChild(row);
        });
    }

    function renderPagination(meta) {
        pagination.replaceChildren();
        if (meta.last_page <= 1) return;

        const summary = document.createElement('span');
        summary.className = 'small mu';
        summary.textContent = `Page ${meta.current_page} of ${meta.last_page}`;
        pagination.appendChild(summary);

        [
            ['Previous', meta.current_page - 1, meta.current_page <= 1],
            ['Next', meta.current_page + 1, meta.current_page >= meta.last_page],
        ].forEach(([label, page, disabled]) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'b sm';
            button.textContent = label;
            button.disabled = disabled;
            button.addEventListener('click', () => loadUsers(page));
            pagination.appendChild(button);
        });
    }

    async function loadUsers(page = 1) {
        usersTable.innerHTML = '<tr><td colspan="7">Loading users…</td></tr>';
        const params = new URLSearchParams({
            q: searchInput.value.trim(),
            role: roleFilter.value,
            status: statusFilter.value,
            page: String(page),
        });

        try {
            const result = await request(`${apiUrl}?${params}`);
            displayUsers(result.data);
            renderPagination(result.meta);
            count.textContent = `${result.meta.total} ${result.meta.total === 1 ? 'user' : 'users'}`;
            currentPage = result.meta.current_page;
            showMessage('');
        } catch (error) {
            usersTable.innerHTML = '<tr><td colspan="7">Users could not be loaded.</td></tr>';
            renderPagination({ last_page: 1 });
            showMessage(error.message, true);
        }
    }

    pagination.addEventListener('click', (event) => {
        const link = event.target.closest('a[href]');
        if (!link) return;
        const page = Number(new URL(link.href, window.location.href).searchParams.get('page'));
        if (!Number.isInteger(page) || page < 1) return;
        event.preventDefault();
        loadUsers(page);
    });

    async function updateUser(id, data) {
        try {
            const result = await request(`${apiUrl}/${id}`, {
                method: 'PUT',
                body: JSON.stringify(data),
            });
            showMessage(result.message);
            await loadUsers(currentPage);
        } catch (error) {
            showMessage(error.message, true);
        }
    }

    async function deleteUser(user) {
        if (!window.confirm(`Delete ${user.name}? This action cannot be undone.`)) return;

        try {
            await request(`${apiUrl}/${user.id}`, { method: 'DELETE' });
            showMessage(`${user.name} was deleted.`);
            await loadUsers(currentPage);
        } catch (error) {
            showMessage(error.message, true);
        }
    }

    function bindInitialActions() {
        usersTable.querySelectorAll('tr').forEach((row) => {
            const editButton = row.querySelector('[data-edit-user]');
            const toggleButton = row.querySelector('[data-toggle-user]');
            const roleButton = row.querySelector('[data-role-user]');
            const deleteButton = row.querySelector('[data-delete-user]');
            const firstAction = editButton || toggleButton || roleButton || deleteButton;
            if (!firstAction) return;

            const user = {
                id: Number(firstAction.dataset.editUser || firstAction.dataset.toggleUser || firstAction.dataset.roleUser || firstAction.dataset.deleteUser),
                name: row.querySelector('[data-label="User"] b')?.textContent || '',
                email: row.querySelector('[data-label="User"] .xs')?.textContent || '',
                role: row.querySelector('[data-label="Role"]')?.textContent.trim().toLowerCase() || 'student',
                is_active: row.querySelector('[data-label="Status"]')?.textContent.trim().toLowerCase() === 'active',
            };

            editButton?.addEventListener('click', () => openEditDialog(user));
            toggleButton?.addEventListener('click', () => updateUser(user.id, { is_active: !user.is_active }));
            roleButton?.addEventListener('click', () => updateUser(user.id, { role: user.role === 'admin' ? 'student' : 'admin' }));
            deleteButton?.addEventListener('click', () => deleteUser(user));
        });
    }

    function openEditDialog(user) {
        editForm.dataset.userId = user.id;
        editForm.elements.name.value = user.name;
        editForm.elements.email.value = user.email;
        editForm.elements.role.value = user.role;
        editForm.elements.is_active.value = String(user.is_active);
        editDialog.showModal();
    }

    filterForm.addEventListener('submit', (event) => {
        event.preventDefault();
        loadUsers(1);
    });

    searchInput.addEventListener('input', () => {
        window.clearTimeout(searchTimer);
        searchTimer = window.setTimeout(() => loadUsers(1), 250);
    });
    roleFilter.addEventListener('change', () => loadUsers(1));
    statusFilter.addEventListener('change', () => loadUsers(1));

    createForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        const data = Object.fromEntries(new FormData(createForm).entries());
        data.is_active = data.is_active === 'true';

        try {
            const result = await request(apiUrl, {
                method: 'POST',
                body: JSON.stringify(data),
            });
            createForm.reset();
            showMessage(result.message);
            await loadUsers(1);
        } catch (error) {
            showMessage(error.message, true);
        }
    });

    editForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        const data = Object.fromEntries(new FormData(editForm).entries());
        data.is_active = data.is_active === 'true';

        try {
            const result = await request(`${apiUrl}/${editForm.dataset.userId}`, {
                method: 'PUT',
                body: JSON.stringify(data),
            });
            editDialog.close();
            showMessage(result.message);
            await loadUsers(currentPage);
        } catch (error) {
            showMessage(error.message, true);
        }
    });

    bindInitialActions();
    document.getElementById('cancelUserEdit').addEventListener('click', () => editDialog.close());
});
