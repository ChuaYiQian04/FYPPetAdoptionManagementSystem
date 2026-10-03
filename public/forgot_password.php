<?php
include "../config/db.php";
date_default_timezone_set('Asia/Kuala_Lumpur');

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

require '../libs/PHPMailer/Exception.php';
require '../libs/PHPMailer/PHPMailer.php';
require '../libs/PHPMailer/SMTP.php';

$message = "";
$messageType = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = trim($_POST['email']);

    if (empty($email)) {
        $message = "Please enter your email address.";
        $messageType = "danger";
    } else {
        $stmt = $conn->prepare("SELECT userID, name FROM user WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $user = $result->fetch_assoc();
            
            $token = bin2hex(random_bytes(32)); 
            $expiry = date("Y-m-d H:i:s", strtotime('+30 minutes'));

            $updateStmt = $conn->prepare("UPDATE user SET reset_token = ?, reset_token_expire = ? WHERE email = ?");
            $updateStmt->bind_param("sss", $token, $expiry, $email);
            
            if ($updateStmt->execute()) {
                
                $resetLink = "http://localhost/Final%20Year%20Project/public/reset_password.php?token=" . $token;
                
                $mail = new PHPMailer(true);

                try {
                    $mail->isSMTP();                                            
                    $mail->Host       = 'smtp.gmail.com';                     
                    $mail->SMTPAuth   = true;                                   
                    
                    $mail->Username   = 'chuayq-pm22@student.tarc.edu.my';
                    $mail->Password   = 'tosvxyaezztnjqsb'; 
                    
                    $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;            
                    $mail->Port       = 465;                                    

                    $mail->setFrom('chuayq-pm22@student.tarc.edu.my', 'Pet Adoption System');
                    $mail->addAddress($email, $user['name']);     

                    $mail->isHTML(true);                                  
                    $mail->Subject = 'Password Reset Request';
                    $mail->Body    = "
                        <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #e0e0e0; border-radius: 10px;'>
                            <h2 style='color: #0d6efd;'>Password Reset</h2>
                            <p>Hi <b>" . htmlspecialchars($user['name']) . "</b>,</p>
                            <p>We received a request to reset the password for your Pet Adoption Management System account.</p>
                            <p>Click the button below to set a new password. This link is valid for exactly <b>30 minutes</b>.</p>
                            <br>
                            <a href='" . $resetLink . "' style='background-color: #0d6efd; color: white; padding: 12px 25px; text-decoration: none; border-radius: 5px; font-weight: bold; display: inline-block;'>Reset My Password</a>
                            <br><br>
                            <p style='color: #6c757d; font-size: 12px;'>If you did not request this, please ignore this email. Your password will remain unchanged.</p>
                        </div>
                    ";

                    $mail->send();
                    $message = "A password reset link has been successfully sent to your email!";
                    $messageType = "success";
                } catch (Exception $e) {
                    $message = "Message could not be sent. Mailer Error: {$mail->ErrorInfo}";
                    $messageType = "danger";
                }

            } else {
                $message = "Database error. Could not generate token.";
                $messageType = "danger";
            }
        } else {
            $message = "If that email is in our system, a reset link has been sent.";
            $messageType = "success";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Forgot Password | Pet Adoption Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        .form-control:focus, .input-group-text { border-color: #0d6efd; }
        .input-group:focus-within { box-shadow: 0 0 0 0.25rem rgba(13, 110, 253, 0.15); border-radius: 0.375rem; }
    </style>
</head>
<body class="bg-light d-flex align-items-center" style="min-height: 100vh;">

<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="card shadow-sm border-0 rounded-4 p-4 p-md-5">
                <div class="text-center mb-4">
                    <i class="bi bi-shield-lock text-primary" style="font-size: 3rem;"></i>
                    <h4 class="fw-bold mt-2">Forgot Password?</h4>
                    <p class="text-muted small">Enter your registered email address and we'll send you instructions to reset your password.</p>
                </div>

                <?php if($message): ?>
                    <div class="alert alert-<?= $messageType ?> small text-center py-2 rounded-3 shadow-sm">
                        <?php if($messageType == 'success'): ?>
                            <i class="bi bi-check-circle-fill me-2"></i>
                        <?php else: ?>
                            <i class="bi bi-exclamation-triangle-fill me-2"></i>
                        <?php endif; ?>
                        <?= $message ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="">
                    <div class="mb-4">
                        <label class="form-label fw-bold text-secondary" style="font-size: 0.85rem;">Email Address</label>
                        <div class="input-group">
                            <span class="input-group-text bg-white border-end-0"><i class="bi bi-envelope text-muted"></i></span>
                            <input type="email" name="email" class="form-control border-start-0 ps-0" placeholder="Enter your email" required>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary w-100 fw-bold py-2 shadow-sm">
                        <i class="bi bi-send me-2"></i>Send Reset Link
                    </button>
                </form>

                <div class="text-center mt-4 border-top pt-3">
                    <a href="login.php" class="text-decoration-none text-muted small fw-bold">
                        <i class="bi bi-arrow-left me-1"></i> Back to Login
                    </a>
                </div>

            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>