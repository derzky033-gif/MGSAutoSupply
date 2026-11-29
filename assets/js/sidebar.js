function renderSidebar(role) {
    const sidebar = document.getElementById('sidebar');
    const navItems = [
        { href: '/AutoSupply/admin/dashboard.html', icon: 'fa-gauge-high', label: 'Dashboard', roles: ['admin'] },
        { section: 'Sales' },
        { href: '/AutoSupply/admin/pos.html', icon: 'fa-cash-register', label: 'Point of Sale', roles: ['admin', 'cashier'] },
        { section: 'Inventory' },
        { href: '/AutoSupply/admin/products.html', icon: 'fa-boxes-stacked', label: 'Products', roles: ['admin', 'inventory_manager'] },
        { section: 'Administration', roles: ['admin'] },
        { href: '/AutoSupply/admin/users.html', icon: 'fa-users-gear', label: 'User Management', roles: ['admin'] },
    ];

    const currentPath = window.location.pathname;

    let html = `
        <div class="sidebar-header">
            <div class="sidebar-logo">M</div>
            <div class="sidebar-brand">
                MGS Auto Supply
                <small>POS & Inventory</small>
            </div>
        </div>
        <nav class="sidebar-nav">
    `;

    navItems.forEach(item => {
        if (item.section) {
            if (!item.roles || item.roles.includes(role)) {
                html += `<div class="nav-section">${item.section}</div>`;
            }
            return;
        }

        if (item.roles && !item.roles.includes(role)) return;

        const isActive = currentPath === item.href ? 'active' : '';
        html += `<a href="${item.href}" class="nav-link ${isActive}"><i class="fas ${item.icon}"></i> ${item.label}</a>`;
    });

    html += '</nav>';
    sidebar.innerHTML = html;

    initSidebar();
}
