<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
if (!isAdmin() && !hasPermission('can_manage_expenses')) die("Access denied");

$message = '';
$messageType = '';

// Add expense
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_expense'])) {
    $date = $_POST['expense_date'];
    $category = sanitize($_POST['category']);
    $desc = sanitize($_POST['description']);
    $amount = floatval($_POST['amount']);
    
    $stmt = $conn->prepare("INSERT INTO expenses (expense_date, category, description, amount, created_by) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("sssdi", $date, $category, $desc, $amount, $_SESSION['user_id']);
    
    if ($stmt->execute()) {
        $message = "Expense added successfully!";
        $messageType = "success";
    } else {
        $message = "Error: " . $stmt->error;
        $messageType = "danger";
    }
    $stmt->close();
}

// Delete expense
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    if ($conn->query("DELETE FROM expenses WHERE id = $id")) {
        $message = "Expense deleted successfully!";
        $messageType = "success";
    } else {
        $message = "Delete failed: " . $conn->error;
        $messageType = "danger";
    }
}

$expenses = $conn->query("SELECT * FROM expenses ORDER BY expense_date DESC");

$totalResult = $conn->query("SELECT SUM(amount) as total FROM expenses")->fetch_assoc();
$total_expenses = $totalResult['total'] ?? 0;

$currentMonth = date('Y-m');
$monthlyResult = $conn->query("SELECT SUM(amount) as total FROM expenses WHERE DATE_FORMAT(expense_date, '%Y-%m') = '$currentMonth'")->fetch_assoc();
$monthly_expenses = $monthlyResult['total'] ?? 0;

$categories = $conn->query("SELECT category, SUM(amount) as total FROM expenses GROUP BY category ORDER BY total DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Expense Management - Visakh</title>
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
        <a href="expenses.php" class="active"><i class="fas fa-money-bill"></i> Expenses</a>
    <?php endif; ?>
    <?php if(isAdmin() || hasPermission('can_view_reports')): ?>
        <a href="reports.php"><i class="fas fa-chart-line"></i> Reports</a>
    <?php endif; ?>
    <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
</div>

<div class="content">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2><i class="fas fa-money-bill"></i> Expense Management</h2>
        <button class="btn btn-danger" id="addExpenseBtn">
            <i class="fas fa-plus"></i> Add Expense
        </button>
    </div>

    <?php if($message): ?>
        <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show" role="alert">
            <?php echo $message; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="row">
        <div class="col-md-6">
            <div class="stat-card bg-danger">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6>Total Expenses (All Time)</h6>
                        <h3>Rs. <?php echo number_format((float)$total_expenses, 0); ?></h3>
                    </div>
                    <i class="fas fa-chart-line fa-3x opacity-50"></i>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="stat-card bg-warning text-dark">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6>This Month</h6>
                        <h3>Rs. <?php echo number_format((float)$monthly_expenses, 0); ?></h3>
                    </div>
                    <i class="fas fa-calendar-alt fa-3x opacity-50"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="row mt-3">
        <div class="col-md-8">
            <div class="card shadow-sm">
                <div class="card-header bg-white">
                    <h5 class="mb-0">Expense Records</h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-dark">
                                <tr>
                                    <th>Date</th>
                                    <th>Category</th>
                                    <th>Description</th>
                                    <th>Amount (PKR)</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if($expenses->num_rows > 0): ?>
                                    <?php while($exp = $expenses->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo date('d-m-Y', strtotime($exp['expense_date'])); ?></td>
                                        <td><span class="badge bg-secondary"><?php echo htmlspecialchars($exp['category']); ?></span></td>
                                        <td><?php echo htmlspecialchars($exp['description']); ?></td>
                                        <td>Rs. <?php echo number_format((float)$exp['amount'], 0); ?></td>
                                        <td>
                                            <a href="?delete=<?php echo $exp['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this expense?')">
                                                <i class="fas fa-trash"></i> Delete
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr><td colspan="5" class="text-center">
                                        No expenses recorded yet. 
                                        <a href="#" id="clickableEmptyLink" style="text-decoration: underline; cursor: pointer;">Click here to add an expense</a>
                                    </td>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card shadow-sm">
                <div class="card-header bg-white">
                    <h5 class="mb-0">Category-wise Breakdown</h5>
                </div>
                <div class="card-body">
                    <?php if($categories->num_rows > 0): ?>
                        <?php while($cat = $categories->fetch_assoc()): ?>
                            <div class="mb-2">
                                <div class="d-flex justify-content-between">
                                    <span><?php echo htmlspecialchars($cat['category']); ?></span>
                                    <span class="fw-bold">Rs. <?php echo number_format((float)$cat['total'], 0); ?></span>
                                </div>
                                <div class="progress" style="height: 8px;">
                                    <?php $percent = ($total_expenses > 0) ? ($cat['total'] / $total_expenses) * 100 : 0; ?>
                                    <div class="progress-bar bg-danger" style="width: <?php echo $percent; ?>%"></div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <p class="text-muted">No data yet.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add Expense Modal -->
<div class="modal fade" id="addExpenseModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title"><i class="fas fa-plus"></i> Add New Expense</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="add_expense" value="1">
                    <div class="mb-3">
                        <label>Date</label>
                        <input type="date" name="expense_date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label>Category</label>
                        <select name="category" class="form-control" required>
                            <option value="">Select Category</option>
                            <option>Rent</option>
                            <option>Utilities (Electricity/Water/Gas)</option>
                            <option>Ingredients (Raw Materials)</option>
                            <option>Salaries</option>
                            <option>Marketing</option>
                            <option>Maintenance</option>
                            <option>Other</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label>Description</label>
                        <textarea name="description" class="form-control" rows="3" placeholder="e.g., Chicken purchase, Electricity bill..."></textarea>
                    </div>
                    <div class="mb-3">
                        <label>Amount (PKR)</label>
                        <input type="number" name="amount" step="0.01" class="form-control" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger">Save Expense</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Ensure the modal opens when clicking the main button OR the empty state link
    document.getElementById('addExpenseBtn').addEventListener('click', function() {
        var myModal = new bootstrap.Modal(document.getElementById('addExpenseModal'));
        myModal.show();
    });
    
    var emptyLink = document.getElementById('clickableEmptyLink');
    if (emptyLink) {
        emptyLink.addEventListener('click', function(e) {
            e.preventDefault();
            var myModal = new bootstrap.Modal(document.getElementById('addExpenseModal'));
            myModal.show();
        });
    }
</script>
</body>
</html>