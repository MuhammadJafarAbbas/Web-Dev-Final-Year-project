<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';

if (isLoggedIn() && (isAdmin() || isStaff())) {
    header('Location: dashboard.php');
    exit();
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = $_POST['email'];
    $password = $_POST['password'];
    
    if (loginUser($email, $password, $conn)) {
        if (isAdmin() || isStaff()) {
            header('Location: dashboard.php');
            exit();
        } else {
            logoutUser();
            $error = 'Access denied. Only admin/staff can login here.';
        }
    } else {
        $error = 'Invalid credentials!';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login | Visakh Restaurant</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300;14..32,400;14..32,500;14..32,600;14..32,700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #1a202c 0%, #2d3748 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0;
            padding: 15px;
        }
        .login-card {
            border-radius: 24px;
            box-shadow: 0 20px 35px -10px rgba(0,0,0,0.2);
            width: 100%;
            max-width: 420px;
            margin: 0 auto;
            overflow: hidden;
            transition: transform 0.2s;
        }
        .login-card:hover {
            transform: translateY(-3px);
        }
        .card {
            border: none;
            border-radius: 24px;
        }
        .card-header {
            background: white;
            padding: 28px 20px 10px 20px;
            border-bottom: none;
        }
        .card-header h3 {
            font-weight: 700;
            color: #1e293b;
            font-size: 1.8rem;
        }
        .card-header h3 i {
            color: #f9a826;
            margin-right: 8px;
        }
        .card-header p {
            color: #64748b;
            font-size: 0.85rem;
        }
        .card-body {
            padding: 20px 28px 32px;
        }
        .form-label {
            font-weight: 500;
            color: #1e293b;
            font-size: 0.85rem;
            margin-bottom: 6px;
        }
        .form-control {
            border-radius: 16px;
            border: 1px solid #e2e8f0;
            padding: 10px 16px;
            font-size: 0.9rem;
            transition: all 0.2s;
        }
        .form-control:focus {
            border-color: #f9a826;
            box-shadow: 0 0 0 3px rgba(249,168,38,0.2);
            outline: none;
        }
        .input-group-text {
            border-radius: 16px;
            background: white;
            border-left: none;
            cursor: pointer;
            border: 1px solid #e2e8f0;
            border-left: none;
        }
        .input-group .form-control {
            border-right: none;
            border-top-right-radius: 0;
            border-bottom-right-radius: 0;
        }
        .btn-login {
            background: linear-gradient(90deg, #f9a826, #f6c90e);
            border: none;
            padding: 12px;
            border-radius: 40px;
            font-weight: 600;
            font-size: 0.95rem;
            color: #1e2a32;
            transition: all 0.2s;
            box-shadow: 0 2px 6px rgba(249,168,38,0.3);
        }
        .btn-login:hover {
            transform: translateY(-1px);
            box-shadow: 0 6px 12px rgba(249,168,38,0.4);
            background: linear-gradient(90deg, #f6c90e, #f9a826);
        }
        .alert-danger {
            background: #fff5f5;
            border-left: 4px solid #dc2626;
            border-radius: 16px;
            color: #991b1b;
            font-size: 0.85rem;
            padding: 12px 16px;
        }
        .demo-cred {
            background: #f8fafc;
            border-radius: 16px;
            padding: 12px;
            margin-top: 20px;
            font-size: 0.7rem;
            color: #475569;
        }
        .demo-cred strong {
            color: #f9a826;
        }
        @media (max-width: 480px) {
            .card-body {
                padding: 20px;
            }
            .login-card {
                max-width: 95%;
            }
        }
    </style>
</head>
<body>
    <div class="login-card">
        <div class="card border-0">
            <div class="card-header bg-white text-center">
                <h3><i class="fas fa-utensils"></i> Visakh</h3>
                <p class="text-muted">Admin & Staff Portal</p>
            </div>
            <div class="card-body">
                <?php if($error): ?>
                    <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>
                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label">Email Address</label>
                        <input type="email" name="email" class="form-control" required autofocus>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Password</label>
                        <div class="input-group">
                            <input type="password" name="password" id="password" class="form-control" required>
                            <span class="input-group-text" onclick="togglePassword()">
                                <i class="far fa-eye" id="toggleIcon"></i>
                            </span>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-login w-100">Login</button>
                </form>
                <div class="demo-cred text-center">
                    <strong>Demo Credentials</strong><br>
                    admin@visakh.com / admin123<br>
                    staff@visakh.com / staff123
                </div>
            </div>
        </div>
    </div>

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