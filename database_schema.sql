-- Create database
CREATE DATABASE IF NOT EXISTS unibaazar;
USE unibaazar;

-- 1. USERS
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL,
    password VARCHAR(255) NOT NULL
);

-- 2. ADMIN
CREATE TABLE IF NOT EXISTS admin (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50),
    password VARCHAR(255)
);

-- Insert default admin
INSERT INTO admin (username, password) VALUES ('admin', 'admin123');

-- 3. BUYER
CREATE TABLE IF NOT EXISTS Buyer (
    buyer_id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    phone VARCHAR(20),
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 4. CATEGORIES
CREATE TABLE IF NOT EXISTS categories(
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100)
);

-- Insert some default categories based on the report
INSERT INTO categories (name) VALUES ('Books & Notes'), ('Electronics'), ('Clothing'), ('Dorm Essentials');

-- 5. PRODUCTS
CREATE TABLE IF NOT EXISTS products(
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    category_id INT,
    title VARCHAR(255),
    description TEXT,
    price DECIMAL(10,2),
    condition_type VARCHAR(50),
    image VARCHAR(255),
    location VARCHAR(255),
    item_type ENUM('SELL','DONATE','EXCHANGE'),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY(user_id) REFERENCES users(id),
    FOREIGN KEY(category_id) REFERENCES categories(id)
);

-- 6. LEADERBOARD
CREATE TABLE IF NOT EXISTS leaderboard(
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    items_saved INT DEFAULT 0,
    FOREIGN KEY(user_id) REFERENCES users(id)
);

-- 7. CART
CREATE TABLE IF NOT EXISTS cart (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    product_id INT,
    quantity INT DEFAULT 1
);

-- 8. WISHLIST
CREATE TABLE IF NOT EXISTS wishlist(
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    product_id INT,
    FOREIGN KEY(user_id) REFERENCES users(id),
    FOREIGN KEY(product_id) REFERENCES products(id)
);

-- 9. ORDERS
CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_code VARCHAR(20),
    user_id INT,
    order_date DATETIME DEFAULT CURRENT_TIMESTAMP,
    total DECIMAL(10,2)
);

-- 10. ORDER ITEMS
CREATE TABLE IF NOT EXISTS order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT,
    product_name VARCHAR(100),
    price DECIMAL(10,2)
);

-- 11. PAYMENT
CREATE TABLE IF NOT EXISTS Payment (
    payment_id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    buyer_id INT NOT NULL,
    payment_method VARCHAR(50) NOT NULL, 
    payment_status VARCHAR(50) DEFAULT 'Pending',
    amount_paid DECIMAL(10,2) NOT NULL,
    payment_date DATETIME DEFAULT CURRENT_TIMESTAMP,
    transaction_ref VARCHAR(100),
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
);