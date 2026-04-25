<?php
require_once __DIR__ . '/config.php';

// Check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Check if user is admin
function isAdmin() {
    return isset($_SESSION['user_type']) && $_SESSION['user_type'] == 'admin';
}

// Check if user is staff
function isStaff() {
    return isset($_SESSION['user_type']) && $_SESSION['user_type'] == 'staff';
}

// Check if user is customer
function isCustomer() {
    return isset($_SESSION['user_type']) && $_SESSION['user_type'] == 'customer';
}

// Check staff permission
function hasPermission($permission) {
    if (isAdmin()) return true;
    if (!isStaff()) return false;
    
    if (isset($_SESSION['permissions'][$permission]) && $_SESSION['permissions'][$permission] == 1) {
        return true;
    }
    return false;
}

// Redirect if not logged in
function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: ' . CUSTOMER_URL . 'login.php');
        exit();
    }
}

// Redirect if not admin
function requireAdmin() {
    if (!isAdmin()) {
        header('Location: ' . ADMIN_URL . 'index.php');
        exit();
    }
}

// Redirect if not staff or admin
function requireStaff() {
    if (!isStaff() && !isAdmin()) {
        header('Location: ' . SITE_URL);
        exit();
    }
}

// Login function
function loginUser($email, $password, $conn) {
    $stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows == 1) {
        $user = $result->fetch_assoc();
        if (password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['full_name'];
            $_SESSION['user_type'] = $user['user_type'];
            $_SESSION['user_email'] = $user['email'];
            
            // Load staff permissions if staff
            if ($user['user_type'] == 'staff') {
                $permStmt = $conn->prepare("SELECT * FROM staff_permissions WHERE user_id = ?");
                $permStmt->bind_param("i", $user['id']);
                $permStmt->execute();
                $perms = $permStmt->get_result()->fetch_assoc();
                if ($perms) {
                    $_SESSION['permissions'] = $perms;
                }
            }
            
            return true;
        }
    }
    return false;
}

// Logout function
function logoutUser() {
    session_destroy();
    header('Location: ' . SITE_URL);
    exit();
}
?>