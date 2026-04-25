<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
requireLogin();

// Initialize cart
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Add to cart
if (isset($_GET['add'])) {
    $id = $_GET['add'];
    if (isset($_SESSION['cart'][$id])) {
        $_SESSION['cart'][$id]++;
    } else {
        $_SESSION['cart'][$id] = 1;
    }
    header('Location: cart.php');
    exit();
}

// Update cart
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update'])) {
    foreach ($_POST['quantity'] as $id => $qty) {
        if ($qty <= 0) {
            unset($_SESSION['cart'][$id]);
        } else {
            $_SESSION['cart'][$id] = $qty;
        }
    }
    header('Location: cart.php');
    exit();
}

// Remove item
if (isset($_GET['remove'])) {
    unset($_SESSION['cart'][$_GET['remove']]);
    header('Location: cart.php');
    exit();
}

// Get cart items
$cart_items = [];
$total = 0;
if (!empty($_SESSION['cart'])) {
    $ids = implode(',', array_keys($_SESSION['cart']));
    $result = $conn->query("SELECT * FROM menu_items WHERE id IN ($ids)");
    while ($row = $result->fetch_assoc()) {
        $row['quantity'] = $_SESSION['cart'][$row['id']];
        $row['subtotal'] = $row['price'] * $row['quantity'];
        $total += $row['subtotal'];
        $cart_items[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Your Cart - Visakh</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            background: linear-gradient(135deg, #1a1a2e 0%, #16213e 50%, #0f3460 100%);
            font-family: 'Poppins', 'Segoe UI', system-ui, sans-serif;
            color: #e2e8f0;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }
        /* Pattern overlay */
        body::before {
            content: "";
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-image: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="rgba(255,215,0,0.02)"><path d="M12 2L14 8H22L16 12L18 18L12 14L6 18L8 12L2 8H10L12 2Z"/></svg>');
            background-repeat: repeat;
            background-size: 40px;
            pointer-events: none;
            z-index: 0;
        }
        /* Navbar style (like index.php) */
        .navbar {
            background: rgba(15, 25, 35, 0.95);
            backdrop-filter: blur(6px);
            border-bottom: 1px solid rgba(249,168,38,0.2);
            box-shadow: 0 4px 20px rgba(0,0,0,0.2);
        }
        .navbar-brand {
            font-weight: 800;
            font-size: 1.6rem;
            letter-spacing: -0.5px;
            color: #f9a826 !important;
        }
        .navbar-brand i {
            margin-right: 8px;
        }
        .nav-link {
            color: #f1f5f9 !important;
            font-weight: 500;
            transition: 0.2s;
        }
        .nav-link:hover {
            color: #f9a826 !important;
        }
        .main-content {
            flex: 1;
            position: relative;
            z-index: 1;
            padding: 40px 0;
        }
        .cart-card {
            background: rgba(255,255,255,0.05);
            backdrop-filter: blur(4px);
            border: 1px solid rgba(249,168,38,0.2);
            border-radius: 28px;
            padding: 30px;
            box-shadow: 0 8px 20px rgba(0,0,0,0.2);
        }
        h2 {
            color: #f9a826;
            font-weight: 700;
            margin-bottom: 30px;
            border-left: 4px solid #f9a826;
            padding-left: 15px;
        }
        .table {
            color: #e2e8f0;
            border-color: rgba(249,168,38,0.2);
        }
        .table thead th {
            border-bottom: 2px solid #f9a826;
            color: #f9a826;
            font-weight: 600;
        }
        .table td, .table th {
            vertical-align: middle;
            border-color: rgba(249,168,38,0.15);
        }
        .form-control {
            background: rgba(255,255,255,0.1);
            border: 1px solid rgba(249,168,38,0.3);
            border-radius: 20px;
            color: white;
            padding: 8px 12px;
        }
        .form-control:focus {
            background: rgba(255,255,255,0.15);
            border-color: #f9a826;
            box-shadow: 0 0 0 3px rgba(249,168,38,0.2);
            color: white;
        }
        .btn-remove {
            background: transparent;
            border: 1px solid #dc3545;
            color: #ff6b6b;
            border-radius: 30px;
            padding: 5px 15px;
            transition: 0.2s;
        }
        .btn-remove:hover {
            background: #dc3545;
            color: white;
            border-color: #dc3545;
        }
        .btn-secondary {
            background: rgba(255,255,255,0.1);
            border: 1px solid rgba(249,168,38,0.5);
            color: #f9a826;
            border-radius: 40px;
            padding: 10px 25px;
            font-weight: 600;
            transition: 0.2s;
        }
        .btn-secondary:hover {
            background: rgba(249,168,38,0.15);
            color: #f6c90e;
            border-color: #f9a826;
        }
        .btn-success {
            background: linear-gradient(95deg, #f9a826, #f6c90e);
            border: none;
            border-radius: 40px;
            padding: 10px 25px;
            font-weight: 700;
            color: #1e2a32;
            transition: 0.2s;
        }
        .btn-success:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 14px rgba(249,168,38,0.4);
            color: #1e2a32;
        }
        .alert {
            background: rgba(255,255,255,0.1);
            border: 1px solid rgba(249,168,38,0.3);
            border-radius: 28px;
            color: #f1f5f9;
        }
        .alert a {
            color: #f9a826;
            font-weight: 600;
        }
        footer {
            background: #0a0f1a;
            color: #94a3b8;
            border-top: 1px solid rgba(249,168,38,0.2);
            padding: 2rem 0;
            margin-top: auto;
            text-align: center;
        }
        @media (max-width: 768px) {
            .cart-card { padding: 20px; }
            .btn-secondary, .btn-success { padding: 8px 18px; font-size: 0.9rem; }
            .table-responsive { font-size: 0.85rem; }
        }
    </style>
</head>
<body>
    <!-- Navbar (matching index.php) -->
    <nav class="navbar navbar-expand-lg sticky-top">
        <div class="container">
            <a class="navbar-brand" href="index.php"><i class="fas fa-utensils"></i> Visakh</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon" style="filter: invert(1);"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item"><a class="nav-link" href="index.php">Home</a></li>
                    <li class="nav-item"><a class="nav-link" href="index.php#menu">Menu</a></li>
                    <?php if(isLoggedIn() && isCustomer()): ?>
                        <li class="nav-item"><a class="nav-link" href="orders.php">My Orders</a></li>
                        <li class="nav-item"><a class="nav-link" href="profile.php"><?php echo htmlspecialchars($_SESSION['user_name']); ?></a></li>
                        <li class="nav-item"><a class="nav-link" href="logout.php">Logout</a></li>
                    <?php else: ?>
                        <li class="nav-item"><a class="nav-link" href="login.php">Login</a></li>
                        <li class="nav-item"><a class="nav-link" href="register.php">Register</a></li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <div class="main-content">
        <div class="container">
            <div class="cart-card">
                <h2><i class="fas fa-shopping-cart me-2"></i> Your Cart</h2>
                
                <?php if(empty($cart_items)): ?>
                    <div class="alert alert-info text-center">
                        <i class="fas fa-info-circle me-2"></i> Your cart is empty. 
                        <a href="index.php#menu">Continue shopping →</a>
                    </div>
                <?php else: ?>
                    <form method="POST">
                        <div class="table-responsive">
                            <table class="table table-bordered">
                                <thead>
                                    <tr>
                                        <th>Item</th>
                                        <th>Price</th>
                                        <th>Quantity</th>
                                        <th>Subtotal</th>
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($cart_items as $item): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($item['name']); ?></td>
                                        <td>Rs. <?php echo number_format($item['price'], 0); ?></td>
                                        <td>
                                            <input type="number" name="quantity[<?php echo $item['id']; ?>]" value="<?php echo $item['quantity']; ?>" min="0" class="form-control" style="width:90px">
                                        </td>
                                        <td>Rs. <?php echo number_format($item['subtotal'], 0); ?></td>
                                        <td>
                                            <a href="cart.php?remove=<?php echo $item['id']; ?>" class="btn btn-remove btn-sm" onclick="return confirm('Remove this item?')">Remove</a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                                <tfoot>
                                    <tr>
                                        <td colspan="3" class="text-end"><strong>Total:</strong></td>
                                        <td colspan="2"><strong>Rs. <?php echo number_format($total, 0); ?></strong></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                        <div class="d-flex justify-content-between mt-4">
                            <button type="submit" name="update" class="btn btn-secondary">
                                <i class="fas fa-sync-alt me-1"></i> Update Cart
                            </button>
                            <a href="checkout.php" class="btn btn-success">
                                Proceed to Checkout <i class="fas fa-arrow-right ms-1"></i>
                            </a>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer>
        <div class="container">
            <h5 class="text-warning mb-3">Visakh Restaurant</h5>
            <p>Authentic Pakistani cuisine | Best dining experience</p>
            <p><i class="fas fa-phone-alt text-warning me-2"></i> +92 300 1234567 &nbsp;|&nbsp; <i class="fas fa-envelope text-warning me-2"></i> info@visakh.com</p>
            <hr class="bg-secondary">
            <p class="small mb-0">&copy; <?php echo date('Y'); ?> Visakh Restaurant. All rights reserved.</p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>