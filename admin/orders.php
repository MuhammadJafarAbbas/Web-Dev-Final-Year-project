<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
requireStaff();

$message = '';
$messageType = '';

// Update order status (with auto payment status when Completed)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_status'])) {
    $order_id = intval($_POST['order_id']);
    $status = $conn->real_escape_string($_POST['status']);
    
    if ($status == 'Completed') {
        $sql = "UPDATE orders SET status = '$status', payment_status = 'Paid' WHERE id = $order_id";
    } else {
        $sql = "UPDATE orders SET status = '$status' WHERE id = $order_id";
    }
    
    if ($conn->query($sql)) {
        $message = "Order #$order_id status updated to $status";
        if ($status == 'Completed') $message .= " and marked as Paid";
        $messageType = "success";
    } else {
        $message = "Error updating status: " . $conn->error;
        $messageType = "danger";
    }
}

// Assign staff (admin only) - now using POST for reliability
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['assign_staff']) && isAdmin()) {
    $order_id = intval($_POST['order_id']);
    $staff_id = intval($_POST['staff_id']);
    
    if ($staff_id > 0) {
        // Verify that the selected user exists and is staff
        $check = $conn->query("SELECT id FROM users WHERE id = $staff_id AND user_type = 'staff'");
        if ($check->num_rows > 0) {
            $update = $conn->query("UPDATE orders SET assigned_staff_id = $staff_id WHERE id = $order_id");
            if ($update) {
                $message = "Staff assigned to order #$order_id";
                $messageType = "success";
            } else {
                $message = "Database error: " . $conn->error;
                $messageType = "danger";
            }
        } else {
            $message = "Invalid staff selected!";
            $messageType = "danger";
        }
    } else {
        // Unassign (set NULL)
        $conn->query("UPDATE orders SET assigned_staff_id = NULL WHERE id = $order_id");
        $message = "Staff unassigned from order #$order_id";
        $messageType = "success";
    }
}

$orders = $conn->query("SELECT o.*, u.full_name as customer_name, s.full_name as staff_name 
                        FROM orders o 
                        LEFT JOIN users u ON o.customer_id = u.id 
                        LEFT JOIN users s ON o.assigned_staff_id = s.id 
                        ORDER BY o.order_date DESC");
$staff_list = $conn->query("SELECT id, full_name FROM users WHERE user_type='staff'");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Management - Visakh</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        .sidebar {
            min-height: 100vh;
            background: #2c3e50;
            position: fixed;
            width: 260px;
            left: 0;
            top: 0;
            overflow-y: auto;
        }
        .sidebar a {
            color: white;
            text-decoration: none;
            padding: 12px 20px;
            display: block;
            transition: 0.3s;
        }
        .sidebar a:hover { background: #34495e; padding-left: 30px; }
        .sidebar a.active { background: #3498db; }
        .content { margin-left: 260px; padding: 20px; }
        @media (max-width: 768px) {
            .sidebar { width: 100%; position: relative; min-height: auto; }
            .content { margin-left: 0; }
        }
        .status-badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
            display: inline-block;
        }
        .status-Pending { background: #ffc107; color: #333; }
        .status-Preparing { background: #17a2b8; color: white; }
        .status-Ready { background: #007bff; color: white; }
        .status-Completed { background: #28a745; color: white; }
    </style>
</head>
<body>
<div class="sidebar">
    <div class="text-center py-4">
        <h4 class="text-white">Visakh RMS</h4>
        <small class="text-white-50">Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?></small>
    </div>
    <a href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
    <a href="orders.php" class="active"><i class="fas fa-shopping-cart"></i> Orders</a>
    <?php if(isAdmin() || hasPermission('can_manage_menu')): ?>
        <a href="menu.php"><i class="fas fa-utensils"></i> Menu</a>
    <?php endif; ?>
    <?php if(isAdmin()): ?>
        <a href="staff.php"><i class="fas fa-users"></i> Staff</a>
    <?php endif; ?>
    <?php if(isAdmin() || hasPermission('can_manage_inventory')): ?>
        <a href="inventory.php"><i class="fas fa-boxes"></i> Inventory</a>
    <?php endif; ?>
    <?php if(isAdmin() || hasPermission('can_manage_expenses')): ?>
        <a href="expenses.php"><i class="fas fa-money-bill"></i> Expenses</a>
    <?php endif; ?>
    <?php if(isAdmin() || hasPermission('can_view_reports')): ?>
        <a href="reports.php"><i class="fas fa-chart-line"></i> Reports</a>
    <?php endif; ?>
    <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
</div>

<div class="content">
    <h2>Order Management</h2>
    
    <?php if($message): ?>
        <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show" role="alert">
            <?php echo $message; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <div class="table-responsive">
        <table class="table table-bordered table-hover">
            <thead class="table-dark">
                <tr>
                    <th>Order #</th><th>Customer</th><th>Total</th><th>Status</th>
                    <th>Staff Assigned</th><th>Date</th><th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php while($order = $orders->fetch_assoc()): ?>
                <tr>
                    <td><strong><?php echo $order['id']; ?></strong></td>
                    <td><?php echo htmlspecialchars($order['customer_name']); ?></td>
                    <td>Rs. <?php echo number_format((float)$order['total_amount'], 0); ?></td>
                    
                    <!-- Status Update Form -->
                    <td>
                        <form method="POST" class="d-flex gap-1">
                            <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                            <select name="status" class="form-select form-select-sm" style="width:130px;">
                                <option <?php echo $order['status']=='Pending' ? 'selected' : ''; ?>>Pending</option>
                                <option <?php echo $order['status']=='Preparing' ? 'selected' : ''; ?>>Preparing</option>
                                <option <?php echo $order['status']=='Ready' ? 'selected' : ''; ?>>Ready</option>
                                <option <?php echo $order['status']=='Completed' ? 'selected' : ''; ?>>Completed</option>
                            </select>
                            <button type="submit" name="update_status" class="btn btn-sm btn-primary">
                                <i class="fas fa-sync-alt"></i> Update
                            </button>
                        </form>
                    </td>
                    
                    <!-- Staff Assignment (Admin only) - Now using POST -->
                    <td>
                        <?php if(isAdmin()): ?>
                            <form method="POST" class="d-flex gap-1">
                                <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                <select name="staff_id" class="form-select form-select-sm" style="width:140px;">
                                    <option value="">Unassigned</option>
                                    <?php 
                                    $staff_list->data_seek(0);
                                    while($staff = $staff_list->fetch_assoc()): ?>
                                    <option value="<?php echo $staff['id']; ?>" <?php echo ($order['assigned_staff_id']==$staff['id'])?'selected':''; ?>>
                                        <?php echo htmlspecialchars($staff['full_name']); ?>
                                    </option>
                                    <?php endwhile; ?>
                                </select>
                                <button type="submit" name="assign_staff" class="btn btn-sm btn-secondary">
                                    <i class="fas fa-user-check"></i> Assign
                                </button>
                            </form>
                        <?php else: 
                            echo htmlspecialchars($order['staff_name'] ?? 'Not assigned');
                        endif; ?>
                    </td>
                    
                    <td><?php echo date('d-m-Y H:i', strtotime($order['order_date'])); ?></td>
                    <td><a href="invoice.php?id=<?php echo $order['id']; ?>" class="btn btn-sm btn-info">
                        <i class="fas fa-file-invoice"></i> Invoice
                    </a></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>