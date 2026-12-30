document.addEventListener('DOMContentLoaded', () => {
    const manager = document.getElementById('exchangeManager');
    if (!manager) return;

    const api = window.SkillBridgeAdminApi;
    const apiUrl = manager.dataset.apiUrl;
    const showUrl = manager.dataset.showUrl;
    const filters = document.getElementById('exchangeFilters');
    const searchInput = document.getElementById('exchangeSearch');
    const statusFilter = document.getElementById('exchangeStatusFilter');
    const table = document.getElementById('exchangesTable');
    const count = document.getElementById('exchangesCount');
    const pagination = document.getElementById('exchangesPagination');
    const message = document.getElementById('exchangesMessage');
    let currentPage = Number(manager.dataset.currentPage) || 1;
    let searchTimer;

    function cell(row, text, className = '', label = '') {
        const element = document.createElement('td');
        element.textContent = text;
        if (className) element.className = className;
        if (label) element.dataset.label = label;
        row.appendChild(element);
        return element;
    }

    function statusBadge(status) {
        const colors = {
            pending: 'yellow',
            pending_admin_review: 'yellow',
            active: 'green',
            completed: 'green',
            approved: 'green',
            cancelled: 'red',
        };
        const badge = document.createElement('span');
        badge.className = `badge badge-${colors[status] || 'gray'}`;
        badge.textContent = String(status || 'unknown')
            .replace(/_/g, ' ')
            .replace(/^./, (letter) => letter.toUpperCase());
        return badge;
    }

    function display(exchanges) {
        table.replaceChildren();
        if (!exchanges.length) {
            const row = document.createElement('tr');
            const empty = cell(row, 'No exchanges found.', 'mu');
            empty.colSpan = 8;
            table.appendChild(row);
            return;
        }

        exchanges.forEach((exchange) => {
            const row = document.createElement('tr');
            cell(row, String(exchange.id), 'xs mu admin-exchanges-id', 'ID');
            cell(row, exchange.listing?.title || 'Listing unavailable', 'admin-exchanges-listing', 'Listing');

            const participants = document.createElement('td');
            participants.className = 'admin-exchanges-participants-cell';
            participants.dataset.label = 'Requester → Owner';
            const participantNames = document.createElement('div');
            participantNames.className = 'admin-exchanges-participants';
            const requester = document.createElement('span');
            requester.textContent = exchange.requester?.name || 'Unknown';
            const separator = document.createElement('i');
            separator.className = 'fa-solid fa-arrow-right';
            separator.setAttribute('aria-hidden', 'true');
            const recipient = document.createElement('span');
            recipient.textContent = exchange.recipient?.name || 'Unknown';
            participantNames.append(requester, separator, recipient);
            participants.appendChild(participantNames);
            row.appendChild(participants);

            const status = document.createElement('td');
            status.dataset.label = 'Status';
            status.appendChild(statusBadge(exchange.status));
            row.appendChild(status);
            cell(row, String(exchange.sessions_count ?? 0), 'admin-exchanges-count', 'Sessions');
            cell(row, String(exchange.messages_count ?? 0), 'admin-exchanges-count', 'Messages');
            cell(
                row,
                exchange.created_at
                    ? new Date(exchange.created_at).toLocaleDateString(undefined, { year: 'numeric', month: 'short', day: 'numeric' })
                    : '—',
                'admin-exchanges-created',
                'Created',
            );

            const action = document.createElement('td');
            action.className = 'admin-exchanges-action-cell';
            action.dataset.label = 'Actions';
            const link = document.createElement('a');
            link.className = 'b sm admin-exchanges-view';
            link.href = showUrl.replace('__EXCHANGE__', encodeURIComponent(String(exchange.id)));
            link.textContent = 'View';
            link.setAttribute('aria-label', `View exchange ${exchange.id}`);
            action.appendChild(link);
            row.appendChild(action);
            table.appendChild(row);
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
            button.addEventListener('click', () => load(page));
            pagination.appendChild(button);
        });
    }

    async function load(page = 1) {
        table.innerHTML = '<tr><td colspan="8">Loading exchanges…</td></tr>';
        const params = new URLSearchParams({
            q: searchInput.value.trim(),
            status: statusFilter.value,
            per_page: '15',
            page: String(page),
        });
        try {
            const result = await api.request(`${apiUrl}?${params}`);
            if (page > result.meta.last_page && result.meta.last_page > 0) {
                await load(result.meta.last_page);
                return;
            }
            display(result.data);
            renderPagination(result.meta);
            count.textContent = `${result.meta.total} ${result.meta.total === 1 ? 'exchange' : 'exchanges'}`;
            currentPage = result.meta.current_page;
            api.showMessage(message, '');
        } catch (error) {
            table.innerHTML = '<tr><td colspan="8">Exchanges could not be loaded.</td></tr>';
            renderPagination({ last_page: 1 });
            api.showMessage(message, error.message, true);
        }
    }

    filters.addEventListener('submit', (event) => {
        event.preventDefault();
        load(1);
    });
    searchInput.addEventListener('input', () => {
        window.clearTimeout(searchTimer);
        searchTimer = window.setTimeout(() => load(1), 250);
    });
    statusFilter.addEventListener('change', () => load(1));
    pagination.addEventListener('click', (event) => {
        const link = event.target.closest('a[href]');
        if (!link) return;
        const page = Number(new URL(link.href, window.location.href).searchParams.get('page'));
        if (!Number.isInteger(page) || page < 1) return;
        event.preventDefault();
        load(page);
    });
});
