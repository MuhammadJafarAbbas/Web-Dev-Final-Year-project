<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';   // ← ADD THIS LINE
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
                
                // Handle image upload if new file provided
                if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
                    $target_dir = "../uploads/menu/";
                    if (!file_exists($target_dir)) mkdir($target_dir, 0777, true);
                    $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
                    $image = time() . '_' . uniqid() . '.' . $ext;
                    move_uploaded_file($_FILES['image']['tmp_name'], $target_dir . $image);
                    
                    // Delete old image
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
                // Delete image file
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
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Menu Management - Visakh</title>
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
        }
        .menu-img {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 8px;
            background: #f0f0f0;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            color: #999;
        }
        .table th, .table td {
            vertical-align: middle;
        }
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
        <a href="menu.php" class="active"><i class="fas fa-utensils"></i> Menu</a>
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

<div class="content">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="fas fa-utensils"></i> Menu Management</h2>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addModal">
            <i class="fas fa-plus"></i> Add New Item
        </button>
    </div>
    
    <div class="card shadow-sm">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-hover">
                    <thead class="table-dark">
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
                        <?php if($menuItems->num_rows > 0): ?>
                            <?php while($item = $menuItems->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <?php if($item['image'] && file_exists("../uploads/menu/" . $item['image'])): ?>
                                        <img src="../uploads/menu/<?php echo $item['image']; ?>" class="menu-img" alt="<?php echo $item['name']; ?>">
                                    <?php else: ?>
                                        <div class="menu-img bg-secondary text-white d-flex align-items-center justify-content-center">
                                            <i class="fas fa-image fa-2x"></i>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars($item['name']); ?></td>
                                <td><span class="badge bg-info"><?php echo $item['category']; ?></span></td>
                                <td>Rs. <?php echo number_format($item['price'], 0); ?></td>
                                <td class="<?php echo ($item['stock_quantity'] <= $item['low_stock_alert']) ? 'text-danger fw-bold' : ''; ?>">
                                    <?php echo $item['stock_quantity']; ?>
                                </td>
                                <td><?php echo $item['low_stock_alert']; ?></td>
                                <td>
                                    <button class="btn btn-sm btn-warning" onclick='editItem(<?php echo json_encode($item); ?>)' data-bs-toggle="modal" data-bs-target="#editModal">
                                        <i class="fas fa-edit"></i> Edit
                                    </button>
                                    <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this item permanently?')">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?php echo $item['id']; ?>">
                                        <button class="btn btn-sm btn-danger"><i class="fas fa-trash"></i> Delete</button>
                                    </form>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="7" class="text-center">No menu items found. Add some!</td></tr>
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
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title"><i class="fas fa-plus"></i> Add New Menu Item</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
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
                                <option>Chaat</option>
                                <option>Karahi</option>
                                <option>BBQ</option>
                                <option>Sobat</option>
                            </select>
                        </div>
                        <div class="col-12 mb-3">
                            <label>Description</label>
                            <textarea name="description" class="form-control" rows="2" placeholder="Brief description of the item"></textarea>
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
                            <small class="text-muted">Recommended size: 300x300px</small>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Item</button>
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
                <div class="modal-header bg-warning">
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
                    <button type="submit" class="btn btn-warning">Update Item</button>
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
</script>
</body>
</html>