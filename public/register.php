<?php
include "../config/db.php";

$message = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name     = trim($_POST['name']);
    $email    = trim($_POST['email']);
    $phone    = trim($_POST['phone']);
    $password = $_POST['password'];
    $confirm  = $_POST['confirm'];

    $housingType = $_POST['housingType'] ?? '';
    $experienceLevel = $_POST['experienceLevel'] ?? '';
    $petSizePreferences = $_POST['petSizePreferences'] ?? '';
    $hasChildren = isset($_POST['hasChildren']) ? intval($_POST['hasChildren']) : 0;
    $hasOtherPet = isset($_POST['hasOtherPet']) ? intval($_POST['hasOtherPet']) : 0;

    $phoneRegex = "/^01[0-9]{1}-[0-9]{7,8}$/";
    $nameRegex = "/^[a-zA-Z\s]+$/";

    if (empty($name) || empty($email) || empty($phone) || empty($password) || empty($housingType) || empty($experienceLevel) || empty($petSizePreferences)) {
        $message = "All fields are required.";
    } elseif (!preg_match($nameRegex, $name)) {
        $message = "Invalid name. Name can only contain letters and spaces.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Invalid email format.";
    } elseif (!preg_match($phoneRegex, $phone)) {
        $message = "Invalid contact number. Please use format: 012-3456789";
    } elseif ($password !== $confirm) {
        $message = "Passwords do not match.";
    } elseif (strlen($password) < 8) {
        $message = "Password must be at least 8 characters.";
    } else {
        $stmt = $conn->prepare("SELECT userID FROM user WHERE email=?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $res = $stmt->get_result();

        if ($res->num_rows > 0) {
            $message = "Email already registered.";
        } else {
            $conn->begin_transaction();

            try {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $role = "Adopter";
                $status = "Active";

                $stmtUser = $conn->prepare("INSERT INTO user(name,email,password,role,contact,status) VALUES (?,?,?,?,?,?)");
                $stmtUser->bind_param("ssssss", $name, $email, $hash, $role, $phone, $status);
                $stmtUser->execute();
                $userID = $conn->insert_id;

                $stmtAdopter = $conn->prepare("INSERT INTO adopter(userID,status) VALUES (?,?)");
                $stmtAdopter->bind_param("is", $userID, $status);
                $stmtAdopter->execute();
                $adopterID = $conn->insert_id;

                $stmtPref = $conn->prepare("INSERT INTO preferences(adopterID, housingType, experienceLevel, petSizePreferences, hasChildren, hasOtherPet) VALUES (?, ?, ?, ?, ?, ?)");
                $stmtPref->bind_param("isssii", $adopterID, $housingType, $experienceLevel, $petSizePreferences, $hasChildren, $hasOtherPet);
                $stmtPref->execute();

                $conn->commit();
                header("Location: login.php?success=1");
                exit();

            } catch (Exception $e) {
                $conn->rollback();
                $message = "Registration failed. " . $e->getMessage();
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register | Pet Adoption Management System</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/login.css">

    <style>
        body {
    background-color: #f0f4f8; 
    
    background-image: url("data:image/svg+xml,%3Csvg width='40' height='40' viewBox='0 0 40 40' xmlns='http://www.w3.org/2000/svg'%3E%3Cpath d='M20 22.5c1.38 0 2.5-1.12 2.5-2.5s-1.12-2.5-2.5-2.5-2.5 1.12-2.5 2.5 1.12 2.5 2.5 2.5zm5-5.5c1.1 0 2-.9 2-2s-.9-2-2-2-2 .9-2 2 .9 2 2 2zm-10 0c1.1 0 2-.9 2-2s-.9-2-2-2-2 .9-2 2 .9 2 2 2zm5 11c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4z' fill='%230d6efd' fill-opacity='0.04' fill-rule='evenodd'/%3E%3C/svg%3E");
    
    background-attachment: fixed;
    
    background-repeat: repeat;
}
        .logo-circle {
            width: 90px; 
            height: 90px; 
            margin: 0 auto 15px auto; 
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .logo-circle img {
            max-width: 100%;
            max-height: 100%;
            object-fit: contain; 
        }
        .form-label { font-weight: 600; font-size: 0.85rem; color: #495057; }
        .input-group-text { background-color: #fff; color: #6c757d; }
        .form-control:focus, .form-select:focus { border-color: #0d6efd; box-shadow: 0 0 0 0.25rem rgba(13, 110, 253, 0.15); }
        .input-group:focus-within { box-shadow: 0 0 0 0.25rem rgba(13, 110, 253, 0.15); border-radius: 0.375rem; }
        .input-group:focus-within .input-group-text, .input-group:focus-within .form-control { border-color: #0d6efd; }
        .toggle-password { cursor: pointer; } 
        .section-title { font-size: 0.95rem; text-transform: uppercase; letter-spacing: 1px; }
    </style>
</head>
<body style="min-height: 100vh;">

<div class="container d-flex flex-column justify-content-center flex-grow-1 py-5">
    <div class="row justify-content-center">
        <div class="col-12 col-sm-10 col-md-10 col-lg-8 col-xl-6">
            
            <div class="card shadow-sm border-0 rounded-4 p-4 p-md-5 bg-white">
                
                <div class="text-center mb-4">
                    <div class="logo-circle">
                        <img src="../uploads/logo.png" alt="Logo" onerror="this.style.display='none'; this.parentElement.innerHTML='<i class=\'bi bi-house-heart-fill text-primary fs-1\'></i>';">
                    </div>
                    <h4 class="fw-bold mb-1 text-dark">Join Our Community</h4>
                    <p class="text-muted mb-0 small">Create your adopter account and find your perfect match</p>
                </div>

                <?php if($message): ?>
                    <div class="alert alert-danger small text-center py-2 rounded-3">
                        <i class="bi bi-exclamation-circle-fill me-2"></i><?= $message ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="">
                    
                    <h6 class="fw-bold text-primary section-title mb-3 border-bottom pb-2">Account Details</h6>
                    
                    <div class="row g-3 mb-4">
                        <div class="col-md-12">
                            <label class="form-label">Full Name</label>
                            <div class="input-group">
                                <span class="input-group-text border-end-0"><i class="bi bi-person"></i></span>
                                <input type="text" name="name" class="form-control border-start-0 ps-0" placeholder="Enter your full name" pattern="^[a-zA-Z\s]+$" title="Name can only contain letters and spaces" required>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Email Address</label>
                            <div class="input-group">
                                <span class="input-group-text border-end-0"><i class="bi bi-envelope"></i></span>
                                <input type="email" name="email" class="form-control border-start-0 ps-0" placeholder="Enter your email" required>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Phone Number</label>
                            <div class="input-group">
                                <span class="input-group-text border-end-0"><i class="bi bi-telephone"></i></span>
                                <input type="text" name="phone" class="form-control border-start-0 ps-0" placeholder="012-3456789" pattern="^01[0-9]{1}-[0-9]{7,8}$" title="Format: 012-3456789" required>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Password</label>
                            <div class="input-group">
                                <span class="input-group-text border-end-0"><i class="bi bi-lock"></i></span>
                                <input type="password" id="password" name="password" class="form-control border-start-0 border-end-0 ps-0" placeholder="Create a password" minlength="8" required>
                                <span class="input-group-text bg-white border-start-0 text-muted toggle-password" data-target="password">
                                    <i class="bi bi-eye-slash"></i>
                                </span>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Confirm Password</label>
                            <div class="input-group">
                                <span class="input-group-text border-end-0"><i class="bi bi-lock-fill"></i></span>
                                <input type="password" id="confirm" name="confirm" class="form-control border-start-0 border-end-0 ps-0" placeholder="Confirm password" minlength="8" required>
                                <span class="input-group-text bg-white border-start-0 text-muted toggle-password" data-target="confirm">
                                    <i class="bi bi-eye-slash"></i>
                                </span>
                            </div>
                        </div>
                    </div>

                    <h6 class="fw-bold text-primary section-title mb-3 border-bottom pb-2 mt-4">
                        <i class="bi bi-robot me-2"></i>AI Match Preferences
                    </h6>
                    <p class="text-muted small mb-3">Help our AI find the best pet for your lifestyle!</p>

                    <div class="row g-3 mb-4 p-3 bg-light rounded-3 border">
                        <div class="col-md-6">
                            <label class="form-label">Housing Type</label>
                            <select name="housingType" class="form-select" required>
                                <option value="" disabled selected>Select housing...</option>
                                <option value="Landed">Landed</option>
                                <option value="Apartment">Apartment</option>
                                <option value="Condo">Condo</option>
                            </select>
                        </div>
                        
                        <div class="col-md-6">
                            <label class="form-label">Experience Level</label>
                            <select name="experienceLevel" class="form-select" required>
                                <option value="" disabled selected>Select experience...</option>
                                <option value="Beginner">Beginner</option>
                                <option value="Medium">Medium (Intermediate)</option>
                                <option value="Expert">Expert</option>
                            </select>
                        </div>

                        <div class="col-md-12">
                            <label class="form-label">Preferred Pet Size</label>
                            <select name="petSizePreferences" class="form-select" required>
                                <option value="" disabled selected>Select size preference...</option>
                                <option value="Small">Small</option>
                                <option value="Medium">Medium</option>
                                <option value="Large">Large</option>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Do you have children?</label>
                            <div class="d-flex gap-3 mt-1">
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="hasChildren" id="kidsYes" value="1" required>
                                    <label class="form-check-label" for="kidsYes">Yes</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="hasChildren" id="kidsNo" value="0">
                                    <label class="form-check-label" for="kidsNo">No</label>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Do you have other pets?</label>
                            <div class="d-flex gap-3 mt-1">
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="hasOtherPet" id="petsYes" value="1" required>
                                    <label class="form-check-label" for="petsYes">Yes</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="hasOtherPet" id="petsNo" value="0">
                                    <label class="form-check-label" for="petsNo">No</label>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="d-grid mt-4">
                        <button type="submit" class="btn btn-primary fw-bold py-3 shadow-sm fs-5">
                            Create Account & Find Matches
                        </button>
                    </div>
                </form>

                <div class="text-center mt-4 pt-3 border-top">
                    <small class="text-muted">
                        Already have an account? 
                        <a href="login.php" class="text-primary fw-bold text-decoration-none">Login here</a>
                    </small>
                </div>

            </div>
        </div>
    </div>
</div>

<div class="text-center py-3 text-muted small mt-auto">
    © 2025 Pet Adoption Management System. All rights reserved.
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<script>
    document.addEventListener("DOMContentLoaded", function() {
        const toggles = document.querySelectorAll(".toggle-password");
        
        toggles.forEach(function(toggle) {
            toggle.addEventListener("click", function() {
                const targetId = this.getAttribute("data-target");
                const inputField = document.getElementById(targetId);
                const icon = this.querySelector("i");
                
                if (inputField.type === "password") {
                    inputField.type = "text";
                    icon.classList.remove("bi-eye-slash");
                    icon.classList.add("bi-eye");
                } else {
                    inputField.type = "password";
                    icon.classList.remove("bi-eye");
                    icon.classList.add("bi-eye-slash");
                }
            });
        });
    });
</script>

</body>
</html>