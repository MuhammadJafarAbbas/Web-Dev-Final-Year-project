<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

if (!isAdmin() && !hasPermission('can_manage_inventory')) die("Access denied");

// Enable error reporting for debugging (remove after fix)
error_reporting(E_ALL);
ini_set('display_errors', 1);

$message = '';
$messageType = '';

// Update stock
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_stock'])) {
    $id = intval($_POST['id']);
    $new_stock = intval($_POST['stock']);
    
    $stmt = $conn->prepare("UPDATE menu_items SET stock_quantity = ? WHERE id = ?");
    $stmt->bind_param("ii", $new_stock, $id);
    
    if ($stmt->execute()) {
        $message = "Stock updated successfully!";
        $messageType = "success";
    } else {
        $message = "Error updating stock: " . $conn->error;
        $messageType = "danger";
    }
    $stmt->close();
}

// Get all items
$items = $conn->query("SELECT * FROM menu_items ORDER BY stock_quantity ASC");

// Get stats
$totalItems = $conn->query("SELECT COUNT(*) as count FROM menu_items")->fetch_assoc()['count'] ?? 0;
$lowStockCount = $conn->query("SELECT COUNT(*) as count FROM menu_items WHERE stock_quantity <= low_stock_alert")->fetch_assoc()['count'] ?? 0;
$outOfStock = $conn->query("SELECT COUNT(*) as count FROM menu_items WHERE stock_quantity = 0")->fetch_assoc()['count'] ?? 0;

$page_title = "Inventory Management";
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
        /* === Responsive Dashboard Styles (same as dashboard.php) === */
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: #f5f7fb; overflow-x: hidden; }
        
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
        @media (max-width: 768px) {
            .sidebar { transform: translateX(-100%); }
            .sidebar.show { transform: translateX(0); }
            .main-content { margin-left: 0 !important; padding: 15px !important; }
            .top-bar { flex-direction: column; align-items: stretch; text-align: center; }
            .user-info { justify-content: center; }
            .row.g-4 { gap: 1rem !important; }
        }
        @media (min-width: 769px) and (max-width: 991px) {
            .sidebar { width: 240px; }
            .main-content { margin-left: 240px; padding: 20px; }
            .sidebar a span { display: inline-block; }
            .sidebar-brand h4 { font-size: 1.4rem; }
        }
        .main-content {
            margin-left: 270px;
            padding: 30px 35px;
            transition: margin-left 0.3s;
        }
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
            .menu-toggle { display: inline-block; }
            .page-title h2 { font-size: 1.4rem; }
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
        .sidebar .logout-link {
            margin-top: auto;
            border-top: 1px solid rgba(255,255,255,0.08);
            margin-bottom: 20px;
            padding-top: 10px;
        }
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
        .stat-card {
            border-radius: 24px;
            padding: 20px 25px;
            transition: all 0.2s;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
            border: none;
            color: white;
        }
        .stat-card:hover { transform: translateY(-3px); box-shadow: 0 12px 20px -10px rgba(0,0,0,0.15); }
        .stat-card h6 {
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            opacity: 0.8;
            margin-bottom: 12px;
        }
        .stat-card h3 { font-size: 2rem; font-weight: 800; margin: 0; }
        .stat-icon { font-size: 2.2rem; opacity: 0.25; }
        .custom-card {
            background: white;
            border-radius: 24px;
            border: none;
            box-shadow: 0 4px 14px rgba(0,0,0,0.03);
            margin-top: 25px;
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
        .btn-update {
            background: #f9a826;
            border: none;
            border-radius: 30px;
            padding: 5px 16px;
            font-size: 0.7rem;
            font-weight: 600;
            color: #1e2a32;
        }
        .btn-update:hover {
            background: #f6c90e;
        }
        .stock-badge {
            padding: 4px 12px;
            border-radius: 30px;
            font-size: 0.7rem;
            font-weight: 600;
            display: inline-block;
        }
        .stock-high { background: #10b981; color: white; }
        .stock-medium { background: #f59e0b; color: #1e293b; }
        .stock-low { background: #ef4444; color: white; }
        .form-control-sm-custom {
            width: 100px;
            border-radius: 20px;
            border: 1px solid #e2e8f0;
            padding: 5px 10px;
            font-size: 0.8rem;
        }
        /* Small screen adjustments */
        @media (max-width: 576px) {
            .table thead th, .table tbody td {
                padding: 10px 12px;
                font-size: 0.75rem;
            }
            .form-control-sm-custom {
                width: 70px;
                font-size: 0.7rem;
            }
            .btn-update, .btn-view {
                padding: 4px 10px;
                font-size: 0.65rem;
            }
            .stat-card h3 {
                font-size: 1.5rem;
            }
            .stat-card {
                padding: 15px;
            }
            .custom-card .card-header {
                padding: 14px 20px;
                font-size: 1rem;
            }
        }
        @media (max-width: 992px) {
            .sidebar { width: 90px; }
            .sidebar a span { display: none; }
            .sidebar-brand h4 { font-size: 1.2rem; }
            .sidebar-brand small { display: none; }
            .main-content { margin-left: 90px; padding: 20px; }
        }
        @media (max-width: 768px) {
            .main-content { margin-left: 0; padding: 15px; }
            .sidebar { transform: translateX(-100%); }
            .top-bar { flex-direction: column; align-items: stretch; text-align: center; }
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
        <a href="orders.php"><i class="fas fa-shopping-cart"></i> <span>Orders</span></a>
        <?php if(isAdmin() || hasPermission('can_manage_menu')): ?>
            <a href="menu.php"><i class="fas fa-utensils"></i> <span>Menu</span></a>
        <?php endif; ?>
        <?php if(isAdmin()): ?>
            <a href="staff.php"><i class="fas fa-users"></i> <span>Staff</span></a>
        <?php endif; ?>
        <?php if(isAdmin() || hasPermission('can_manage_inventory')): ?>
            <a href="inventory.php" class="active"><i class="fas fa-boxes"></i> <span>Inventory</span></a>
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

    <!-- Stats Cards -->
    <div class="row g-4">
        <div class="col-md-4">
            <div class="stat-card" style="background: linear-gradient(135deg, #4e73df, #224abe);">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6>Total Items</h6>
                        <h3><?php echo $totalItems; ?></h3>
                    </div>
                    <i class="fas fa-utensils stat-icon"></i>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card" style="background: linear-gradient(135deg, #f6c23e, #f4b619); color: #1e293b;">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6>Low Stock Items</h6>
                        <h3><?php echo $lowStockCount; ?></h3>
                    </div>
                    <i class="fas fa-exclamation-triangle stat-icon"></i>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card" style="background: linear-gradient(135deg, #e74a3b, #c0392b);">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6>Out of Stock</h6>
                        <h3><?php echo $outOfStock; ?></h3>
                    </div>
                    <i class="fas fa-times-circle stat-icon"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Search & Filter Card -->
    <div class="custom-card">
        <div class="card-header">
            <i class="fas fa-search"></i> Filter & Search
        </div>
        <div class="card-body p-4">
            <div class="row g-3">
                <div class="col-md-6">
                    <input type="text" id="searchInput" class="form-control" placeholder="🔍 Search by item name...">
                </div>
                <div class="col-md-6 text-md-end">
                    <button class="btn btn-view" id="filterLowStockBtn">Show Low Stock Only</button>
                    <button class="btn btn-outline-secondary" id="resetFilterBtn">Show All</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Inventory Table -->
    <div class="custom-card">
        <div class="card-header">
            <i class="fas fa-boxes"></i> Stock Details
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover" id="inventoryTable">
                    <thead>
                        <tr>
                            <th>Item Name</th>
                            <th>Category</th>
                            <th>Current Stock</th>
                            <th>Low Stock Alert</th>
                            <th>Status</th>
                            <th>Update Stock</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($item = $items->fetch_assoc()): 
                            $stockQuantity = (int)$item['stock_quantity'];
                            $lowAlert = (int)$item['low_stock_alert'];
                            if($stockQuantity <= 0) {
                                $stockStatus = 'Out of Stock';
                                $statusClass = 'stock-low';
                            } elseif($stockQuantity <= $lowAlert) {
                                $stockStatus = 'Low Stock';
                                $statusClass = 'stock-medium';
                            } else {
                                $stockStatus = 'In Stock';
                                $statusClass = 'stock-high';
                            }
                            $isLowStock = ($stockStatus != 'In Stock') ? 'yes' : 'no';
                            $itemNameLower = strtolower($item['name']);
                        ?>
                        <tr data-name="<?php echo htmlspecialchars($itemNameLower); ?>" data-lowstock="<?php echo $isLowStock; ?>">
                            <td><strong><?php echo htmlspecialchars($item['name']); ?></strong></td>
                            <td><span class="badge bg-secondary"><?php echo htmlspecialchars($item['category']); ?></span></td>
                            <td class="<?php echo ($stockQuantity <= $lowAlert) ? 'text-danger fw-bold' : ''; ?>">
                                <?php echo $stockQuantity; ?>
                            </td>
                            <td><?php echo $lowAlert; ?></td>
                            <td><span class="stock-badge <?php echo $statusClass; ?>"><?php echo $stockStatus; ?></span></td>
                            <td>
                                <form method="POST" class="d-flex gap-2 align-items-center">
                                    <input type="hidden" name="id" value="<?php echo $item['id']; ?>">
                                    <input type="number" name="stock" value="<?php echo $stockQuantity; ?>" class="form-control-sm-custom" min="0" required>
                                    <button type="submit" name="update_stock" class="btn-update">
                                        <i class="fas fa-save"></i> Update
                                    </button>
                                </form>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                        <?php if($items->num_rows == 0): ?>
                        <tr><td colspan="6" class="text-center py-4">No menu items found.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Filter low stock only
    document.getElementById('filterLowStockBtn').addEventListener('click', function() {
        let rows = document.querySelectorAll('#inventoryTable tbody tr');
        rows.forEach(row => {
            let lowStock = row.getAttribute('data-lowstock');
            if (lowStock === 'yes') {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        });
    });

    // Reset filter
    document.getElementById('resetFilterBtn').addEventListener('click', function() {
        let rows = document.querySelectorAll('#inventoryTable tbody tr');
        rows.forEach(row => row.style.display = '');
        document.getElementById('searchInput').value = '';
    });

    // Search functionality
    document.getElementById('searchInput').addEventListener('keyup', function() {
        let searchValue = this.value.toLowerCase();
        let rows = document.querySelectorAll('#inventoryTable tbody tr');
        rows.forEach(row => {
            let name = row.getAttribute('data-name');
            if (name && name.includes(searchValue)) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        });
    });

    // Toggle sidebar on mobile
    const menuToggle = document.getElementById('menuToggle');
    const sidebar = document.getElementById('sidebar');
    if (menuToggle && sidebar) {
        menuToggle.addEventListener('click', function(e) {
            e.stopPropagation();
            sidebar.classList.toggle('show');
        });
        document.addEventListener('click', function(event) {
            if (window.innerWidth <= 768 && !sidebar.contains(event.target) && !menuToggle.contains(event.target) && sidebar.classList.contains('show')) {
                sidebar.classList.remove('show');
            }
        });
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