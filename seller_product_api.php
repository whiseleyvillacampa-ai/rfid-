<?php
require 'db.php';
header('Content-Type: application/json');

session_start();

$action = $_GET['action'] ?? '';
$seller_id = $_SESSION['seller_id'] ?? '';

if (empty($seller_id)) {
    http_response_code(401);
    echo json_encode(['error' => 'Not authenticated']);
    exit;
}

try {
    if ($action === 'add_product') {
        addProduct($conn, $seller_id, $_POST, $_FILES);
    }
    elseif ($action === 'get_products') {
        getSellerProducts($conn, $seller_id);
    }
    elseif ($action === 'update_product') {
        updateProduct($conn, $seller_id, $_POST);
    }
    elseif ($action === 'delete_product') {
        deleteProduct($conn, $seller_id, $_POST['product_id'] ?? '');
    }
    elseif ($action === 'get_orders') {
        getSellerOrders($conn, $seller_id);
    }
    elseif ($action === 'update_order_status') {
        updateOrderStatus($conn, $seller_id, $_POST);
    }
    elseif ($action === 'get_seller_info') {
        getSellerInfo($conn, $seller_id);
    }
    elseif ($action === 'update_seller_info') {
        updateSellerInfo($conn, $seller_id, $_POST);
    }
    elseif ($action === 'change_password') {
        changeSellerPassword($conn, $seller_id, $_POST);
    }
    else {
        echo json_encode(['error' => 'Invalid action']);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}

function addProduct($conn, $seller_id, $data, $files) {
    $product_name = $data['product_name'] ?? '';
    $description = $data['description'] ?? '';
    $price = floatval($data['price'] ?? 0);
    $quantity = intval($data['quantity'] ?? 0);
    $category = $data['category'] ?? 'Other';
    
    if (empty($product_name) || $price <= 0 || $quantity <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid product data']);
        return;
    }
    
    $image_path = null;
    
    // Handle image upload
    if (isset($files['image']) && $files['image']['error'] === UPLOAD_ERR_OK) {
        $base_dir = dirname(__FILE__);
        $upload_dir = $base_dir . '/uploads/canteen_products/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        } else {
            // Ensure directory is writable
            if (!is_writable($upload_dir)) {
                chmod($upload_dir, 0777);
            }
        }
        
        $file_name = $seller_id . '_' . time() . '_' . basename($files['image']['name']);
        $file_path = $upload_dir . $file_name;
        
        if (move_uploaded_file($files['image']['tmp_name'], $file_path)) {
            $image_path = $file_path;
        }
    }
    
    try {
        $stmt = $conn->prepare("
            INSERT INTO canteen_seller_products 
            (seller_id, product_name, description, price, quantity_available, image_path, category, is_available)
            VALUES (?, ?, ?, ?, ?, ?, ?, 1)
        ");
        $stmt->execute([$seller_id, $product_name, $description, $price, $quantity, $image_path, $category]);
        
        echo json_encode([
            'success' => true,
            'message' => 'Product added successfully',
            'product_id' => $conn->lastInsertId()
        ]);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function getSellerProducts($conn, $seller_id) {
    try {
        $stmt = $conn->prepare("
            SELECT id, product_name, description, price, quantity_available, image_path, category, is_available, updated_at
            FROM canteen_seller_products
            WHERE seller_id = ?
            ORDER BY updated_at DESC
        ");
        $stmt->execute([$seller_id]);
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode(['products' => $products]);
    } catch (Exception $e) {
        echo json_encode(['products' => [], 'error' => $e->getMessage()]);
    }
}

function updateProduct($conn, $seller_id, $data) {
    $product_id = intval($data['product_id'] ?? 0);
    $product_name = $data['product_name'] ?? '';
    $price = floatval($data['price'] ?? 0);
    $quantity = intval($data['quantity'] ?? 0);
    
    if ($product_id <= 0 || empty($product_name) || $price <= 0 || $quantity < 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid product data']);
        return;
    }
    
    try {
        // Verify seller owns this product
        $verify = $conn->prepare("SELECT id FROM canteen_seller_products WHERE id = ? AND seller_id = ?");
        $verify->execute([$product_id, $seller_id]);
        if (!$verify->fetch()) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            return;
        }
        
        $stmt = $conn->prepare("
            UPDATE canteen_seller_products
            SET product_name = ?, price = ?, quantity_available = ?, description = ?
            WHERE id = ? AND seller_id = ?
        ");
        $stmt->execute([$product_name, $price, $quantity, $data['description'] ?? '', $product_id, $seller_id]);
        
        echo json_encode(['success' => true, 'message' => 'Product updated successfully']);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function deleteProduct($conn, $seller_id, $product_id) {
    $product_id = intval($product_id);
    
    if ($product_id <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid product ID']);
        return;
    }
    
    try {
        // Verify seller owns this product
        $verify = $conn->prepare("SELECT id FROM canteen_seller_products WHERE id = ? AND seller_id = ?");
        $verify->execute([$product_id, $seller_id]);
        if (!$verify->fetch()) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            return;
        }
        
        $stmt = $conn->prepare("DELETE FROM canteen_seller_products WHERE id = ? AND seller_id = ?");
        $stmt->execute([$product_id, $seller_id]);
        
        echo json_encode(['success' => true, 'message' => 'Product deleted successfully']);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function getSellerOrders($conn, $seller_id) {
    try {
        $stmt = $conn->prepare("
            SELECT id, student_id, product_name, quantity, price, total, status, order_date, completed_date
            FROM canteen_seller_orders
            WHERE seller_id = ?
            ORDER BY order_date DESC
            LIMIT 100
        ");
        $stmt->execute([$seller_id]);
        $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode(['orders' => $orders]);
    } catch (Exception $e) {
        echo json_encode(['orders' => [], 'error' => $e->getMessage()]);
    }
}

function updateOrderStatus($conn, $seller_id, $data) {
    $order_id = intval($data['order_id'] ?? 0);
    $status = $data['status'] ?? 'pending';
    
    if ($order_id <= 0 || !in_array($status, ['pending', 'preparing', 'ready', 'completed', 'cancelled'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid data']);
        return;
    }
    
    try {
        // Verify seller owns this order
        $verify = $conn->prepare("SELECT id FROM canteen_seller_orders WHERE id = ? AND seller_id = ?");
        $verify->execute([$order_id, $seller_id]);
        if (!$verify->fetch()) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            return;
        }
        
        $completed_date = ($status === 'completed') ? date('Y-m-d H:i:s') : NULL;
        
        $stmt = $conn->prepare("
            UPDATE canteen_seller_orders
            SET status = ?, completed_date = ?
            WHERE id = ? AND seller_id = ?
        ");
        $stmt->execute([$status, $completed_date, $order_id, $seller_id]);
        
        echo json_encode(['success' => true, 'message' => 'Order status updated']);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function getSellerInfo($conn, $seller_id) {
    try {
        $stmt = $conn->prepare("SELECT seller_id, store_name, email, phone, description FROM canteen_sellers WHERE seller_id = ?");
        $stmt->execute([$seller_id]);
        $seller = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($seller) {
            echo json_encode(['success' => true, 'seller' => $seller]);
        } else {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Seller not found']);
        }
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function updateSellerInfo($conn, $seller_id, $data) {
    try {
        $store_name = $data['store_name'] ?? '';
        $email = $data['email'] ?? '';
        $phone = $data['phone'] ?? '';
        $description = $data['description'] ?? '';
        
        if (empty($store_name)) {
            echo json_encode(['success' => false, 'message' => 'Store name is required']);
            return;
        }
        
        $stmt = $conn->prepare("
            UPDATE canteen_sellers 
            SET store_name = ?, email = ?, phone = ?, description = ? 
            WHERE seller_id = ?
        ");
        $stmt->execute([$store_name, $email, $phone, $description, $seller_id]);
        
        echo json_encode(['success' => true, 'message' => 'Store information updated']);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function changeSellerPassword($conn, $seller_id, $data) {
    try {
        $current_password = $data['current_password'] ?? '';
        $new_password = $data['new_password'] ?? '';
        $confirm_password = $data['confirm_password'] ?? '';
        
        // Verify passwords match
        if ($new_password !== $confirm_password) {
            echo json_encode(['success' => false, 'message' => 'New passwords do not match']);
            return;
        }
        
        // Get current password hash
        $stmt = $conn->prepare("SELECT password FROM canteen_sellers WHERE seller_id = ?");
        $stmt->execute([$seller_id]);
        $seller = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$seller) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Seller not found']);
            return;
        }
        
        // SECURITY FIX: Use bcrypt password verification
        require_once 'security_helpers.php';
        if (!verifyPassword($current_password, $seller['password'])) {
            echo json_encode(['success' => false, 'message' => 'Current password is incorrect']);
            return;
        }
        
        // Update password: Hash new password using bcrypt
        $newPasswordHash = hashPassword($new_password);
        $stmt = $conn->prepare("UPDATE canteen_sellers SET password = ? WHERE seller_id = ?");
        $stmt->execute([$newPasswordHash, $seller_id]);
        
        echo json_encode(['success' => true, 'message' => 'Password changed successfully']);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}
?>
