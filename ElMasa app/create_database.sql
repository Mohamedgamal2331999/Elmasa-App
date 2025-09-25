CREATE DATABASE IF NOT EXISTS elmasa;
USE elmasa;

CREATE TABLE IF NOT EXISTS user (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(150) UNIQUE NOT NULL,
    password VARCHAR(150) NOT NULL,
    role VARCHAR(50) NOT NULL
);

CREATE TABLE IF NOT EXISTS `order` (
    id INT AUTO_INCREMENT PRIMARY KEY,
    details TEXT NOT NULL,
    order_type VARCHAR(10) NOT NULL DEFAULT 'in',
    date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    product_name VARCHAR(150) NOT NULL,
    size VARCHAR(50),
    product_photo VARCHAR(150),
    quantity INT NOT NULL DEFAULT 0,
    available_balance INT NOT NULL DEFAULT 0,
    user_id INT NOT NULL,
    FOREIGN KEY (user_id) REFERENCES user(id)
);

CREATE TABLE IF NOT EXISTS production (
    id INT AUTO_INCREMENT PRIMARY KEY,
    details TEXT NOT NULL,
    date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    product_name VARCHAR(150) NOT NULL,
    size VARCHAR(50) NOT NULL,
    packing VARCHAR(50),
    product_photo VARCHAR(150),
    quantity INT NOT NULL DEFAULT 0,
    broken_quantity INT NOT NULL DEFAULT 0,
    available_balance INT NOT NULL DEFAULT 0,
    user_id INT NOT NULL,
    FOREIGN KEY (user_id) REFERENCES user(id)
);

CREATE TABLE IF NOT EXISTS inventory (
    id INT AUTO_INCREMENT PRIMARY KEY,
    item_type VARCHAR(50) NOT NULL,
    quantity INT NOT NULL,
    packing VARCHAR(50),
    action VARCHAR(10) NOT NULL,
    image_filename VARCHAR(150),
    date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    product_name VARCHAR(150) NOT NULL,
    size VARCHAR(50) NOT NULL,
    broken_quantity INT NOT NULL DEFAULT 0,
    available_balance INT NOT NULL DEFAULT 0,
    user_id INT NOT NULL,
    FOREIGN KEY (user_id) REFERENCES user(id)
);

INSERT INTO user (username, password, role) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin'),
('Ahmed', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'orders'),
('Ashraf', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'production'),
('Mohammed', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'inventory');
