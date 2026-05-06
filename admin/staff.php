<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
requireAdmin(); // only admin can access

// Handle add/edit/delete staff
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'];
    if ($action == 'add') {
        $full_name = sanitize($_POST['full_name']);
        $email = sanitize($_POST['email']);
        $phone = sanitize($_POST['phone']);
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        
        // Check if email already exists
        $check = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $check->bind_param("s", $email);
        $check->execute();
        $check->store_result();
        if ($check->num_rows > 0) {
            $_SESSION['error'] = "Email already exists! Please use a different email.";
            $check->close();
            header("Location: staff.php");
            exit();
        }
        $check->close();
        
        $stmt = $conn->prepare("INSERT INTO users (username, email, password, full_name, phone, user_type) VALUES (?, ?, ?, ?, ?, 'staff')");
        $stmt->bind_param("sssss", $email, $email, $password, $full_name, $phone);
        if ($stmt->execute()) {
            $staff_id = $conn->insert_id;
            $perm_stmt = $conn->prepare("INSERT INTO staff_permissions (user_id, can_manage_orders) VALUES (?, 1)");
            $perm_stmt->bind_param("i", $staff_id);
            $perm_stmt->execute();
            $_SESSION['success'] = "Staff added successfully.";
        } else {
            $_SESSION['error'] = "Database error: " . $stmt->error;
        }
        $stmt->close();
        header("Location: staff.php");
        exit();
    } elseif ($action == 'edit') {
        $id = intval($_POST['id']);
        $full_name = sanitize($_POST['full_name']);
        $email = sanitize($_POST['email']);
        $phone = sanitize($_POST['phone']);
        // Check if email already exists for another user
        $check = $conn->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $check->bind_param("si", $email, $id);
        $check->execute();
        $check->store_result();
        if ($check->num_rows > 0) {
            $_SESSION['error'] = "Email already exists! Please use a different email.";
            $check->close();
            header("Location: staff.php");
            exit();
        }
        $check->close();
        $stmt = $conn->prepare("UPDATE users SET full_name=?, email=?, phone=? WHERE id=?");
        $stmt->bind_param("sssi", $full_name, $email, $phone, $id);
        if ($stmt->execute()) {
            $_SESSION['success'] = "Staff updated successfully.";
        } else {
            $_SESSION['error'] = "Update failed: " . $stmt->error;
        }
        $stmt->close();
        header("Location: staff.php");
        exit();
    } elseif ($action == 'delete') {
        $id = intval($_POST['id']);
        // Unassign orders first
        $conn->query("UPDATE orders SET assigned_staff_id = NULL WHERE assigned_staff_id = $id");
        if ($conn->query("DELETE FROM users WHERE id=$id AND user_type='staff'")) {
            $_SESSION['success'] = "Staff deleted successfully.";
        } else {
            $_SESSION['error'] = "Delete failed: " . $conn->error;
        }
        header("Location: staff.php");
        exit();
    } elseif ($action == 'update_perms') {
        $staff_id = intval($_POST['staff_id']);
        $can_manage_menu = isset($_POST['can_manage_menu']) ? 1 : 0;
        $can_manage_inventory = isset($_POST['can_manage_inventory']) ? 1 : 0;
        $can_manage_expenses = isset($_POST['can_manage_expenses']) ? 1 : 0;
        $can_view_reports = isset($_POST['can_view_reports']) ? 1 : 0;
        $can_manage_orders = isset($_POST['can_manage_orders']) ? 1 : 0;
        $perm_stmt = $conn->prepare("UPDATE staff_permissions SET can_manage_menu=?, can_manage_inventory=?, can_manage_expenses=?, can_view_reports=?, can_manage_orders=? WHERE user_id=?");
        $perm_stmt->bind_param("iiiiii", $can_manage_menu, $can_manage_inventory, $can_manage_expenses, $can_view_reports, $can_manage_orders, $staff_id);
        if ($perm_stmt->execute()) {
            $_SESSION['success'] = "Permissions updated.";
        } else {
            $_SESSION['error'] = "Permission update failed.";
        }
        $perm_stmt->close();
        header("Location: staff.php");
        exit();
    }
}

$staff_members = $conn->query("SELECT * FROM users WHERE user_type='staff' ORDER BY id DESC");
$page_title = "Staff Management";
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
            .d-flex.justify-content-end.mb-3 { justify-content: center !important; }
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
        .sidebar-nav { flex: 1; }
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
        .logout-link {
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
        .btn-primary-custom {
            background: #f9a826;
            border: none;
            border-radius: 40px;
            padding: 8px 20px;
            font-weight: 600;
            color: #1e2a32;
        }
        .btn-primary-custom:hover { background: #f6c90e; }
        .btn-warning-custom {
            background: #f9a826;
            border: none;
            border-radius: 30px;
            padding: 5px 14px;
            font-size: 0.7rem;
            font-weight: 600;
            color: #1e2a32;
        }
        .btn-danger-custom {
            background: #dc3545;
            border: none;
            border-radius: 30px;
            padding: 5px 14px;
            font-size: 0.7rem;
            font-weight: 600;
            color: white;
        }
        .btn-sm-custom {
            border-radius: 30px;
            padding: 4px 12px;
            font-size: 0.7rem;
            font-weight: 500;
        }
        /* Small screen adjustments */
        @media (max-width: 576px) {
            .table thead th, .table tbody td {
                padding: 10px 12px;
                font-size: 0.75rem;
            }
            .btn-warning-custom, .btn-danger-custom, .btn-view {
                padding: 4px 10px;
                font-size: 0.65rem;
                margin-bottom: 5px;
                display: inline-block;
            }
            .btn-primary-custom {
                padding: 6px 16px;
                font-size: 0.9rem;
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
            <a href="staff.php" class="active"><i class="fas fa-users"></i> <span>Staff</span></a>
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
                <p>Welcome back, <?php echo htmlspecialchars($_SESSION['user_name'] ?? 'Admin'); ?> 👋</p>
            </div>
        </div>
        <div class="user-info">
            <span><?php echo htmlspecialchars($_SESSION['user_name'] ?? 'User'); ?></span>
            <div class="user-avatar">
                <?php echo strtoupper(substr($_SESSION['user_name'] ?? 'U', 0, 1)); ?>
            </div>
        </div>
    </div>

    <!-- Display session messages -->
    <?php if(isset($_SESSION['error'])): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    <?php if(isset($_SESSION['success'])): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Action Button -->
    <div class="d-flex justify-content-end mb-3">
        <button class="btn btn-primary-custom" data-bs-toggle="modal" data-bs-target="#addStaffModal">
            <i class="fas fa-plus"></i> Add New Staff
        </button>
    </div>

    <!-- Staff Table -->
    <div class="custom-card">
        <div class="card-header">
            <i class="fas fa-users"></i> All Staff Members
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>ID</th><th>Full Name</th><th>Email</th><th>Phone</th><th>Permissions</th><th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($staff = $staff_members->fetch_assoc()): 
                            $perms = $conn->query("SELECT * FROM staff_permissions WHERE user_id={$staff['id']}")->fetch_assoc();
                            if(!$perms) $perms = ['can_manage_menu'=>0,'can_manage_inventory'=>0,'can_manage_expenses'=>0,'can_view_reports'=>0,'can_manage_orders'=>1];
                        ?>
                        <tr>
                            <td><?php echo $staff['id']; ?></td>
                            <td><?php echo htmlspecialchars($staff['full_name']); ?></td>
                            <td><?php echo htmlspecialchars($staff['email']); ?></td>
                            <td><?php echo htmlspecialchars($staff['phone']); ?></td>
                            <td>
                                <button class="btn btn-view btn-sm-custom" data-bs-toggle="modal" data-bs-target="#permModal<?php echo $staff['id']; ?>">
                                    <i class="fas fa-lock"></i> Set Permissions
                                </button>
                            </td>
                            <td>
                                <button class="btn btn-warning-custom btn-sm-custom" onclick='editStaff(<?php echo json_encode($staff); ?>)' data-bs-toggle="modal" data-bs-target="#editStaffModal">
                                    <i class="fas fa-edit"></i> Edit
                                </button>
                                <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this staff member permanently? This will unassign them from all orders.');">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?php echo $staff['id']; ?>">
                                    <button class="btn btn-danger-custom btn-sm-custom"><i class="fas fa-trash"></i> Delete</button>
                                </form>
                            </td>
                        </tr>

                        <!-- Permissions Modal -->
                        <div class="modal fade" id="permModal<?php echo $staff['id']; ?>" tabindex="-1">
                            <div class="modal-dialog">
                                <div class="modal-content">
                                    <form method="POST">
                                        <div class="modal-header" style="background: linear-gradient(90deg, #f9a826, #f6c90e); color: #1e2a32;">
                                            <h5 class="modal-title"><i class="fas fa-key"></i> Permissions for <?php echo htmlspecialchars($staff['full_name']); ?></h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body">
                                            <input type="hidden" name="action" value="update_perms">
                                            <input type="hidden" name="staff_id" value="<?php echo $staff['id']; ?>">
                                            <div class="form-check mb-2"><input class="form-check-input" type="checkbox" name="can_manage_menu" <?php echo ($perms['can_manage_menu'] ? 'checked' : ''); ?>> <label class="form-check-label">Manage Menu</label></div>
                                            <div class="form-check mb-2"><input class="form-check-input" type="checkbox" name="can_manage_inventory" <?php echo ($perms['can_manage_inventory'] ? 'checked' : ''); ?>> <label class="form-check-label">Manage Inventory</label></div>
                                            <div class="form-check mb-2"><input class="form-check-input" type="checkbox" name="can_manage_expenses" <?php echo ($perms['can_manage_expenses'] ? 'checked' : ''); ?>> <label class="form-check-label">Manage Expenses</label></div>
                                            <div class="form-check mb-2"><input class="form-check-input" type="checkbox" name="can_view_reports" <?php echo ($perms['can_view_reports'] ? 'checked' : ''); ?>> <label class="form-check-label">View Reports</label></div>
                                            <div class="form-check mb-2"><input class="form-check-input" type="checkbox" name="can_manage_orders" <?php echo ($perms['can_manage_orders'] ? 'checked' : ''); ?>> <label class="form-check-label">Manage Orders</label></div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                            <button type="submit" class="btn btn-primary-custom">Save Permissions</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                        <?php endwhile; ?>
                        <?php if($staff_members->num_rows == 0): ?>
                        <tr><td colspan="6" class="text-center py-4">No staff members found. Click "Add New Staff" to create.<?php echo ''; ?></td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Add Staff Modal -->
<div class="modal fade" id="addStaffModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header" style="background: linear-gradient(90deg, #f9a826, #f6c90e); color: #1e2a32;">
                    <h5 class="modal-title"><i class="fas fa-user-plus"></i> Add New Staff</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="add">
                    <div class="mb-3"><label>Full Name *</label><input type="text" name="full_name" class="form-control" required></div>
                    <div class="mb-3"><label>Email *</label><input type="email" name="email" class="form-control" required></div>
                    <div class="mb-3"><label>Phone</label><input type="text" name="phone" class="form-control"></div>
                    <div class="mb-3"><label>Password *</label><input type="password" name="password" class="form-control" required></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary-custom">Create Staff</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Staff Modal -->
<div class="modal fade" id="editStaffModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header" style="background: linear-gradient(90deg, #f9a826, #f6c90e); color: #1e2a32;">
                    <h5 class="modal-title"><i class="fas fa-user-edit"></i> Edit Staff</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" name="id" id="edit_id">
                    <div class="mb-3"><label>Full Name *</label><input type="text" name="full_name" id="edit_full_name" class="form-control" required></div>
                    <div class="mb-3"><label>Email *</label><input type="email" name="email" id="edit_email" class="form-control" required></div>
                    <div class="mb-3"><label>Phone</label><input type="text" name="phone" id="edit_phone" class="form-control"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary-custom">Update Staff</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
function editStaff(staff) {
    document.getElementById('edit_id').value = staff.id;
    document.getElementById('edit_full_name').value = staff.full_name;
    document.getElementById('edit_email').value = staff.email;
    document.getElementById('edit_phone').value = staff.phone || '';
}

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