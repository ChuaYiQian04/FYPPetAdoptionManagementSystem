<?php
include "../config/db.php";
date_default_timezone_set('Asia/Kuala_Lumpur');

$message = "";
$messageType = "";
$isValidToken = false;
$userEmail = "";

if (isset($_GET['token']) && !empty($_GET['token'])) {
    $token = $_GET['token'];
    $currentDate = date("Y-m-d H:i:s");

    $stmt = $conn->prepare("SELECT email FROM user WHERE reset_token = ? AND reset_token_expire >= ?");
    $stmt->bind_param("ss", $token, $currentDate);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $isValidToken = true;
        $userRow = $result->fetch_assoc();
        $userEmail = $userRow['email'];
    } else {
        $message = "This password reset link is invalid or has expired.";
        $messageType = "danger";
    }
} else {
    $message = "No reset token provided.";
    $messageType = "danger";
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && $isValidToken) {
    $newPassword = $_POST['new_password'];
    $confirmPassword = $_POST['confirm_password'];

    if (strlen($newPassword) < 8) {
        $message = "Password must be at least 8 characters long.";
        $messageType = "warning";
    } elseif ($newPassword !== $confirmPassword) {
        $message = "Passwords do not match.";
        $messageType = "warning";
    } else {
        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);

        $updateStmt = $conn->prepare("UPDATE user SET password = ?, reset_token = NULL, reset_token_expire = NULL WHERE email = ?");
        $updateStmt->bind_param("ss", $hashedPassword, $userEmail);
        
        if ($updateStmt->execute()) {
            $isValidToken = false;
            $message = "Password successfully updated! You can now login.";
            $messageType = "success";
        } else {
            $message = "Failed to update password.";
            $messageType = "danger";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Create New Password</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body class="bg-light d-flex align-items-center" style="min-height: 100vh;">

<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="card shadow-sm border-0 rounded-4 p-4 p-md-5">
                <div class="text-center mb-4">
                    <i class="bi bi-key text-success" style="font-size: 3rem;"></i>
                    <h4 class="fw-bold mt-2">Create New Password</h4>
                    <p class="text-muted small">Enter your new secure password below.</p>
                </div>

                <?php if($message): ?>
                    <div class="alert alert-<?= $messageType ?> small text-center py-2 rounded-3">
                        <?= $message ?>
                        <?php if($messageType == 'success'): ?>
                            <br><a href="login.php" class="btn btn-sm btn-success mt-2 fw-bold">Go to Login</a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <?php if($isValidToken): ?>
                    <form method="POST" action="">
                        <div class="mb-3">
                            <label class="form-label fw-bold text-secondary" style="font-size: 0.85rem;">New Password</label>
                            <div class="input-group">
                                <span class="input-group-text bg-white"><i class="bi bi-lock"></i></span>
                                <input type="password" name="new_password" class="form-control border-start-0 ps-0" placeholder="At least 8 characters" required minlength="8">
                            </div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-bold text-secondary" style="font-size: 0.85rem;">Confirm New Password</label>
                            <div class="input-group">
                                <span class="input-group-text bg-white"><i class="bi bi-lock-fill"></i></span>
                                <input type="password" name="confirm_password" class="form-control border-start-0 ps-0" placeholder="Type it again" required minlength="8">
                            </div>
                        </div>

                        <button type="submit" class="btn btn-success w-100 fw-bold py-2 shadow-sm">Save Password</button>
                    </form>
                <?php endif; ?>

                <?php if(!$isValidToken && $messageType != 'success'): ?>
                    <div class="text-center mt-3">
                        <a href="forgot_password.php" class="btn btn-outline-primary w-100">Request New Reset Link</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

</body>
</html>