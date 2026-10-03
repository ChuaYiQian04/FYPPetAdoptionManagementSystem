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

// 2. FETCH SHELTER ID
$staffQuery = $conn->prepare("SELECT shelterID FROM staff WHERE userID = ?");
$staffQuery->bind_param("i", $userID);
$staffQuery->execute();
$staffResult = $staffQuery->get_result();

if ($staffResult->num_rows === 0) {
    die("Error: Staff profile or shelter assignment not found.");
}
$shelterID = $staffResult->fetch_assoc()['shelterID'];

// 3. HANDLE FORM SUBMISSION
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = trim($_POST['name']);
    $species = trim($_POST['species']);
    $breed = trim($_POST['breed']);
    $petSize = trim($_POST['petSize']);
    $gender = trim($_POST['gender']);
    $age = intval($_POST['age']);
    $birthDate = trim($_POST['birthDate']);
    $vaccine = trim($_POST['vaccine']);
    $medicalRecord = trim($_POST['medicalRecord']);
    $status = trim($_POST['status']); 

    if (empty($name) || empty($species) || empty($breed) || empty($petSize) || empty($gender) || empty($birthDate)) {
        $message = "Please fill in all the required fields.";
        $messageType = "danger";
    } else {
        $conn->begin_transaction();

        try {
            $stmt = $conn->prepare("INSERT INTO pet (shelterID, name, gender, age, birthDate, species, breed, petSize, status, vaccine, medicalRecord) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ississsssss", $shelterID, $name, $gender, $age, $birthDate, $species, $breed, $petSize, $status, $vaccine, $medicalRecord);
            $stmt->execute();
            $newPetID = $conn->insert_id;

            if (isset($_FILES['petPhotos']) && !empty($_FILES['petPhotos']['name'][0])) {
                $uploadDir = "../uploads/pets/";
                if (!file_exists($uploadDir)) mkdir($uploadDir, 0777, true);

                $allowTypes = array('jpg', 'png', 'jpeg', 'webp');
                
                foreach ($_FILES['petPhotos']['name'] as $key => $val) {
                    $fileName = basename($_FILES['petPhotos']['name'][$key]);
                    $fileType = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
                    
                    if (in_array($fileType, $allowTypes)) {
                        $newFileName = "pet_" . $newPetID . "_" . time() . "_" . $key . "." . $fileType;
                        $targetFilePath = $uploadDir . $newFileName;

                        if (move_uploaded_file($_FILES['petPhotos']['tmp_name'][$key], $targetFilePath)) {
                            $photoStmt = $conn->prepare("INSERT INTO petphoto (petID, filePath) VALUES (?, ?)");
                            $photoStmt->bind_param("is", $newPetID, $newFileName);
                            $photoStmt->execute();
                        }
                    } else {
                        throw new Exception("Invalid file format detected: $fileType. Use JPG, PNG, or WEBP.");
                    }
                }
            } else {
                throw new Exception("Please upload at least one photo of the pet.");
            }

            $conn->commit();
            header("Location: pet_directory.php?msg=added");
            exit();

        } catch (Exception $e) {
            $conn->rollback();
            $message = "Error: " . $e->getMessage();
            $messageType = "danger";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Add New Pet | Staff</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        .form-label { font-weight: 600; font-size: 0.85rem; color: #495057; text-transform: uppercase; }
        .preview-container { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 15px; }
        .preview-img { width: 85px; height: 85px; object-fit: cover; border-radius: 10px; border: 2px solid #fff; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        .upload-zone { border: 2px dashed #dee2e6; border-radius: 15px; padding: 40px; text-align: center; background: #fff; cursor: pointer; transition: 0.2s; }
        .upload-zone:hover { border-color: #198754; background: #f8fff9; }
    </style>
</head>
<body class="bg-light">

<div class="d-flex">
    <?php include "sidebar.php"; ?>

    <div class="flex-grow-1 p-4 p-lg-5">
        <div class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-3">
            <div>
                <h4 class="fw-bold mb-0">Register New Pet</h4>
                <p class="text-muted small mb-0">Add a new animal to the shelter database.</p>
            </div>
            <a href="pet_directory.php" class="btn btn-sm btn-outline-secondary fw-bold px-3">Cancel</a>
        </div>

        <?php if($message): ?>
            <div class="alert alert-<?= $messageType ?> border-0 shadow-sm mb-4"><?= $message ?></div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">
            <div class="row g-4">
                <div class="col-lg-8">
                    <div class="card border-0 shadow-sm rounded-4 p-4 mb-4">
                        <h6 class="text-success fw-bold mb-4"><i class="bi bi-info-circle me-2"></i>Basic Information</h6>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Pet Name *</label>
                                <input type="text" name="name" class="form-control" placeholder="e.g. Buddy" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Species *</label>
                                <select name="species" class="form-select" required>
                                    <option value="Dog">Dog</option>
                                    <option value="Cat">Cat</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Breed *</label>
                                <input type="text" name="breed" class="form-control" placeholder="e.g. Husky" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Size *</label>
                                <select name="petSize" class="form-select" required>
                                    <option value="Small">Small</option>
                                    <option value="Medium" selected>Medium</option>
                                    <option value="Large">Large</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Gender *</label>
                                <select name="gender" class="form-select" required>
                                    <option value="Male">Male</option>
                                    <option value="Female">Female</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Initial Status *</label>
                                <select name="status" class="form-select fw-bold text-success" required>
                                    <option value="Available">Available (Live on Site)</option>
                                    <option value="Inactive">Inactive (Staff Only / Draft)</option>
                                </select>
                                <small class="text-muted">Use "Inactive" to save without letting adopters request yet.</small>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Birth Date *</label>
                                <input type="date" name="birthDate" id="birthDate" class="form-control" max="<?= date('Y-m-d') ?>" required onchange="calculateAge()">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Calculated Age (Years)</label>
                                <input type="number" name="age" id="ageInput" class="form-control" min="0" placeholder="0" required readonly>
                            </div>
                        </div>
                    </div>

                    <div class="card border-0 shadow-sm rounded-4 p-4">
                        <h6 class="text-success fw-bold mb-4"><i class="bi bi-heart-pulse me-2"></i>Health & Medical</h6>
                        <div class="mb-3">
                            <label class="form-label">Vaccines</label>
                            <input type="text" name="vaccine" class="form-control" placeholder="e.g. Fully Vaccinated">
                        </div>
                        <div>
                            <label class="form-label">Medical History / Notes</label>
                            <textarea name="medicalRecord" class="form-control" rows="4" placeholder="Mention any surgeries, allergies, or special needs..."></textarea>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="card border-0 shadow-sm rounded-4 p-4 sticky-top" style="top: 20px;">
                        <h6 class="text-success fw-bold mb-4"><i class="bi bi-camera me-2"></i>Pet Photos</h6>
                        
                        <div class="upload-zone" onclick="document.getElementById('petPhotos').click();">
                            <i class="bi bi-images fs-1 text-success mb-2 d-block"></i>
                            <span class="fw-bold">Upload Multiple Photos</span>
                            <p class="text-muted small mb-0">Select multiple JPG, PNG, or WEBP</p>
                            <input type="file" name="petPhotos[]" id="petPhotos" class="d-none" multiple accept="image/*" required>
                        </div>

                        <div id="previewArea" class="preview-container"></div>

                        <hr class="my-4">

                        <button type="submit" class="btn btn-success w-100 py-3 fw-bold shadow-sm">
                            <i class="bi bi-plus-circle me-2"></i> Save Pet Record
                        </button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
    function calculateAge() {
        const birthDateValue = document.getElementById('birthDate').value;
        const ageInput = document.getElementById('ageInput');

        if (!birthDateValue) return;

        const birthDate = new Date(birthDateValue);
        const today = new Date();
        
        let age = today.getFullYear() - birthDate.getFullYear();
        const monthDiff = today.getMonth() - birthDate.getMonth();
        
        if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < birthDate.getDate())) {
            age--;
        }

        ageInput.value = age < 0 ? 0 : age;
    }

    document.getElementById('petPhotos').addEventListener('change', function() {
        const previewArea = document.getElementById('previewArea');
        previewArea.innerHTML = '';
        const files = Array.from(this.files);
        
        files.forEach(file => {
            const reader = new FileReader();
            reader.onload = function(e) {
                const img = document.createElement('img');
                img.src = e.target.result;
                img.className = 'preview-img shadow-sm';
                previewArea.appendChild(img);
            }
            reader.readAsDataURL(file);
        });
    });
</script>

</body>
</html>