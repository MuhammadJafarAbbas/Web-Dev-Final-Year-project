<?php
// fix_admin.php - Run ONCE to set correct admin password
$host = 'localhost';
$user = 'root';
$pass = '';
$db = 'visakh_db';

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

// Generate correct hash for 'admin123'
$adminHash = password_hash('admin123', PASSWORD_DEFAULT);

// Update admin password
$sql = "UPDATE users SET password = '$adminHash' WHERE email = 'admin@visakh.com'";
if ($conn->query($sql)) {
    echo "✅ Admin password updated successfully!<br>";
    echo "Now you can login with:<br>";
    echo "<strong>Email:</strong> admin@visakh.com<br>";
    echo "<strong>Password:</strong> admin123<br>";
} else {
    echo "Error: " . $conn->error;
}

// Also fix staff password if needed (password = 'staff123')
$staffHash = password_hash('staff123', PASSWORD_DEFAULT);
$conn->query("UPDATE users SET password = '$staffHash' WHERE email = 'staff@visakh.com'");

$conn->close();
echo "<br><br><strong>Important:</strong> Delete this file (fix_admin.php) after running it for security.";
?>