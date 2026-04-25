<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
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
    
    // Use prepared statement to avoid SQL issues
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
    
    // Don't redirect immediately so message can be shown
    // header("Location: inventory.php");
    // exit();
}

// Get all items
$items = $conn->query("SELECT * FROM menu_items ORDER BY stock_quantity ASC");

// Get stats
$totalItems = $conn->query("SELECT COUNT(*) as count FROM menu_items")->fetch_assoc()['count'] ?? 0;
$lowStockCount = $conn->query("SELECT COUNT(*) as count FROM menu_items WHERE stock_quantity <= low_stock_alert")->fetch_assoc()['count'] ?? 0;
$outOfStock = $conn->query("SELECT COUNT(*) as count FROM menu_items WHERE stock_quantity = 0")->fetch_assoc()['count'] ?? 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventory Management - Visakh</title>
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
        .sidebar a:hover {
            background: #34495e;
            padding-left: 30px;
        }
        .sidebar a.active {
            background: #3498db;
        }
        .content {
            margin-left: 260px;
            padding: 20px;
        }
        .stat-card {
            border-radius: 10px;
            padding: 20px;
            color: white;
            margin-bottom: 20px;
            transition: transform 0.2s;
        }
        .stat-card:hover { transform: translateY(-5px); }
        .stock-badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
            display: inline-block;
        }
        .stock-high { background: #28a745; color: white; }
        .stock-medium { background: #ffc107; color: #333; }
        .stock-low { background: #dc3545; color: white; }
        @media (max-width: 768px) {
            .sidebar { width: 100%; position: relative; min-height: auto; }
            .content { margin-left: 0; }
        }
        .table th, .table td {
            vertical-align: middle;
        }
    </style>
</head>
<body>
<div class="sidebar">
    <div class="text-center py-4">
        <h4 class="text-white">Visakh RMS</h4>
        <small class="text-white-50">Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?></small>
    </div>
    <a href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
    <a href="orders.php"><i class="fas fa-shopping-cart"></i> Orders</a>
    <?php if(isAdmin() || hasPermission('can_manage_menu')): ?>
        <a href="menu.php"><i class="fas fa-utensils"></i> Menu</a>
    <?php endif; ?>
    <?php if(isAdmin()): ?>
        <a href="staff.php"><i class="fas fa-users"></i> Staff</a>
    <?php endif; ?>
    <?php if(isAdmin() || hasPermission('can_manage_inventory')): ?>
        <a href="inventory.php" class="active"><i class="fas fa-boxes"></i> Inventory</a>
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
    <h2><i class="fas fa-boxes"></i> Inventory Management</h2>
    
    <!-- Display message if any -->
    <?php if($message): ?>
        <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show" role="alert">
            <?php echo $message; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <!-- Stats Cards -->
    <div class="row mt-3">
        <div class="col-md-4">
            <div class="stat-card bg-primary">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6>Total Items</h6>
                        <h3><?php echo $totalItems; ?></h3>
                    </div>
                    <i class="fas fa-utensils fa-3x opacity-50"></i>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card bg-warning text-dark">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6>Low Stock Items</h6>
                        <h3><?php echo $lowStockCount; ?></h3>
                    </div>
                    <i class="fas fa-exclamation-triangle fa-3x opacity-50"></i>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card bg-danger">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6>Out of Stock</h6>
                        <h3><?php echo $outOfStock; ?></h3>
                    </div>
                    <i class="fas fa-times-circle fa-3x opacity-50"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Search & Filter -->
    <div class="card shadow-sm mt-3">
        <div class="card-body">
            <div class="row">
                <div class="col-md-6">
                    <input type="text" id="searchInput" class="form-control" placeholder="🔍 Search by item name...">
                </div>
                <div class="col-md-6 text-end">
                    <button class="btn btn-outline-secondary" id="filterLowStockBtn">Show Low Stock Only</button>
                    <button class="btn btn-outline-primary" id="resetFilterBtn">Show All</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Inventory Table -->
    <div class="card shadow-sm mt-3">
        <div class="card-header bg-white">
            <h5 class="mb-0">Stock Details</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0" id="inventoryTable">
                    <thead class="table-dark">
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
                            // Determine stock status
                            if($item['stock_quantity'] <= 0) {
                                $stockStatus = 'Out of Stock';
                                $statusClass = 'stock-low';
                            } elseif($item['stock_quantity'] <= $item['low_stock_alert']) {
                                $stockStatus = 'Low Stock';
                                $statusClass = 'stock-medium';
                            } else {
                                $stockStatus = 'In Stock';
                                $statusClass = 'stock-high';
                            }
                            
                            // Get low stock flag for filtering (yes/no)
                            $isLowStock = ($stockStatus != 'In Stock') ? 'yes' : 'no';
                            $itemNameLower = strtolower($item['name']);
                        ?>
                        <tr data-name="<?php echo $itemNameLower; ?>" data-lowstock="<?php echo $isLowStock; ?>">
                            <td><strong><?php echo htmlspecialchars($item['name']); ?></strong></td>
                            <td><span class="badge bg-secondary"><?php echo htmlspecialchars($item['category']); ?></span></td>
                            <td class="<?php echo ($item['stock_quantity'] <= $item['low_stock_alert']) ? 'text-danger fw-bold' : ''; ?>">
                                <?php echo $item['stock_quantity']; ?>
                            </td>
                            <td><?php echo $item['low_stock_alert']; ?></td>
                            <td><span class="stock-badge <?php echo $statusClass; ?>"><?php echo $stockStatus; ?></span></td>
                            <td>
                                <form method="POST" class="row g-1 align-items-center">
                                    <input type="hidden" name="id" value="<?php echo $item['id']; ?>">
                                    <div class="col-auto">
                                        <input type="number" name="stock" value="<?php echo $item['stock_quantity']; ?>" class="form-control form-control-sm" style="width:100px" min="0" required>
                                    </div>
                                    <div class="col-auto">
                                        <button type="submit" name="update_stock" class="btn btn-sm btn-primary">
                                            <i class="fas fa-save"></i> Update
                                        </button>
                                    </div>
                                </form>
                            </td>
                        </tr>
                        <?php endwhile; ?>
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
            if (name.includes(searchValue)) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        });
    });
</script>
</body>
</html>