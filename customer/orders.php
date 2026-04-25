<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
requireLogin();

$customer_id = $_SESSION['user_id'];
$orders = $conn->query("SELECT * FROM orders WHERE customer_id=$customer_id ORDER BY order_date DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Orders - Visakh</title>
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
        .orders-card {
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
            background: rgba(249,168,38,0.1);
        }
        .table td, .table th {
            border-color: rgba(249,168,38,0.15);
            vertical-align: middle;
        }
        .badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
        }
        .btn-sm {
            border-radius: 30px;
            padding: 5px 15px;
            transition: 0.2s;
        }
        .btn-info {
            background: transparent;
            border: 1px solid #0dcaf0;
            color: #0dcaf0;
        }
        .btn-info:hover {
            background: #0dcaf0;
            color: #1e2a32;
        }
        .btn-warning {
            background: transparent;
            border: 1px solid #ffc107;
            color: #ffc107;
        }
        .btn-warning:hover {
            background: #ffc107;
            color: #1e2a32;
        }
        .btn-primary {
            background: transparent;
            border: 1px solid #f9a826;
            color: #f9a826;
        }
        .btn-primary:hover {
            background: #f9a826;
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
            .orders-card { padding: 20px; }
            .table { font-size: 0.85rem; }
            .btn-sm { padding: 3px 10px; font-size: 0.75rem; }
        }
    </style>
</head>
<body>
    <!-- Navbar (exactly like index.php) -->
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
            <div class="orders-card">
                <h2><i class="fas fa-list-ul me-2"></i> My Order History</h2>
                <?php if($orders->num_rows == 0): ?>
                    <div class="alert alert-info text-center">
                        <i class="fas fa-info-circle me-2"></i> You haven't placed any orders yet. 
                        <a href="index.php#menu">Start ordering →</a>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-bordered">
                            <thead>
                                <tr>
                                    <th>Order #</th>
                                    <th>Date</th>
                                    <th>Total</th>
                                    <th>Status</th>
                                    <th>Invoice</th>
                                    <th>Feedback</th>
                                    <th>Track</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while($order = $orders->fetch_assoc()): ?>
                                <tr>
                                    <td><strong><?php echo $order['id']; ?></strong></td>
                                    <td><?php echo date('d-m-Y H:i', strtotime($order['order_date'])); ?></td>
                                    <td>Rs. <?php echo number_format((float)($order['total_amount'] ?? 0), 0); ?></td>
                                    <td><?php echo getStatusBadge($order['status']); ?></td>
                                    <td><a href="invoice.php?id=<?php echo $order['id']; ?>" class="btn btn-sm btn-info"><i class="fas fa-file-invoice"></i> Invoice</a></td>
                                    <td>
                                        <?php if($order['status'] == 'Completed'): 
                                            $check = $conn->query("SELECT id FROM feedback WHERE order_id={$order['id']}");
                                            if($check->num_rows == 0): ?>
                                                <a href="feedback.php?order_id=<?php echo $order['id']; ?>" class="btn btn-sm btn-warning"><i class="fas fa-star"></i> Rate</a>
                                            <?php else: echo "<span class='text-muted'><i class='fas fa-check-circle'></i> Done</span>"; endif; 
                                        else: echo "—"; endif; ?>
                                    </td>
                                    <td><a href="track-order.php?id=<?php echo $order['id']; ?>" class="btn btn-sm btn-primary"><i class="fas fa-map-marker-alt"></i> Track</a></td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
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