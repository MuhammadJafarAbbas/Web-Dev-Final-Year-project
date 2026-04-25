<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
requireStaff();

// Get statistics with null handling
$totalOrders = $conn->query("SELECT COUNT(*) as count FROM orders")->fetch_assoc()['count'] ?? 0;
$pendingOrders = $conn->query("SELECT COUNT(*) as count FROM orders WHERE status = 'Pending'")->fetch_assoc()['count'] ?? 0;
$revenueResult = $conn->query("SELECT SUM(total_amount) as total FROM orders WHERE status = 'Completed'")->fetch_assoc();
$totalRevenue = $revenueResult['total'] ?? 0;
$totalCustomers = $conn->query("SELECT COUNT(*) as count FROM users WHERE user_type = 'customer'")->fetch_assoc()['count'] ?? 0;

$lowStock = getLowStockItems($conn);
$recentOrders = $conn->query("SELECT o.*, u.full_name FROM orders o JOIN users u ON o.customer_id = u.id ORDER BY o.order_date DESC LIMIT 10");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Visakh Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .sidebar { min-height: 100vh; background: #2c3e50; }
        .sidebar a { color: white; text-decoration: none; padding: 12px 20px; display: block; transition: 0.3s; }
        .sidebar a:hover { background: #34495e; padding-left: 30px; }
        .sidebar a.active { background: #3498db; }
        .content { padding: 20px; }
        .stat-card { border-radius: 10px; padding: 20px; color: white; margin-bottom: 20px; }
        .stat-card i { font-size: 48px; opacity: 0.7; }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-2 p-0 sidebar">
                <div class="text-center py-4">
                    <h4 class="text-white">Visakh RMS</h4>
                    <small class="text-white-50">Welcome, <?php echo htmlspecialchars($_SESSION['user_name'] ?? 'Guest'); ?></small>
                </div>
                <a href="dashboard.php" class="active"><i class="fas fa-dashboard"></i> Dashboard</a>
                <a href="orders.php"><i class="fas fa-shopping-cart"></i> Orders</a>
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
            
            <!-- Main Content -->
            <div class="col-md-10 content">
                <h2>Dashboard</h2>
                
                <!-- Stats Cards -->
                <div class="row mt-3">
                    <div class="col-md-3">
                        <div class="stat-card bg-primary">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h6>Total Orders</h6>
                                    <h3><?php echo (int)$totalOrders; ?></h3>
                                </div>
                                <i class="fas fa-shopping-cart"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card bg-warning">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h6>Pending Orders</h6>
                                    <h3><?php echo (int)$pendingOrders; ?></h3>
                                </div>
                                <i class="fas fa-clock"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card bg-success">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h6>Revenue (PKR)</h6>
                                    <h3><?php echo number_format((float)$totalRevenue, 0); ?></h3>
                                </div>
                                <i class="fas fa-rupee-sign"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card bg-info">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h6>Customers</h6>
                                    <h3><?php echo (int)$totalCustomers; ?></h3>
                                </div>
                                <i class="fas fa-users"></i>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Low Stock Alert -->
                <?php if($lowStock && $lowStock->num_rows > 0): ?>
                    <div class="alert alert-danger">
                        <strong>Low Stock Alert!</strong> Following items are running low:
                        <ul>
                            <?php while($item = $lowStock->fetch_assoc()): ?>
                                <li><?php echo htmlspecialchars($item['name']); ?> - Stock: <?php echo (int)$item['stock_quantity']; ?></li>
                            <?php endwhile; ?>
                        </ul>
                    </div>
                <?php endif; ?>
                
                <!-- Recent Orders -->
                <div class="card mt-4">
                    <div class="card-header">
                        <h5>Recent Orders</h5>
                    </div>
                    <div class="card-body">
                        <table class="table table-bordered">
                            <thead>
                                <tr>
                                    <th>Order #</th>
                                    <th>Customer</th>
                                    <th>Total</th>
                                    <th>Status</th>
                                    <th>Date</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if($recentOrders && $recentOrders->num_rows > 0): ?>
                                    <?php while($order = $recentOrders->fetch_assoc()): ?>
                                        <tr>
                                            <td><?php echo (int)$order['id']; ?></td>
                                            <td><?php echo htmlspecialchars($order['full_name'] ?? 'N/A'); ?></td>
                                            <td>Rs. <?php echo number_format((float)($order['total_amount'] ?? 0), 0); ?></td>
                                            <td><?php echo getStatusBadge($order['status'] ?? 'Pending'); ?></td>
                                            <td><?php echo date('d-m-Y H:i', strtotime($order['order_date'] ?? 'now')); ?></td>
                                            <td>
                                                <a href="orders.php?view=<?php echo (int)$order['id']; ?>" class="btn btn-sm btn-primary">View</a>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr><td colspan="6" class="text-center">No orders found</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>