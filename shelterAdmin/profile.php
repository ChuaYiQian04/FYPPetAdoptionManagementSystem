<?php
session_start();
include "../config/db.php";

// 1. SECURITY: Check if user is Shelter Admin
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'shelteradmin') {
    header("Location: ../public/login.php");
    exit();
}

$adminID = $_SESSION['user']['userID'];
$message = "";
$messageType = "";

// 2. HANDLE FORM SUBMISSIONS
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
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
            $checkEmail = $conn->prepare("SELECT userID FROM user WHERE email = ? AND userID != ?");
            $checkEmail->bind_param("si", $email, $adminID);
            $checkEmail->execute();
            
            if ($checkEmail->get_result()->num_rows > 0) {
                $message = "Email is already registered to another account.";
                $messageType = "danger";
            } else {
                $updateUser = $conn->prepare("UPDATE user SET name = ?, email = ?, contact = ? WHERE userID = ?");
                $updateUser->bind_param("sssi", $name, $email, $contact, $adminID);
                
                if ($updateUser->execute()) {
                    $message = "Profile updated successfully.";
                    $messageType = "success";
                    $_SESSION['user']['name'] = $name; 
                } else {
                    $message = "Error updating profile.";
                    $messageType = "danger";
                }
            }
        }
    }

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
        } elseif (strlen($newPassword) < 6) {
            $message = "New password must be at least 6 characters long.";
            $messageType = "danger";
        } else {
            $passQuery = $conn->prepare("SELECT password FROM user WHERE userID = ?");
            $passQuery->bind_param("i", $adminID);
            $passQuery->execute();
            $userRow = $passQuery->get_result()->fetch_assoc();

            if (password_verify($currentPassword, $userRow['password'])) {
                $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
                $updatePass = $conn->prepare("UPDATE user SET password = ? WHERE userID = ?");
                $updatePass->bind_param("si", $newHash, $adminID);
                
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
$sql = "SELECT u.name, u.email, u.contact, s.name as shelterName, st.position 
        FROM user u 
        LEFT JOIN staff st ON u.userID = st.userID 
        LEFT JOIN shelter s ON st.shelterID = s.shelterID 
        WHERE u.userID = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $adminID);
$stmt->execute();
$userData = $stmt->get_result()->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Profile | Shelter Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        .profile-header { background: linear-gradient(135deg, #198754 0%, #146c43 100%); color: white; border-radius: 12px 12px 0 0; padding: 3rem 2rem 1rem; }
        .avatar-lg { width: 100px; height: 100px; border: 4px solid white; border-radius: 50%; box-shadow: 0 0.5rem 1rem rgba(0,0,0,0.15); margin-top: -50px; background: white; }
    </style>
</head>
<body class="bg-light">

<div class="d-flex" style="min-height: 100vh;">

    <?php include "sidebar.php"; ?>

    <div class="flex-grow-1 p-4" style="height: 100vh; overflow-y: auto;">
        
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h4 class="fw-bold mb-0">My Profile</h4>
                <small class="text-muted">Manage your account settings and password</small>
            </div>
        </div>

        <?php if($message): ?>
            <div class="alert alert-<?= $messageType ?> alert-dismissible fade show shadow-sm border-0 mb-4">
                <i class="bi <?= ($messageType == 'success') ? 'bi-check-circle-fill' : 'bi-exclamation-circle-fill' ?> me-2"></i> 
                <?= $message ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="row g-4">
            <div class="col-lg-7">
                <div class="card border-0 shadow-sm rounded-4 h-100">
                    <div class="profile-header text-center"></div>
                    <div class="card-body px-4 pb-4 pt-0 text-center">
                        <img src="https://ui-avatars.com/api/?name=<?= urlencode($userData['name']) ?>&background=e9ecef&color=198754&size=100" class="avatar-lg mb-3">
                        <h5 class="fw-bold mb-1"><?= htmlspecialchars($userData['name']) ?></h5>
                        <p class="text-muted small mb-4">
                            <i class="bi bi-shop me-1"></i> <?= htmlspecialchars($userData['shelterName'] ?? 'No Shelter Assigned') ?> 
                            <span class="badge bg-success bg-opacity-10 text-success ms-2"><?= htmlspecialchars($userData['position'] ?? 'Admin') ?></span>
                        </p>

                        <form method="POST" action="" class="text-start mt-4">
                            <h6 class="text-uppercase text-muted small fw-bold mb-3">Personal Details</h6>
                            
                            <div class="mb-3">
                                <label class="form-label fw-semibold text-dark">Full Name</label>
                                <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($userData['name']) ?>" pattern="^[a-zA-Z\s]+$" title="Name can only contain letters and spaces" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold text-dark">Contact Number</label>
                                <input type="tel" name="contact" class="form-control" value="<?= htmlspecialchars($userData['contact']) ?>" pattern="^01[0-9]{1}-[0-9]{7,8}$" title="Format: 012-3456789" required>
                            </div>

                            <div class="mb-4">
                                <label class="form-label fw-semibold text-dark">Email Address</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light border-end-0 border-2" style="border-color: #f0f2f5;">
                                        <i class="bi bi-envelope text-muted"></i>
                                    </span>
                                    <input type="email" name="email" class="form-control border-start-0 ps-0" value="<?= htmlspecialchars($userData['email']) ?>" required>
                                </div>
                            </div>

                            <div class="d-grid">
                                <button type="submit" name="update_profile" class="btn btn-success fw-bold py-2">Save Profile Changes</button>
                            </div>
                        </form>

                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="card border-0 shadow-sm rounded-4 h-100">
                    <div class="card-header bg-white border-bottom p-4 rounded-top-4">
                        <h6 class="text-uppercase text-muted small fw-bold mb-0"><i class="bi bi-shield-lock me-2"></i>Security Settings</h6>
                    </div>
                    <div class="card-body p-4">
                        
                        <form method="POST" action="">
                            
                            <div class="mb-3">
                                <label class="form-label fw-semibold text-dark">Current Password</label>
                                <input type="password" name="current_password" class="form-control" placeholder="Enter current password" required>
                            </div>

                            <hr class="text-muted opacity-25 my-4">

                            <div class="mb-3">
                                <label class="form-label fw-semibold text-dark">New Password</label>
                                <input type="password" name="new_password" class="form-control" placeholder="At least 6 characters" minlength="6" required>
                            </div>

                            <div class="mb-4">
                                <label class="form-label fw-semibold text-dark">Confirm New Password</label>
                                <input type="password" name="confirm_password" class="form-control" placeholder="Re-type new password" minlength="6" required>
                            </div>

                            <div class="d-grid">
                                <button type="submit" name="update_password" class="btn btn-outline-primary fw-bold py-2">Update Password</button>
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