<?php
require 'db.php';

try {
    // Create sellers table
    $conn->exec("CREATE TABLE IF NOT EXISTS canteen_sellers (
        id INT AUTO_INCREMENT PRIMARY KEY,
        seller_id VARCHAR(50) UNIQUE NOT NULL,
        store_name VARCHAR(100) NOT NULL,
        password VARCHAR(255) NOT NULL,
        description TEXT,
        phone VARCHAR(20),
        email VARCHAR(100),
        is_active BOOLEAN DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )");
    
    // Create seller products table
    $conn->exec("CREATE TABLE IF NOT EXISTS canteen_seller_products (
        id INT AUTO_INCREMENT PRIMARY KEY,
        seller_id VARCHAR(50) NOT NULL,
        product_name VARCHAR(100) NOT NULL,
        description TEXT,
        price DECIMAL(8,2) NOT NULL,
        quantity_available INT DEFAULT 0,
        image_path VARCHAR(255),
        category VARCHAR(50),
        is_available BOOLEAN DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (seller_id) REFERENCES canteen_sellers(seller_id) ON DELETE CASCADE,
        INDEX(seller_id, created_at)
    )");
    
    // Create seller orders table
    $conn->exec("CREATE TABLE IF NOT EXISTS canteen_seller_orders (
        id INT AUTO_INCREMENT PRIMARY KEY,
        seller_id VARCHAR(50) NOT NULL,
        student_id VARCHAR(50),
        product_id INT NOT NULL,
        product_name VARCHAR(100) NOT NULL,
        quantity INT NOT NULL,
        price DECIMAL(8,2) NOT NULL,
        total DECIMAL(8,2) NOT NULL,
        status VARCHAR(20) DEFAULT 'pending',
        order_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        completed_date TIMESTAMP NULL,
        FOREIGN KEY (seller_id) REFERENCES canteen_sellers(seller_id) ON DELETE CASCADE,
        FOREIGN KEY (product_id) REFERENCES canteen_seller_products(id) ON DELETE CASCADE,
        INDEX(seller_id, order_date),
        INDEX(student_id, order_date)
    )");
    
    echo json_encode(['success' => true, 'message' => 'Seller tables created successfully']);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
