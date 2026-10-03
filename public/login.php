<?php
session_start();
include "../config/db.php";

$error = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT * FROM user WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($user = $result->fetch_assoc()) {
        if (password_verify($password, $user['password'])) {
            
            if ($user['status'] === 'Banned') {
                $error = "Your account has been deactivated. Please email your shelter administrator to resolve this.";
            } else {
                $_SESSION['user'] = [
                    'userID' => $user['userID'],
                    'name'   => $user['name'],
                    'role'   => $user['role']
                ];

                $role = strtolower($user['role']);

                if ($role == 'superadmin') {
                    header("Location: ../superAdmin/dashboard.php");
                    exit();
                } elseif ($role == 'shelteradmin') {
                    header("Location: ../shelterAdmin/dashboard.php");
                    exit();
                } elseif ($role == 'shelterstaff') {
                    header("Location: ../shelterStaff/dashboard.php");
                    exit();
                } elseif ($role == 'adopter') {
                    header("Location: ../adopter/dashboard.php");
                    exit();
                } else {
                    $error = "Role not recognized: " . $user['role'];
                }
            }
        } else {
            $error = "Wrong password.";
        }
    } else {
        $error = "No user found with that email.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Login | Pet Adoption Management System</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">

    <link rel="stylesheet" href="../assets/css/login.css">
</head>
<body>

<div class="card login-card shadow-sm">
    <div class="text-center">
        <div class="logo-circle">
            <img src="../uploads/logo.png" alt="Logo">
        </div>
        <h5 class="fw-bold mb-1">Pet Adoption Management System</h5>
        <p class="text-muted mb-4">Sign in to your account</p>
    </div>

    <?php if(isset($_GET['success'])): ?>
        <div class="alert alert-success small py-2 text-center">
            Registration successful. Please login.
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-danger py-2 text-center small">
            <i class="bi bi-exclamation-triangle-fill"></i> <?php echo $error; ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="">
        <div class="mb-3">
            <label class="form-label">Email Address</label>
            <div class="input-group">
                <span class="input-group-text bg-white">
                    <i class="bi bi-envelope"></i>
                </span>
                <input type="email" name="email" class="form-control" placeholder="Enter your email" required>
            </div>
        </div>

        <div class="mb-3">
            <label class="form-label">Password</label>
            <div class="input-group">
                <span class="input-group-text bg-white">
                    <i class="bi bi-lock"></i>
                </span>
                <input type="password" name="password" class="form-control" placeholder="Enter your password" required>
            </div>
        </div>

        <div class="text-end mb-3">
    <a href="forgot_password.php" class="text-decoration-none small text-primary fw-bold">Forgot Password?</a>
</div>

        <button type="submit" class="btn btn-primary w-100 fw-semibold">
            Login
        </button>
    </form>

    <div class="text-center mt-3">
        <small>
            Don’t have an account?
            <a href="register.php" class="text-primary fw-semibold">Register as Adopter</a>
        </small>
    </div>
</div>

<div class="position-fixed bottom-0 text-center w-100 pb-3 footer-text">
    © 2025 Pet Adoption Management System. All rights reserved.
</div>

</body>
</html>