<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
requireStaff();

if (!isAdmin() && !hasPermission('can_manage_menu')) {
    die("Access denied!");
}

// Handle add/edit/delete operations
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch($_POST['action']) {
            case 'add':
                $name = sanitize($_POST['name']);
                $category = sanitize($_POST['category']);
                $description = sanitize($_POST['description']);
                $price = floatval($_POST['price']);
                $stock = intval($_POST['stock']);
                $low_stock = intval($_POST['low_stock_alert']);
                
                $image = '';
                if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
                    $target_dir = "../uploads/menu/";
                    if (!file_exists($target_dir)) mkdir($target_dir, 0777, true);
                    $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
                    $image = time() . '_' . uniqid() . '.' . $ext;
                    move_uploaded_file($_FILES['image']['tmp_name'], $target_dir . $image);
                }
                
                $stmt = $conn->prepare("INSERT INTO menu_items (name, category, description, price, stock_quantity, low_stock_alert, image) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("sssdiis", $name, $category, $description, $price, $stock, $low_stock, $image);
                $stmt->execute();
                break;
                
            case 'edit':
                $id = intval($_POST['id']);
                $name = sanitize($_POST['name']);
                $category = sanitize($_POST['category']);
                $description = sanitize($_POST['description']);
                $price = floatval($_POST['price']);
                $stock = intval($_POST['stock']);
                $low_stock = intval($_POST['low_stock_alert']);
                
                if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
                    $target_dir = "../uploads/menu/";
                    if (!file_exists($target_dir)) mkdir($target_dir, 0777, true);
                    $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
                    $image = time() . '_' . uniqid() . '.' . $ext;
                    move_uploaded_file($_FILES['image']['tmp_name'], $target_dir . $image);
                    
                    $oldImg = $conn->query("SELECT image FROM menu_items WHERE id=$id")->fetch_assoc()['image'];
                    if ($oldImg && file_exists($target_dir . $oldImg)) unlink($target_dir . $oldImg);
                    
                    $stmt = $conn->prepare("UPDATE menu_items SET name=?, category=?, description=?, price=?, stock_quantity=?, low_stock_alert=?, image=? WHERE id=?");
                    $stmt->bind_param("sssdiisi", $name, $category, $description, $price, $stock, $low_stock, $image, $id);
                } else {
                    $stmt = $conn->prepare("UPDATE menu_items SET name=?, category=?, description=?, price=?, stock_quantity=?, low_stock_alert=? WHERE id=?");
                    $stmt->bind_param("sssdiii", $name, $category, $description, $price, $stock, $low_stock, $id);
                }
                $stmt->execute();
                break;
                
            case 'delete':
                $id = intval($_POST['id']);
                $img = $conn->query("SELECT image FROM menu_items WHERE id=$id")->fetch_assoc()['image'];
                if ($img && file_exists("../uploads/menu/" . $img)) unlink("../uploads/menu/" . $img);
                $conn->query("DELETE FROM menu_items WHERE id=$id");
                break;
        }
        header("Location: menu.php");
        exit();
    }
}

$menuItems = $conn->query("SELECT * FROM menu_items ORDER BY category, name");
$categories = $conn->query("SELECT DISTINCT category FROM menu_items ORDER BY category");

$page_title = "Menu Management";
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
            padding: 14px 20px;
            vertical-align: middle;
            color: #334155;
            border-bottom: 1px solid #f1f5f9;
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
        }
        .menu-img {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 12px;
            background: #f1f5f9;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .badge-category {
            background: #e2e8f0;
            color: #1e293b;
            padding: 4px 10px;
            border-radius: 30px;
            font-size: 0.7rem;
            font-weight: 500;
        }
        @media (max-width: 576px) {
            .table thead th, .table tbody td { padding: 10px 12px; font-size: 0.75rem; }
            .btn-warning-custom, .btn-danger-custom { padding: 4px 10px; font-size: 0.65rem; margin-bottom: 5px; display: inline-block; }
            .menu-img { width: 45px; height: 45px; }
            .btn-primary-custom { padding: 6px 16px; font-size: 0.9rem; }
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
            <a href="menu.php" class="active"><i class="fas fa-utensils"></i> <span>Menu</span></a>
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

    <!-- Action Button -->
    <div class="d-flex justify-content-end mb-3">
        <button class="btn btn-primary-custom" data-bs-toggle="modal" data-bs-target="#addModal">
            <i class="fas fa-plus"></i> Add New Item
        </button>
    </div>

    <!-- Menu Items Table -->
    <div class="custom-card">
        <div class="card-header">
            <i class="fas fa-list"></i> All Menu Items
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Image</th>
                            <th>Name</th>
                            <th>Category</th>
                            <th>Price (PKR)</th>
                            <th>Stock</th>
                            <th>Low Stock Alert</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if($menuItems && $menuItems->num_rows > 0): ?>
                            <?php while($item = $menuItems->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <?php if($item['image'] && file_exists("../uploads/menu/" . $item['image'])): ?>
                                        <img src="../uploads/menu/<?php echo $item['image']; ?>" class="menu-img" alt="<?php echo htmlspecialchars($item['name']); ?>">
                                    <?php else: ?>
                                        <div class="menu-img bg-secondary text-white d-flex align-items-center justify-content-center">
                                            <i class="fas fa-image fa-2x"></i>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td><strong><?php echo htmlspecialchars($item['name']); ?></strong></td>
                                <td><span class="badge-category"><?php echo htmlspecialchars($item['category']); ?></span></td>
                                <td>Rs. <?php echo number_format((float)$item['price'], 0); ?></td>
                                <td class="<?php echo ($item['stock_quantity'] <= $item['low_stock_alert']) ? 'text-danger fw-bold' : ''; ?>">
                                    <?php echo (int)$item['stock_quantity']; ?>
                                </td>
                                <td><?php echo (int)$item['low_stock_alert']; ?></td>
                                <td>
                                    <button class="btn btn-warning-custom" onclick='editItem(<?php echo json_encode($item); ?>)' data-bs-toggle="modal" data-bs-target="#editModal">
                                        <i class="fas fa-edit"></i> Edit
                                    </button>
                                    <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this item permanently?')">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?php echo $item['id']; ?>">
                                        <button class="btn btn-danger-custom"><i class="fas fa-trash"></i> Delete</button>
                                    </form>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="7" class="text-center py-4">No menu items found. Click "Add New Item" to create.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Add Modal -->
<div class="modal fade" id="addModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST" enctype="multipart/form-data">
                <div class="modal-header" style="background: linear-gradient(90deg, #f9a826, #f6c90e); color: #1e2a32;">
                    <h5 class="modal-title"><i class="fas fa-plus"></i> Add New Menu Item</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="add">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label>Item Name *</label>
                            <input type="text" name="name" class="form-control" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label>Category *</label>
                            <select name="category" class="form-control" required>
                                <option value="">Select Category</option>
                                <option>Chaat</option><option>Karahi</option><option>BBQ</option><option>Sobat</option>
                            </select>
                        </div>
                        <div class="col-12 mb-3">
                            <label>Description</label>
                            <textarea name="description" class="form-control" rows="2" placeholder="Brief description"></textarea>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label>Price (PKR) *</label>
                            <input type="number" name="price" class="form-control" step="0.01" required>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label>Stock Quantity *</label>
                            <input type="number" name="stock" class="form-control" value="50" required>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label>Low Stock Alert *</label>
                            <input type="number" name="low_stock_alert" class="form-control" value="5" required>
                        </div>
                        <div class="col-12 mb-3">
                            <label>Item Image</label>
                            <input type="file" name="image" class="form-control" accept="image/*">
                            <small class="text-muted">Recommended: 300x300px</small>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary-custom">Save Item</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Modal -->
<div class="modal fade" id="editModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST" enctype="multipart/form-data">
                <div class="modal-header" style="background: linear-gradient(90deg, #f9a826, #f6c90e); color: #1e2a32;">
                    <h5 class="modal-title"><i class="fas fa-edit"></i> Edit Menu Item</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" name="id" id="edit_id">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label>Item Name *</label>
                            <input type="text" name="name" id="edit_name" class="form-control" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label>Category *</label>
                            <select name="category" id="edit_category" class="form-control" required>
                                <option>Chaat</option><option>Karahi</option><option>BBQ</option><option>Sobat</option>
                            </select>
                        </div>
                        <div class="col-12 mb-3">
                            <label>Description</label>
                            <textarea name="description" id="edit_description" class="form-control" rows="2"></textarea>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label>Price (PKR) *</label>
                            <input type="number" name="price" id="edit_price" class="form-control" step="0.01" required>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label>Stock Quantity *</label>
                            <input type="number" name="stock" id="edit_stock" class="form-control" required>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label>Low Stock Alert *</label>
                            <input type="number" name="low_stock_alert" id="edit_low_stock" class="form-control" required>
                        </div>
                        <div class="col-12 mb-3">
                            <label>Change Image (optional)</label>
                            <input type="file" name="image" class="form-control" accept="image/*">
                            <small class="text-muted">Leave empty to keep current image</small>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary-custom">Update Item</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
function editItem(item) {
    document.getElementById('edit_id').value = item.id;
    document.getElementById('edit_name').value = item.name;
    document.getElementById('edit_category').value = item.category;
    document.getElementById('edit_description').value = item.description || '';
    document.getElementById('edit_price').value = item.price;
    document.getElementById('edit_stock').value = item.stock_quantity;
    document.getElementById('edit_low_stock').value = item.low_stock_alert;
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