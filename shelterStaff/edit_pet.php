<?php
session_start();
include "../config/db.php";

// 1. SECURITY: Check if user is logged in and is a shelter staff
if (!isset($_SESSION['user']) || strtolower($_SESSION['user']['role']) !== 'shelterstaff') {
    header("Location: ../public/login.php");
    exit();
}

$userID = $_SESSION['user']['userID'];
$message = "";
$messageType = "";

// 2. VALIDATE PET ID
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: pet_directory.php");
    exit();
}
$petID = intval($_GET['id']);

// 3. FETCH SHELTER ID FOR THIS STAFF MEMBER
$staffQuery = $conn->prepare("SELECT shelterID FROM staff WHERE userID = ?");
$staffQuery->bind_param("i", $userID);
$staffQuery->execute();
$staffResult = $staffQuery->get_result();

if ($staffResult->num_rows === 0) {
    die("Error: Staff profile or shelter assignment not found.");
}
$shelterID = $staffResult->fetch_assoc()['shelterID'];

// 4. HANDLE FORM SUBMISSION (UPDATE)
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = trim($_POST['name']);
    $species = trim($_POST['species']);
    $breed = trim($_POST['breed']);
    $petSize = trim($_POST['petSize']); // NEW: Capture Pet Size
    $gender = trim($_POST['gender']);
    $age = intval($_POST['age']);
    $birthDate = trim($_POST['birthDate']);
    $vaccine = trim($_POST['vaccine']);
    $medicalRecord = trim($_POST['medicalRecord']);
    $status = trim($_POST['status']);

    if (empty($name) || empty($species) || empty($breed) || empty($petSize) || empty($gender) || empty($birthDate)) {
        $message = "Please fill in all required fields.";
        $messageType = "danger";
    } else {
        $conn->begin_transaction();

        try {
            // A. Update `pet` table (UPDATED: Added petSize)
            $updatePet = $conn->prepare("UPDATE pet SET name=?, gender=?, age=?, birthDate=?, species=?, breed=?, petSize=?, status=?, vaccine=?, medicalRecord=? WHERE petID=? AND shelterID=?");
            $updatePet->bind_param("ssisssssssii", $name, $gender, $age, $birthDate, $species, $breed, $petSize, $status, $vaccine, $medicalRecord, $petID, $shelterID);
            $updatePet->execute();

            // B. Handle Multiple Photo Uploads
            if (isset($_FILES['petPhotos']) && !empty($_FILES['petPhotos']['name'][0])) {
                $uploadDir = "../uploads/pets/";
                if (!file_exists($uploadDir)) mkdir($uploadDir, 0777, true);
                
                $allowTypes = array('jpg', 'png', 'jpeg', 'webp');
                
                foreach ($_FILES['petPhotos']['name'] as $key => $val) {
                    $fileType = pathinfo($_FILES['petPhotos']['name'][$key], PATHINFO_EXTENSION);
                    
                    if (in_array(strtolower($fileType), $allowTypes)) {
                        $newFileName = "pet_" . $petID . "_" . time() . "_" . $key . "." . $fileType;
                        $targetFilePath = $uploadDir . $newFileName;

                        if (move_uploaded_file($_FILES['petPhotos']['tmp_name'][$key], $targetFilePath)) {
                            $photoStmt = $conn->prepare("INSERT INTO petphoto (petID, filePath) VALUES (?, ?)");
                            $photoStmt->bind_param("is", $petID, $newFileName);
                            $photoStmt->execute();
                        }
                    }
                }
            }

            $conn->commit();
            $message = "Pet details updated successfully!";
            $messageType = "success";

        } catch (Exception $e) {
            $conn->rollback();
            $message = "Error updating pet: " . $e->getMessage();
            $messageType = "danger";
        }
    }
}

// 5. FETCH EXISTING PET DETAILS
$petQuery = $conn->prepare("SELECT * FROM pet WHERE petID = ? AND shelterID = ?");
$petQuery->bind_param("ii", $petID, $shelterID);
$petQuery->execute();
$pet = $petQuery->get_result()->fetch_assoc();

if (!$pet) {
    die("Access Denied.");
}

// Fetch all photos for this pet
$photosQuery = $conn->prepare("SELECT * FROM petphoto WHERE petID = ?");
$photosQuery->bind_param("i", $petID);
$photosQuery->execute();
$photosResult = $photosQuery->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit <?= htmlspecialchars($pet['name']) ?> | Staff Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        .form-label { font-weight: 600; font-size: 0.85rem; color: #495057; text-transform: uppercase; letter-spacing: 0.5px; }
        .form-control:focus, .form-select:focus { border-color: #198754; box-shadow: 0 0 0 0.25rem rgba(25, 135, 84, 0.25); }
        .img-preview-box { width: 100%; min-height: 200px; border: 2px dashed #dee2e6; border-radius: 12px; display: flex; flex-wrap: wrap; gap: 10px; padding: 15px; justify-content: center; background-color: #f8f9fa; }
        .img-preview-box img { width: 100px; height: 100px; object-fit: cover; border-radius: 8px; border: 1px solid #ddd; }
        .placeholder-text { color: #adb5bd; text-align: center; width: 100%; }
    </style>
</head>
<body class="bg-light">

<div class="d-flex" style="min-height: 100vh;">

    <?php include "sidebar.php"; ?>

    <div class="flex-grow-1 p-4 p-lg-5" style="height: 100vh; overflow-y: auto;">
        
        <div class="d-flex justify-content-between align-items-center mb-4 pb-2 border-bottom">
            <div>
                <h4 class="fw-bold mb-1 text-dark">Edit Pet Profile</h4>
                <p class="text-muted mb-0">Update details for <?= htmlspecialchars($pet['name']) ?>.</p>
            </div>
            <a href="pet_directory.php" class="btn btn-light border fw-bold shadow-sm">
                <i class="bi bi-arrow-left me-1"></i> Back to Directory
            </a>
        </div>

        <?php if($message): ?>
            <div class="alert alert-<?= $messageType ?> alert-dismissible fade show shadow-sm border-0 mb-4">
                <i class="bi <?= ($messageType == 'success') ? 'bi-check-circle-fill' : 'bi-exclamation-circle-fill' ?> me-2"></i> <?= $message ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <form method="POST" action="" enctype="multipart/form-data">
            <div class="row g-4">
                
                <div class="col-lg-8">
                    <div class="card border-0 shadow-sm rounded-4 mb-4">
                        <div class="card-header bg-white border-bottom p-4 rounded-top-4">
                            <h6 class="text-success fw-bold mb-0"><i class="bi bi-info-circle me-2"></i>Basic Information</h6>
                        </div>
                        <div class="card-body p-4">
                            <div class="row g-3">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Pet Name <span class="text-danger">*</span></label>
                                    <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($pet['name']) ?>" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Species <span class="text-danger">*</span></label>
                                    <select name="species" class="form-select" required>
                                        <option value="Dog" <?= ($pet['species'] == 'Dog') ? 'selected' : '' ?>>Dog</option>
                                        <option value="Cat" <?= ($pet['species'] == 'Cat') ? 'selected' : '' ?>>Cat</option>
                                    </select>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Breed <span class="text-danger">*</span></label>
                                    <input type="text" name="breed" class="form-control" value="<?= htmlspecialchars($pet['breed']) ?>" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Size <span class="text-danger">*</span></label>
                                    <select name="petSize" class="form-select" required>
                                        <option value="Small" <?= (isset($pet['petSize']) && $pet['petSize'] == 'Small') ? 'selected' : '' ?>>Small</option>
                                        <option value="Medium" <?= (!isset($pet['petSize']) || $pet['petSize'] == 'Medium') ? 'selected' : '' ?>>Medium</option>
                                        <option value="Large" <?= (isset($pet['petSize']) && $pet['petSize'] == 'Large') ? 'selected' : '' ?>>Large</option>
                                    </select>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Gender <span class="text-danger">*</span></label>
                                    <select name="gender" class="form-select" required>
                                        <option value="Male" <?= ($pet['gender'] == 'Male') ? 'selected' : '' ?>>Male</option>
                                        <option value="Female" <?= ($pet['gender'] == 'Female') ? 'selected' : '' ?>>Female</option>
                                    </select>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Date of Birth <span class="text-danger">*</span></label>
                                    <input type="date" name="birthDate" id="birthDate" class="form-control" value="<?= htmlspecialchars($pet['birthDate']) ?>" max="<?= date('Y-m-d') ?>" onchange="calculateAge()" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Age (Years) <span class="text-danger">*</span></label>
                                    <input type="number" name="age" id="ageInput" class="form-control" value="<?= htmlspecialchars($pet['age']) ?>" readonly required>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card border-0 shadow-sm rounded-4">
                        <div class="card-header bg-white border-bottom p-4 rounded-top-4">
                            <h6 class="text-success fw-bold mb-0"><i class="bi bi-heart-pulse me-2"></i>Health & Medical</h6>
                        </div>
                        <div class="card-body p-4">
                            <div class="mb-4">
                                <label class="form-label">Vaccine Status</label>
                                <input type="text" name="vaccine" class="form-control" value="<?= htmlspecialchars($pet['vaccine']) ?>">
                            </div>
                            <div class="mb-2">
                                <label class="form-label">Medical Record / Notes</label>
                                <textarea name="medicalRecord" class="form-control" rows="4"><?= htmlspecialchars($pet['medicalRecord']) ?></textarea>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4">
                    
                    <div class="card border-0 shadow-sm rounded-4 mb-4 border-start border-success border-4">
                        <div class="card-body p-4">
                            <label class="form-label text-success">Adoption Status</label>
                            <select name="status" class="form-select fw-bold border-success text-success bg-success bg-opacity-10" required>
                                <option value="Available" <?= ($pet['status'] == 'Available') ? 'selected' : '' ?>>Available</option>
                                <option value="Inactive" <?= ($pet['status'] == 'Inactive') ? 'selected' : '' ?>>Inactive</option>
                            </select>
                        </div>
                    </div>

                    <div class="card border-0 shadow-sm rounded-4 mb-4">
                        <div class="card-header bg-white border-bottom p-4 rounded-top-4">
                            <h6 class="text-success fw-bold mb-0"><i class="bi bi-camera me-2"></i>Pet Photos</h6>
                        </div>
                        <div class="card-body p-4 text-center">
                            
                            <label class="form-label d-block text-start mb-2">Current Gallery</label>
                            <div class="img-preview-box mb-3">
                                <?php if($photosResult->num_rows > 0): ?>
                                    <?php while($photo = $photosResult->fetch_assoc()): ?>
                                        <img src="../uploads/pets/<?= htmlspecialchars($photo['filePath']) ?>" alt="Pet">
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <div class="placeholder-text"><i class="bi bi-image fs-1 d-block"></i>No photos found</div>
                                <?php endif; ?>
                            </div>

                            <div class="mb-3 text-start">
                                <label class="form-label">Add More Photos</label>
                                <input class="form-control" type="file" id="petPhotos" name="petPhotos[]" accept="image/*" multiple>
                                <small class="text-muted d-block mt-1">Select multiple images to add to the gallery.</small>
                            </div>
                            <div id="newPreview" class="d-flex flex-wrap gap-2 justify-content-center"></div>
                        </div>
                    </div>

                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-success py-3 fw-bold shadow-sm fs-5">
                            <i class="bi bi-save me-2"></i> Save Changes
                        </button>
                    </div>
                </div>

            </div>
        </form>

    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<script>
    // Automatic Age Calculation 
    function calculateAge() {
        const birthDateVal = document.getElementById('birthDate').value;
        if (!birthDateVal) return;

        const birthDate = new Date(birthDateVal);
        const today = new Date();
        let age = today.getFullYear() - birthDate.getFullYear();
        const monthDiff = today.getMonth() - birthDate.getMonth();

        if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < birthDate.getDate())) {
            age--;
        }

        document.getElementById('ageInput').value = age >= 0 ? age : 0;
    }

    // Multiple Image Preview
    document.getElementById('petPhotos').addEventListener('change', function(event) {
        const previewContainer = document.getElementById('newPreview');
        previewContainer.innerHTML = '';
        const files = event.target.files;

        if (files) {
            Array.from(files).forEach(file => {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const img = document.createElement('img');
                    img.src = e.target.result;
                    img.style.width = '70px';
                    img.style.height = '70px';
                    img.style.objectFit = 'cover';
                    img.style.borderRadius = '5px';
                    img.style.border = '2px solid #198754';
                    previewContainer.appendChild(img);
                }
                reader.readAsDataURL(file);
            });
        }
    });
</script>

</body>
</html>