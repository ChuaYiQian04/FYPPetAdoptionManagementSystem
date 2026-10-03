<?php
session_start();
include "../config/db.php";
include "../config/lang_core.php";

if (!isset($_SESSION['user']) || strtolower($_SESSION['user']['role']) !== 'adopter') {
    header("Location: ../public/login.php");
    exit();
}

$userID = $_SESSION['user']['userID'];
$message = "";
$messageType = "";

$adopterQuery = $conn->prepare("SELECT adopterID FROM adopter WHERE userID = ?");
$adopterQuery->bind_param("i", $userID);
$adopterQuery->execute();
$adopterRes = $adopterQuery->get_result()->fetch_assoc();
$adopterID = $adopterRes['adopterID'];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    if (isset($_POST['update_profile'])) {
        $name = trim($_POST['name']);
        $email = trim($_POST['email']);
        $contact = trim($_POST['contact']);
        
        $updateUser = $conn->prepare("UPDATE user SET name = ?, email = ?, contact = ? WHERE userID = ?");
        $updateUser->bind_param("sssi", $name, $email, $contact, $userID);
        if ($updateUser->execute()) {
            $message = $lang['msg_profile_updated'] ?? "Profile updated successfully.";
            $messageType = "success";
            $_SESSION['user']['name'] = $name; 
        }
    }

    if (isset($_POST['update_password'])) {
        $currentPassword = $_POST['current_password'];
        $newPassword = $_POST['new_password'];
        $confirmPassword = $_POST['confirm_password'];

        $passQuery = $conn->prepare("SELECT password FROM user WHERE userID = ?");
        $passQuery->bind_param("i", $userID);
        $passQuery->execute();
        $userRow = $passQuery->get_result()->fetch_assoc();

        if (password_verify($currentPassword, $userRow['password']) && $newPassword === $confirmPassword) {
            $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
            $updatePass = $conn->prepare("UPDATE user SET password = ? WHERE userID = ?");
            $updatePass->bind_param("si", $newHash, $userID);
            $updatePass->execute();
            $message = $lang['msg_password_updated'] ?? "Password updated successfully.";
            $messageType = "success";
        } else {
            $message = $lang['msg_password_error'] ?? "Error updating password. Check current password or matching.";
            $messageType = "danger";
        }
    }

    if (isset($_POST['update_preferences'])) {
        $housing = $_POST['housingType'];
        $experience = $_POST['experienceLevel'];
        $petSize = $_POST['petSizePreferences'];
        $children = isset($_POST['hasChildren']) ? 1 : 0;
        $otherPets = isset($_POST['hasOtherPet']) ? 1 : 0;

        $checkPref = $conn->prepare("SELECT preferencesID FROM preferences WHERE adopterID = ?");
        $checkPref->bind_param("i", $adopterID);
        $checkPref->execute();
        
        if ($checkPref->get_result()->num_rows > 0) {
            $sql = "UPDATE preferences SET housingType=?, experienceLevel=?, petSizePreferences=?, hasChildren=?, hasOtherPet=? WHERE adopterID=?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("sssiii", $housing, $experience, $petSize, $children, $otherPets, $adopterID);
        } else {
            $sql = "INSERT INTO preferences (adopterID, housingType, experienceLevel, petSizePreferences, hasChildren, hasOtherPet) VALUES (?, ?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("isssii", $adopterID, $housing, $experience, $petSize, $children, $otherPets);
        }

        if ($stmt->execute()) {
            $message = $lang['msg_prefs_saved'] ?? "Preferences saved successfully!";
            $messageType = "success";
        }
    }
}

$sql = "SELECT u.name, u.email, u.contact, p.* FROM user u 
        JOIN adopter a ON u.userID = a.userID 
        LEFT JOIN preferences p ON a.adopterID = p.adopterID 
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
    <title><?= $lang['page_title_profile'] ?? 'My Profile' ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { background-color: #f8f9fa; font-family: 'Inter', sans-serif; }
        .form-label { font-weight: 700; font-size: 0.8rem; color: #495057; text-transform: uppercase; letter-spacing: 0.5px; }
        .back-btn { font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; padding: 8px 16px; background: #fff; border: 1px solid #dee2e6; border-radius: 8px; color: #495057; transition: 0.2s; }
        .back-btn:hover { background: #f8f9fa; color: #0d6efd; border-color: #0d6efd; }
        .card { border: none; border-radius: 16px; box-shadow: 0 4px 12px rgba(0,0,0,0.05); }
    </style>
</head>
<body>

<div class="container py-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <a href="dashboard.php" class="back-btn shadow-sm"><i class="bi bi-arrow-left me-2"></i> <?= $lang['back_to_dashboard'] ?? 'Dashboard' ?></a>
        
        <div class="dropdown">
            <a href="#" class="btn btn-light border rounded-pill px-3 fw-bold text-decoration-none dropdown-toggle btn-sm" data-bs-toggle="dropdown">
                <i class="bi bi-globe me-1"></i> <?= strtoupper($_SESSION['lang']) ?>
            </a>
            <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 mt-2">
                <li><a class="dropdown-item" href="?lang=en">English</a></li>
                <li><a class="dropdown-item" href="?lang=ms">Bahasa Melayu</a></li>
                <li><a class="dropdown-item" href="?lang=zh">中文</a></li> </ul>
            </ul>
        </div>
    </div>

    <div class="mb-4">
        <h4 class="fw-bold mb-1 text-dark"><?= $lang['profile_settings'] ?? 'Profile Settings' ?></h4>
        <p class="text-muted small"><?= $lang['profile_desc'] ?? 'Manage your account information and pet matching preferences.' ?></p>
    </div>

    <?php if($message): ?>
        <div class="alert alert-<?= $messageType ?> alert-dismissible fade show shadow-sm border-0 mb-4">
            <i class="bi <?= ($messageType == 'success' ? 'bi-check-circle-fill' : 'bi-exclamation-circle-fill') ?> me-2"></i> 
            <?= $message ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="row g-4">
        <div class="col-xl-8 col-lg-7">
            <div class="card mb-4">
                <div class="card-body p-4 p-md-5">
                    <h5 class="fw-bold mb-4"><?= $lang['personal_info'] ?? 'Personal Information' ?></h5>
                    <form method="POST">
                        <div class="row">
                            <div class="col-md-6 mb-3"><label class="form-label"><?= $lang['label_name'] ?? 'Name' ?></label><input type="text" name="name" class="form-control" value="<?= htmlspecialchars($userData['name']) ?>" required></div>
                            <div class="col-md-6 mb-3"><label class="form-label"><?= $lang['label_contact'] ?? 'Contact' ?></label><input type="text" name="contact" class="form-control" value="<?= htmlspecialchars($userData['contact']) ?>" required></div>
                            <div class="col-12 mb-4"><label class="form-label"><?= $lang['label_email'] ?? 'Email' ?></label><input type="email" name="email" class="form-control" value="<?= htmlspecialchars($userData['email']) ?>" required></div>
                        </div>
                        <button type="submit" name="update_profile" class="btn btn-primary fw-bold px-4"><?= $lang['btn_update_profile'] ?? 'Update Profile' ?></button>
                    </form>
                </div>
            </div>

            <div class="card">
                <div class="card-body p-4 p-md-5">
                    <h5 class="fw-bold mb-1"><?= $lang['matching_prefs'] ?? 'Matching Preferences' ?></h5>
                    <p class="text-muted small mb-4"><?= $lang['matching_prefs_desc'] ?? 'These options are synced with our AI recommendation engine.' ?></p>
                    <form method="POST">
                        <div class="row g-3">
                            <div class="col-md-4 mb-3">
                                <label class="form-label"><?= $lang['housing_type'] ?? 'Housing Type' ?></label>
                                <select name="housingType" class="form-select">
                                    <option value="Apartment" <?= ($userData['housingType'] ?? '') == 'Apartment' ? 'selected' : '' ?>><?= $lang['opt_apartment'] ?? 'Apartment' ?></option>
                                    <option value="House" <?= ($userData['housingType'] ?? '') == 'House' ? 'selected' : '' ?>><?= $lang['opt_house'] ?? 'House' ?></option>
                                    <option value="Condo" <?= ($userData['housingType'] ?? '') == 'Condo' ? 'selected' : '' ?>><?= $lang['opt_condo'] ?? 'Condo' ?></option>
                                </select>
                            </div>

                            <div class="col-md-4 mb-3">
                                <label class="form-label"><?= $lang['experience_level'] ?? 'Experience Level' ?></label>
                                <select name="experienceLevel" class="form-select">
                                    <option value="Beginner" <?= ($userData['experienceLevel'] ?? '') == 'Beginner' ? 'selected' : '' ?>><?= $lang['opt_beginner'] ?? 'Beginner' ?></option>
                                    <option value="Intermediate" <?= ($userData['experienceLevel'] ?? '') == 'Intermediate' ? 'selected' : '' ?>><?= $lang['opt_intermediate'] ?? 'Intermediate' ?></option>
                                    <option value="Expert" <?= ($userData['experienceLevel'] ?? '') == 'Expert' ? 'selected' : '' ?>><?= $lang['opt_expert'] ?? 'Expert' ?></option>
                                </select>
                            </div>

                            <div class="col-md-4 mb-3">
                                <label class="form-label"><?= $lang['pet_size_pref'] ?? 'Pet Size Preference' ?></label>
                                <select name="petSizePreferences" class="form-select">
                                    <option value="Small" <?= ($userData['petSizePreferences'] ?? '') == 'Small' ? 'selected' : '' ?>><?= $lang['opt_small'] ?? 'Small' ?></option>
                                    <option value="Medium" <?= ($userData['petSizePreferences'] ?? '') == 'Medium' ? 'selected' : '' ?>><?= $lang['opt_medium'] ?? 'Medium' ?></option>
                                    <option value="Large" <?= ($userData['petSizePreferences'] ?? '') == 'Large' ? 'selected' : '' ?>><?= $lang['opt_large'] ?? 'Large' ?></option>
                                </select>
                            </div>
                        </div>

                        <div class="form-check form-switch mb-2">
                            <input class="form-check-input" type="checkbox" name="hasChildren" id="childCheck" <?= ($userData['hasChildren'] ?? 0) ? 'checked' : '' ?>>
                            <label class="form-check-label" for="childCheck"><?= $lang['has_children'] ?? 'I have children at home' ?></label>
                        </div>
                        <div class="form-check form-switch mb-4">
                            <input class="form-check-input" type="checkbox" name="hasOtherPet" id="petCheck" <?= ($userData['hasOtherPet'] ?? 0) ? 'checked' : '' ?>>
                            <label class="form-check-label" for="petCheck"><?= $lang['has_other_pets'] ?? 'I have other pets' ?></label>
                        </div>

                        <button type="submit" name="update_preferences" class="btn btn-success fw-bold px-4"><?= $lang['btn_save_prefs'] ?? 'Save Preferences' ?></button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-xl-4 col-lg-5">
            <div class="card h-100">
                <div class="card-body p-4 p-md-5">
                    <h5 class="fw-bold mb-4"><?= $lang['security'] ?? 'Security' ?></h5>
                    <form method="POST">
                        <div class="mb-3"><label class="form-label"><?= $lang['current_password'] ?? 'Current Password' ?></label><input type="password" name="current_password" class="form-control" required></div>
                        <div class="mb-3"><label class="form-label"><?= $lang['new_password'] ?? 'New Password' ?></label><input type="password" name="new_password" class="form-control" required></div>
                        <div class="mb-4"><label class="form-label"><?= $lang['confirm_new_password'] ?? 'Confirm New Password' ?></label><input type="password" name="confirm_password" class="form-control" required></div>
                        <button type="submit" name="update_password" class="btn btn-outline-primary fw-bold w-100"><?= $lang['btn_change_password'] ?? 'Change Password' ?></button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>