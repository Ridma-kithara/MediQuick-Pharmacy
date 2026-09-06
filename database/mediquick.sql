-- =====================================================================
-- MediQuick Pharmacy - Database Schema
-- =====================================================================

CREATE DATABASE IF NOT EXISTS mediquick_db;
USE mediquick_db;

DROP TABLE IF EXISTS order_items;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS prescriptions;
DROP TABLE IF EXISTS inquiries;
DROP TABLE IF EXISTS products;
DROP TABLE IF EXISTS users;

-- ---------------------------------------------------------------------
-- Table: users  (customer / staff / admin)
-- ---------------------------------------------------------------------
CREATE TABLE users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(20) DEFAULT NULL,
    address TEXT DEFAULT NULL,
    role ENUM('customer','staff','admin') NOT NULL DEFAULT 'customer',
    verification_code VARCHAR(6) DEFAULT NULL,
    code_expiry DATETIME DEFAULT NULL,
    is_verified TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Demo accounts
-- admin@mediquick.lk / admin123
-- staff@mediquick.lk / staff123
INSERT INTO users (full_name, email, password, role, is_verified) VALUES
('System Admin', 'admin@mediquick.lk', '$2y$10$TvkZN6fboy.dXftT.4E3JOYQ5EWHDRk2.C.aUthXaumjqhvdTSaq2', 'admin', 1),
('Pharmacy Staff', 'staff@mediquick.lk', '$2y$10$mN/aXohdR/vH0.vXucorxeJ0HAWHwevFPR02cSFgembZ8Y/Qw00W6', 'staff', 1);

-- ---------------------------------------------------------------------
-- Table: products
-- ---------------------------------------------------------------------
CREATE TABLE products (
    product_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    category VARCHAR(80) NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    stock INT NOT NULL DEFAULT 100,
    description TEXT,
    image VARCHAR(255) DEFAULT NULL,
    requires_prescription TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO products (name, category, price, stock, description, image, requires_prescription) VALUES
('Paracetamol 500mg (20 tablets)', 'Over-the-counter', 250.00, 120, 'For fever and mild to moderate pain relief.', 'assets/uploads/products/paracetamol.svg', 0),
('Amoxicillin 250mg (10 capsules)', 'Prescription', 480.00, 60, 'Antibiotic used to treat bacterial infections.', 'assets/uploads/products/amoxicillin.svg', 1),
('Vitamin C 1000mg (30 tablets)', 'Wellness', 890.00, 8, 'Supports immune system and overall health.', 'assets/uploads/products/vitaminc.svg', 0),
('Omeprazole 20mg (14 capsules)', 'Prescription', 650.00, 40, 'Reduces stomach acid, treats heartburn and ulcers.', 'assets/uploads/products/omeprazole.svg', 1),
('Cetirizine 10mg (10 tablets)', 'Over-the-counter', 180.00, 150, 'Relieves allergy symptoms like sneezing and runny nose.', 'assets/uploads/products/cetirizine.svg', 0),
('Digital Thermometer', 'Personal Care', 750.00, 5, 'Fast, accurate underarm/oral temperature reading.', 'assets/uploads/products/thermometer.svg', 0),
('Cough Syrup 100ml', 'Over-the-counter', 320.00, 90, 'Relieves dry and chesty cough.', 'assets/uploads/products/cough.svg', 0),
('Ibuprofen 400mg (20 tablets)', 'Over-the-counter', 280.00, 0, 'Pain relief and anti-inflammatory.', 'assets/uploads/products/ibuprofen.svg', 0),
('Metformin 500mg (30 tablets)', 'Prescription', 420.00, 55, 'Helps control blood sugar in type 2 diabetes.', 'assets/uploads/products/metformin.svg', 1),
('Hand Sanitizer 500ml', 'Personal Care', 450.00, 3, 'Alcohol-based hand sanitizer for hygiene.', 'assets/uploads/products/sanitizer.svg', 0);

-- ---------------------------------------------------------------------
-- Table: prescriptions
-- ---------------------------------------------------------------------
CREATE TABLE prescriptions (
    prescription_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    file_path VARCHAR(255) NOT NULL,
    notes VARCHAR(255) DEFAULT NULL,
    status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
    reviewed_by INT DEFAULT NULL,
    uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
);

-- ---------------------------------------------------------------------
-- Table: orders / order_items
-- ---------------------------------------------------------------------
CREATE TABLE orders (
    order_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    total_amount DECIMAL(10,2) NOT NULL,
    payment_method VARCHAR(40) NOT NULL DEFAULT 'card',
    delivery_address TEXT,
    prescription_id INT DEFAULT NULL,
    status ENUM('pending','approved','processing','completed','cancelled') NOT NULL DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (prescription_id) REFERENCES prescriptions(prescription_id) ON DELETE SET NULL
);

CREATE TABLE order_items (
    order_item_id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(order_id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(product_id)
);

-- ---------------------------------------------------------------------
-- Table: inquiries
-- ---------------------------------------------------------------------
CREATE TABLE inquiries (
    inquiry_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT DEFAULT NULL,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL,
    subject VARCHAR(150) DEFAULT NULL,
    message TEXT NOT NULL,
    status ENUM('open','responded') NOT NULL DEFAULT 'open',
    reply TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE SET NULL
);
