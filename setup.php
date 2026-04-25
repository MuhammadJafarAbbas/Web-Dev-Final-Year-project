<?php
// setup.php - Run ONCE then DELETE
$host = 'localhost';
$user = 'root';
$pass = '';
$dbname = 'visakh_db';

$conn = new mysqli($host, $user, $pass, $dbname);
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

// Generate correct password hashes
$adminHash = password_hash('admin123', PASSWORD_DEFAULT);
$staffHash = password_hash('staff123', PASSWORD_DEFAULT);

// Insert admin
$adminExists = $conn->query("SELECT id FROM users WHERE email='admin@visakh.com'");
if ($adminExists->num_rows == 0) {
    $stmt = $conn->prepare("INSERT INTO users (username, email, password, full_name, phone, user_type) VALUES ('admin', 'admin@visakh.com', ?, 'Admin User', '03001234567', 'admin')");
    $stmt->bind_param("s", $adminHash);
    $stmt->execute();
    echo "Admin created.<br>";
}

// Insert staff
$staffExists = $conn->query("SELECT id FROM users WHERE email='staff@visakh.com'");
if ($staffExists->num_rows == 0) {
    $stmt = $conn->prepare("INSERT INTO users (username, email, password, full_name, phone, user_type) VALUES ('staff', 'staff@visakh.com', ?, 'Staff Member', '03111234567', 'staff')");
    $stmt->bind_param("s", $staffHash);
    $stmt->execute();
    $staffId = $conn->insert_id;
    $conn->query("INSERT INTO staff_permissions (user_id, can_manage_orders) VALUES ($staffId, 1)");
    echo "Staff created.<br>";
}

echo "Setup complete! Delete this file now.";
$conn->close();
?>