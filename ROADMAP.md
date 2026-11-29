# MGS Auto Supply — System Progress & Remaining 50% Roadmap

## Completed (50%)
- **Database Schema & Seeding (`config/schema.sql`)**: Tables for `roles`, `users`, `categories` (all 13 auto parts categories), `products` (41 seeded items with PHP pricing), `sales`, `sale_items`, `stock_adjustments`, and `activity_log`.
- **Authentication & RBAC (`api/auth.php`, `api/session.php`, `api/logout.php`, `config/functions.php`)**: Session-based login with `password_verify` and Role-Based Access Control for `admin`, `cashier`, and `inventory_manager`.
- **Public Storefront (`index.html`)**: Responsive landing page showcasing MGS Auto Supply and the 13 product categories.
- **Admin Dashboard (`admin/dashboard.html`, `api/dashboard.php`)**: Real-time summary cards (today's sales, monthly sales, total products, transactions, low stock alerts), 7-day sales chart, top products chart, low stock table, and activity log.
- **Product Management & Auto Background Removal (`admin/products.html`, `api/products.php`)**: Search, category filter, pagination, add/edit/soft-delete products, and automatic image background removal + PNG formatting on upload.
- **Point of Sale (`admin/pos.html`, `api/sales.php`)**: Category tabs, search, cart management, discount calculation, cash/card payment, and automatic real-time stock deduction.
- **User Management (`admin/users.html`, `api/users.php`)**: Admin-only user creation, editing, role assignment, and active/inactive status toggle.
- **Responsive UI (`assets/css/style.css`, `assets/js/app.js`, `assets/js/sidebar.js`)**: Mobile-friendly sidebar drawer, fluid grids, and auto-stretching tables/cards across desktop, tablet, and mobile.

---

## Remaining 50% Roadmap

### Phase 1: Printable Receipts & Sales History (15%)
- Printable thermal/A4 receipt modal after checkout in `admin/pos.html`
- Sales History & Transaction Lookup page (`admin/sales.html`) with date filters and invoice search
- Void / Return transaction workflow (admin authorization + automatic stock restoration)

### Phase 2: Stock Adjustments & Inventory Logs (15%)
- Stock Adjustment page (`admin/inventory.html` + `api/inventory.php`) for restocking, damaged items, returns, and physical count corrections
- Automated low-stock notification badge in the topbar
- Stock movement history per product

### Phase 3: Automated Reports & Export (10%)
- Daily, Weekly, and Monthly Sales & Inventory Reports page (`admin/reports.html` + `api/reports.php`)
- Export reports to CSV / PDF for management review
- Profit margin analysis (Selling Price vs. Cost Price)

### Phase 4: Storefront Catalog & Security Hardening (10%)
- Public live product catalog view on `index.html` (read-only stock availability and pricing without online ordering)
- CSRF token protection on forms and API endpoints
- Password change / profile settings page for logged-in staff
