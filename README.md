# MGS Auto Supply: A Web-Based POS and Inventory Management System for Sales and Stocks Monitoring

A web-based Point of Sale (POS) and inventory management system for MGS Auto Supply, an auto parts retail store. The system helps staff process sales, monitor stock levels, manage products, and track user activity in one place.

## Features

- **Role-Based Access Control (RBAC):** Separate access for Admin, Cashier, and Inventory Manager.
- **Dashboard:** Summary cards for today's sales, monthly sales, total products, transactions, and low-stock alerts, with a 7-day sales chart, top products chart, sales history, and activity log.
- **Sales History:** Admin can view recent sales, print a receipt for any sale, download the sales list as CSV, and delete a sale (stock is returned to inventory).
- **Point of Sale (POS):** Category tabs, product search, cart management, discount calculation, cash-only payment, and automatic stock deduction.
- **Thermal Receipts:** Official receipt is generated after each sale and printed on a thermal printer (80mm).
- **Low-Stock Warning:** A popup appears in the POS when a product added to the cart reaches or falls below its reorder level.
- **Product Management:** Add, edit, and soft-delete products with auto-generated SKU, category management, and automatic background removal for product images (PNG/JPG).
- **Inventory Monitoring:** Stock quantity and reorder level tracking with low-stock alerts on the dashboard and in the POS.
- **User Management:** Admin can create, edit, assign roles to, and activate or deactivate users.
- **Activity Logging:** Records user actions such as login and logout.
- **Responsive Design:** Works on desktop, tablet, and mobile devices.

## Technologies Used

- HTML, CSS, JavaScript
- PHP
- MySQL
- XAMPP (Apache and MySQL Server)
- Visual Studio Code

## Project Structure

```
AutoSupply/
├── admin/          
├── api/            
├── assets/         
├── config/         
├── pages/          
├── index.html      
└── ROADMAP.md
└── README.md      
```

## Requirements

- XAMPP (or any Apache, PHP 8+, and MySQL environment)
- A web browser (Google Chrome recommended)

## Installation and Setup

1. Copy the `AutoSupply` folder into the `htdocs` folder of XAMPP.
   - Windows: `C:\xampp\htdocs\AutoSupply`
   - macOS: `/Applications/XAMPP/xamppfiles/htdocs/AutoSupply`
2. Open the XAMPP Control Panel and start **Apache** and **MySQL**.
3. Open phpMyAdmin at `http://localhost/phpmyadmin`.
4. Import the database by opening the `config/schema.sql` file and running it. This creates the `mgs_auto_supply` database, tables, default roles, users, categories, and products.
5. Check the database settings in `config/database.php`:
   ```php
   $host = 'localhost';
   $dbname = 'mgs_auto_supply';
   $username = 'root';
   $password = '';
   ```
   Change `$password` if your MySQL root account has a password.

## Running the System

| Page | Local Link |
|---|---|
| Public Landing Page | http://localhost/AutoSupply/ |
| Staff Login | http://localhost/AutoSupply/pages/login.html |
| Admin Dashboard | http://localhost/AutoSupply/admin/dashboard.html |
| Point of Sale | http://localhost/AutoSupply/admin/pos.html |
| Products | http://localhost/AutoSupply/admin/products.html |
| Users | http://localhost/AutoSupply/admin/users.html |

## Default Accounts

| Role | Username | Password | Full Name |
|---|---|---|---|
| Admin | `admin` | `[admin123]` | Akira Santos|
| Cashier | `cashier1` | `[admin123]` | James Pascual |
| Inventory Manager | `inventory1` | `[admin123]` | Relos Reyes |

> **Note:** Change these default passwords before using the system in production.

## Development Status

The system is currently at the **50% milestone**. Completed features include the database, authentication and RBAC, public landing page, admin dashboard, product management with background removal, POS with cash-only payment, thermal receipts, low-stock warnings, sales history with print, CSV download, and delete, user management, and responsive UI.

Planned features for the remaining 50% include void and return transactions, stock adjustment logs, reports with CSV and PDF export, profit margin analysis, public product catalog, CSRF protection, and password change settings. See [ROADMAP.md](ROADMAP.md) for details.

## Troubleshooting

- **Connection failed:** Make sure MySQL is running in XAMPP and the password in `config/database.php` is correct.
- **Blank page or HTTP 500:** Check the Apache error log in the XAMPP control panel.
- **Images not uploading:** Make sure the upload folder is writable and the file is PNG or JPG.
- **Receipt does not print:** Allow pop-ups for `localhost` in the browser, and select the thermal printer in the print dialog with margins set to none.
- **Pay button stays disabled:** Add at least one product to the cart first.

## Author

Developed by **[Aki, Relos, James]** for MGS Auto Supply.