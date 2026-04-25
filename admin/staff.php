<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';   // ← ADDED for sanitize()
requireAdmin(); // only admin can access

// Handle add/edit/delete staff
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'];
    if ($action == 'add') {
        $full_name = sanitize($_POST['full_name']);
        $email = sanitize($_POST['email']);
        $phone = sanitize($_POST['phone']);
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO users (username, email, password, full_name, phone, user_type) VALUES (?, ?, ?, ?, ?, 'staff')");
        $stmt->bind_param("sssss", $email, $email, $password, $full_name, $phone);
        $stmt->execute();
        $staff_id = $conn->insert_id;
        
        // Insert default permissions (all off except orders)
        $perm_stmt = $conn->prepare("INSERT INTO staff_permissions (user_id, can_manage_orders) VALUES (?, 1)");
        $perm_stmt->bind_param("i", $staff_id);
        $perm_stmt->execute();
    } elseif ($action == 'edit') {
        $id = intval($_POST['id']);
        $full_name = sanitize($_POST['full_name']);
        $email = sanitize($_POST['email']);
        $phone = sanitize($_POST['phone']);
        $stmt = $conn->prepare("UPDATE users SET full_name=?, email=?, phone=? WHERE id=?");
        $stmt->bind_param("sssi", $full_name, $email, $phone, $id);
        $stmt->execute();
    } elseif ($action == 'delete') {
        $id = intval($_POST['id']);
        $conn->query("DELETE FROM users WHERE id=$id AND user_type='staff'");
    } elseif ($action == 'update_perms') {
        $staff_id = intval($_POST['staff_id']);
        $can_manage_menu = isset($_POST['can_manage_menu']) ? 1 : 0;
        $can_manage_inventory = isset($_POST['can_manage_inventory']) ? 1 : 0;
        $can_manage_expenses = isset($_POST['can_manage_expenses']) ? 1 : 0;
        $can_view_reports = isset($_POST['can_view_reports']) ? 1 : 0;
        $can_manage_orders = isset($_POST['can_manage_orders']) ? 1 : 0;
        $perm_stmt = $conn->prepare("UPDATE staff_permissions SET can_manage_menu=?, can_manage_inventory=?, can_manage_expenses=?, can_view_reports=?, can_manage_orders=? WHERE user_id=?");
        $perm_stmt->bind_param("iiiiii", $can_manage_menu, $can_manage_inventory, $can_manage_expenses, $can_view_reports, $can_manage_orders, $staff_id);
        $perm_stmt->execute();
    }
    header("Location: staff.php");
    exit();
}

$staff_members = $conn->query("SELECT * FROM users WHERE user_type='staff' ORDER BY id DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Staff Management - Visakh</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .sidebar { min-height: 100vh; background: #2c3e50; float: left; width: 250px; }
        .content { margin-left: 250px; padding: 20px; }
        .sidebar a { color: white; text-decoration: none; padding: 12px 20px; display: block; }
        .sidebar a:hover { background: #34495e; }
        .sidebar a.active { background: #3498db; }
    </style>
</head>
<body>
<div class="sidebar">
    <div class="text-center py-4"><h4 class="text-white">Visakh RMS</h4></div>
    <a href="dashboard.php"><i class="fas fa-dashboard"></i> Dashboard</a>
    <a href="orders.php"><i class="fas fa-shopping-cart"></i> Orders</a>
    <a href="menu.php"><i class="fas fa-utensils"></i> Menu</a>
    <a href="staff.php" class="active"><i class="fas fa-users"></i> Staff</a>
    <a href="inventory.php"><i class="fas fa-boxes"></i> Inventory</a>
    <a href="expenses.php"><i class="fas fa-money-bill"></i> Expenses</a>
    <a href="reports.php"><i class="fas fa-chart-line"></i> Reports</a>
    <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
</div>
<div class="content">
    <div class="d-flex justify-content-between mb-3">
        <h2>Staff Management</h2>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addStaffModal">+ Add New Staff</button>
    </div>
    <div class="card">
        <div class="card-body">
            <table class="table table-bordered">
                <thead>
                    <tr><th>ID</th><th>Full Name</th><th>Email</th><th>Phone</th><th>Permissions</th><th>Actions</th></tr>
                </thead>
                <tbody>
                    <?php while($staff = $staff_members->fetch_assoc()): 
                        $perms = $conn->query("SELECT * FROM staff_permissions WHERE user_id={$staff['id']}")->fetch_assoc();
                    ?>
                    <tr>
                        <td><?php echo $staff['id']; ?></td>
                        <td><?php echo htmlspecialchars($staff['full_name']); ?></td>
                        <td><?php echo htmlspecialchars($staff['email']); ?></td>
                        <td><?php echo htmlspecialchars($staff['phone']); ?></td>
                        <td>
                            <button class="btn btn-sm btn-info" data-bs-toggle="modal" data-bs-target="#permModal<?php echo $staff['id']; ?>">Set Permissions</button>
                        </td>
                        <td>
                            <button class="btn btn-sm btn-warning" onclick="editStaff(<?php echo htmlspecialchars(json_encode($staff)); ?>)">Edit</button>
                            <form method="POST" style="display:inline;" onsubmit="return confirm('Delete staff?')">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?php echo $staff['id']; ?>">
                                <button class="btn btn-sm btn-danger">Delete</button>
                            </form>
                        </td>
                    </tr>
                    <!-- Permissions Modal -->
                    <div class="modal fade" id="permModal<?php echo $staff['id']; ?>" tabindex="-1">
                        <div class="modal-dialog">
                            <form method="POST">
                                <div class="modal-content">
                                    <div class="modal-header"><h5>Permissions for <?php echo htmlspecialchars($staff['full_name']); ?></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                                    <div class="modal-body">
                                        <input type="hidden" name="action" value="update_perms">
                                        <input type="hidden" name="staff_id" value="<?php echo $staff['id']; ?>">
                                        <div class="form-check"><input class="form-check-input" type="checkbox" name="can_manage_menu" <?php echo ($perms['can_manage_menu'] ? 'checked' : ''); ?>> <label>Manage Menu</label></div>
                                        <div class="form-check"><input class="form-check-input" type="checkbox" name="can_manage_inventory" <?php echo ($perms['can_manage_inventory'] ? 'checked' : ''); ?>> <label>Manage Inventory</label></div>
                                        <div class="form-check"><input class="form-check-input" type="checkbox" name="can_manage_expenses" <?php echo ($perms['can_manage_expenses'] ? 'checked' : ''); ?>> <label>Manage Expenses</label></div>
                                        <div class="form-check"><input class="form-check-input" type="checkbox" name="can_view_reports" <?php echo ($perms['can_view_reports'] ? 'checked' : ''); ?>> <label>View Reports</label></div>
                                        <div class="form-check"><input class="form-check-input" type="checkbox" name="can_manage_orders" <?php echo ($perms['can_manage_orders'] ? 'checked' : ''); ?>> <label>Manage Orders</label></div>
                                    </div>
                                    <div class="modal-footer"><button type="submit" class="btn btn-primary">Save Permissions</button></div>
                                </div>
                            </form>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add Staff Modal -->
<div class="modal fade" id="addStaffModal" tabindex="-1">
    <div class="modal-dialog"><div class="modal-content">
        <form method="POST">
            <div class="modal-header"><h5>Add New Staff</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <input type="hidden" name="action" value="add">
                <div class="mb-2"><label>Full Name</label><input type="text" name="full_name" class="form-control" required></div>
                <div class="mb-2"><label>Email</label><input type="email" name="email" class="form-control" required></div>
                <div class="mb-2"><label>Phone</label><input type="text" name="phone" class="form-control"></div>
                <div class="mb-2"><label>Password</label><input type="password" name="password" class="form-control" required></div>
            </div>
            <div class="modal-footer"><button type="submit" class="btn btn-primary">Create Staff</button></div>
        </form>
    </div></div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
function editStaff(staff) {
    // For simplicity, you can implement an edit modal or redirect to edit page.
    alert('Edit functionality: Implement a modal with pre-filled data.\nID: ' + staff.id);
}
</script>
</body>
</html>