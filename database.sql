CREATE TABLE IF NOT EXISTS admin_users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    description TEXT,
    price DECIMAL(10,2) NOT NULL,
    image VARCHAR(255) NOT NULL,
    category_id INT NOT NULL,
    quantity INT NOT NULL DEFAULT 0,
    hot_deal TINYINT(1) NOT NULL DEFAULT 0,
    discount_percent INT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS product_sizes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    size VARCHAR(50) NOT NULL,
    quantity INT NOT NULL DEFAULT 0,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO admin_users (username, email, password) VALUES
('admin', 'admin@example.com', '$2y$10$aXHwuzf6dD.pzamFHpFxZuqFVc9ZtiMtpyZco5mBekZrVZIKoqa3S');

INSERT INTO categories (name, description) VALUES
('Electronics', 'Gadgets, devices, and electronic accessories'),
('Clothing', 'Apparel, fashion wear, and accessories'),
('Home and Kitchen', 'Furniture, kitchen tools, and home decor'),
('Books', 'Fiction, non-fiction, and educational books');

INSERT INTO products (title, description, price, image, category_id, quantity) VALUES
('Wireless Bluetooth Headphones', 'High-quality wireless headphones with noise cancellation and 20-hour battery life.', 49.99, 'sample-1.jpg', 1, 50),
('Smart Watch', 'Feature-packed smartwatch with heart rate monitor, GPS, and notifications.', 89.99, 'sample-2.jpg', 1, 30),
('Mens Classic T-Shirt', 'Comfortable 100 percent cotton t-shirt available in multiple colors.', 19.99, 'sample-3.jpg', 2, 100),
('Womens Running Shoes', 'Lightweight and breathable running shoes with cushioned sole.', 59.99, 'sample-4.jpg', 2, 40),
('Non-Stick Cooking Pan Set', 'Set of 3 non-stick frying pans with ergonomic handles.', 39.99, 'sample-5.jpg', 3, 25),
('LED Desk Lamp', 'Adjustable LED desk lamp with multiple brightness levels and USB charging port.', 29.99, 'sample-6.jpg', 3, 60),
('The Art of Programming', 'A comprehensive guide to modern software development practices.', 34.99, 'sample-7.jpg', 4, 15),
('Cookbook - 100 Easy Recipes', 'Quick and delicious recipes for busy professionals and families.', 24.99, 'sample-8.jpg', 4, 20);
