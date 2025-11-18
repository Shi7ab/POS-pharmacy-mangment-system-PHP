-- ================================================
-- 1) USERS TABLE
-- ================================================
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) NOT NULL,
    password VARCHAR(255) NOT NULL,
    role VARCHAR(50) DEFAULT 'cashier',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Dummy Admin
INSERT INTO users (username, password, role)
VALUES ('admin', 'admin123', 'admin');



-- ================================================
-- 2) PRODUCTS TABLE
-- ================================================
CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    quantity INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);



-- ================================================
-- 3) SHIFTS TABLE
-- ================================================
CREATE TABLE shifts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    start_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    end_time TIMESTAMP NULL,
    status ENUM('open','closed') DEFAULT 'open',

    FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE CASCADE ON UPDATE CASCADE
);



-- ================================================
-- 4) SALES TABLE
-- ================================================
CREATE TABLE sales (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    shift_id INT NOT NULL,
    total DECIMAL(10,2) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE CASCADE ON UPDATE CASCADE,

    FOREIGN KEY (shift_id) REFERENCES shifts(id)
        ON DELETE CASCADE ON UPDATE CASCADE
);



-- ================================================
-- 5) SALE ITEMS TABLE
-- ================================================
CREATE TABLE sale_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sale_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    price DECIMAL(10,2) NOT NULL,
    subtotal DECIMAL(10,2) NOT NULL,

    FOREIGN KEY (sale_id) REFERENCES sales(id)
        ON DELETE CASCADE ON UPDATE CASCADE,

    FOREIGN KEY (product_id) REFERENCES products(id)
        ON DELETE CASCADE ON UPDATE CASCADE
);



-- ================================================
-- 6) INVOICES TABLE
-- ================================================
CREATE TABLE invoices (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sale_id INT NOT NULL UNIQUE,
    invoice_number VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (sale_id) REFERENCES sales(id)
        ON DELETE CASCADE ON UPDATE CASCADE
);



-- ================================================
-- 7) TRIGGERS (اختياري لكن مهم)
-- ================================================

-- خصم الكمية من المخزون بعد إضافة العنصر
DELIMITER //
CREATE TRIGGER reduce_stock_after_sale_item
AFTER INSERT ON sale_items
FOR EACH ROW
BEGIN
    UPDATE products
    SET quantity = quantity - NEW.quantity
    WHERE id = NEW.product_id;
END//
DELIMITER ;


-- تحديث total في جدول sales تلقائياً
DELIMITER //
CREATE TRIGGER update_sale_total
AFTER INSERT ON sale_items
FOR EACH ROW
BEGIN
    UPDATE sales
    SET total = total + NEW.subtotal
    WHERE id = NEW.sale_id;
END//
DELIMITER ;