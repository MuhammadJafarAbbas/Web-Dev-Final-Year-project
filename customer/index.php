<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

// Get all categories and menu items
$categories = getCategories($conn);
$featuredItems = $conn->query("SELECT * FROM menu_items WHERE status = 1 LIMIT 8");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>Visakh Restaurant – Authentic Pakistani Flavours</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            background: linear-gradient(135deg, #1a1a2e 0%, #16213e 50%, #0f3460 100%);
            font-family: 'Poppins', 'Segoe UI', system-ui, -apple-system, sans-serif;
            color: #e2e8f0;
        }
        /* Subtle pattern overlay */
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
        /* Navbar - improved for mobile */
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
        .navbar-toggler {
            border: 1px solid #f9a826;
            background: rgba(249,168,38,0.1);
        }
        .navbar-toggler-icon {
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 30 30'%3e%3cpath stroke='rgba(249,168,38,1)' stroke-linecap='round' stroke-miterlimit='10' stroke-width='2' d='M4 7h22M4 15h22M4 23h22'/%3e%3c/svg%3e");
        }
        .nav-link {
            color: #f1f5f9 !important;
            font-weight: 500;
            transition: 0.2s;
        }
        .nav-link:hover {
            color: #f9a826 !important;
        }
        /* Hero section */
        .hero {
            background: linear-gradient(135deg, rgba(26,26,46,0.85), rgba(15,52,96,0.9)), url('https://images.unsplash.com/photo-1517248135467-4c7edcad34c4?w=1600');
            background-size: cover;
            background-position: center;
            min-height: 75vh;
            display: flex;
            align-items: center;
            text-align: center;
            border-bottom: 3px solid #f9a826;
            margin-top: -1px;
        }
        .hero h1 {
            font-weight: 800;
            font-size: clamp(2.5rem, 8vw, 4.5rem);
            background: linear-gradient(135deg, #fff 30%, #f9a826 80%);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            text-shadow: none;
        }
        .hero .lead {
            font-size: 1.2rem;
            color: #cbd5e1;
        }
        .btn-order-now {
            background: linear-gradient(95deg, #f9a826, #f6c90e);
            border: none;
            border-radius: 40px;
            padding: 12px 32px;
            font-weight: 700;
            color: #1e2a32;
            transition: 0.2s;
            box-shadow: 0 6px 14px rgba(249,168,38,0.3);
        }
        .btn-order-now:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(249,168,38,0.4);
            color: #1e2a32;
        }
        /* Category headings */
        .category-title {
            position: relative;
            display: inline-block;
            margin-bottom: 2rem;
        }
        .category-title h3 {
            font-weight: 700;
            color: #f9a826;
            border-left: 4px solid #f9a826;
            padding-left: 15px;
        }
        /* Menu cards - fully responsive */
        .menu-card {
            background: rgba(255,255,255,0.05);
            backdrop-filter: blur(4px);
            border: 1px solid rgba(249,168,38,0.2);
            border-radius: 28px;
            overflow: hidden;
            transition: all 0.3s ease;
            height: 100%;
            box-shadow: 0 8px 20px rgba(0,0,0,0.2);
        }
        .menu-card:hover {
            transform: translateY(-6px);
            border-color: #f9a826;
            background: rgba(255,255,255,0.1);
            box-shadow: 0 15px 30px rgba(0,0,0,0.3);
        }
        .card-img-top {
            height: 200px;
            object-fit: cover;
            border-bottom: 1px solid rgba(249,168,38,0.3);
            width: 100%;
        }
        .card-body {
            background: transparent;
            color: #e2e8f0;
        }
        .card-title {
            font-weight: 700;
            color: #f9a826;
            margin-bottom: 0.5rem;
        }
        .price {
            font-weight: 800;
            font-size: 1.3rem;
            color: #f6c90e;
        }
        .btn-add-to-cart {
            background: #f9a826;
            border: none;
            border-radius: 30px;
            padding: 6px 16px;
            font-weight: 600;
            color: #1e2a32;
            transition: 0.2s;
        }
        .btn-add-to-cart:hover {
            background: #f6c90e;
            transform: scale(1.02);
            color: #0f0f1a;
        }
        .btn-login-order {
            background: transparent;
            border: 1px solid #f9a826;
            border-radius: 30px;
            padding: 6px 16px;
            font-weight: 600;
            color: #f9a826;
            transition: 0.2s;
        }
        .btn-login-order:hover {
            background: rgba(249,168,38,0.1);
            border-color: #f6c90e;
            color: #f6c90e;
        }
        /* Floating cart */
        .cart-badge {
            position: fixed;
            bottom: 25px;
            right: 25px;
            z-index: 1050;
        }
        .btn-cart {
            width: 60px;
            height: 60px;
            border-radius: 30px;
            background: linear-gradient(135deg, #f9a826, #f6c90e);
            display: flex;
            align-items: center;
            justify-content: center;
            color: #1e2a32;
            font-size: 28px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
            transition: 0.2s;
        }
        .btn-cart:hover {
            transform: scale(1.05);
            background: #f6c90e;
            color: #0f0f1a;
        }
        .cart-count {
            position: absolute;
            top: -5px;
            right: -5px;
            background: #f9a826;
            color: #1e2a32;
            border-radius: 50%;
            font-size: 12px;
            font-weight: bold;
            padding: 3px 8px;
        }
        /* Footer */
        footer {
            background: #0a0f1a;
            color: #94a3b8;
            border-top: 1px solid rgba(249,168,38,0.2);
            margin-top: 3rem;
            padding: 2rem 0;
        }
        /* Responsive breakpoints */
        @media (max-width: 992px) {
            .card-img-top {
                height: 180px;
            }
        }
        @media (max-width: 768px) {
            .hero { 
                min-height: 60vh; 
                padding: 2rem 0;
            }
            .hero .lead {
                font-size: 1rem;
            }
            .btn-order-now {
                padding: 10px 24px;
                font-size: 0.9rem;
            }
            .card-img-top { 
                height: 160px; 
            }
            .btn-cart { 
                width: 50px; 
                height: 50px; 
                font-size: 24px; 
            }
            .category-title h3 {
                font-size: 1.5rem;
            }
            .navbar-nav {
                text-align: center;
                padding: 10px 0;
            }
            .nav-link {
                display: inline-block;
            }
        }
        @media (max-width: 576px) {
            .card-img-top {
                height: 140px;
            }
            .price {
                font-size: 1.1rem;
            }
            .btn-add-to-cart, .btn-login-order {
                padding: 4px 12px;
                font-size: 0.75rem;
            }
            .card-title {
                font-size: 1rem;
            }
            .card-text {
                font-size: 0.75rem;
            }
            .cart-badge {
                bottom: 15px;
                right: 15px;
            }
            .btn-cart {
                width: 45px;
                height: 45px;
                font-size: 20px;
            }
            .cart-count {
                font-size: 10px;
                padding: 2px 6px;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg sticky-top">
        <div class="container">
            <a class="navbar-brand" href="index.php"><i class="fas fa-utensils"></i> Visakh</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item"><a class="nav-link" href="index.php">Home</a></li>
                    <li class="nav-item"><a class="nav-link" href="#menu">Menu</a></li>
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

    <!-- Hero Section -->
    <div class="hero">
        <div class="container">
            <h1 class="display-3 fw-bold">Welcome to Visakh</h1>
            <p class="lead mb-4">Experience the authentic taste of Pakistan – freshly prepared with love.</p>
            <a href="#menu" class="btn btn-order-now">Order Now <i class="fas fa-arrow-right ms-2"></i></a>
        </div>
    </div>

    <!-- Menu Section -->
    <div id="menu" class="container py-5">
        <h2 class="text-center mb-5" style="color: #f9a826;">Our Special Menu</h2>
        <?php if($categories->num_rows > 0): ?>
            <?php while($category = $categories->fetch_assoc()): ?>
                <div class="category-title">
                    <h3><i class="fas fa-tag me-2"></i><?php echo htmlspecialchars($category['category']); ?></h3>
                </div>
                <div class="row g-4 mb-5">
                    <?php 
                    $items = $conn->query("SELECT * FROM menu_items WHERE category = '{$category['category']}' AND status = 1");
                    if($items->num_rows > 0):
                        while($item = $items->fetch_assoc()): 
                    ?>
                    <div class="col-sm-6 col-md-4 col-lg-3">
                        <div class="card menu-card h-100">
                            <?php if($item['image'] && file_exists("../uploads/menu/" . $item['image'])): ?>
                                <img src="../uploads/menu/<?php echo $item['image']; ?>" class="card-img-top" alt="<?php echo htmlspecialchars($item['name']); ?>" loading="lazy">
                            <?php else: ?>
                                <div class="card-img-top bg-dark d-flex align-items-center justify-content-center">
                                    <i class="fas fa-image fa-4x text-secondary"></i>
                                </div>
                            <?php endif; ?>
                            <div class="card-body d-flex flex-column">
                                <h5 class="card-title"><?php echo htmlspecialchars($item['name']); ?></h5>
                                <p class="card-text small text-light mb-2"><?php echo htmlspecialchars(substr($item['description'], 0, 60)); ?></p>
                                <div class="mt-auto">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <span class="price">Rs. <?php echo number_format($item['price'], 0); ?></span>
                                        <?php if(isLoggedIn() && isCustomer()): ?>
                                            <a href="cart.php?add=<?php echo $item['id']; ?>" class="btn btn-add-to-cart btn-sm">
                                                <i class="fas fa-shopping-cart"></i> Add
                                            </a>
                                        <?php else: ?>
                                            <a href="login.php" class="btn btn-login-order btn-sm">
                                                Login to Order
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endwhile; else: ?>
                    <div class="col-12 text-center text-light">No items in this category yet.</div>
                    <?php endif; ?>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="alert alert-warning text-center">No menu categories found.</div>
        <?php endif; ?>
    </div>

    <!-- Floating Cart -->
    <?php if(isLoggedIn() && isCustomer()): 
        $cart_count = isset($_SESSION['cart']) ? array_sum($_SESSION['cart']) : 0;
    ?>
    <div class="cart-badge">
        <a href="cart.php" class="btn-cart">
            <i class="fas fa-shopping-cart"></i>
            <?php if($cart_count > 0): ?>
                <span class="cart-count"><?php echo $cart_count; ?></span>
            <?php endif; ?>
        </a>
    </div>
    <?php endif; ?>

    <!-- Footer -->
    <footer>
        <div class="container text-center">
            <h5 class="text-warning mb-3">Visakh Restaurant</h5>
            <p>Authentic Pakistani cuisine | Best dining experience in town</p>
            <p><i class="fas fa-phone-alt text-warning me-2"></i> +92 300 1234567 &nbsp;|&nbsp; <i class="fas fa-envelope text-warning me-2"></i> info@visakh.com</p>
            <hr class="bg-secondary">
            <p class="small mb-0">&copy; <?php echo date('Y'); ?> Visakh Restaurant. All rights reserved.</p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>