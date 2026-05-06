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
$totalStaff = $conn->query("SELECT COUNT(*) as count FROM users WHERE user_type = 'staff'")->fetch_assoc()['count'] ?? 0;

$lowStock = getLowStockItems($conn);
$recentOrders = $conn->query("SELECT o.*, u.full_name FROM orders o JOIN users u ON o.customer_id = u.id ORDER BY o.order_date DESC LIMIT 10");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>Dashboard | Visakh Restaurant</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300;14..32,400;14..32,500;14..32,600;14..32,700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'Inter', sans-serif;
            background: #f5f7fb;
            overflow-x: hidden;
        }
        /* Sidebar */
        .sidebar {
            min-height: 100vh;
            background: linear-gradient(180deg, #1a202c 0%, #2d3748 100%);
            position: fixed;
            width: 270px;
            left: 0;
            top: 0;
            z-index: 1000;
            transition: transform 0.3s ease;
            box-shadow: 2px 0 10px rgba(0,0,0,0.05);
            display: flex;
            flex-direction: column;
            transform: translateX(0);
        }
        /* Mobile sidebar closed state */
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
            }
            .sidebar.show {
                transform: translateX(0);
            }
            .main-content {
                margin-left: 0 !important;
                padding: 15px !important;
            }
            .top-bar {
                flex-direction: column;
                align-items: stretch;
                text-align: center;
            }
            .user-info {
                justify-content: center;
            }
        }
        /* Tablet adjustments */
        @media (min-width: 769px) and (max-width: 991px) {
            .sidebar {
                width: 240px;
            }
            .main-content {
                margin-left: 240px;
                padding: 20px;
            }
            .sidebar a span {
                display: inline-block;
            }
            .sidebar-brand h4 {
                font-size: 1.4rem;
            }
        }
        /* Desktop default */
        .main-content {
            margin-left: 270px;
            padding: 30px 35px;
            transition: margin-left 0.3s;
        }
        /* Hamburger button */
        .menu-toggle {
            display: none;
            background: #f9a826;
            border: none;
            font-size: 1.4rem;
            padding: 8px 14px;
            border-radius: 12px;
            color: #1e2a32;
            margin-right: 15px;
        }
        @media (max-width: 768px) {
            .menu-toggle {
                display: inline-block;
            }
            .page-title h2 {
                font-size: 1.4rem;
            }
        }
        .sidebar-brand {
            padding: 28px 20px;
            text-align: center;
            border-bottom: 1px solid rgba(255,255,255,0.08);
            margin-bottom: 20px;
        }
        .sidebar-brand h4 {
            color: #f9a826;
            font-weight: 700;
            margin: 0;
            font-size: 1.6rem;
        }
        .sidebar-brand small {
            color: #a0aec0;
            font-size: 0.7rem;
        }
        .sidebar-nav {
            flex: 1;
        }
        .sidebar a {
            color: #cbd5e0;
            text-decoration: none;
            padding: 12px 24px;
            display: flex;
            align-items: center;
            gap: 14px;
            transition: all 0.25s;
            font-weight: 500;
            margin: 3px 0;
            font-size: 0.95rem;
        }
        .sidebar a i {
            width: 22px;
            font-size: 1.1rem;
        }
        .sidebar a:hover {
            background: rgba(249,168,38,0.12);
            color: #f9a826;
            padding-left: 30px;
        }
        .sidebar a.active {
            background: linear-gradient(90deg, #f9a826, #f6c90e);
            color: #1e2a32;
            font-weight: 600;
            border-radius: 0 30px 30px 0;
            box-shadow: 0 4px 10px rgba(249,168,38,0.3);
        }
        .logout-link {
            margin-top: auto;
            border-top: 1px solid rgba(255,255,255,0.08);
            margin-bottom: 20px;
            padding-top: 10px;
        }
        /* Top bar */
        .top-bar {
            background: white;
            border-radius: 20px;
            padding: 18px 28px;
            margin-bottom: 35px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.03);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
        }
        .page-title h2 {
            font-size: 1.8rem;
            font-weight: 700;
            color: #1e293b;
            margin: 0;
        }
        .page-title p {
            color: #64748b;
            margin: 0;
            font-size: 0.85rem;
        }
        .user-info {
            display: flex;
            align-items: center;
            gap: 16px;
            background: #f8fafc;
            padding: 8px 20px;
            border-radius: 60px;
        }
        .user-info span {
            font-weight: 500;
            color: #1e293b;
        }
        .user-avatar {
            width: 42px;
            height: 42px;
            background: linear-gradient(135deg, #f9a826, #f6c90e);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #1e2a32;
            font-weight: bold;
            font-size: 1.1rem;
        }
        /* Stat cards */
        .stat-card {
            border-radius: 24px;
            padding: 20px 25px;
            transition: all 0.2s;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
            border: none;
        }
        .stat-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 12px 20px -10px rgba(0,0,0,0.15);
        }
        .stat-card h6 {
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            opacity: 0.8;
            margin-bottom: 12px;
        }
        .stat-card h3 {
            font-size: 2rem;
            font-weight: 800;
            margin: 0;
        }
        .stat-icon {
            font-size: 2.2rem;
            opacity: 0.25;
        }
        /* Custom Card */
        .custom-card {
            background: white;
            border-radius: 24px;
            border: none;
            box-shadow: 0 4px 14px rgba(0,0,0,0.03);
            margin-top: 30px;
            overflow: hidden;
        }
        .custom-card .card-header {
            background: white;
            border-bottom: 1px solid #edf2f7;
            padding: 18px 28px;
            font-weight: 600;
            font-size: 1.1rem;
            color: #1e293b;
        }
        .custom-card .card-header i {
            color: #f9a826;
            margin-right: 10px;
        }
        .table {
            margin-bottom: 0;
        }
        .table thead th {
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
            color: #475569;
            font-weight: 600;
            font-size: 0.8rem;
            padding: 14px 20px;
        }
        .table tbody td {
            padding: 14px 20px;
            vertical-align: middle;
            color: #334155;
            border-bottom: 1px solid #f1f5f9;
        }
        .badge-status {
            padding: 4px 12px;
            border-radius: 30px;
            font-size: 0.7rem;
            font-weight: 600;
        }
        .btn-view {
            background: #f9a826;
            border: none;
            border-radius: 30px;
            padding: 5px 16px;
            font-size: 0.7rem;
            font-weight: 600;
            color: #1e2a32;
            transition: 0.2s;
        }
        .btn-view:hover {
            background: #f6c90e;
            color: #1e2a32;
            transform: scale(1.02);
        }
        .alert-custom {
            background: #fff8e7;
            border-left: 4px solid #f9a826;
            border-radius: 16px;
            color: #856404;
            padding: 15px 20px;
        }
        /* Small screens extra */
        @media (max-width: 576px) {
            .stat-card h3 {
                font-size: 1.5rem;
            }
            .stat-card {
                padding: 15px;
            }
            .custom-card .card-header {
                font-size: 1rem;
                padding: 14px 18px;
            }
            .table thead th, .table tbody td {
                padding: 10px 12px;
                font-size: 0.75rem;
            }
            .btn-view {
                padding: 4px 12px;
                font-size: 0.65rem;
            }
            .user-info span {
                font-size: 0.85rem;
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <div class="sidebar-brand">
            <h4><i class="fas fa-utensils"></i> Visakh</h4>
            <small>Restaurant Manager</small>
        </div>
        <div class="sidebar-nav">
            <a href="dashboard.php" class="active">
                <i class="fas fa-tachometer-alt"></i> <span>Dashboard</span>
            </a>
            <a href="orders.php">
                <i class="fas fa-shopping-cart"></i> <span>Orders</span>
            </a>
            <?php if(isAdmin() || hasPermission('can_manage_menu')): ?>
            <a href="menu.php">
                <i class="fas fa-utensils"></i> <span>Menu</span>
            </a>
            <?php endif; ?>
            <?php if(isAdmin()): ?>
            <a href="staff.php">
                <i class="fas fa-users"></i> <span>Staff</span>
            </a>
            <?php endif; ?>
            <?php if(isAdmin() || hasPermission('can_manage_inventory')): ?>
            <a href="inventory.php">
                <i class="fas fa-boxes"></i> <span>Inventory</span>
            </a>
            <?php endif; ?>
            <?php if(isAdmin() || hasPermission('can_manage_expenses')): ?>
            <a href="expenses.php">
                <i class="fas fa-money-bill-wave"></i> <span>Expenses</span>
            </a>
            <?php endif; ?>
            <?php if(isAdmin() || hasPermission('can_view_reports')): ?>
            <a href="reports.php">
                <i class="fas fa-chart-line"></i> <span>Reports</span>
            </a>
            <?php endif; ?>
        </div>
        <div class="logout-link">
            <a href="logout.php">
                <i class="fas fa-sign-out-alt"></i> <span>Logout</span>
            </a>
        </div>
    </div>

    <!-- Main Content -->
    <div class="main-content" id="mainContent">
        <!-- Top Bar -->
        <div class="top-bar">
            <div style="display: flex; align-items: center;">
                <button class="menu-toggle" id="menuToggle">
                    <i class="fas fa-bars"></i>
                </button>
                <div class="page-title">
                    <h2>Dashboard</h2>
                    <p>Welcome back, <?php echo htmlspecialchars($_SESSION['user_name'] ?? 'Staff'); ?> 👋</p>
                </div>
            </div>
            <div class="user-info">
                <span><?php echo htmlspecialchars($_SESSION['user_name'] ?? 'User'); ?></span>
                <div class="user-avatar">
                    <?php echo strtoupper(substr($_SESSION['user_name'] ?? 'U', 0, 1)); ?>
                </div>
            </div>
        </div>

        <!-- Stats Cards -->
        <div class="row g-4">
            <div class="col-md-3 col-sm-6">
                <div class="stat-card bg-primary text-white" style="background: linear-gradient(135deg, #4e73df, #224abe);">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6>TOTAL ORDERS</h6>
                            <h3><?php echo number_format($totalOrders); ?></h3>
                        </div>
                        <i class="fas fa-shopping-cart stat-icon"></i>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="stat-card text-white" style="background: linear-gradient(135deg, #f6c23e, #f4b619);">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6>PENDING ORDERS</h6>
                            <h3><?php echo number_format($pendingOrders); ?></h3>
                        </div>
                        <i class="fas fa-clock stat-icon"></i>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="stat-card text-white" style="background: linear-gradient(135deg, #1cc88a, #13855c);">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6>REVENUE (PKR)</h6>
                            <h3>₨ <?php echo number_format($totalRevenue); ?></h3>
                        </div>
                        <i class="fas fa-rupee-sign stat-icon"></i>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="stat-card text-white" style="background: linear-gradient(135deg, #36b9cc, #258391);">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6>TOTAL CUSTOMERS</h6>
                            <h3><?php echo number_format($totalCustomers); ?></h3>
                        </div>
                        <i class="fas fa-users stat-icon"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Extra Stats Row -->
        <div class="row g-4 mt-2">
            <div class="col-md-6">
                <div class="stat-card text-white" style="background: linear-gradient(135deg, #858796, #6c6e7a);">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h6>STAFF MEMBERS</h6>
                            <h3><?php echo number_format($totalStaff); ?></h3>
                        </div>
                        <i class="fas fa-user-tie stat-icon"></i>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="stat-card text-white" style="background: linear-gradient(135deg, #f9a826, #f6c90e);">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h6>AVERAGE ORDER VALUE</h6>
                            <h3>₨ <?php echo $totalOrders > 0 ? number_format($totalRevenue / $totalOrders) : '0'; ?></h3>
                        </div>
                        <i class="fas fa-chart-line stat-icon"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Low Stock Alert -->
        <?php if($lowStock && $lowStock->num_rows > 0): ?>
            <div class="alert alert-custom alert-dismissible fade show mt-4" role="alert">
                <i class="fas fa-exclamation-triangle me-2" style="color: #f9a826;"></i>
                <strong>Low Stock Alert</strong> – Restock these items soon:
                <ul class="mt-2 mb-0 ps-3">
                    <?php while($item = $lowStock->fetch_assoc()): ?>
                        <li><?php echo htmlspecialchars($item['name']); ?> – only <?php echo (int)$item['stock_quantity']; ?> left</li>
                    <?php endwhile; ?>
                </ul>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Recent Orders -->
        <div class="custom-card">
            <div class="card-header">
                <i class="fas fa-clock"></i> Recent Orders
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover">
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
                                        <td><strong>#<?php echo (int)$order['id']; ?></strong></td>
                                        <td><?php echo htmlspecialchars($order['full_name'] ?? 'N/A'); ?></td>
                                        <td>₨ <?php echo number_format((float)($order['total_amount'] ?? 0), 0); ?></td>
                                        <td><?php echo getStatusBadge($order['status'] ?? 'Pending'); ?></td>
                                        <td><?php echo date('d M Y, h:i A', strtotime($order['order_date'] ?? 'now')); ?></td>
                                        <td>
                                            <a href="orders.php?view=<?php echo (int)$order['id']; ?>" class="btn btn-view btn-sm">
                                                View <i class="fas fa-arrow-right ms-1"></i>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr><td colspan="6" class="text-center py-4 text-muted">No orders placed yet.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Toggle sidebar on mobile
        const menuToggle = document.getElementById('menuToggle');
        const sidebar = document.getElementById('sidebar');
        if (menuToggle && sidebar) {
            menuToggle.addEventListener('click', function(e) {
                e.stopPropagation();
                sidebar.classList.toggle('show');
            });
            // Close sidebar when clicking outside on mobile
            document.addEventListener('click', function(event) {
                const isClickInsideSidebar = sidebar.contains(event.target);
                const isClickOnToggle = menuToggle.contains(event.target);
                if (window.innerWidth <= 768 && !isClickInsideSidebar && !isClickOnToggle && sidebar.classList.contains('show')) {
                    sidebar.classList.remove('show');
                }
            });
            // Also close sidebar when a link is clicked (optional)
            const sidebarLinks = sidebar.querySelectorAll('a');
            sidebarLinks.forEach(link => {
                link.addEventListener('click', () => {
                    if (window.innerWidth <= 768) {
                        sidebar.classList.remove('show');
                    }
                });
            });
        }
    </script>
</body>
</html>