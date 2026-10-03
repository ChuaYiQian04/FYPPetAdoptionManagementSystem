<?php
require_once "../config/role.php";
requireRole(['superadmin']);
include "../config/db.php";

$message = "";
$messageType = "";

/*
 |------------------------------------------------------------
 | 1. Show only shelters that do NOT already have shelteradmin
 |------------------------------------------------------------
*/
$query = "
    SELECT s.shelterID, s.name
    FROM shelter s
    WHERE s.status = 'Active'
      AND NOT EXISTS (
          SELECT 1
          FROM staff st
          INNER JOIN user u ON st.userID = u.userID
          WHERE st.shelterID = s.shelterID
            AND u.role = 'shelteradmin'
      )
    ORDER BY s.name
";

$shelters = $conn->query($query);

/*
 |------------------------------------------------------------
 | 2. Handle Form Submission
 |------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $contact = trim($_POST['contact']);
    $shelterID = isset($_POST['shelterID']) ? (int)$_POST['shelterID'] : 0;

    if (empty($name) || empty($email) || empty($contact) || empty($shelterID)) {
        $message = "All fields are required.";
        $messageType = "danger";
    } else {
        // Check email duplicate
        $checkEmail = $conn->prepare("SELECT userID FROM user WHERE email = ?");
        $checkEmail->bind_param("s", $email);
        $checkEmail->execute();
        $checkEmail->store_result();

        if ($checkEmail->num_rows > 0) {
            $message = "Email is already registered.";
            $messageType = "danger";
        } else {
            // Check whether selected shelter already has admin
            $checkShelterAdmin = $conn->prepare("
                SELECT st.staffID
                FROM staff st
                INNER JOIN user u ON st.userID = u.userID
                WHERE st.shelterID = ?
                  AND u.role = 'shelteradmin'
                LIMIT 1
            ");
            $checkShelterAdmin->bind_param("i", $shelterID);
            $checkShelterAdmin->execute();
            $checkShelterAdmin->store_result();

            if ($checkShelterAdmin->num_rows > 0) {
                $message = "This shelter already has an admin. Please choose another shelter.";
                $messageType = "danger";
            } else {
                $conn->begin_transaction();

                try {
                    $defaultPass = "Admin@123";
                    $hashedPass = password_hash($defaultPass, PASSWORD_DEFAULT);
                    $role = 'shelteradmin';
                    $status = 'Active';

                    $stmtUser = $conn->prepare("
                        INSERT INTO user (name, email, password, role, contact, status)
                        VALUES (?, ?, ?, ?, ?, ?)
                    ");
                    $stmtUser->bind_param("ssssss", $name, $email, $hashedPass, $role, $contact, $status);

                    if (!$stmtUser->execute()) {
                        throw new Exception("User creation failed: " . $stmtUser->error);
                    }

                    $newUserID = $conn->insert_id;
                    $position = 'Manager';

                    $stmtStaff = $conn->prepare("
                        INSERT INTO staff (userID, shelterID, position)
                        VALUES (?, ?, ?)
                    ");
                    $stmtStaff->bind_param("iis", $newUserID, $shelterID, $position);

                    if (!$stmtStaff->execute()) {
                        throw new Exception("Staff assignment failed: " . $stmtStaff->error);
                    }

                    $conn->commit();
                    header("Location: shelter_admin.php?msg=added");
                    exit();

                } catch (Exception $e) {
                    $conn->rollback();
                    $message = $e->getMessage();
                    $messageType = "danger";
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Add Shelter Admin | Pet Adoption</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/add_shelter.css">
</head>
<body>

<div class="page-wrapper">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-6 col-md-8">
                
                <div class="card form-card">
                    
                    <div class="card-header-custom">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <a href="shelter_admin.php" class="btn-back">
                                <i class="bi bi-arrow-left me-2"></i> Back to Admins
                            </a>
                        </div>
                        <h3 class="fw-bold text-dark mb-1">New Shelter Manager</h3>
                        <p class="text-muted small mb-0">Create an account and assign them to a shelter.</p>
                    </div>

                    <div class="card-body-custom">
                        
                        <?php if($message): ?>
                            <div class="alert alert-<?= $messageType ?> alert-dismissible fade show shadow-sm border-0 mb-4" role="alert">
                                <div class="d-flex align-items-center">
                                    <i class="bi <?= ($messageType == 'danger' ? 'bi-exclamation-circle-fill' : 'bi-check-circle-fill') ?> me-2"></i>
                                    <div><?= $message ?></div>
                                </div>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>

                        <div class="alert alert-primary bg-primary bg-opacity-10 border-0 fs-6 mb-4">
                            <i class="bi bi-info-circle-fill me-2 text-primary"></i> 
                            Default password will be set to: <strong>Admin@123</strong>
                        </div>

                        <form method="POST" action="" id="adminForm" novalidate>
                            
                            <div class="mb-4">
                                <label class="form-label">Assign to Shelter</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light border-end-0 border-2" style="border-color: #f0f2f5;">
                                        <i class="bi bi-shop text-muted"></i>
                                    </span>
                                    <select name="shelterID" id="shelterID" class="form-select border-start-0 ps-0">
                                        <option value="">-- Select Shelter --</option>
                                        <?php while($s = $shelters->fetch_assoc()): ?>
                                            <option value="<?= $s['shelterID'] ?>"><?= $s['name'] ?></option>
                                        <?php endwhile; ?>
                                    </select>
                                    <div class="invalid-feedback">Please select a shelter.</div>
                                </div>
                            </div>

                            <div class="mb-4">
                                <label class="form-label">Full Name</label>
                                <input type="text" name="name" id="name" class="form-control" placeholder="e.g. John Doe">
                                <div class="invalid-feedback">Name cannot be empty.</div>
                            </div>

                            <div class="row">
                                <div class="col-md-7 mb-4">
                                    <label class="form-label">Email Address</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-light border-end-0 border-2" style="border-color: #f0f2f5;">
                                            <i class="bi bi-envelope text-muted"></i>
                                        </span>
                                        <input type="email" name="email" id="email" class="form-control border-start-0 ps-0" placeholder="admin@email.com">
                                        <div class="invalid-feedback">Valid email required.</div>
                                    </div>
                                </div>
                                
                                <div class="col-md-5 mb-4">
                                    <label class="form-label">Contact</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-light border-end-0 border-2" style="border-color: #f0f2f5;">
                                            <i class="bi bi-telephone text-muted"></i>
                                        </span>
                                        <input type="text" name="contact" id="contact" class="form-control border-start-0 ps-0" placeholder="012-XXXXXXX">
                                        <div class="invalid-feedback">Num required.</div>
                                    </div>
                                </div>
                            </div>

                            <div class="mt-2">
                                <button type="submit" class="btn btn-primary w-100 btn-save">
                                    <i class="bi bi-person-check-fill me-2"></i>Create Account
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
                
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('adminForm');
    
    const fields = {
        shelterID: { input: document.getElementById('shelterID'), type: 'select' },
        name: { input: document.getElementById('name'), type: 'text' },
        email: { input: document.getElementById('email'), type: 'email' },
        contact: { input: document.getElementById('contact'), type: 'phone' }
    };

    function setError(input, isValid) {
        const target = input.classList.contains('border-start-0') ? input : input;
        
        if (isValid) {
            target.classList.remove('is-invalid');
            target.classList.add('is-valid');
        } else {
            target.classList.remove('is-valid');
            target.classList.add('is-invalid');
        }

        // Handle Icon color
        const iconSpan = input.previousElementSibling;
        if (iconSpan && iconSpan.classList.contains('input-group-text')) {
            iconSpan.style.borderColor = ""; 
            if (isValid) {
                iconSpan.classList.remove('border-danger', 'text-danger', 'text-muted');
                iconSpan.classList.add('border-success', 'text-success');
            } else {
                iconSpan.classList.remove('border-success', 'text-success', 'text-muted');
                iconSpan.classList.add('border-danger', 'text-danger');
            }
        }
    }

    function validateInput(key) {
        const field = fields[key];
        const value = field.input.value.trim();
        let isValid = true;

        if (field.type === 'email') {
            isValid = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value);
        } else if (field.type === 'phone') {
            isValid = /^[0-9\-\s]{9,15}$/.test(value);
        } else {
            isValid = value !== '';
        }

        setError(field.input, isValid);
        return isValid;
    }

    // Attach Listeners
    Object.keys(fields).forEach(key => {
        fields[key].input.addEventListener('input', () => validateInput(key));
        fields[key].input.addEventListener('blur', () => validateInput(key));
        if(fields[key].type === 'select') {
             fields[key].input.addEventListener('change', () => validateInput(key));
        }
    });

    form.addEventListener('submit', function (event) {
        let isFormValid = true;
        Object.keys(fields).forEach(key => {
            if (!validateInput(key)) isFormValid = false;
        });

        if (!isFormValid) {
            event.preventDefault();
            event.stopPropagation();
        }
    });
});
</script>

</body>
</html>