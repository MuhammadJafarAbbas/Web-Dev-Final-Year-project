<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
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

$page_title = "Order Management";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title><?php echo $page_title; ?> | Visakh Restaurant</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300;14..32,400;14..32,500;14..32,600;14..32,700&display=swap" rel="stylesheet">
    <style>
        /* === Consistent Dashboard Styles + Responsive Fixes === */
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: #f5f7fb; overflow-x: hidden; }
        
        /* Sidebar - desktop */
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
        /* Mobile sidebar hidden by default */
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
            .d-flex.gap-2 {
                flex-wrap: wrap;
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
        .sidebar-brand h4 { color: #f9a826; font-weight: 700; margin: 0; font-size: 1.6rem; }
        .sidebar-brand small { color: #a0aec0; font-size: 0.7rem; }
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
        .sidebar a i { width: 22px; font-size: 1.1rem; }
        .sidebar a:hover { background: rgba(249,168,38,0.12); color: #f9a826; padding-left: 30px; }
        .sidebar a.active {
            background: linear-gradient(90deg, #f9a826, #f6c90e);
            color: #1e2a32;
            font-weight: 600;
            border-radius: 0 30px 30px 0;
            box-shadow: 0 4px 10px rgba(249,168,38,0.3);
        }
        /* Keep logout link at bottom */
        .sidebar .logout-link {
            margin-top: auto;
            border-top: 1px solid rgba(255,255,255,0.08);
            margin-bottom: 20px;
            padding-top: 10px;
        }
        .sidebar .logout-link a {
            margin-top: 0;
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
        .user-info span { font-weight: 500; color: #1e293b; }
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
        .custom-card {
            background: white;
            border-radius: 24px;
            border: none;
            box-shadow: 0 4px 14px rgba(0,0,0,0.03);
            margin-top: 0;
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
        .custom-card .card-header i { color: #f9a826; margin-right: 10px; }
        .table { margin-bottom: 0; }
        .table thead th {
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
            color: #475569;
            font-weight: 600;
            font-size: 0.8rem;
            padding: 14px 20px;
        }
        .table tbody td {
            padding: 12px 20px;
            vertical-align: middle;
            color: #334155;
            border-bottom: 1px solid #f1f5f9;
        }
        .status-badge {
            padding: 4px 12px;
            border-radius: 30px;
            font-size: 0.7rem;
            font-weight: 600;
            display: inline-block;
        }
        .status-Pending { background: #fef3c7; color: #92400e; }
        .status-Preparing { background: #dbeafe; color: #1e40af; }
        .status-Ready { background: #dcfce7; color: #166534; }
        .status-Completed { background: #d1fae5; color: #065f46; }
        .btn-sm-custom {
            border-radius: 30px;
            padding: 4px 12px;
            font-size: 0.7rem;
            font-weight: 500;
        }
        .form-select-sm-custom {
            border-radius: 30px;
            font-size: 0.7rem;
            padding: 4px 8px;
            width: auto;
            min-width: 110px;
        }
        /* Make forms inside table stack on very small screens */
        @media (max-width: 576px) {
            .table thead th, .table tbody td {
                padding: 10px 12px;
                font-size: 0.75rem;
            }
            .d-flex.gap-2 {
                flex-direction: column;
                align-items: stretch;
            }
            .form-select-sm-custom {
                width: 100%;
                min-width: unset;
            }
            .btn-sm-custom {
                width: 100%;
                text-align: center;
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
        <a href="dashboard.php"><i class="fas fa-tachometer-alt"></i> <span>Dashboard</span></a>
        <a href="orders.php" class="active"><i class="fas fa-shopping-cart"></i> <span>Orders</span></a>
        <?php if(isAdmin() || hasPermission('can_manage_menu')): ?>
            <a href="menu.php"><i class="fas fa-utensils"></i> <span>Menu</span></a>
        <?php endif; ?>
        <?php if(isAdmin()): ?>
            <a href="staff.php"><i class="fas fa-users"></i> <span>Staff</span></a>
        <?php endif; ?>
        <?php if(isAdmin() || hasPermission('can_manage_inventory')): ?>
            <a href="inventory.php"><i class="fas fa-boxes"></i> <span>Inventory</span></a>
        <?php endif; ?>
        <?php if(isAdmin() || hasPermission('can_manage_expenses')): ?>
            <a href="expenses.php"><i class="fas fa-money-bill-wave"></i> <span>Expenses</span></a>
        <?php endif; ?>
        <?php if(isAdmin() || hasPermission('can_view_reports')): ?>
            <a href="reports.php"><i class="fas fa-chart-line"></i> <span>Reports</span></a>
        <?php endif; ?>
    </div>
    <div class="logout-link">
        <a href="logout.php"><i class="fas fa-sign-out-alt"></i> <span>Logout</span></a>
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
                <h2><?php echo $page_title; ?></h2>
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

    <!-- Message Alert -->
    <?php if($message): ?>
        <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show" role="alert">
            <?php echo $message; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Orders Table -->
    <div class="custom-card">
        <div class="card-header">
            <i class="fas fa-list"></i> All Orders
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Order #</th>
                            <th>Customer</th>
                            <th>Total (PKR)</th>
                            <th>Status</th>
                            <th>Assigned Staff</th>
                            <th>Date</th>
                            <th>Invoice</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($order = $orders->fetch_assoc()): ?>
                        <tr>
                            <td><strong>#<?php echo (int)$order['id']; ?></strong></td>
                            <td><?php echo htmlspecialchars($order['customer_name']); ?></td>
                            <td>Rs. <?php echo number_format((float)$order['total_amount'], 0); ?></td>
                            
                            <!-- Status Update Form -->
                            <td>
                                <form method="POST" class="d-flex align-items-center gap-2 flex-wrap">
                                    <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                    <select name="status" class="form-select form-select-sm-custom">
                                        <option value="Pending" <?php echo $order['status']=='Pending' ? 'selected' : ''; ?>>Pending</option>
                                        <option value="Preparing" <?php echo $order['status']=='Preparing' ? 'selected' : ''; ?>>Preparing</option>
                                        <option value="Ready" <?php echo $order['status']=='Ready' ? 'selected' : ''; ?>>Ready</option>
                                        <option value="Completed" <?php echo $order['status']=='Completed' ? 'selected' : ''; ?>>Completed</option>
                                    </select>
                                    <button type="submit" name="update_status" class="btn btn-view btn-sm-custom">
                                        <i class="fas fa-sync-alt"></i> Update
                                    </button>
                                </form>
                            </td>
                            
                            <!-- Staff Assignment (Admin only) -->
                            <td>
                                <?php if(isAdmin()): ?>
                                    <form method="POST" class="d-flex align-items-center gap-2 flex-wrap">
                                        <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                        <select name="staff_id" class="form-select form-select-sm-custom">
                                            <option value="">Unassigned</option>
                                            <?php 
                                            $staff_list->data_seek(0);
                                            while($staff = $staff_list->fetch_assoc()): ?>
                                                <option value="<?php echo $staff['id']; ?>" <?php echo ($order['assigned_staff_id'] == $staff['id']) ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($staff['full_name']); ?>
                                                </option>
                                            <?php endwhile; ?>
                                        </select>
                                        <button type="submit" name="assign_staff" class="btn btn-outline-secondary btn-sm-custom">
                                            <i class="fas fa-user-check"></i> Assign
                                        </button>
                                    </form>
                                <?php else: 
                                    echo htmlspecialchars($order['staff_name'] ?? '—');
                                endif; ?>
                            </td>
                            
                            <td><?php echo date('d M Y, h:i A', strtotime($order['order_date'])); ?></td>
                            <td>
                                <a href="invoice.php?id=<?php echo $order['id']; ?>" class="btn btn-view btn-sm-custom">
                                    <i class="fas fa-file-invoice"></i> Invoice
                                </a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                        <?php if($orders->num_rows == 0): ?>
                        <tr>
                            <td colspan="7" class="text-center py-4">No orders found.</td>
                        </tr>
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
            if (window.innerWidth <= 768 && !sidebar.contains(event.target) && !menuToggle.contains(event.target) && sidebar.classList.contains('show')) {
                sidebar.classList.remove('show');
            }
        });
        // Close sidebar after clicking a link (mobile)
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