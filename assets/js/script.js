/**
 * SI Rekap Bimbingan - Main JavaScript
 * Handles sidebar toggle, dropdowns, and other UI interactions
 */

// ============================================
// SIDEBAR FUNCTIONALITY
// ============================================

// Open sidebar
function openSidebar() {
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');

    if (sidebar) {
        sidebar.classList.add('active');
    }
    if (overlay) {
        overlay.classList.add('active');
    }
    document.body.style.overflow = 'hidden';
}

// Close sidebar
function closeSidebar() {
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');

    if (sidebar) {
        sidebar.classList.remove('active');
    }
    if (overlay) {
        overlay.classList.remove('active');
    }
    document.body.style.overflow = '';
}

// Toggle sidebar
function toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    if (sidebar && sidebar.classList.contains('active')) {
        closeSidebar();
    } else {
        openSidebar();
    }
}

// Make functions globally available
window.openSidebar = openSidebar;
window.closeSidebar = closeSidebar;
window.toggleSidebar = toggleSidebar;

// ============================================
// DROPDOWN FUNCTIONALITY
// ============================================

function toggleDropdown(element) {
    const menu = element.nextElementSibling || element.parentElement.querySelector('.dropdown-menu');

    // Close other dropdowns first
    document.querySelectorAll('.dropdown-menu.show').forEach(m => {
        if (m !== menu) m.classList.remove('show');
    });

    if (menu) {
        menu.classList.toggle('show');
    }

    if (event) {
        event.stopPropagation();
    }
}

window.toggleDropdown = toggleDropdown;

// ============================================
// INITIALIZATION
// ============================================

document.addEventListener('DOMContentLoaded', function () {

    // SIDEBAR: Toggle button click handler
    const toggleBtn = document.getElementById('toggleSidebarBtn');
    if (toggleBtn) {
        toggleBtn.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            openSidebar();
        });

        // Also handle touch for mobile
        toggleBtn.addEventListener('touchstart', function (e) {
            // Don't prevent default yet, allow the tap
        });

        toggleBtn.addEventListener('touchend', function (e) {
            e.preventDefault();
            openSidebar();
        });
    }

    // SIDEBAR: Close button inside sidebar
    const closeBtn = document.getElementById('closeSidebarBtn');
    if (closeBtn) {
        closeBtn.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            closeSidebar();
        });
    }

    // SIDEBAR: Overlay click to close
    const overlay = document.getElementById('sidebarOverlay');
    if (overlay) {
        overlay.addEventListener('click', function (e) {
            e.preventDefault();
            closeSidebar();
        });

        overlay.addEventListener('touchend', function (e) {
            e.preventDefault();
            closeSidebar();
        });
    }

    // SIDEBAR: Close on nav link click (mobile)
    document.querySelectorAll('.sidebar .nav-link').forEach(function (link) {
        link.addEventListener('click', function () {
            if (window.innerWidth <= 992) {
                setTimeout(closeSidebar, 150);
            }
        });
    });

    // GLOBAL: Close dropdowns when clicking outside
    document.addEventListener('click', function (e) {
        if (!e.target.closest('.dropdown')) {
            document.querySelectorAll('.dropdown-menu.show').forEach(m => {
                m.classList.remove('show');
            });
        }
    });

    // GLOBAL: Escape key handler
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            // Close sidebar
            closeSidebar();

            // Close dropdowns
            document.querySelectorAll('.dropdown-menu.show').forEach(m => {
                m.classList.remove('show');
            });

            // Close modals
            document.querySelectorAll('.modal-overlay.active').forEach(m => {
                m.classList.remove('active');
            });
            document.body.style.overflow = '';
        }
    });

    // GLOBAL: Handle window resize
    let resizeTimer;
    window.addEventListener('resize', function () {
        clearTimeout(resizeTimer);
        resizeTimer = setTimeout(function () {
            if (window.innerWidth > 992) {
                // Close mobile sidebar on larger screens
                closeSidebar();
            }
        }, 250);
    });

    // GLOBAL: Table Search Functionality
    const searchInput = document.querySelector('.header-search input');
    if (searchInput) {
        searchInput.addEventListener('keyup', function () {
            const searchTerm = this.value.toLowerCase();
            const tableRows = document.querySelectorAll('.table tbody tr');

            tableRows.forEach(row => {
                if (row.cells.length > 1) { // Skip "No data" rows
                    const text = row.textContent.toLowerCase();
                    row.style.display = text.includes(searchTerm) ? '' : 'none';
                }
            });
        });
    }

    console.log('SI Rekap Bimbingan JS initialized');
});
