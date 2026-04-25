<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
if (!isAdmin() && !hasPermission('can_view_reports')) die("Access denied");

// Get date range from query string
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01');
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-t');

$start_date = $conn->real_escape_string($start_date);
$end_date = $conn->real_escape_string($end_date);

// Income
$incomeResult = $conn->query("SELECT SUM(total_amount) as income FROM orders WHERE status='Completed' AND DATE(order_date) BETWEEN '$start_date' AND '$end_date'")->fetch_assoc();
$total_income = $incomeResult['income'] ?? 0;

// Expenses
$expenseResult = $conn->query("SELECT SUM(amount) as expenses FROM expenses WHERE expense_date BETWEEN '$start_date' AND '$end_date'")->fetch_assoc();
$total_expenses = $expenseResult['expenses'] ?? 0;

$profit = $total_income - $total_expenses;

// Order stats
$order_stats = $conn->query("SELECT status, COUNT(*) as count FROM orders WHERE DATE(order_date) BETWEEN '$start_date' AND '$end_date' GROUP BY status");

// Top items
$top_items = $conn->query("SELECT m.name, SUM(oi.quantity) as total_qty, SUM(oi.subtotal) as revenue 
                           FROM order_items oi 
                           JOIN orders o ON oi.order_id = o.id 
                           JOIN menu_items m ON oi.menu_id = m.id 
                           WHERE o.status='Completed' AND DATE(o.order_date) BETWEEN '$start_date' AND '$end_date'
                           GROUP BY oi.menu_id 
                           ORDER BY revenue DESC LIMIT 5");

// Daily sales
$daily_sales = $conn->query("SELECT DATE(order_date) as day, SUM(total_amount) as daily_total 
                             FROM orders 
                             WHERE status='Completed' AND DATE(order_date) BETWEEN '$start_date' AND '$end_date'
                             GROUP BY DATE(order_date) 
                             ORDER BY day ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profit & Loss - Visakh</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
        .stat-card {
            border-radius: 10px;
            padding: 20px;
            color: white;
            margin-bottom: 20px;
            transition: transform 0.2s;
        }
        .stat-card:hover { transform: translateY(-5px); }
        @media (max-width: 768px) {
            .sidebar { width: 100%; position: relative; min-height: auto; }
            .content { margin-left: 0; }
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
        <a href="inventory.php"><i class="fas fa-boxes"></i> Inventory</a>
    <?php endif; ?>
    <?php if(isAdmin() || hasPermission('can_manage_expenses')): ?>
        <a href="expenses.php"><i class="fas fa-money-bill"></i> Expenses</a>
    <?php endif; ?>
    <?php if(isAdmin() || hasPermission('can_view_reports')): ?>
        <a href="reports.php" class="active"><i class="fas fa-chart-line"></i> Reports</a>
    <?php endif; ?>
    <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
</div>

<div class="content">
    <h2><i class="fas fa-chart-line"></i> Profit & Loss Analysis</h2>

    <!-- Date Filter Form - No JavaScript Required -->
    <div class="card shadow-sm mb-4">
        <div class="card-body">
            <form method="GET" action="reports.php" class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label class="form-label">Start Date</label>
                    <input type="date" name="start_date" value="<?php echo $start_date; ?>" class="form-control">
                </div>
                <div class="col-md-4">
                    <label class="form-label">End Date</label>
                    <input type="date" name="end_date" value="<?php echo $end_date; ?>" class="form-control">
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100">Filter</button>
                </div>
                <div class="col-md-2">
                    <a href="reports.php" class="btn btn-secondary w-100">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <!-- Stats Cards -->
    <div class="row mb-4">
        <div class="col-md-4">
            <div class="stat-card bg-success">
                <div class="d-flex justify-content-between align-items-center">
                    <div><h6>Total Income</h6><h3>Rs. <?php echo number_format((float)$total_income, 0); ?></h3></div>
                    <i class="fas fa-rupee-sign fa-3x opacity-50"></i>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card bg-danger">
                <div class="d-flex justify-content-between align-items-center">
                    <div><h6>Total Expenses</h6><h3>Rs. <?php echo number_format((float)$total_expenses, 0); ?></h3></div>
                    <i class="fas fa-chart-line fa-3x opacity-50"></i>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card bg-primary">
                <div class="d-flex justify-content-between align-items-center">
                    <div><h6>Net Profit</h6><h3>Rs. <?php echo number_format((float)$profit, 0); ?></h3></div>
                    <i class="fas fa-chart-bar fa-3x opacity-50"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-6">
            <div class="card shadow-sm">
                <div class="card-header bg-white"><h5>Order Status Summary</h5></div>
                <div class="card-body"><canvas id="orderChart" height="250"></canvas></div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card shadow-sm">
                <div class="card-header bg-white"><h5>Daily Sales Trend</h5></div>
                <div class="card-body"><canvas id="dailySalesChart" height="250"></canvas></div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm mt-4">
        <div class="card-header bg-white"><h5>Top Selling Items</h5></div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead class="table-dark"><tr><th>Item Name</th><th>Quantity Sold</th><th>Revenue (PKR)</th></tr></thead>
                    <tbody>
                        <?php if($top_items->num_rows > 0): while($item = $top_items->fetch_assoc()): ?>
                        <tr><td><?php echo htmlspecialchars($item['name']); ?></td><td><?php echo (int)$item['total_qty']; ?> units</td><td>Rs. <?php echo number_format((float)$item['revenue'], 0); ?></td></tr>
                        <?php endwhile; else: ?>
                        <tr><td colspan="3" class="text-center">No completed orders in this period.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Order status pie chart
    const ctx = document.getElementById('orderChart').getContext('2d');
    const statusLabels = []; const statusCounts = [];
    <?php while($row = $order_stats->fetch_assoc()): ?>
        statusLabels.push('<?php echo $row['status']; ?>');
        statusCounts.push(<?php echo $row['count']; ?>);
    <?php endwhile; ?>
    new Chart(ctx, { type: 'pie', data: { labels: statusLabels, datasets: [{ data: statusCounts, backgroundColor: ['#ffc107','#17a2b8','#007bff','#28a745','#dc3545'] }] }, options: { responsive: true } });

    // Daily sales line chart
    const dailyCtx = document.getElementById('dailySalesChart').getContext('2d');
    const dailyLabels = []; const dailyTotals = [];
    <?php while($row = $daily_sales->fetch_assoc()): ?>
        dailyLabels.push('<?php echo date('d M', strtotime($row['day'])); ?>');
        dailyTotals.push(<?php echo (float)$row['daily_total']; ?>);
    <?php endwhile; ?>
    new Chart(dailyCtx, { type: 'line', data: { labels: dailyLabels, datasets: [{ label: 'Daily Revenue (PKR)', data: dailyTotals, borderColor: '#28a745', backgroundColor: 'rgba(40,167,69,0.1)', fill: true, tension: 0.3 }] }, options: { responsive: true, scales: { y: { beginAtZero: true } } } });
</script>
</body>
</html>