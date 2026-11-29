function showToast(message, type = 'success') {
    let container = document.querySelector('.toast-container');
    if (!container) {
        container = document.createElement('div');
        container.className = 'toast-container';
        document.body.appendChild(container);
    }

    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;
    const icon = type === 'success' ? 'fa-check-circle' : type === 'error' ? 'fa-exclamation-circle' : 'fa-info-circle';
    toast.innerHTML = `<i class="fas ${icon}"></i> ${message}`;
    container.appendChild(toast);

    setTimeout(() => {
        toast.style.animation = 'slideIn 0.3s ease reverse';
        setTimeout(() => toast.remove(), 300);
    }, 3000);
}

function formatCurrency(amount) {
    return '₱' + parseFloat(amount).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

function formatDate(dateStr) {
    if (!dateStr) return 'N/A';
    return new Date(dateStr).toLocaleDateString('en-PH', { year: 'numeric', month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' });
}

async function apiRequest(url, options = {}) {
    try {
        const response = await fetch(url, options);
        const data = await response.json();
        if (data.error) {
            if (data.error === 'Unauthorized') {
                window.location.href = '/AutoSupply/pages/login.html';
                return null;
            }
            showToast(data.error, 'error');
            return null;
        }
        return data;
    } catch (err) {
        showToast('Network error. Please try again.', 'error');
        return null;
    }
}

async function checkAuth() {
    const data = await apiRequest('/AutoSupply/api/session.php?action=check');
    if (!data || !data.authenticated) {
        window.location.href = '/AutoSupply/pages/login.html';
        return null;
    }
    return data.user;
}

function initSidebar() {
    const toggle = document.querySelector('.sidebar-toggle');
    const sidebar = document.querySelector('.sidebar');
    const overlay = document.querySelector('.sidebar-overlay');

    if (toggle) {
        toggle.addEventListener('click', () => {
            sidebar.classList.toggle('open');
            overlay.classList.toggle('active');
        });
    }

    if (overlay) {
        overlay.addEventListener('click', () => {
            sidebar.classList.remove('open');
            overlay.classList.remove('active');
        });
    }

    const currentPage = window.location.pathname;
    document.querySelectorAll('.nav-link').forEach(link => {
        if (link.getAttribute('href') === currentPage) {
            link.classList.add('active');
        }
    });

    initLogoutConfirmation();
}

function initLogoutConfirmation() {
    const logoutBtn = document.querySelector('.btn-logout');
    if (!logoutBtn) return;

    logoutBtn.addEventListener('click', function(e) {
        e.preventDefault();
        const targetUrl = this.getAttribute('href');
        const hasPendingCart = typeof cart !== 'undefined' && Array.isArray(cart) && cart.length > 0;
        const message = hasPendingCart
            ? `You still have ${cart.length} item(s) in your POS cart. Are you sure you want to log out?`
            : 'Are you sure you want to log out of your account?';

        let modal = document.getElementById('logoutConfirmModal');
        if (!modal) {
            modal = document.createElement('div');
            modal.id = 'logoutConfirmModal';
            modal.className = 'modal-overlay';
            modal.innerHTML = `
                <div class="modal" style="max-width:400px;">
                    <div class="modal-header">
                        <h3><i class="fas fa-sign-out-alt"></i> Confirm Logout</h3>
                        <button class="modal-close" onclick="closeModal('logoutConfirmModal')">&times;</button>
                    </div>
                    <div class="modal-body">
                        <p id="logoutConfirmMessage" style="font-size:14px;color:var(--text);"></p>
                    </div>
                    <div class="modal-footer">
                        <button class="btn btn-secondary" onclick="closeModal('logoutConfirmModal')">Cancel</button>
                        <button class="btn btn-danger" id="confirmLogoutBtn"><i class="fas fa-sign-out-alt"></i> Logout</button>
                    </div>
                </div>
            `;
            document.body.appendChild(modal);
        }

        document.getElementById('logoutConfirmMessage').textContent = message;
        document.getElementById('confirmLogoutBtn').onclick = function() {
            window.location.href = targetUrl;
        };
        openModal('logoutConfirmModal');
    });
}

function openModal(id) {
    document.getElementById(id).classList.add('active');
}

function closeModal(id) {
    document.getElementById(id).classList.remove('active');
}

function setupImageUpload(inputId, previewId) {
    const input = document.getElementById(inputId);
    const preview = document.getElementById(previewId);

    if (input) {
        input.addEventListener('change', function() {
            const file = this.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    preview.innerHTML = `<img src="${e.target.result}" alt="Preview">`;
                };
                reader.readAsDataURL(file);
            }
        });
    }
}

function debounce(func, wait) {
    let timeout;
    return function(...args) {
        clearTimeout(timeout);
        timeout = setTimeout(() => func.apply(this, args), wait);
    };
}

function setupRBAC(role) {
    document.querySelectorAll('[data-role]').forEach(el => {
        const allowedRoles = el.dataset.role.split(',');
        if (!allowedRoles.includes(role)) {
            el.style.display = 'none';
        }
    });
}
