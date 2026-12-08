<?php
session_start();

// Check if user is already logged in
if (!empty($_SESSION['student_id'])) {
    // Student is logged in
    header("Location: student_home.html");
    exit;
} elseif (!empty($_SESSION['teacher_id'])) {
    // Teacher is logged in
    header("Location: teacher_home.html");
    exit;
} elseif (!empty($_SESSION['admin_id']) || !empty($_SESSION['is_admin'])) {
    // Admin is logged in
    header("Location: admin_panel.php");
    exit;
} elseif (!empty($_SESSION['seller_id'])) {
    // Seller is logged in
    header("Location: seller_dashboard.php");
    exit;
}

// Redirect to login page
header("Location: unified_login.html");
exit;
?>


