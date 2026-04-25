<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
requireLogin();

$order_id = intval($_GET['id']);
$order = $conn->query("SELECT * FROM orders WHERE id=$order_id AND customer_id={$_SESSION['user_id']}")->fetch_assoc();
if (!$order) die("Order not found.");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Track Order - Visakh</title>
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
            position: relative;
            z-index: 2;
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
        .track-card {
            background: rgba(255,255,255,0.05);
            backdrop-filter: blur(4px);
            border: 1px solid rgba(249,168,38,0.2);
            border-radius: 28px;
            overflow: hidden;
            box-shadow: 0 8px 20px rgba(0,0,0,0.2);
            margin: 0 auto;
            max-width: 800px;
        }
        .card-header-custom {
            background: rgba(249,168,38,0.15);
            padding: 20px 25px;
            border-bottom: 1px solid rgba(249,168,38,0.3);
        }
        .card-header-custom h2 {
            color: #f9a826;
            font-weight: 700;
            margin: 0;
        }
        .card-body-custom {
            padding: 30px;
        }
        .progress {
            background: rgba(255,255,255,0.1);
            border-radius: 30px;
            overflow: hidden;
        }
        .progress-bar {
            background: linear-gradient(95deg, #f9a826, #f6c90e);
            color: #1e2a32;
            font-weight: 600;
        }
        .status-steps .badge {
            padding: 8px 12px;
            border-radius: 30px;
            font-size: 0.8rem;
            font-weight: 600;
            background-color: rgba(108,117,125,0.5);
            color: #e2e8f0;
        }
        .status-steps .badge.bg-success {
            background: linear-gradient(95deg, #f9a826, #f6c90e);
            color: #1e2a32;
        }
        .list-group-item {
            background: rgba(255,255,255,0.05);
            border: 1px solid rgba(249,168,38,0.2);
            color: #e2e8f0;
            margin-bottom: 5px;
            border-radius: 16px;
        }
        .btn-secondary {
            background: transparent;
            border: 1px solid #94a3b8;
            color: #94a3b8;
            border-radius: 40px;
            padding: 8px 20px;
            transition: 0.2s;
        }
        .btn-secondary:hover {
            background: #94a3b8;
            color: #1e2a32;
        }
        .btn-warning {
            background: transparent;
            border: 1px solid #ffc107;
            color: #ffc107;
            border-radius: 40px;
            padding: 8px 20px;
            transition: 0.2s;
        }
        .btn-warning:hover {
            background: #ffc107;
            color: #1e2a32;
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
            .card-body-custom { padding: 20px; }
            .status-steps .badge { font-size: 0.65rem; padding: 5px 8px; }
            .progress-bar { font-size: 0.8rem; line-height: 24px; }
        }
    </style>
</head>
<body>
    <!-- Navbar (identical to other customer pages) -->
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
            <div class="track-card">
                <div class="card-header-custom">
                    <h2><i class="fas fa-map-marked-alt me-2"></i> Track Order #<?php echo $order['id']; ?></h2>
                </div>
                <div class="card-body-custom">
                    <p><strong><i class="fas fa-info-circle me-2"></i>Current Status:</strong> <?php echo getStatusBadge($order['status']); ?></p>
                    
                    <div class="progress mt-3 mb-4" style="height: 30px;">
                        <?php 
                        $steps = ['Pending','Preparing','Ready','Completed'];
                        $current = array_search($order['status'], $steps);
                        $percent = (($current+1)/count($steps))*100;
                        ?>
                        <div class="progress-bar" style="width: <?php echo $percent; ?>%; line-height: 30px;">
                            <?php echo $order['status']; ?>
                        </div>
                    </div>
                    
                    <div class="row mt-3 text-center status-steps">
                        <?php foreach($steps as $index => $step): ?>
                        <div class="col-3">
                            <div class="badge <?php echo ($index <= $current) ? 'bg-success' : 'bg-secondary'; ?> p-2 w-100">
                                <i class="fas <?php 
                                    if($step=='Pending') echo 'fa-clock';
                                    elseif($step=='Preparing') echo 'fa-utensils';
                                    elseif($step=='Ready') echo 'fa-check-circle';
                                    else echo 'fa-flag-checkered';
                                ?> me-1"></i> <?php echo $step; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <hr class="my-4" style="border-color: rgba(249,168,38,0.2);">
                    
                    <h5><i class="fas fa-shopping-basket me-2"></i>Order Items</h5>
                    <ul class="list-group mb-4">
                        <?php 
                        $items = $conn->query("SELECT oi.*, m.name FROM order_items oi JOIN menu_items m ON oi.menu_id=m.id WHERE oi.order_id=$order_id");
                        while($item = $items->fetch_assoc()): ?>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <span><?php echo htmlspecialchars($item['name']); ?> <span class="text-muted">x<?php echo $item['quantity']; ?></span></span>
                            <span class="fw-bold">Rs. <?php echo number_format($item['subtotal'], 0); ?></span>
                        </li>
                        <?php endwhile; ?>
                    </ul>
                    
                    <div class="d-flex gap-2 flex-wrap">
                        <a href="orders.php" class="btn btn-secondary"><i class="fas fa-arrow-left me-2"></i> Back to Orders</a>
                        <?php if($order['status'] == 'Completed'): ?>
                            <a href="feedback.php?order_id=<?php echo $order['id']; ?>" class="btn btn-warning"><i class="fas fa-star me-2"></i> Rate this Order</a>
                        <?php endif; ?>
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

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>