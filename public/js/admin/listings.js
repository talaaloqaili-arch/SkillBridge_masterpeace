document.addEventListener('DOMContentLoaded', () => {
    const manager = document.getElementById('listingManager');
    if (!manager) return;

    const api = window.SkillBridgeAdminApi;
    const apiUrl = manager.dataset.apiUrl;
    const listingUrl = manager.dataset.listingUrl;
    const filters = document.getElementById('listingFilters');
    const searchInput = document.getElementById('listingSearch');
    const typeFilter = document.getElementById('listingTypeFilter');
    const statusFilter = document.getElementById('listingStatusFilter');
    const table = document.getElementById('listingsTable');
    const count = document.getElementById('listingsCount');
    const pagination = document.getElementById('listingsPagination');
    const message = document.getElementById('listingsMessage');
    const listingsById = new Map();
    const initialListings = JSON.parse(manager.dataset.initialListings || '[]');
    initialListings.forEach((listing) => listingsById.set(String(listing.id), listing));
    let currentPage = Number(manager.dataset.currentPage) || 1;
    let searchTimer;

    function addCell(row, value, className = '') {
        const cell = document.createElement('td');
        cell.textContent = value;
        if (className) cell.className = className;
        row.appendChild(cell);
        return cell;
    }

    function makeButton(listing, label, icon, key, classes = '') {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = `b sm listing-action-icon${classes ? ` ${classes}` : ''}`;
        button.dataset[key] = listing.id;
        button.setAttribute('aria-label', `${label} ${listing.title}`);
        button.title = label;
        button.innerHTML = `<i class="fa-solid ${icon}" aria-hidden="true"></i>`;
        return button;
    }

    function makeViewLink(listing) {
        const link = document.createElement('a');
        link.className = 'b sm listing-action-icon';
        link.href = listingUrl.replace('__LISTING__', encodeURIComponent(String(listing.id)));
        link.setAttribute('aria-label', `View listing ${listing.title}`);
        link.title = 'View listing';
        link.innerHTML = '<i class="fa-solid fa-eye" aria-hidden="true"></i>';
        return link;
    }

    function displayListings(listings) {
        listingsById.clear();
        table.replaceChildren();

        if (!listings.length) {
            const row = document.createElement('tr');
            const cell = addCell(row, 'No listings found.', 'mu');
            cell.colSpan = 6;
            table.appendChild(row);
            return;
        }

        listings.forEach((listing) => {
            listingsById.set(String(listing.id), listing);
            const row = document.createElement('tr');
            const titleCell = document.createElement('td');
            const link = document.createElement('a');
            link.className = 'strong';
            link.href = listingUrl.replace('__LISTING__', encodeURIComponent(String(listing.id)));
            link.textContent = listing.title;
            const detail = document.createElement('span');
            detail.className = 'xs mu';
            detail.textContent = `${listing.skill?.name || 'Unknown skill'} · ${listing.created_at ? new Date(listing.created_at).toLocaleDateString() : ''}`;
            titleCell.append(link, document.createElement('br'), detail);
            row.appendChild(titleCell);

            addCell(row, listing.user?.name || 'Unknown user');
            addCell(row, listing.listing_type);
            addCell(row, listing.status);
            addCell(row, String(listing.exchanges_count ?? 0));

            const actionCell = document.createElement('td');
            const actions = document.createElement('div');
            actions.className = 'actions listing-admin-actions';
            const isActive = listing.status === 'active';
            actions.appendChild(makeButton(
                listing,
                isActive ? 'Deactivate' : 'Activate',
                'fa-power-off',
                'toggleListing',
                `listing-action-toggle ${isActive ? 'is-active' : 'is-inactive'}`,
            ));
            actions.appendChild(makeViewLink(listing));
            actions.appendChild(makeButton(listing, 'Delete', 'fa-trash', 'deleteListing', 'b-danger'));
            actionCell.appendChild(actions);
            row.appendChild(actionCell);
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
            button.addEventListener('click', () => loadListings(page));
            pagination.appendChild(button);
        });
    }

    async function loadListings(page = 1) {
        table.innerHTML = '<tr><td colspan="6">Loading listings…</td></tr>';
        const params = new URLSearchParams({
            q: searchInput.value.trim(),
            type: typeFilter.value,
            status: statusFilter.value,
            per_page: '15',
            page: String(page),
        });
        try {
            const result = await api.request(`${apiUrl}?${params}`);
            if (page > result.meta.last_page && result.meta.last_page > 0) {
                await loadListings(result.meta.last_page);
                return;
            }
            displayListings(result.data);
            renderPagination(result.meta);
            count.textContent = `${result.meta.total} ${result.meta.total === 1 ? 'listing' : 'listings'}`;
            currentPage = result.meta.current_page;
            api.showMessage(message, '');
        } catch (error) {
            table.innerHTML = '<tr><td colspan="6">Listings could not be loaded.</td></tr>';
            renderPagination({ last_page: 1 });
            api.showMessage(message, error.message, true);
        }
    }

    filters.addEventListener('submit', (event) => {
        event.preventDefault();
        loadListings(1);
    });
    searchInput.addEventListener('input', () => {
        window.clearTimeout(searchTimer);
        searchTimer = window.setTimeout(() => loadListings(1), 250);
    });
    typeFilter.addEventListener('change', () => loadListings(1));
    statusFilter.addEventListener('change', () => loadListings(1));

    pagination.addEventListener('click', (event) => {
        const link = event.target.closest('a[href]');
        if (!link) return;
        const page = Number(new URL(link.href, window.location.href).searchParams.get('page'));
        if (!Number.isInteger(page) || page < 1) return;
        event.preventDefault();
        loadListings(page);
    });

    table.addEventListener('click', async (event) => {
        const button = event.target.closest('button[data-toggle-listing], button[data-delete-listing]');
        if (!button) return;
        const listing = listingsById.get(button.dataset.toggleListing || button.dataset.deleteListing);
        if (!listing) return;

        try {
            let successMessage;
            if (button.hasAttribute('data-toggle-listing')) {
                const status = listing.status === 'active' ? 'inactive' : 'active';
                const result = await api.request(`${apiUrl}/${listing.id}`, {
                    method: 'PATCH',
                    body: JSON.stringify({ status }),
                });
                successMessage = result.message;
            } else {
                if (!window.confirm(`Delete “${listing.title}”? ${listing.exchanges_count} related exchange(s) will also be deleted.`)) return;
                await api.request(`${apiUrl}/${listing.id}`, { method: 'DELETE' });
                successMessage = 'Listing deleted.';
            }
            await loadListings(currentPage);
            api.showMessage(message, successMessage);
        } catch (error) {
            api.showMessage(message, error.message, true);
        }
    });

});
