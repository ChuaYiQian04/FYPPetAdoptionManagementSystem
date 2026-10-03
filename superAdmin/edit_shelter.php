<?php
require_once "../config/role.php";
requireRole(['superadmin']); 
include "../config/db.php";

$message = "";
$messageType = "";

// 1. Check if ID is provided
if (!isset($_GET['id'])) {
    header("Location: shelter.php");
    exit();
}

$shelterID = $_GET['id'];

// 2. Handle Form Submission (Update)
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = trim($_POST['name']);
    $address = trim($_POST['address']);
    $contact = trim($_POST['contact']);
    $operatingTime = trim($_POST['operatingTime']);
    
    // Note: We are NOT updating status here anymore.

    // Server-side validation
    if (empty($name) || empty($address) || empty($contact) || empty($operatingTime)) {
        $message = "All fields are required.";
        $messageType = "danger";
    } else {
        // SQL Update: Only updates details, leaves Status alone
        $stmt = $conn->prepare("UPDATE shelter SET name=?, address=?, contact=?, operatingTime=? WHERE shelterID=?");
        $stmt->bind_param("ssssi", $name, $address, $contact, $operatingTime, $shelterID);

        if ($stmt->execute()) {
            // Redirect to main list with updated flag
            header("Location: shelter.php?msg=updated");
            exit();
        } else {
            $message = "Error updating record: " . $conn->error;
            $messageType = "danger";
        }
    }
}

// 3. Fetch Current Data to Pre-fill Form
$stmt = $conn->prepare("SELECT * FROM shelter WHERE shelterID = ?");
$stmt->bind_param("i", $shelterID);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    die("Shelter not found.");
}

$shelter = $result->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit Shelter | Pet Adoption</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/edit_shelter.css">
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
                        <div class="mb-3">
                            <a href="shelter.php" class="btn-back text-decoration-none small">
                                <i class="bi bi-arrow-left me-2"></i> Back to Management
                            </a>
                        </div>
                        <h3 class="fw-bold text-dark mb-1">Edit Shelter Details</h3>
                        <p class="text-muted small mb-0">Update information for <?= htmlspecialchars($shelter['name']) ?></p>
                    </div>

                    <div class="card-body-custom p-4">
                        <form method="POST" action="" id="shelterForm" novalidate>
                            <input type="hidden" name="shelterID" id="shelterID" value="<?= $shelterID ?>">

                            <div class="mb-4">
                                <label class="form-label fw-bold small text-uppercase">Shelter Name</label>
                                <input type="text" name="name" id="name" class="form-control" 
                                       value="<?= htmlspecialchars($shelter['name']) ?>" placeholder="e.g. Happy Paws Shelter">
                                <div class="invalid-feedback">Name is taken or empty.</div>
                            </div>

                            <div class="mb-4">
                                <label class="form-label fw-bold small text-uppercase">Location Address</label>
                                <textarea name="address" id="address" class="form-control" rows="3" 
                                          placeholder="Enter full address..."><?= htmlspecialchars($shelter['address']) ?></textarea>
                                <div class="invalid-feedback">Location cannot be empty.</div>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-4">
                                    <label class="form-label fw-bold small text-uppercase">Contact Number</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="bi bi-telephone"></i></span>
                                        <input type="text" name="contact" id="contact" class="form-control" 
                                               value="<?= htmlspecialchars($shelter['contact']) ?>" placeholder="012-XXXXXXX">
                                        <div class="invalid-feedback">Invalid phone format (01x-xxxxxxx).</div>
                                    </div>
                                </div>
                                <div class="col-md-6 mb-4">
                                    <label class="form-label fw-bold small text-uppercase">Operating Hours</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="bi bi-clock"></i></span>
                                        <input type="text" name="operatingTime" id="operatingTime" class="form-control" 
                                               value="<?= htmlspecialchars($shelter['operatingTime']) ?>" placeholder="e.g. 9AM - 6PM">
                                        <div class="invalid-feedback">Use format '9AM - 6PM'.</div>
                                    </div>
                                </div>
                            </div>

                            <button type="submit" class="btn btn-primary w-100 btn-save py-3 fw-bold" id="submitBtn">
                                <i class="bi bi-check-lg me-2"></i>Save Changes
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
const form = document.getElementById('shelterForm');
const fieldIds = ['name', 'address', 'contact', 'operatingTime'];

function validateAll() {
    const formData = new FormData(form);
    fetch('check_shelter_ajax.php', { method: 'POST', body: formData })
    .then(res => res.json())
    .then(data => {
        // Name
        const n = document.getElementById('name');
        if(n.value.trim() !== "") toggle(n, !data.nameExists);

        // Address
        const a = document.getElementById('address');
        if(a.value.trim() !== "") {
            toggle(a, !data.addressEmpty);
        } else {
            a.classList.remove('is-valid');
            a.classList.add('is-invalid');
        }

        // Contact
        const c = document.getElementById('contact');
        if(c.value.trim() !== "") toggle(c, !data.invalidPhone);

        // Time
        const t = document.getElementById('operatingTime');
        if(t.value.trim() !== "") toggle(t, !data.invalidTime);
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