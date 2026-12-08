<?php
require 'db.php';
header('Content-Type: application/json');

$action = $_GET['action'] ?? '';

try {
    if ($action === 'get_sellers') {
        getSellers($conn);
    }
    elseif ($action === 'get_seller_products') {
        getSellerProducts($conn, $_GET['seller_id'] ?? '');
    }
    elseif ($action === 'place_order') {
        placeOrder($conn, $_POST);
    }
    elseif ($action === 'get_student_orders') {
        getStudentOrders($conn, $_GET['student_id'] ?? '');
    }
    else {
        echo json_encode(['error' => 'Invalid action']);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}

function getSellers($conn) {
    try {
        $stmt = $conn->prepare("
            SELECT seller_id, store_name, description, phone, email
            FROM canteen_sellers
            WHERE is_active = 1
            ORDER BY store_name ASC
        ");
        $stmt->execute();
        $sellers = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode(['sellers' => $sellers]);
    } catch (Exception $e) {
        echo json_encode(['sellers' => [], 'error' => $e->getMessage()]);
    }
}

function getSellerProducts($conn, $seller_id) {
    if (empty($seller_id)) {
        http_response_code(400);
        echo json_encode(['error' => 'Seller ID required']);
        return;
    }
    
    try {
        $stmt = $conn->prepare("
            SELECT id, product_name, description, price, quantity_available, image_path, category
            FROM canteen_seller_products
            WHERE seller_id = ? AND is_available = 1 AND quantity_available > 0
            ORDER BY category ASC, product_name ASC
        ");
        $stmt->execute([$seller_id]);
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Group by category
        $grouped = [];
        foreach ($products as $product) {
            $cat = $product['category'] ?? 'Other';
            if (!isset($grouped[$cat])) {
                $grouped[$cat] = [];
            }
            $grouped[$cat][] = $product;
        }
        
        echo json_encode(['products' => $grouped]);
    } catch (Exception $e) {
        echo json_encode(['products' => [], 'error' => $e->getMessage()]);
    }
}

function placeOrder($conn, $data) {
    $student_id = $data['student_id'] ?? '';
    $seller_id = $data['seller_id'] ?? '';
    $product_id = intval($data['product_id'] ?? 0);
    $quantity = intval($data['quantity'] ?? 0);
    
    if (empty($student_id) || empty($seller_id) || $product_id <= 0 || $quantity <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid order data']);
        return;
    }
    
    try {
        // Get product details
        $stmt = $conn->prepare("
            SELECT product_name, price, quantity_available
            FROM canteen_seller_products
            WHERE id = ? AND seller_id = ?
        ");
        $stmt->execute([$product_id, $seller_id]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$product) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Product not found']);
            return;
        }
        
        if ($product['quantity_available'] < $quantity) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Insufficient stock']);
            return;
        }
        
        // Calculate total
        $total = $product['price'] * $quantity;
        
        // Insert order
        $stmt = $conn->prepare("
            INSERT INTO canteen_seller_orders 
            (seller_id, student_id, product_id, product_name, quantity, price, total)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([$seller_id, $student_id, $product_id, $product['product_name'], $quantity, $product['price'], $total]);
        
        // Update product quantity
        $updateStmt = $conn->prepare("
            UPDATE canteen_seller_products
            SET quantity_available = quantity_available - ?
            WHERE id = ?
        ");
        $updateStmt->execute([$quantity, $product_id]);
        
        echo json_encode([
            'success' => true,
            'message' => 'Order placed successfully',
            'order_id' => $conn->lastInsertId(),
            'total' => $total
        ]);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function getStudentOrders($conn, $student_id) {
    if (empty($student_id)) {
        http_response_code(400);
        echo json_encode(['error' => 'Student ID required']);
        return;
    }
    
    try {
        $stmt = $conn->prepare("
            SELECT id, seller_id, product_name, quantity, price, total, status, order_date, completed_date
            FROM canteen_seller_orders
            WHERE student_id = ?
            ORDER BY order_date DESC
            LIMIT 50
        ");
        $stmt->execute([$student_id]);
        $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode(['orders' => $orders]);
    } catch (Exception $e) {
        echo json_encode(['orders' => [], 'error' => $e->getMessage()]);
    }
}
?>
