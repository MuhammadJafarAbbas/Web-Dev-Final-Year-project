<?php
// Get menu items
function getMenuItems($conn, $category = null) {
    if ($category) {
        $stmt = $conn->prepare("SELECT * FROM menu_items WHERE status = 1 AND category = ? ORDER BY name");
        $stmt->bind_param("s", $category);
    } else {
        $stmt = $conn->prepare("SELECT * FROM menu_items WHERE status = 1 ORDER BY category, name");
    }
    $stmt->execute();
    return $stmt->get_result();
}

// Get categories
function getCategories($conn) {
    $result = $conn->query("SELECT DISTINCT category FROM menu_items WHERE status = 1 ORDER BY category");
    return $result;
}

// Update stock after order
function updateStock($conn, $order_id) {
    $stmt = $conn->prepare("SELECT menu_id, quantity FROM order_items WHERE order_id = ?");
    $stmt->bind_param("i", $order_id);
    $stmt->execute();
    $items = $stmt->get_result();
    
    while ($item = $items->fetch_assoc()) {
        $updateStmt = $conn->prepare("UPDATE menu_items SET stock_quantity = stock_quantity - ? WHERE id = ?");
        $updateStmt->bind_param("ii", $item['quantity'], $item['menu_id']);
        $updateStmt->execute();
    }
    return true;
}

// Check low stock items
function getLowStockItems($conn) {
    $result = $conn->query("SELECT * FROM menu_items WHERE stock_quantity <= low_stock_alert AND status = 1");
    return $result;
}

// Generate invoice number
function generateInvoiceNumber() {
    return 'INV-' . date('Ymd') . '-' . rand(1000, 9999);
}

// Calculate loyalty points (5% of total)
function calculatePoints($amount) {
    return floor($amount / 20); // 5 points per 100 rupees
}

// Get order status badge
function getStatusBadge($status) {
    $badges = [
        'Pending' => 'warning',
        'Preparing' => 'info',
        'Ready' => 'primary',
        'Completed' => 'success',
        'Cancelled' => 'danger'
    ];
    $color = isset($badges[$status]) ? $badges[$status] : 'secondary';
    return "<span class='badge bg-{$color}'>{$status}</span>";
}

// Sanitize input
function sanitize($input) {
    global $conn;
    return htmlspecialchars(strip_tags(trim($input)));
}
?>