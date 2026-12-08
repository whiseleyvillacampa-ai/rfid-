<?php
require_once 'db.php';
header('Content-Type: application/json');

$action = $_GET['action'] ?? '';

try {
    if ($action === 'get_menu') {
        getCanteenMenu($conn);
    }
    elseif ($action === 'get_student_balance') {
        getStudentBalance($conn, $_GET['student_id'] ?? '');
    }
    elseif ($action === 'place_order') {
        placeOrder($conn, $_POST);
    }
    elseif ($action === 'get_order_history') {
        getOrderHistory($conn, $_GET['student_id'] ?? '', $_GET['limit'] ?? 10);
    }
    elseif ($action === 'get_active_orders') {
        getActiveOrders($conn, $_GET['student_id'] ?? '');
    }
    else {
        echo json_encode(['error' => 'Invalid action']);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}

function getCanteenMenu($conn) {
    try {
        $stmt = $conn->prepare("
            SELECT id, name, description, price, category, available, image_icon
            FROM canteen_menu
            WHERE available = 1
            ORDER BY category ASC, name ASC
        ");
        $stmt->execute();
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Group by category
        $menu = [];
        foreach ($items as $item) {
            $category = $item['category'];
            if (!isset($menu[$category])) {
                $menu[$category] = [];
            }
            $menu[$category][] = $item;
        }
        
        echo json_encode(['menu' => $menu]);
    } catch (Exception $e) {
        // If table doesn't exist, return default menu
        echo json_encode(['menu' => getDefaultMenu()]);
    }
}

function getDefaultMenu() {
    return [
        'Rice Meals' => [
            ['id' => 1, 'name' => 'Crispy Pork Chop with Rice', 'description' => 'Golden fried pork chop with steamed rice', 'price' => 60, 'category' => 'Rice Meals', 'available' => 1, 'image_icon' => 'fa-drumstick-bite'],
            ['id' => 2, 'name' => 'Fried Chicken with Rice', 'description' => 'Tender fried chicken served with rice', 'price' => 55, 'category' => 'Rice Meals', 'available' => 1, 'image_icon' => 'fa-chicken'],
            ['id' => 3, 'name' => 'Adobong Manok', 'description' => 'Traditional Filipino chicken adobo', 'price' => 50, 'category' => 'Rice Meals', 'available' => 1, 'image_icon' => 'fa-pot-food'],
        ],
        'Snacks' => [
            ['id' => 4, 'name' => 'Lumpia (5pcs)', 'description' => 'Deep-fried spring rolls', 'price' => 25, 'category' => 'Snacks', 'available' => 1, 'image_icon' => 'fa-spring-roll'],
            ['id' => 5, 'name' => 'Fish Ball (10pcs)', 'description' => 'Delicious fish balls', 'price' => 20, 'category' => 'Snacks', 'available' => 1, 'image_icon' => 'fa-egg'],
            ['id' => 6, 'name' => 'Burger', 'description' => 'Freshly made hamburger', 'price' => 35, 'category' => 'Snacks', 'available' => 1, 'image_icon' => 'fa-burger'],
        ],
        'Drinks' => [
            ['id' => 7, 'name' => 'Iced Tea', 'description' => 'Refreshing cold iced tea', 'price' => 15, 'category' => 'Drinks', 'available' => 1, 'image_icon' => 'fa-ice-cream'],
            ['id' => 8, 'name' => 'Soft Drink', 'description' => 'Assorted sodas', 'price' => 20, 'category' => 'Drinks', 'available' => 1, 'image_icon' => 'fa-bottle-water'],
            ['id' => 9, 'name' => 'Mango Juice', 'description' => 'Fresh mango juice', 'price' => 25, 'category' => 'Drinks', 'available' => 1, 'image_icon' => 'fa-juice'],
        ],
        'Desserts' => [
            ['id' => 10, 'name' => 'Halo-Halo', 'description' => 'Popular Filipino dessert', 'price' => 40, 'category' => 'Desserts', 'available' => 1, 'image_icon' => 'fa-ice-cream'],
            ['id' => 11, 'name' => 'Leche Flan', 'description' => 'Creamy caramel custard', 'price' => 35, 'category' => 'Desserts', 'available' => 1, 'image_icon' => 'fa-cake-slice'],
        ]
    ];
}

function getStudentBalance($conn, $student_id) {
    try {
        $stmt = $conn->prepare("SELECT balance FROM canteen_credits WHERE student_id = ?");
        $stmt->execute([$student_id]);
        $result = $stmt->fetch();
        
        $balance = $result ? floatval($result['balance']) : 0;
        echo json_encode(['balance' => $balance, 'student_id' => $student_id]);
    } catch (Exception $e) {
        echo json_encode(['balance' => 0, 'student_id' => $student_id, 'error' => 'Table not found']);
    }
}

function placeOrder($conn, $data) {
    $student_id = $data['student_id'] ?? '';
    $items = json_decode($data['items'] ?? '[]', true);
    $total = floatval($data['total'] ?? 0);
    
    if (empty($student_id) || empty($items) || $total <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid order data']);
        return;
    }
    
    try {
        // Check if table exists
        $conn->exec("CREATE TABLE IF NOT EXISTS canteen_orders (
            id INT AUTO_INCREMENT PRIMARY KEY,
            student_id VARCHAR(50),
            items JSON,
            total DECIMAL(8,2),
            status VARCHAR(20) DEFAULT 'pending',
            order_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            completed_time TIMESTAMP NULL,
            FOREIGN KEY (student_id) REFERENCES users(student_id) ON DELETE CASCADE,
            INDEX(student_id, order_time)
        )");
        
        $stmt = $conn->prepare("
            INSERT INTO canteen_orders (student_id, items, total, status)
            VALUES (?, ?, ?, 'pending')
        ");
        $stmt->execute([$student_id, json_encode($items), $total]);
        
        echo json_encode([
            'success' => true,
            'message' => 'Order placed successfully',
            'order_id' => $conn->lastInsertId()
        ]);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function getOrderHistory($conn, $student_id, $limit) {
    try {
        $stmt = $conn->prepare("
            SELECT id, student_id, items, total, status, order_time, completed_time
            FROM canteen_orders
            WHERE student_id = ?
            ORDER BY order_time DESC
            LIMIT ?
        ");
        $stmt->execute([$student_id, intval($limit)]);
        $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Parse JSON items
        foreach ($orders as &$order) {
            $order['items'] = json_decode($order['items'], true) ?? [];
        }
        
        echo json_encode(['orders' => $orders]);
    } catch (Exception $e) {
        echo json_encode(['orders' => [], 'error' => $e->getMessage()]);
    }
}

function getActiveOrders($conn, $student_id) {
    try {
        $stmt = $conn->prepare("
            SELECT id, student_id, items, total, status, order_time
            FROM canteen_orders
            WHERE student_id = ? AND status IN ('pending', 'preparing')
            ORDER BY order_time DESC
        ");
        $stmt->execute([$student_id]);
        $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Parse JSON items
        foreach ($orders as &$order) {
            $order['items'] = json_decode($order['items'], true) ?? [];
        }
        
        echo json_encode(['orders' => $orders]);
    } catch (Exception $e) {
        echo json_encode(['orders' => [], 'error' => $e->getMessage()]);
    }
}
?>
