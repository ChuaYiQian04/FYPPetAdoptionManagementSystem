<?php
session_start();
include "../config/db.php";

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'shelteradmin') {
    header("Location: ../public/login.php");
    exit();
}

$adminID = $_SESSION['user']['userID'];
$message = "";
$messageType = "";

$shelterQuery = $conn->prepare("SELECT shelterID FROM staff WHERE userID = ?");
$shelterQuery->bind_param("i", $adminID);
$shelterQuery->execute();
$shelterResult = $shelterQuery->get_result();

if ($shelterResult->num_rows === 0) {
    die("Error: You must be assigned to a shelter to add staff.");
}
$currentShelterID = $shelterResult->fetch_assoc()['shelterID'];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $contact = trim($_POST['contact']);
    
    $position = "Staff";

    $phoneRegex = "/^01[0-9]{1}-[0-9]{7,8}$/";
    
    $nameRegex = "/^[a-zA-Z\s]+$/";

    // Validation
    if (empty($name) || empty($email) || empty($contact)) {
        $message = "All fields are required.";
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
        $checkEmail = $conn->prepare("SELECT userID FROM user WHERE email = ?");
        $checkEmail->bind_param("s", $email);
        $checkEmail->execute();
        if ($checkEmail->get_result()->num_rows > 0) {
            $message = "Email is already registered.";
            $messageType = "danger";
        } else {
            $conn->begin_transaction();
            try {
                $defaultPassword = "staff123";
                $hashed = password_hash($defaultPassword, PASSWORD_DEFAULT);
                $role = 'shelterstaff';
                $status = 'Active';

                $stmtUser = $conn->prepare("INSERT INTO user (name, email, password, contact, role, status) VALUES (?, ?, ?, ?, ?, ?)");
                $stmtUser->bind_param("ssssss", $name, $email, $hashed, $contact, $role, $status);
                
                if (!$stmtUser->execute()) {
                    throw new Exception("Error creating user account.");
                }
                $newUserID = $conn->insert_id;

                $stmtStaff = $conn->prepare("INSERT INTO staff (userID, shelterID, position) VALUES (?, ?, ?)");
                $stmtStaff->bind_param("iis", $newUserID, $currentShelterID, $position);

                if (!$stmtStaff->execute()) {
                    throw new Exception("Error creating staff profile.");
                }

                $conn->commit();
                
                header("Location: shelter_staff.php?msg=added");
                exit();

            } catch (Exception $e) {
                $conn->rollback();
                $message = $e->getMessage();
                $messageType = "danger";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Add Staff | Shelter Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/add_shelter.css">
    <style>
        .form-control.is-invalid {
            border-color: #dc3545 !important;
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 12 12' width='12' height='12' fill='none' stroke='%23dc3545'%3e%3ccircle cx='6' cy='6' r='4.5'/%3e%3cpath stroke-linejoin='round' d='M5.8 3.6h.4L6 6.5z'/%3e%3ccircle cx='6' cy='8.2' r='.6' fill='%23dc3545' stroke='none'/%3e%3c/svg%3e") !important;
            background-repeat: no-repeat;
            background-position: right calc(0.375em + 0.1875rem) center;
            background-size: calc(0.75em + 0.375rem) calc(0.75em + 0.375rem);
        }
        .form-control.is-valid {
            border-color: #198754 !important;
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 8 8'%3e%3cpath fill='%23198754' d='M2.3 6.73L.6 4.53c-.4-1.04.46-1.4 1.1-.8l1.1 1.4 3.4-3.8c.6-.63 1.6-.27 1.2.7l-4 4.6c-.43.5-.8.4-1.1.1z'/%3e%3c/svg%3e") !important;
            background-repeat: no-repeat;
            background-position: right calc(0.375em + 0.1875rem) center;
            background-size: calc(0.75em + 0.375rem) calc(0.75em + 0.375rem);
        }
        .invalid-feedback { display: none; color: #dc3545; font-size: 0.85rem; margin-top: 0.25rem; font-weight: 500; }
        .is-invalid ~ .invalid-feedback { display: block; }
    </style>
</head>
<body>

<div class="page-wrapper">
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-lg-6 col-md-8">
                <div class="card form-card shadow-sm border-0">
                    <div class="card-header-custom p-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <a href="shelter_staff.php" class="btn-back">
                                <i class="bi bi-arrow-left me-2"></i> Back
                            </a>
                        </div>
                        <h3 class="fw-bold text-dark mb-1">Add New Staff</h3>
                        <p class="text-muted small mb-0">Create an account for your shelter employee.</p>
                    </div>

                    <div class="card-body-custom p-4">
                        <form method="POST" action="" id="staffForm" novalidate>
                            <h6 class="text-uppercase text-muted small fw-bold mb-3">Employee Details</h6>
                            
                            <div class="mb-3">
                                <label class="form-label">Full Name</label>
                                <input type="text" name="name" id="name" class="form-control" placeholder="e.g. John Doe">
                                <div class="invalid-feedback">Name can only contain letters and spaces.</div>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Position</label>
                                    <input type="text" class="form-control bg-light text-muted" value="Staff" readonly>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Contact Number</label>
                                    <input type="tel" name="contact" id="contact" class="form-control" placeholder="012-3456789">
                                    <div class="invalid-feedback">Use format: 012-3456789</div>
                                </div>
                            </div>

                            <div class="mb-4">
                                <label class="form-label">Email Address</label>
                                <input type="email" name="email" id="email" class="form-control" placeholder="staff@example.com">
                                <div class="invalid-feedback" id="emailError">Please enter a valid, unique email.</div>
                            </div>

                            <div class="alert alert-info d-flex align-items-center mb-4">
                                <i class="bi bi-info-circle-fill me-3 fs-4"></i>
                                <div>
                                    <strong>Default Password:</strong> <code>staff123</code>
                                </div>
                            </div>

                            <div class="d-grid gap-2 mt-2">
                                <button type="submit" class="btn btn-primary fw-bold py-2" id="submitBtn">Create Account</button>
                                <a href="shelter_staff.php" class="btn btn-light text-muted">Cancel</a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
const form = document.getElementById('staffForm');
const fieldIds = ['name', 'contact', 'email'];

function validateAll() {
    const formData = new FormData(form);
    fetch('check_staff_ajax.php', { method: 'POST', body: formData })
    .then(res => res.json())
    .then(data => {
        const n = document.getElementById('name');
        if(n.value.trim() !== "") toggle(n, !data.invalidName);

        const c = document.getElementById('contact');
        if(c.value.trim() !== "") toggle(c, !data.invalidPhone);

        const e = document.getElementById('email');
        const eErr = document.getElementById('emailError');
        if(e.value.trim() !== "") {
            if(data.invalidEmail) {
                toggle(e, false);
                eErr.innerText = "Invalid email format.";
            } else if(data.emailExists) {
                toggle(e, false);
                eErr.innerText = "Email is already registered.";
            } else {
                toggle(e, true);
            }
        }
    });
}

function toggle(el, valid) {
    el.classList.toggle('is-valid', valid);
    el.classList.toggle('is-invalid', !valid);
}

fieldIds.forEach(id => {
    document.getElementById(id).addEventListener('input', debounce(validateAll, 400));
});

function debounce(func, timeout = 300) {
    let timer;
    return (...args) => {
        clearTimeout(timer);
        timer = setTimeout(() => { func.apply(this, args); }, timeout);
    };
}
</script>
</body>
</html>