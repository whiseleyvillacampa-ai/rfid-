<?php
require 'db.php';
header('Content-Type: application/json');

$action = $_GET['action'] ?? '';
$page = max(1, intval($_GET['page'] ?? 1));
$per_page = intval($_GET['per_page'] ?? 50);
$offset = ($page - 1) * $per_page;
$filter_action = $_GET['filter_action'] ?? '';
$filter_status = $_GET['filter_status'] ?? '';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';

try {
    if ($action === 'get_logs') {
        getAuditLogs($conn, $page, $per_page, $offset, $filter_action, $filter_status, $date_from, $date_to);
    }
    elseif ($action === 'log_activity') {
        logActivity($conn, $_POST);
    }
    else {
        echo json_encode(['error' => 'Invalid action']);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}

function getAuditLogs($conn, $page, $per_page, $offset, $filter_action, $filter_status, $date_from, $date_to) {
    $query = "SELECT * FROM admin_activity_log WHERE 1=1";
    $count_query = "SELECT COUNT(*) as total FROM admin_activity_log WHERE 1=1";
    
    $params = [];
    
    if ($filter_action) {
        $query .= " AND action LIKE ?";
        $count_query .= " AND action LIKE ?";
        $params[] = '%' . $filter_action . '%';
    }
    
    if ($filter_status) {
        $query .= " AND status = ?";
        $count_query .= " AND status = ?";
        $params[] = $filter_status;
    }
    
    if ($date_from) {
        $query .= " AND DATE(timestamp) >= ?";
        $count_query .= " AND DATE(timestamp) >= ?";
        $params[] = $date_from;
    }
    
    if ($date_to) {
        $query .= " AND DATE(timestamp) <= ?";
        $count_query .= " AND DATE(timestamp) <= ?";
        $params[] = $date_to;
    }
    
    // Get total count
    $count_stmt = $conn->prepare($count_query);
    $count_stmt->execute($params);
    $total = $count_stmt->fetch()['total'];
    
    // Get paginated logs
    $query .= " ORDER BY timestamp DESC LIMIT ? OFFSET ?";
    $stmt = $conn->prepare($query);
    $params[] = $per_page;
    $params[] = $offset;
    $stmt->execute($params);
    $logs = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'logs' => $logs,
        'pagination' => [
            'page' => $page,
            'per_page' => $per_page,
            'total' => $total,
            'pages' => ceil($total / $per_page)
        ]
    ]);
}

function logActivity($conn, $data) {
    $admin_id = $data['admin_id'] ?? null;
    $action = $data['action'] ?? 'Unknown';
    $status = $data['status'] ?? 'SUCCESS';
    $details = $data['details'] ?? '';
    
    try {
        $stmt = $conn->prepare("
            INSERT INTO admin_activity_log (admin_id, action, status, details, timestamp) 
            VALUES (?, ?, ?, ?, NOW())
        ");
        $stmt->execute([$admin_id, $action, $status, $details]);
        
        echo json_encode(['success' => true, 'message' => 'Activity logged successfully']);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
}
?>
