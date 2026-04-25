<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
requireLogin();

$user = $conn->query("SELECT * FROM users WHERE id={$_SESSION['user_id']}")->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - Visakh</title>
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
        .profile-card {
            background: rgba(255,255,255,0.05);
            backdrop-filter: blur(4px);
            border: 1px solid rgba(249,168,38,0.2);
            border-radius: 28px;
            overflow: hidden;
            box-shadow: 0 8px 20px rgba(0,0,0,0.2);
            max-width: 600px;
            margin: 0 auto;
        }
        .profile-header {
            background: rgba(249,168,38,0.15);
            padding: 25px;
            text-align: center;
            border-bottom: 1px solid rgba(249,168,38,0.3);
        }
        .profile-header h4 {
            color: #f9a826;
            font-weight: 700;
            margin: 0;
        }
        .profile-header i {
            font-size: 3rem;
            color: #f9a826;
            margin-bottom: 10px;
        }
        .profile-body {
            padding: 30px;
        }
        .info-row {
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 1px solid rgba(249,168,38,0.15);
        }
        .info-label {
            font-weight: 600;
            color: #f9a826;
            width: 120px;
            display: inline-block;
        }
        .info-value {
            color: #e2e8f0;
        }
        .loyalty-badge {
            background: rgba(249,168,38,0.2);
            border: 1px solid #f9a826;
            color: #f9a826;
            padding: 8px 16px;
            border-radius: 40px;
            font-weight: 700;
            display: inline-block;
        }
        .btn-primary {
            background: transparent;
            border: 1px solid #f9a826;
            color: #f9a826;
            border-radius: 40px;
            padding: 10px 20px;
            transition: 0.2s;
            margin-right: 10px;
        }
        .btn-primary:hover {
            background: #f9a826;
            color: #1e2a32;
            transform: translateY(-2px);
        }
        .btn-danger {
            background: transparent;
            border: 1px solid #dc3545;
            color: #ff6b6b;
            border-radius: 40px;
            padding: 10px 20px;
            transition: 0.2s;
        }
        .btn-danger:hover {
            background: #dc3545;
            color: white;
            transform: translateY(-2px);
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
            .profile-body { padding: 20px; }
            .info-label { width: 100%; display: block; margin-bottom: 5px; }
            .btn-primary, .btn-danger { display: block; width: 100%; margin: 10px 0; text-align: center; }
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
            <div class="profile-card">
                <div class="profile-header">
                    <i class="fas fa-user-circle"></i>
                    <h4><i class="fas fa-id-card me-2"></i> My Profile</h4>
                </div>
                <div class="profile-body">
                    <div class="info-row">
                        <span class="info-label"><i class="fas fa-user me-2"></i> Full Name:</span>
                        <span class="info-value"><?php echo htmlspecialchars($user['full_name']); ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label"><i class="fas fa-envelope me-2"></i> Email:</span>
                        <span class="info-value"><?php echo htmlspecialchars($user['email']); ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label"><i class="fas fa-phone me-2"></i> Phone:</span>
                        <span class="info-value"><?php echo htmlspecialchars($user['phone']); ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label"><i class="fas fa-map-marker-alt me-2"></i> Address:</span>
                        <span class="info-value"><?php echo nl2br(htmlspecialchars($user['address'])); ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label"><i class="fas fa-gift me-2"></i> Loyalty Points:</span>
                        <span class="info-value">
                            <span class="loyalty-badge">
                                <?php echo (int)$user['loyalty_points']; ?> points <small>(1 point = 1 PKR discount)</small>
                            </span>
                        </span>
                    </div>
                    <div class="text-center mt-4">
                        <a href="orders.php" class="btn btn-primary"><i class="fas fa-shopping-bag me-2"></i> My Orders</a>
                        <a href="logout.php" class="btn btn-danger"><i class="fas fa-sign-out-alt me-2"></i> Logout</a>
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