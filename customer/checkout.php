<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
requireLogin();

if (empty($_SESSION['cart'])) {
    header('Location: cart.php');
    exit();
}

$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $payment_method = sanitize($_POST['payment_method']);
    $address = sanitize($_POST['delivery_address']);
    $loyalty_used = intval($_POST['loyalty_points_used'] ?? 0);
    
    // Calculate total from cart
    $total = 0;
    $cart_items = [];
    foreach ($_SESSION['cart'] as $id => $qty) {
        $item = $conn->query("SELECT price, name FROM menu_items WHERE id = $id")->fetch_assoc();
        if ($item) {
            $subtotal = $item['price'] * $qty;
            $total += $subtotal;
            $cart_items[] = ['id' => $id, 'qty' => $qty, 'price' => $item['price'], 'name' => $item['name']];
        }
    }
    
    $available_points = $_SESSION['loyalty_points'] ?? 0;
    $discount = min($loyalty_used, $available_points, $total);
    $final_total = $total - $discount;
    
    $invoice_no = generateInvoiceNumber();
    $points_earned = calculatePoints($final_total);
    
    $stmt = $conn->prepare("INSERT INTO orders (customer_id, total_amount, payment_method, invoice_number, loyalty_points_used, loyalty_points_earned, delivery_address, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'Pending')");
    $stmt->bind_param("idssiis", $_SESSION['user_id'], $final_total, $payment_method, $invoice_no, $loyalty_used, $points_earned, $address);
    $stmt->execute();
    $order_id = $conn->insert_id;
    
    foreach ($cart_items as $item) {
        $subtotal = $item['price'] * $item['qty'];
        $stmt2 = $conn->prepare("INSERT INTO order_items (order_id, menu_id, quantity, price, subtotal) VALUES (?, ?, ?, ?, ?)");
        $stmt2->bind_param("iiidd", $order_id, $item['id'], $item['qty'], $item['price'], $subtotal);
        $stmt2->execute();
        $conn->query("UPDATE menu_items SET stock_quantity = stock_quantity - {$item['qty']} WHERE id = {$item['id']}");
    }
    
    $new_points = $available_points - $loyalty_used + $points_earned;
    $conn->query("UPDATE users SET loyalty_points = $new_points WHERE id = {$_SESSION['user_id']}");
    $_SESSION['loyalty_points'] = $new_points;
    
    unset($_SESSION['cart']);
    header("Location: orders.php?order_id=$order_id");
    exit();
}

$cart_total = 0;
$cart_details = [];
foreach ($_SESSION['cart'] as $id => $qty) {
    $item = $conn->query("SELECT price, name FROM menu_items WHERE id = $id")->fetch_assoc();
    if ($item) {
        $subtotal = $item['price'] * $qty;
        $cart_total += $subtotal;
        $cart_details[] = ['name' => $item['name'], 'qty' => $qty, 'price' => $item['price'], 'subtotal' => $subtotal];
    }
}
$available_points = $_SESSION['loyalty_points'] ?? 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - Visakh</title>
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
        .navbar-brand i { margin-right: 8px; }
        .nav-link {
            color: #f1f5f9 !important;
            font-weight: 500;
            transition: 0.2s;
        }
        .nav-link:hover { color: #f9a826 !important; }
        .main-content {
            flex: 1;
            position: relative;
            z-index: 1;
            padding: 40px 0;
        }
        .checkout-card {
            background: rgba(255,255,255,0.05);
            backdrop-filter: blur(4px);
            border: 1px solid rgba(249,168,38,0.2);
            border-radius: 28px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 8px 20px rgba(0,0,0,0.2);
        }
        h2 {
            color: #f9a826;
            font-weight: 700;
            margin-bottom: 30px;
            border-left: 4px solid #f9a826;
            padding-left: 15px;
        }
        .form-label, label {
            font-weight: 600;
            color: #f9a826;
            margin-bottom: 8px;
        }
        .form-control, .form-select {
            background: rgba(255,255,255,0.1);
            border: 1px solid rgba(249,168,38,0.3);
            border-radius: 20px;
            color: white;
            padding: 10px 15px;
        }
        .form-control:focus, .form-select:focus {
            background: rgba(255,255,255,0.15);
            border-color: #f9a826;
            box-shadow: 0 0 0 3px rgba(249,168,38,0.2);
            color: white;
        }
        textarea.form-control {
            background: rgba(255,255,255,0.05);
        }
        .summary-card {
            background: rgba(255,255,255,0.08);
            border-radius: 28px;
            border: 1px solid rgba(249,168,38,0.2);
            overflow: hidden;
        }
        .summary-header {
            background: rgba(249,168,38,0.15);
            padding: 15px 20px;
            border-bottom: 1px solid rgba(249,168,38,0.3);
        }
        .summary-header h5 {
            color: #f9a826;
            font-weight: 700;
            margin: 0;
        }
        .summary-body {
            padding: 20px;
        }
        .order-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            font-size: 0.9rem;
        }
        hr {
            border-color: rgba(249,168,38,0.2);
            margin: 15px 0;
        }
        .btn-place-order {
            background: linear-gradient(95deg, #f9a826, #f6c90e);
            border: none;
            border-radius: 40px;
            padding: 12px;
            font-weight: 700;
            color: #1e2a32;
            width: 100%;
            transition: 0.2s;
        }
        .btn-place-order:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 14px rgba(249,168,38,0.4);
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
            .checkout-card { padding: 20px; }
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
            <div class="checkout-card">
                <h2><i class="fas fa-credit-card me-2"></i> Checkout</h2>
                <?php if($message): ?>
                    <div class="alert alert-<?php echo $messageType; ?>"><?php echo $message; ?></div>
                <?php endif; ?>
                <div class="row">
                    <div class="col-md-7">
                        <div class="mb-4">
                            <label class="form-label">Delivery Address</label>
                            <textarea name="delivery_address" form="checkoutForm" class="form-control" rows="3" required placeholder="Your complete address"></textarea>
                        </div>
                        <div>
                            <label class="form-label">Payment Method</label>
                            <select name="payment_method" form="checkoutForm" class="form-select" required>
                                <option value="Cash">Cash on Delivery</option>
                                <option value="JazzCash">JazzCash</option>
                                <option value="EasyPaisa">EasyPaisa</option>
                            </select>
                            <small class="text-muted" style="opacity:0.7;">For JazzCash/EasyPaisa, you will receive a payment link after confirmation.</small>
                        </div>
                    </div>
                    <div class="col-md-5">
                        <div class="summary-card">
                            <div class="summary-header">
                                <h5><i class="fas fa-receipt me-2"></i>Order Summary</h5>
                            </div>
                            <div class="summary-body">
                                <?php foreach($cart_details as $item): ?>
                                    <div class="order-item">
                                        <span><?php echo htmlspecialchars($item['name']); ?> x <?php echo $item['qty']; ?></span>
                                        <span>Rs. <?php echo number_format($item['subtotal'], 0); ?></span>
                                    </div>
                                <?php endforeach; ?>
                                <hr>
                                <div class="order-item fw-bold">
                                    <span>Subtotal</span>
                                    <span>Rs. <?php echo number_format($cart_total, 0); ?></span>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Use Loyalty Points</label>
                                    <input type="number" name="loyalty_points_used" form="checkoutForm" id="loyaltyPoints" class="form-control" min="0" max="<?php echo $available_points; ?>" value="0">
                                    <small>Available points: <?php echo $available_points; ?> (1 point = 1 PKR)</small>
                                </div>
                                <div class="order-item fw-bold fs-5">
                                    <span>Final Total</span>
                                    <span id="finalTotalDisplay">Rs. <?php echo number_format($cart_total, 0); ?></span>
                                </div>
                                <form method="POST" id="checkoutForm">
                                    <input type="hidden" name="delivery_address" id="hiddenAddress">
                                    <input type="hidden" name="payment_method" id="hiddenPayment">
                                    <input type="hidden" name="loyalty_points_used" id="hiddenPoints">
                                    <button type="submit" class="btn btn-place-order mt-3">Place Order</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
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

    <script>
        const cartTotal = <?php echo $cart_total; ?>;
        const pointsInput = document.getElementById('loyaltyPoints');
        const finalSpan = document.getElementById('finalTotalDisplay');
        pointsInput.addEventListener('input', function() {
            let used = parseInt(this.value) || 0;
            let final = cartTotal - used;
            if (final < 0) final = 0;
            finalSpan.innerText = 'Rs. ' + final.toLocaleString();
        });
        document.getElementById('checkoutForm').addEventListener('submit', function(e) {
            document.getElementById('hiddenAddress').value = document.querySelector('textarea[name="delivery_address"]').value;
            document.getElementById('hiddenPayment').value = document.querySelector('select[name="payment_method"]').value;
            document.getElementById('hiddenPoints').value = document.getElementById('loyaltyPoints').value;
        });
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>