<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'visakh_db');

// Site configuration
define('SITE_URL', 'http://localhost/visakh/');
define('ADMIN_URL', SITE_URL . 'admin/');
define('CUSTOMER_URL', SITE_URL . 'customer/');

// Create connection
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Set timezone
date_default_timezone_set('Asia/Karachi');
?>