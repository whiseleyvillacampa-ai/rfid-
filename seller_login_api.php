<?php
require_once 'db.php';
require 'device_security.php';
header('Content-Type: application/json');

$action = $_GET['action'] ?? '';

try {
    if ($action === 'login') {
        sellerLogin($conn, $_POST);
    }
    elseif ($action === 'logout') {
        sellerLogout();
    }
    elseif ($action === 'get_profile') {
        getProfile($conn, $_SESSION['seller_id'] ?? '');
    }
    else {
        echo json_encode(['error' => 'Invalid action']);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}

function sellerLogin($conn, $data) {
    $seller_id = $data['seller_id'] ?? '';
    $password = $data['password'] ?? '';
    
    if (empty($seller_id) || empty($password)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Seller ID and password required']);
        return;
    }
    
    try {
        $stmt = $conn->prepare("SELECT id, seller_id, store_name, password, is_active FROM canteen_sellers WHERE seller_id = ?");
        $stmt->execute([$seller_id]);
        $seller = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$seller) {
            http_response_code(401);
            echo json_encode(['success' => false, 'message' => 'Seller account not found']);
            return;
        }
        
        if (!$seller['is_active']) {
            http_response_code(401);
            echo json_encode(['success' => false, 'message' => 'Seller account is inactive']);
            return;
        }
        
        if (!password_verify($password, $seller['password'])) {
            http_response_code(401);
            echo json_encode(['success' => false, 'message' => 'Invalid password']);
            return;
        }
        
        // Start session and store seller info
        session_start();
        $_SESSION['seller_id'] = $seller['seller_id'];
        $_SESSION['store_name'] = $seller['store_name'];
        
        // Log device login
        logDeviceLogin($conn, $seller['seller_id'], 'seller');
        
        // Check for multiple accounts on device
        $other_accounts = checkMultipleAccountsOnDevice($conn, $seller['seller_id']);
        
        echo json_encode([
            'success' => true,
            'message' => 'Login successful',
            'seller_id' => $seller['seller_id'],
            'store_name' => $seller['store_name'],
            'other_devices' => count($other_accounts) > 0 ? true : false
        ]);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function sellerLogout() {
    global $conn;
    session_start();
    
    // Log device logout
    if (!empty($_SESSION['seller_id'])) {
        logDeviceLogout($conn, session_id());
    }
    
    session_destroy();
    echo json_encode(['success' => true, 'message' => 'Logged out successfully']);
}

function getProfile($conn, $seller_id) {
    if (empty($seller_id)) {
        http_response_code(401);
        echo json_encode(['error' => 'Not authenticated']);
        return;
    }
    
    try {
        $stmt = $conn->prepare("SELECT seller_id, store_name, description, phone, email FROM canteen_sellers WHERE seller_id = ?");
        $stmt->execute([$seller_id]);
        $seller = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$seller) {
            http_response_code(404);
            echo json_encode(['error' => 'Seller not found']);
            return;
        }
        
        echo json_encode(['profile' => $seller]);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => $e->getMessage()]);
    }
}
?>
