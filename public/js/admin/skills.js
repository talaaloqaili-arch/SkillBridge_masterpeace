document.addEventListener('DOMContentLoaded', () => {
    const manager = document.getElementById('skillManager');
    if (!manager) return;

    const apiUrl = manager.dataset.apiUrl;
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
    const filters = document.getElementById('skillFilters');
    const searchInput = document.getElementById('skillSearch');
    const categoryFilter = document.getElementById('skillCategoryFilter');
    const skillsTable = document.getElementById('skillsTable');
    const skillsCount = document.getElementById('skillsCount');
    const skillsTicketTotal = document.getElementById('skillsTicketTotal');
    const pagination = document.getElementById('skillsPagination');
    const message = document.getElementById('skillsMessage');
    const form = document.getElementById('skillForm');
    const categoryInput = document.getElementById('skillCategoryId');
    const nameInput = document.getElementById('skillName');
    const descriptionInput = document.getElementById('skillDescription');
    const formHeading = document.getElementById('skillFormHeading');
    const saveButton = document.getElementById('saveSkillButton');
    const cancelButton = document.getElementById('cancelSkillEdit');
    const skillsById = new Map();
    const initialSkills = JSON.parse(manager.dataset.initialSkills || '[]');
    initialSkills.forEach((skill) => skillsById.set(String(skill.id), skill));
    let currentPage = Number(manager.dataset.currentPage) || 1;
    let searchTimer;

    function showMessage(text, isError = false) {
        message.textContent = text;
        message.hidden = !text;
        message.classList.toggle('flash-error', isError);
        message.classList.toggle('flash-success', !isError);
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

    function addCell(row, value, className = '') {
        const cell = document.createElement('td');
        if (className) cell.className = className;
        cell.textContent = value;
        row.appendChild(cell);
        return cell;
    }

    function addAction(container, skill, label, icon, attribute, disabled = false) {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = `b sm${label === 'Delete' ? ' b-danger' : ''}`;
        button.setAttribute('aria-label', `${label} ${skill.name}`);
        button.title = `${label} ${skill.name}`;
        button.dataset[attribute] = skill.id;
        button.disabled = disabled;
        button.innerHTML = `<i class="fa-solid ${icon}" aria-hidden="true"></i>`;
        container.appendChild(button);
    }

    function displaySkills(skills) {
        skillsById.clear();
        skillsTable.replaceChildren();

        if (!skills.length) {
            const row = document.createElement('tr');
            const cell = addCell(row, 'No skills found.');
            cell.colSpan = 5;
            cell.className = 'mu';
            skillsTable.appendChild(row);
            return;
        }

        skills.forEach((skill) => {
            skillsById.set(String(skill.id), skill);

            const row = document.createElement('tr');
            const skillCell = document.createElement('td');
            const name = document.createElement('b');
            name.textContent = skill.name;
            const description = document.createElement('span');
            description.className = 'xs mu';
            description.textContent = skill.description || '';
            skillCell.append(name, document.createElement('br'), description);
            row.appendChild(skillCell);

            addCell(row, skill.category?.name || '—');
            addCell(row, String(skill.users_count ?? 0));
            addCell(row, String(skill.listings_count ?? 0));

            const actionsCell = document.createElement('td');
            const actions = document.createElement('div');
            actions.className = 'actions';
            addAction(actions, skill, 'Edit', 'fa-pen', 'editSkill');
            addAction(actions, skill, 'Delete', 'fa-trash', 'deleteSkill', Number(skill.listings_count) > 0);
            actionsCell.appendChild(actions);
            row.appendChild(actionsCell);
            skillsTable.appendChild(row);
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
            button.addEventListener('click', () => loadSkills(page));
            pagination.appendChild(button);
        });
    }

    async function loadSkills(page = 1) {
        skillsTable.innerHTML = '<tr><td colspan="5">Loading skills…</td></tr>';
        const params = new URLSearchParams({
            search: searchInput.value.trim(),
            category_id: categoryFilter.value,
            per_page: '20',
            page: String(page),
        });

        try {
            const result = await request(`${apiUrl}?${params}`);
            if (page > result.meta.last_page && result.meta.last_page > 0) {
                await loadSkills(result.meta.last_page);
                return;
            }

            displaySkills(result.data);
            renderPagination(result.meta);
            skillsCount.textContent = `${result.meta.total} ${result.meta.total === 1 ? 'skill' : 'skills'}`;
            skillsTicketTotal.textContent = String(result.meta.total);
            currentPage = result.meta.current_page;
            showMessage('');
        } catch (error) {
            skillsTable.innerHTML = '<tr><td colspan="5">Skills could not be loaded.</td></tr>';
            renderPagination({ last_page: 1 });
            showMessage(error.message, true);
        }
    }

    function setEditing(skill) {
        form.dataset.skillId = skill.id;
        categoryInput.value = String(skill.category_id);
        nameInput.value = skill.name;
        descriptionInput.value = skill.description || '';
        formHeading.innerHTML = '<i class="fa-solid fa-pen"></i> Edit skill';
        saveButton.textContent = 'Save changes';
        cancelButton.hidden = false;
        nameInput.focus();
    }

    function clearEditing() {
        delete form.dataset.skillId;
        categoryInput.value = '';
        nameInput.value = '';
        descriptionInput.value = '';
        formHeading.innerHTML = '<i class="fa-solid fa-plus"></i> New skill';
        saveButton.textContent = 'Create skill';
        cancelButton.hidden = true;
    }

    filters.addEventListener('submit', (event) => {
        event.preventDefault();
        loadSkills(1);
    });

    searchInput.addEventListener('input', () => {
        window.clearTimeout(searchTimer);
        searchTimer = window.setTimeout(() => loadSkills(1), 250);
    });
    categoryFilter.addEventListener('change', () => loadSkills(1));

    pagination.addEventListener('click', (event) => {
        const link = event.target.closest('a[href]');
        if (!link) return;
        const page = Number(new URL(link.href, window.location.href).searchParams.get('page'));
        if (!Number.isInteger(page) || page < 1) return;
        event.preventDefault();
        loadSkills(page);
    });

    skillsTable.addEventListener('click', async (event) => {
        const button = event.target.closest('button[data-edit-skill], button[data-delete-skill]');
        if (!button) return;

        const skill = skillsById.get(button.dataset.editSkill || button.dataset.deleteSkill);
        if (!skill) return;

        if (button.hasAttribute('data-edit-skill')) {
            setEditing(skill);
            return;
        }

        if (!window.confirm(`Delete “${skill.name}”? This cannot be undone.`)) return;
        try {
            const result = await request(`${apiUrl}/${skill.id}`, { method: 'DELETE' });
            showMessage(result?.message || `${skill.name} was deleted.`);
            await loadSkills(currentPage);
        } catch (error) {
            showMessage(error.message, true);
        }
    });

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const skillId = form.dataset.skillId;
        const data = {
            category_id: categoryInput.value,
            name: nameInput.value.trim(),
            description: descriptionInput.value.trim(),
        };
        const url = skillId ? `${apiUrl}/${skillId}` : apiUrl;

        try {
            const result = await request(url, {
                method: skillId ? 'PATCH' : 'POST',
                body: JSON.stringify(data),
            });
            showMessage(result.message);
            clearEditing();
            await loadSkills(skillId ? currentPage : 1);
        } catch (error) {
            showMessage(error.message, true);
        }
    });

    cancelButton.addEventListener('click', clearEditing);
});
