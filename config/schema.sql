CREATE DATABASE IF NOT EXISTS mgs_auto_supply;
USE mgs_auto_supply;

DROP TABLE IF EXISTS activity_log;
DROP TABLE IF EXISTS stock_adjustments;
DROP TABLE IF EXISTS sale_items;
DROP TABLE IF EXISTS sales;
DROP TABLE IF EXISTS products;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS roles;

CREATE TABLE roles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    role_name VARCHAR(50) NOT NULL UNIQUE,
    description VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100),
    role_id INT NOT NULL,
    is_active TINYINT(1) DEFAULT 1,
    last_login DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (role_id) REFERENCES roles(id)
);

CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(100) NOT NULL UNIQUE,
    description TEXT,
    icon VARCHAR(50),
    sort_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sku VARCHAR(50) NOT NULL UNIQUE,
    name VARCHAR(200) NOT NULL,
    description TEXT,
    category_id INT NOT NULL,
    price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    cost_price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    stock_quantity INT NOT NULL DEFAULT 0,
    reorder_level INT NOT NULL DEFAULT 5,
    image_path VARCHAR(255),
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id)
);

CREATE TABLE sales (
    id INT AUTO_INCREMENT PRIMARY KEY,
    invoice_number VARCHAR(50) NOT NULL UNIQUE,
    user_id INT NOT NULL,
    subtotal DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    discount_percent DECIMAL(5,2) DEFAULT 0.00,
    discount_amount DECIMAL(10,2) DEFAULT 0.00,
    tax_amount DECIMAL(10,2) DEFAULT 0.00,
    total_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    amount_paid DECIMAL(10,2) DEFAULT 0.00,
    change_amount DECIMAL(10,2) DEFAULT 0.00,
    payment_method ENUM('cash','card') DEFAULT 'cash',
    status ENUM('completed','voided','pending') DEFAULT 'completed',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

CREATE TABLE sale_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sale_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL,
    unit_price DECIMAL(10,2) NOT NULL,
    total_price DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (sale_id) REFERENCES sales(id),
    FOREIGN KEY (product_id) REFERENCES products(id)
);

CREATE TABLE stock_adjustments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    user_id INT NOT NULL,
    adjustment_type ENUM('restock','damaged','returned','correction') NOT NULL,
    quantity INT NOT NULL,
    reason TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id),
    FOREIGN KEY (user_id) REFERENCES users(id)
);

CREATE TABLE activity_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    action VARCHAR(100) NOT NULL,
    details TEXT,
    ip_address VARCHAR(45),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

INSERT INTO roles (role_name, description) VALUES
('admin', 'Full system access including user management and reports'),
('cashier', 'POS access, basic inventory viewing'),
('inventory_manager', 'Inventory management, stock adjustments, product management');

INSERT INTO users (username, password, full_name, email, role_id) VALUES
('admin', '$2y$10$ZDuMAUDhOHrQr9CZPumL/ORVG3dqjomWcHS7ux/eIEFKNbkeXeSZO', 'System Administrator', 'admin@mgsautosupply.com', 1),
('cashier1', '$2y$10$ZDuMAUDhOHrQr9CZPumL/ORVG3dqjomWcHS7ux/eIEFKNbkeXeSZO', 'Maria Santos', 'maria@mgsautosupply.com', 2),
('inventory1', '$2y$10$ZDuMAUDhOHrQr9CZPumL/ORVG3dqjomWcHS7ux/eIEFKNbkeXeSZO', 'Juan Reyes', 'juan@mgsautosupply.com', 3);

INSERT INTO categories (name, slug, description, icon, sort_order) VALUES
('Oil Filters', 'oil-filters', 'Engine oil filters for various vehicle makes and models', 'fa-oil-can', 1),
('Fuel Filters', 'fuel-filters', 'Fuel filtration systems and replacement filters', 'fa-gas-pump', 2),
('Spark Plugs & Ignition Coils', 'spark-plugs-ignition-coils', 'Spark plugs and ignition coil assemblies', 'fa-bolt', 3),
('Serpentine Belts', 'serpentine-belts', 'Drive belts and serpentine belt assemblies', 'fa-cogs', 4),
('Brake Pads', 'brake-pads', 'Front and rear brake pad sets', 'fa-compact-disc', 5),
('Brake Rotors', 'brake-rotors', 'Disc brake rotors and drums', 'fa-circle-notch', 6),
('Brake Calipers, Wheel Cylinders & Master Cylinders', 'brake-calipers-cylinders', 'Hydraulic brake system components', 'fa-tools', 7),
('Car Batteries', 'car-batteries', 'Automotive batteries for all vehicle types', 'fa-car-battery', 8),
('Sensors', 'sensors', 'Vehicle sensors including O2, MAP, and crankshaft sensors', 'fa-microchip', 9),
('Fuses & Switches', 'fuses-switches', 'Electrical fuses, relays, and switches', 'fa-plug', 10),
('Bulbs & Lamps', 'bulbs-lamps', 'Headlights, tail lights, and interior bulbs', 'fa-lightbulb', 11),
('Shock Absorbers', 'shock-absorbers', 'Suspension shock absorbers and struts', 'fa-arrows-alt-v', 12),
('Control Arms', 'control-arms', 'Suspension control arms and bushings', 'fa-project-diagram', 13);

INSERT INTO products (sku, name, description, category_id, price, cost_price, stock_quantity, reorder_level) VALUES
('OIL-001', 'Denso Oil Filter DXE-1007', 'High-performance oil filter for Toyota Vios/Innova', 1, 285.00, 180.00, 45, 10),
('OIL-002', 'Fleetguard Oil Filter LF3345', 'Heavy-duty oil filter for diesel engines', 1, 420.00, 270.00, 30, 8),
('OIL-003', 'Sakura Oil Filter C-1109', 'Standard oil filter for Honda City/Civic', 1, 195.00, 120.00, 60, 15),
('OIL-004', 'Vic Oil Filter C-110', 'Premium oil filter for Mitsubishi Montero/Strada', 1, 350.00, 220.00, 25, 8),
('FUEL-001', 'Denso Fuel Filter 186100-5490', 'Inline fuel filter for Toyota vehicles', 2, 380.00, 240.00, 35, 10),
('FUEL-002', 'Fleetguard Fuel Filter FF5052', 'Diesel fuel filter for Isuzu trucks', 2, 520.00, 340.00, 20, 5),
('FUEL-003', 'Sakura Fuel Filter FC-1104', 'Universal fuel filter for gasoline engines', 2, 265.00, 160.00, 40, 10),
('SPK-001', 'NGK Spark Plug BKR6E-11', 'Standard spark plug for Toyota/Honda', 3, 145.00, 85.00, 100, 20),
('SPK-002', 'Denso Iridium Spark Plug IK20TT', 'Long-life iridium spark plug', 3, 485.00, 310.00, 50, 10),
('SPK-003', 'Bosch Ignition Coil 0221504029', 'Direct ignition coil for Hyundai/Kia', 3, 1850.00, 1200.00, 15, 5),
('SPK-004', 'NGK Ignition Coil U5055', 'Pencil-type ignition coil for Ford', 3, 2200.00, 1450.00, 12, 4),
('BELT-001', 'Gates Serpentine Belt K060923', 'Multi-rib serpentine belt for Toyota Innova', 4, 680.00, 430.00, 20, 5),
('BELT-002', 'Bando Serpentine Belt 6PK2135', 'OEM replacement belt for Honda CR-V', 4, 550.00, 350.00, 25, 5),
('BELT-003', 'Continental Serpentine Belt 6PK1880', 'Premium serpentine belt for Mitsubishi', 4, 720.00, 460.00, 18, 5),
('BRK-001', 'Bendix Brake Pad DB1252', 'Front brake pads for Toyota Vios 2014-2023', 5, 950.00, 600.00, 30, 8),
('BRK-002', 'TRW Brake Pad GDB3242', 'Premium ceramic front brake pads for Honda City', 5, 1150.00, 740.00, 25, 6),
('BRK-003', 'Akebono Brake Pad AN-732WK', 'Ultra-premium ceramic pads for Montero Sport', 5, 1680.00, 1100.00, 15, 4),
('ROT-001', 'Brembo Brake Rotor 09.5745.10', 'Ventilated front rotor for Toyota Innova', 6, 2450.00, 1600.00, 10, 3),
('ROT-002', 'TRW Brake Rotor DF4113', 'Standard front rotor for Honda Civic', 6, 1850.00, 1200.00, 12, 4),
('ROT-003', 'DBA Brake Rotor DBA2020', 'Slotted performance rotor for Mitsubishi', 6, 3200.00, 2100.00, 8, 3),
('CAL-001', 'TRW Brake Caliper BHN318', 'Front brake caliper for Toyota Vios', 7, 3800.00, 2500.00, 6, 2),
('CAL-002', 'Aisin Wheel Cylinder WCT-002', 'Rear wheel cylinder for Toyota Avanza', 7, 850.00, 540.00, 18, 5),
('CAL-003', 'Aisin Master Cylinder BMT-215', 'Brake master cylinder for Mitsubishi L300', 7, 4200.00, 2800.00, 5, 2),
('BAT-001', 'Motolite Gold MF NS60', 'Maintenance-free battery 45Ah for sedans', 8, 4500.00, 3000.00, 15, 4),
('BAT-002', 'Amaron Hi-Life MF NS70', 'High-performance battery 65Ah for SUVs', 8, 5800.00, 3900.00, 10, 3),
('BAT-003', 'Panasonic MF Battery 46B24L', 'Standard maintenance-free battery for compact cars', 8, 3800.00, 2500.00, 20, 5),
('SEN-001', 'Denso O2 Sensor DOX-0109', 'Upstream oxygen sensor for Toyota engines', 9, 2200.00, 1400.00, 12, 3),
('SEN-002', 'Bosch MAP Sensor 0261230099', 'Manifold absolute pressure sensor for Honda', 9, 1650.00, 1050.00, 10, 3),
('SEN-003', 'Delphi Crankshaft Sensor SS10888', 'Crankshaft position sensor for Mitsubishi', 9, 1900.00, 1230.00, 8, 3),
('FUS-001', 'Hella Standard Fuse Kit 30pc', 'Assorted blade fuse kit 5A-30A', 10, 285.00, 170.00, 50, 15),
('FUS-002', 'Hella Relay 4-Pin 12V 40A', 'Standard automotive relay', 10, 180.00, 105.00, 40, 10),
('FUS-003', 'Universal Ignition Switch', 'Standard key ignition switch assembly', 10, 650.00, 400.00, 15, 5),
('BLB-001', 'Philips H4 Halogen Bulb 12V 60/55W', 'Standard headlight bulb pair', 11, 450.00, 280.00, 35, 10),
('BLB-002', 'Osram H7 Night Breaker 12V 55W', 'Premium bright headlight bulb pair', 11, 780.00, 500.00, 25, 8),
('BLB-003', 'LED T10 W5W Interior Bulb 10pc', 'Interior and indicator LED bulb pack', 11, 320.00, 180.00, 60, 15),
('SHK-001', 'KYB Excel-G Shock Absorber 341252', 'Front gas shock for Toyota Vios', 12, 2800.00, 1800.00, 10, 3),
('SHK-002', 'Monroe OESpectrum Shock 37207', 'Rear shock absorber for Honda City', 12, 2200.00, 1420.00, 12, 4),
('SHK-003', 'Bilstein B4 Shock Absorber', 'Premium OE replacement for Mitsubishi Montero', 12, 4500.00, 3000.00, 6, 2),
('CTL-001', 'Moog Front Lower Control Arm RK620325', 'Front lower control arm for Toyota Innova', 13, 3500.00, 2300.00, 8, 3),
('CTL-002', 'TRW Control Arm JTC1297', 'Front control arm for Honda CR-V', 13, 2900.00, 1900.00, 10, 3),
('CTL-003', 'Lemforder Control Arm 2580601', 'Premium front control arm for Mitsubishi Strada', 13, 3800.00, 2500.00, 6, 2);
