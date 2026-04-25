<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';

if (isLoggedIn() && $_SESSION['user_type'] == 'customer') {
    header('Location: index.php');
    exit();
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = $_POST['email'];
    $password = $_POST['password'];
    
    $stmt = $conn->prepare("SELECT * FROM users WHERE email = ? AND user_type = 'customer'");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows == 1) {
        $user = $result->fetch_assoc();
        if (password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['full_name'];
            $_SESSION['user_type'] = 'customer';
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['loyalty_points'] = $user['loyalty_points'];
            header('Location: index.php');
            exit();
        } else {
            $error = 'Invalid password!';
        }
    } else {
        $error = 'Account not found!';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Welcome to Visakh</title>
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
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Poppins', 'Segoe UI', system-ui, sans-serif;
            padding: 20px;
            position: relative;
        }
        /* Subtle food pattern overlay */
        body::before {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-image: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="rgba(255,215,0,0.03)"><path d="M12 2L14 8H22L16 12L18 18L12 14L6 18L8 12L2 8H10L12 2Z"/></svg>');
            background-repeat: repeat;
            background-size: 40px;
            pointer-events: none;
        }
        .login-card {
            max-width: 480px;
            width: 100%;
            background: #ffffff;
            border-radius: 48px;
            box-shadow: 0 30px 45px -20px rgba(0,0,0,0.4);
            overflow: hidden;
            position: relative;
            z-index: 2;
            transition: transform 0.2s ease;
        }
        .login-card:hover {
            transform: scale(1.01);
        }
        /* Top banner */
        .hero-banner {
            background: linear-gradient(105deg, #f9a826 0%, #f6c90e 100%);
            padding: 35px 20px 30px;
            text-align: center;
            color: #1e2a32;
        }
        .hero-banner i {
            font-size: 48px;
            background: white;
            padding: 18px;
            border-radius: 60px;
            color: #f9a826;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            margin-bottom: 12px;
        }
        .hero-banner h2 {
            font-weight: 800;
            font-size: 2rem;
            letter-spacing: -0.5px;
            margin: 10px 0 5px;
        }
        .hero-banner p {
            font-weight: 500;
            opacity: 0.9;
            margin: 0;
        }
        .card-body {
            padding: 40px 32px 48px;
        }
        .form-label {
            font-weight: 600;
            font-size: 0.85rem;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            color: #5a6e7a;
            margin-bottom: 8px;
        }
        .input-group {
            border-radius: 24px;
            transition: all 0.2s;
        }
        .form-control {
            border: 1px solid #e2e8f0;
            border-radius: 24px;
            padding: 14px 18px;
            font-size: 0.95rem;
            background: #fefefe;
            transition: 0.2s;
        }
        .form-control:focus {
            border-color: #f9a826;
            box-shadow: 0 0 0 3px rgba(249,168,38,0.2);
            outline: none;
        }
        .input-group .form-control {
            border-top-right-radius: 0;
            border-bottom-right-radius: 0;
            border-right: none;
        }
        .input-group-text {
            background: #fefefe;
            border: 1px solid #e2e8f0;
            border-left: none;
            border-radius: 24px;
            border-top-left-radius: 0;
            border-bottom-left-radius: 0;
            cursor: pointer;
            color: #a0aec0;
            transition: 0.2s;
        }
        .input-group-text:hover {
            background: #fff3e0;
            color: #f9a826;
        }
        .btn-login {
            background: linear-gradient(95deg, #f9a826, #f6c90e);
            border: none;
            border-radius: 40px;
            padding: 14px 0;
            font-weight: 700;
            font-size: 1rem;
            color: #1e2a32;
            transition: 0.2s;
            margin-top: 12px;
            box-shadow: 0 6px 14px rgba(249,168,38,0.3);
        }
        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 22px rgba(249,168,38,0.4);
            background: linear-gradient(95deg, #f6c90e, #f9a826);
        }
        .register-link {
            text-align: center;
            margin-top: 28px;
            font-size: 0.9rem;
            color: #5a6e7a;
        }
        .register-link a {
            color: #f9a826;
            font-weight: 700;
            text-decoration: none;
        }
        .register-link a:hover {
            text-decoration: underline;
        }
        .demo-note {
            background: #fefaf5;
            border-radius: 24px;
            padding: 14px 18px;
            margin-top: 32px;
            text-align: center;
            font-size: 0.8rem;
            color: #5a6e7a;
            border: 1px solid #ffe6c2;
        }
        .demo-note i {
            color: #f9a826;
            margin-right: 8px;
        }
        .alert {
            border-radius: 28px;
            margin-bottom: 24px;
        }
        @media (max-width: 480px) {
            .card-body { padding: 30px 20px 36px; }
            .hero-banner { padding: 25px 15px; }
        }
    </style>
</head>
<body>
    <div class="login-card">
        <div class="hero-banner">
            <i class="fas fa-utensils"></i>
            <h2>Visakh</h2>
            <p>Authentic Pakistani Flavours</p>
        </div>
        <div class="card-body">
            <?php if($error): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-circle me-2"></i> <?php echo $error; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <form method="POST">
                <div class="mb-4">
                    <label class="form-label"><i class="fas fa-envelope me-1"></i> Email</label>
                    <input type="email" name="email" class="form-control" placeholder="hello@visakh.com" required autofocus>
                </div>
                <div class="mb-4">
                    <label class="form-label"><i class="fas fa-lock me-1"></i> Password</label>
                    <div class="input-group">
                        <input type="password" name="password" id="password" class="form-control" placeholder="••••••••" required>
                        <span class="input-group-text" onclick="togglePassword()">
                            <i class="far fa-eye" id="toggleIcon"></i>
                        </span>
                    </div>
                </div>
                <button type="submit" class="btn btn-login w-100">
                    <i class="fas fa-arrow-right-to-bracket me-2"></i> Sign In
                </button>
            </form>
            
            <div class="register-link">
                Not a member yet? <a href="register.php">Create an account</a>
            </div>
            
            <div class="demo-note">
                <i class="fas fa-utensil-spoon"></i> New customer? Register now to earn loyalty points & get exclusive offers.
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function togglePassword() {
            var passwordField = document.getElementById("password");
            var icon = document.getElementById("toggleIcon");
            if (passwordField.type === "password") {
                passwordField.type = "text";
                icon.classList.remove("fa-eye");
                icon.classList.add("fa-eye-slash");
            } else {
                passwordField.type = "password";
                icon.classList.remove("fa-eye-slash");
                icon.classList.add("fa-eye");
            }
        }
    </script>
</body>
</html>