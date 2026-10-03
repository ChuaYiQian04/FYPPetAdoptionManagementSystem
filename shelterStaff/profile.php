<?php
session_start();
include "../config/db.php";

// 1. SECURITY: Check if user is logged in and is a shelter staff
if (!isset($_SESSION['user']) || strtolower($_SESSION['user']['role']) !== 'shelterstaff') {
    header("Location: ../public/login.php");
    exit();
}

$userID = $_SESSION['user']['userID'];
$userRole = $_SESSION['user']['role'];
$message = "";
$messageType = "";

// 2. HANDLE FORM SUBMISSIONS
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    // --- A. PROFILE UPDATE ---
    if (isset($_POST['update_profile'])) {
        $name = trim($_POST['name']);
        $email = trim($_POST['email']);
        $contact = trim($_POST['contact']);
        
        $phoneRegex = "/^01[0-9]{1}-[0-9]{7,8}$/";
        $nameRegex = "/^[a-zA-Z\s]+$/";

        if (empty($name) || empty($email) || empty($contact)) {
            $message = "All profile fields are required.";
            $messageType = "danger";
        } elseif (!preg_match($nameRegex, $name)) {
            $message = "Invalid name. Name can only contain letters and spaces.";
            $messageType = "danger";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $message = "Invalid email format.";
            $messageType = "danger";
        } elseif (!preg_match($phoneRegex, $contact)) {
            $message = "Invalid contact number. Please use format: 012-3456789";
            $messageType = "danger";
        } else {
            // Check if Email exists for a DIFFERENT user
            $checkEmail = $conn->prepare("SELECT userID FROM user WHERE email = ? AND userID != ?");
            $checkEmail->bind_param("si", $email, $userID);
            $checkEmail->execute();
            
            if ($checkEmail->get_result()->num_rows > 0) {
                $message = "Email is already registered to another account.";
                $messageType = "danger";
            } else {
                $updateUser = $conn->prepare("UPDATE user SET name = ?, email = ?, contact = ? WHERE userID = ?");
                $updateUser->bind_param("sssi", $name, $email, $contact, $userID);
                
                if ($updateUser->execute()) {
                    $message = "Profile updated successfully.";
                    $messageType = "success";
                    // Update session variable so sidebar name updates immediately
                    $_SESSION['user']['name'] = $name; 
                } else {
                    $message = "Error updating profile.";
                    $messageType = "danger";
                }
            }
        }
    }

    // --- B. PASSWORD UPDATE ---
    if (isset($_POST['update_password'])) {
        $currentPassword = $_POST['current_password'];
        $newPassword = $_POST['new_password'];
        $confirmPassword = $_POST['confirm_password'];

        if (empty($currentPassword) || empty($newPassword) || empty($confirmPassword)) {
            $message = "All password fields are required.";
            $messageType = "danger";
        } elseif ($newPassword !== $confirmPassword) {
            $message = "New passwords do not match.";
            $messageType = "danger";
        } elseif (strlen($newPassword) < 8) {
            $message = "New password must be at least 8 characters long.";
            $messageType = "danger";
        } else {
            // Fetch current hash to verify
            $passQuery = $conn->prepare("SELECT password FROM user WHERE userID = ?");
            $passQuery->bind_param("i", $userID);
            $passQuery->execute();
            $userRow = $passQuery->get_result()->fetch_assoc();

            if (password_verify($currentPassword, $userRow['password'])) {
                $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
                $updatePass = $conn->prepare("UPDATE user SET password = ? WHERE userID = ?");
                $updatePass->bind_param("si", $newHash, $userID);
                
                if ($updatePass->execute()) {
                    $message = "Password updated successfully.";
                    $messageType = "success";
                } else {
                    $message = "Error updating password.";
                    $messageType = "danger";
                }
            } else {
                $message = "Current password is incorrect.";
                $messageType = "danger";
            }
        }
    }
}

// 3. FETCH CURRENT DATA TO DISPLAY
$sql = "SELECT u.name, u.email, u.contact, u.role, s.name as shelterName 
        FROM user u 
        LEFT JOIN staff st ON u.userID = st.userID 
        LEFT JOIN shelter s ON st.shelterID = s.shelterID 
        WHERE u.userID = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $userID);
$stmt->execute();
$userData = $stmt->get_result()->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Profile | Staff Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        .form-label { font-weight: 700; font-size: 0.8rem; color: #495057; text-transform: uppercase; letter-spacing: 0.5px; }
        .input-group-text { background-color: #fff; color: #6c757d; }
        .form-control:focus { border-color: #198754; box-shadow: none; }
        .input-group:focus-within { box-shadow: 0 0 0 0.25rem rgba(25, 135, 84, 0.25); border-radius: 0.375rem; }
        .input-group:focus-within .input-group-text, .input-group:focus-within .form-control { border-color: #198754; }
    </style>
</head>
<body class="bg-light">

<div class="d-flex" style="min-height: 100vh;">

    <?php include "sidebar.php"; ?>

    <div class="flex-grow-1 p-4 p-lg-5" style="height: 100vh; overflow-y: auto;">
        
        <div class="mb-4">
            <h4 class="fw-bold mb-1 text-dark">My Profile</h4>
            <small class="text-muted">Manage your account settings and security</small>
        </div>

        <?php if($message): ?>
            <div class="alert alert-<?= $messageType ?> alert-dismissible fade show shadow-sm border-0 mb-4">
                <i class="bi <?= ($messageType == 'success' ? 'bi-check-circle-fill' : 'bi-exclamation-circle-fill') ?> me-2"></i> 
                <?= $message ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="row g-4">
            <div class="col-xl-7 col-lg-7">
                <div class="card border-0 shadow-sm rounded-4 h-100">
                    <div class="card-body p-4 p-md-5">
                        
                        <div class="d-flex justify-content-center align-items-center mb-4">
                            <div class="bg-success bg-opacity-10 text-success rounded-circle d-flex align-items-center justify-content-center me-4" style="width: 100px; height: 100px; font-size: 3rem;">
                                <span class="fw-bold"><?= strtoupper(substr($userData['name'], 0, 1)) ?></span>
                            </div>
                            <div class="text-start">
                                <h3 class="fw-bold mb-1 text-dark"><?= htmlspecialchars($userData['name']) ?></h3>
                                <?php if(!empty($userData['shelterName'])): ?>
                                    <span class="badge bg-success bg-opacity-10 text-success rounded-pill px-3 py-2 mt-1 border border-success border-opacity-25">
                                        <i class="bi bi-person-badge me-1"></i> Staff at <?= htmlspecialchars($userData['shelterName']) ?>
                                    </span>
                                <?php else: ?>
                                    <span class="badge bg-secondary bg-opacity-10 text-secondary rounded-pill px-3 py-2 mt-1">
                                        Shelter Staff
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <hr class="text-muted opacity-25 mb-4">

                        <form method="POST" action="">
                            <h6 class="text-muted fw-bold text-uppercase small mb-4">Personal Details</h6>
                            
                            <div class="mb-4">
                                <label class="form-label">Full Name</label>
                                <div class="input-group">
                                    <span class="input-group-text border-end-0"><i class="bi bi-person"></i></span>
                                    <input type="text" name="name" class="form-control border-start-0 ps-0" value="<?= htmlspecialchars($userData['name']) ?>" pattern="^[a-zA-Z\s]+$" title="Name can only contain letters and spaces" required>
                                </div>
                            </div>

                            <div class="mb-4">
                                <label class="form-label">Contact Number</label>
                                <div class="input-group">
                                    <span class="input-group-text border-end-0"><i class="bi bi-telephone"></i></span>
                                    <input type="tel" name="contact" class="form-control border-start-0 ps-0" value="<?= htmlspecialchars($userData['contact']) ?>" pattern="^01[0-9]{1}-[0-9]{7,8}$" title="Format: 012-3456789" required>
                                </div>
                            </div>

                            <div class="mb-4">
                                <label class="form-label">Email Address</label>
                                <div class="input-group">
                                    <span class="input-group-text border-end-0"><i class="bi bi-envelope"></i></span>
                                    <input type="email" name="email" class="form-control border-start-0 ps-0" value="<?= htmlspecialchars($userData['email']) ?>" required>
                                </div>
                            </div>

                            <div class="mt-4">
                                <button type="submit" name="update_profile" class="btn btn-success fw-bold w-100 py-2 shadow-sm">Save Profile Changes</button>
                            </div>
                        </form>

                    </div>
                </div>
            </div>

            <div class="col-xl-5 col-lg-5">
                <div class="card border-0 shadow-sm rounded-4 h-100">
                    <div class="card-body p-4 p-md-5">
                        
                        <h6 class="text-muted fw-bold text-uppercase small mb-3">
                            <i class="bi bi-shield-lock me-2"></i> Change Password
                        </h6>
                        
                        <hr class="text-muted opacity-25 mb-4">

                        <form method="POST" action="">
                            
                            <div class="mb-4">
                                <label class="form-label">Current Password</label>
                                <input type="password" name="current_password" class="form-control" placeholder="Enter current password" required>
                            </div>

                            <div class="mb-4">
                                <label class="form-label">New Password</label>
                                <input type="password" name="new_password" class="form-control" placeholder="At least 8 characters" minlength="8" required>
                            </div>

                            <div class="mb-4">
                                <label class="form-label">Confirm New Password</label>
                                <input type="password" name="confirm_password" class="form-control" placeholder="Re-type new password" minlength="8" required>
                            </div>

                            <div class="mt-4 pt-2">
                                <button type="submit" name="update_password" class="btn btn-outline-success fw-bold w-100 py-2">Update Password</button>
                            </div>
                        </form>

                    </div>
                </div>
            </div>

        </div>

    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>