function showToast(message, type = 'success') {

    const toast = document.getElementById('commonToast');
    const header = document.getElementById('commonToastHeader');
    const title = document.getElementById('commonToastTitle');
    const body = document.getElementById('commonToastBody');
    const icon = document.getElementById('commonToastIcon');

    // Remove old classes
    header.classList.remove(
        'bg-success',
        'bg-danger',
        'bg-warning',
        'bg-info'
    );

    // Set toast based on type
    switch (type) {

        case 'success':
            header.classList.add('bg-success');
            title.textContent = 'Success';
            icon.setAttribute('data-lucide', 'check-circle');
            break;

        case 'error':
            header.classList.add('bg-danger');
            title.textContent = 'Error';
            icon.setAttribute('data-lucide', 'x-circle');
            break;

        case 'warning':
            header.classList.add('bg-warning');
            title.textContent = 'Warning';
            icon.setAttribute('data-lucide', 'alert-triangle');
            break;

        case 'info':
            header.classList.add('bg-info');
            title.textContent = 'Information';
            icon.setAttribute('data-lucide', 'info');
            break;
    }

    body.textContent = message;

    // Recreate Lucide icon
    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }

    // Show Bootstrap Toast
    const bsToast = bootstrap.Toast.getOrCreateInstance(toast, {
        delay: 3500
    });

    bsToast.show();
}

/**
 * Header Menu Search & Real-time Live Clock
 */
document.addEventListener('DOMContentLoaded', function () {
    // 1. Header Real-time Clock
    const clockEl = document.getElementById('headerLiveClock');
    const dateEl = document.getElementById('headerLiveDate');

    function updateHeaderTime() {
        const now = new Date();

        if (clockEl) {
            let hours = now.getHours();
            const minutes = String(now.getMinutes()).padStart(2, '0');
            const seconds = String(now.getSeconds()).padStart(2, '0');
            const ampm = hours >= 12 ? 'PM' : 'AM';
            hours = hours % 12;
            hours = hours ? hours : 12; // 0 becomes 12
            const strHours = String(hours).padStart(2, '0');
            clockEl.textContent = `${strHours}:${minutes}:${seconds} ${ampm}`;
        }

        if (dateEl) {
            const day = String(now.getDate()).padStart(2, '0');
            const months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
            const month = months[now.getMonth()];
            const year = now.getFullYear();
            dateEl.textContent = `${now.toLocaleDateString("en-US", { weekday: "long" })}, ${day} ${month} ${year}`;
        }
    }

    if (clockEl || dateEl) {
        updateHeaderTime();
        setInterval(updateHeaderTime, 1000);
    }

    // 2. Header Menu Search (triggers after typing 3 or more characters)
    const searchInput = document.getElementById('headerMenuSearchInput');
    const searchDropdown = document.getElementById('headerSearchResults');
    const clearBtn = document.getElementById('headerSearchClearBtn');

    if (!searchInput || !searchDropdown) return;

    const menus = Array.isArray(window.HEADER_SEARCH_MENUS) ? window.HEADER_SEARCH_MENUS : [];

    function highlightMatch(text, query) {
        if (!query) return text;
        const regex = new RegExp(`(${query.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')})`, 'gi');
        return text.replace(regex, '<mark class="p-0 bg-warning-subtle text-dark fw-bold">$1</mark>');
    }

    function renderSearchResults(query) {
        const trimmed = query.trim().toLowerCase();

        // Must be at least 3 characters
        if (trimmed.length < 3) {
            searchDropdown.style.display = 'none';
            searchDropdown.innerHTML = '';
            if (clearBtn) {
                clearBtn.style.display = trimmed.length > 0 ? 'flex' : 'none';
            }
            return;
        }

        if (clearBtn) clearBtn.style.display = 'flex';

        // Filter menus matching query in either name or parent section
        const matches = menus.filter(function (item) {
            const nameMatch = item.name && item.name.toLowerCase().includes(trimmed);
            const parentMatch = item.parent && item.parent.toLowerCase().includes(trimmed);
            return nameMatch || parentMatch;
        });

        if (matches.length === 0) {
            searchDropdown.innerHTML = `
                <div class="p-3 text-center text-muted">
                    <i data-lucide="search-x" class="fs-24 d-block mx-auto mb-1 opacity-50"></i>
                    <span class="small">No menus found matching "<strong>${escapeHtml(trimmed)}</strong>"</span>
                </div>
            `;
            searchDropdown.style.display = 'block';
            if (typeof lucide !== 'undefined') lucide.createIcons();
            return;
        }

        let html = '<div class="header-search-results-list list-group list-group-flush">';
        matches.forEach(function (item, idx) {
            const iconName = item.icon || 'arrow-right';
            const highlightedName = highlightMatch(escapeHtml(item.name), trimmed);
            const parentBadge = item.parent ? `<span class="badge bg-light text-muted border ms-auto small">${escapeHtml(item.parent)}</span>` : '';

            html += `
                <a href="${item.route}" class="list-group-item list-group-item-action d-flex align-items-center py-2 px-3 gap-2 border-0 rounded-2 ${idx === 0 ? 'active-item' : ''}">
                    <div class="search-item-icon avatar avatar-xs rounded bg-primary-subtle text-primary d-flex align-items-center justify-content-center">
                        <i data-lucide="${iconName}" class="fs-14"></i>
                    </div>
                    <div class="search-item-info flex-grow-1 text-truncate">
                        <span class="fw-medium text-dark d-block text-truncate">${highlightedName}</span>
                    </div>
                </a>
            `;
        });
        html += '</div>';

        searchDropdown.innerHTML = html;
        searchDropdown.style.display = 'block';
        if (typeof lucide !== 'undefined') lucide.createIcons();
    }

    function escapeHtml(string) {
        if (!string) return '';
        return String(string)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    searchInput.addEventListener('input', function () {
        renderSearchResults(this.value);
    });

    searchInput.addEventListener('focus', function () {
        if (this.value.trim().length >= 3) {
            renderSearchResults(this.value);
        }
    });

    if (clearBtn) {
        clearBtn.addEventListener('click', function () {
            searchInput.value = '';
            searchDropdown.style.display = 'none';
            searchDropdown.innerHTML = '';
            clearBtn.style.display = 'none';
            searchInput.focus();
        });
    }

    // Keyboard navigation (Escape to close, Enter to navigate first item, Arrow Up/Down)
    searchInput.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            searchDropdown.style.display = 'none';
            return;
        }

        const items = searchDropdown.querySelectorAll('.list-group-item');
        if (items.length === 0 || searchDropdown.style.display === 'none') return;

        let activeIdx = -1;
        items.forEach((item, i) => {
            if (item.classList.contains('bg-light') || item.classList.contains('active-item')) {
                activeIdx = i;
            }
        });

        if (e.key === 'ArrowDown') {
            e.preventDefault();
            const nextIdx = activeIdx < items.length - 1 ? activeIdx + 1 : 0;
            items.forEach(el => el.classList.remove('bg-light', 'active-item'));
            items[nextIdx].classList.add('bg-light', 'active-item');
            items[nextIdx].scrollIntoView({ block: 'nearest' });
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            const prevIdx = activeIdx > 0 ? activeIdx - 1 : items.length - 1;
            items.forEach(el => el.classList.remove('bg-light', 'active-item'));
            items[prevIdx].classList.add('bg-light', 'active-item');
            items[prevIdx].scrollIntoView({ block: 'nearest' });
        } else if (e.key === 'Enter') {
            if (activeIdx >= 0 && items[activeIdx]) {
                e.preventDefault();
                items[activeIdx].click();
            } else if (items[0]) {
                e.preventDefault();
                items[0].click();
            }
        }
    });

    // Close dropdown on click outside
    document.addEventListener('click', function (e) {
        if (!searchInput.contains(e.target) && !searchDropdown.contains(e.target)) {
            searchDropdown.style.display = 'none';
        }
    });

});
