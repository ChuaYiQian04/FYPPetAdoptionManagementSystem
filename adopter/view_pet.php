<?php
session_start();
include "../config/db.php";
include "../config/lang_core.php";

// 1. SECURITY: Check if user is logged in and is an adopter
if (!isset($_SESSION['user']) || strtolower($_SESSION['user']['role']) !== 'adopter') {
    header("Location: ../public/login.php");
    exit();
}

$userID = $_SESSION['user']['userID'];
$message = "";
$messageType = "";

// 2. GET PET ID
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: dashboard.php");
    exit();
}
$petID = intval($_GET['id']);

// 3. FETCH ADOPTER ID
$adopterQuery = $conn->prepare("SELECT adopterID FROM adopter WHERE userID = ?");
$adopterQuery->bind_param("i", $userID);
$adopterQuery->execute();
$adopterData = $adopterQuery->get_result()->fetch_assoc();
$adopterID = $adopterData['adopterID'];

// 4. CHECK FOR ACTIVE REQUEST LOCK
$checkActive = $conn->prepare("
    SELECT status 
    FROM adoptionrequest 
    WHERE adopterID = ? 
    AND status IN ('Pending', 'Approved', 'Scheduled')
    LIMIT 1
");
$checkActive->bind_param("i", $adopterID);
$checkActive->execute();
$activeRequest = $checkActive->get_result()->fetch_assoc();

$isLocked = ($activeRequest !== null);
$currentStatus = $isLocked ? $activeRequest['status'] : null;

// 5. FETCH FULL PET DETAILS
$petQuery = $conn->prepare("
    SELECT p.*, s.name as shelterName 
    FROM pet p
    JOIN shelter s ON p.shelterID = s.shelterID
    WHERE p.petID = ? AND p.status = 'Available' AND s.status = 'Active'
");
$petQuery->bind_param("i", $petID);
$petQuery->execute();
$pet = $petQuery->get_result()->fetch_assoc();

if (!$pet) {
    echo "<script>
            alert('Sorry, this pet is no longer available.');
            window.location.href = 'dashboard.php';
          </script>";
    exit();
}

// 6. FETCH ALL PET PHOTOS
$photoQuery = $conn->prepare("SELECT filePath FROM petphoto WHERE petID = ?");
$photoQuery->bind_param("i", $petID);
$photoQuery->execute();
$photosResult = $photoQuery->get_result();
$allPhotos = [];
while ($row = $photosResult->fetch_assoc()) {
    $allPhotos[] = $row['filePath'];
}

// 7. HANDLE SUBMISSION
if ($_SERVER['REQUEST_METHOD'] == 'POST' && !$isLocked) {
    if (isset($_FILES['docs']) && !empty($_FILES['docs']['name'][0])) {
        $targetDir = "../uploads/documents/";
        if (!file_exists($targetDir)) mkdir($targetDir, 0777, true);

        $allowedTypes = ['pdf', 'png', 'jpg', 'jpeg'];
        $uploadedFiles = [];
        $errorOccurred = false;
        $totalFiles = count($_FILES['docs']['name']);

        if ($totalFiles > 3) {
            $message = "You can only upload a maximum of 3 documents.";
            $messageType = "danger";
            $errorOccurred = true;
        } else {
            foreach ($_FILES['docs']['name'] as $key => $val) {
                $fileExt = strtolower(pathinfo($_FILES["docs"]["name"][$key], PATHINFO_EXTENSION));
                if (in_array($fileExt, $allowedTypes)) {
                    $newFileName = "req_" . $adopterID . "_" . time() . "_" . $key . "." . $fileExt;
                    $targetFilePath = $targetDir . $newFileName;
                    if (move_uploaded_file($_FILES["docs"]["tmp_name"][$key], $targetFilePath)) {
                        $uploadedFiles[] = $newFileName;
                    } else {
                        $errorOccurred = true;
                        $message = "Failed to upload file.";
                        break;
                    }
                } else {
                    $errorOccurred = true;
                    $message = "Invalid format. PDF, PNG, JPG only.";
                    break;
                }
            }
        }

        if (!$errorOccurred && !empty($uploadedFiles)) {
            $fileString = implode(",", $uploadedFiles);

            $staffQuery = $conn->prepare("
                SELECT s.staffID, s.userID as staffUserID,
                ((SELECT COUNT(*) FROM adoptionrequest ar WHERE ar.staffID = s.staffID AND ar.status = 'Pending') + 
                 (SELECT COUNT(*) FROM appointment app WHERE app.staffID = s.staffID AND app.status = 'Scheduled')) AS workload
                FROM staff s JOIN user u ON s.userID = u.userID
                WHERE s.shelterID = ? AND u.status = 'Active' AND u.role = 'shelterstaff'
                ORDER BY workload ASC LIMIT 1
            ");
            $staffQuery->bind_param("i", $pet['shelterID']);
            $staffQuery->execute();
            $staffResult = $staffQuery->get_result();

            if ($staffResult->num_rows === 0) {
                $message = "No staff available to review your request.";
                $messageType = "danger";
            } else {
                $staffInfo = $staffResult->fetch_assoc();
                $conn->begin_transaction();
                try {
                    $stmt = $conn->prepare("INSERT INTO adoptionrequest (adopterID, petID, staffID, status, file) VALUES (?, ?, ?, 'Pending', ?)");
                    $stmt->bind_param("iiis", $adopterID, $petID, $staffInfo['staffID'], $fileString);
                    $stmt->execute();

                    $notifMsg = "Adopter " . $_SESSION['user']['name'] . " applied for " . $pet['name'] . ".";
                    $notifStmt = $conn->prepare("INSERT INTO notification (userID, title, message, type, isRead) VALUES (?, 'New Application', ?, 'AdoptionRequest', 0)");
                    $notifStmt->bind_param("is", $staffInfo['staffUserID'], $notifMsg);
                    $notifStmt->execute();

                    $conn->commit();
                    header("Location: dashboard.php?tab=my_requests&msg=success");
                    exit();
                } catch (Exception $e) {
                    $conn->rollback();
                    $message = "Database error. Please try again.";
                    $messageType = "danger";
                }
            }
        }
    } else {
        $message = "Please upload at least one document.";
        $messageType = "danger";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $lang['pet_details_title'] ?? 'Pet Details' ?> | <?= htmlspecialchars($pet['name']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg-grey: #fafafa;
            --border-grey: #e4e4e7;
            --text-grey: #71717a;
            --primary-gradient: linear-gradient(135deg, #a1a1aa 0%, #71717a 100%);
        }

        body { 
            background-color: var(--bg-grey); 
            font-family: 'Plus Jakarta Sans', sans-serif; 
            background-image: url("data:image/svg+xml,%3Csvg width='40' height='40' viewBox='0 0 40 40' xmlns='http://www.w3.org/2000/svg'%3E%3Cpath d='M20 22.5c1.38 0 2.5-1.12 2.5-2.5s-1.12-2.5-2.5-2.5-2.5 1.12-2.5 2.5 1.12 2.5 2.5 2.5zm5-5.5c1.1 0 2-.9 2-2s-.9-2-2-2-2 .9-2 2 .9 2 2 2zm-10 0c1.1 0 2-.9 2-2s-.9-2-2-2-2 .9-2 2 .9 2 2 2zm5 11c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4z' fill='%23ced4da' fill-opacity='0.15' fill-rule='evenodd'/%3E%3C/svg%3E");
            background-attachment: fixed;
        }

        .main-card { border: 1px solid var(--border-grey); border-radius: 28px; background: white; box-shadow: 0 10px 30px rgba(0,0,0,0.02); }
        
        .zoomable-img { 
            cursor: zoom-in; 
            transition: opacity 0.3s;
        }
        .zoomable-img:hover { opacity: 0.9; }

        .info-box { background: #f8f9fa; border: 1px solid var(--border-grey); border-radius: 16px; padding: 1rem; }
        .upload-zone { border: 2px dashed #cbd5e0; border-radius: 20px; background: #fbfcfe; transition: 0.2s; cursor: pointer; }
        .upload-zone:hover { border-color: #71717a; background: #f4f4f5; }
        
        .btn-grey { background: var(--primary-gradient); color: white; border: none; border-radius: 14px; padding: 0.8rem; font-weight: 700; transition: 0.3s; }
        .btn-grey:hover { transform: scale(1.02); color: white; box-shadow: 0 8px 20px rgba(113, 113, 122, 0.3); }

        .modal-content { border-radius: 20px; border: none; background-color: transparent; }
        .modal-body { padding: 0; }
        .modal-img-full { width: 100%; border-radius: 20px; box-shadow: 0 20px 50px rgba(0,0,0,0.3); }
    </style>
</head>
<body>

<div class="container py-5">
    <div class="mb-4 d-flex justify-content-between align-items-center">
        <a href="dashboard.php" class="text-decoration-none text-secondary fw-bold">
            <i class="bi bi-arrow-left me-1"></i> <?= $lang['back_to_dashboard'] ?? 'Back to Dashboard' ?>
        </a>
        
        <div class="dropdown">
            <a href="#" class="btn btn-light border rounded-pill px-3 fw-bold text-decoration-none dropdown-toggle btn-sm" data-bs-toggle="dropdown">
                <i class="bi bi-globe me-1"></i> <?= strtoupper($_SESSION['lang']) ?>
            </a>
            <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 mt-2">
                <li><a class="dropdown-item" href="?id=<?= $petID ?>&lang=en">English</a></li>
                <li><a class="dropdown-item" href="?id=<?= $petID ?>&lang=ms">Bahasa Melayu</a></li>
                <li><a class="dropdown-item" href="?id=<?= $petID ?>&lang=zh">中文</a></li> </ul>
            </ul>
        </div>
    </div>

    <?php if($message): ?>
        <div class="alert alert-<?= $messageType ?> rounded-4 border-0 shadow-sm mb-4"><?= $message ?></div>
    <?php endif; ?>

    <div class="card main-card overflow-hidden">
        <div class="row g-0">
            <div class="col-lg-7 p-4 p-md-5">
                <div id="petCarousel" class="carousel slide mb-4 shadow-sm rounded-4 overflow-hidden" data-bs-ride="carousel">
                    <div class="carousel-inner">
                        <?php if(!empty($allPhotos)): ?>
                            <?php foreach($allPhotos as $index => $path): ?>
                                <div class="carousel-item <?= ($index === 0) ? 'active' : '' ?>">
                                    <img src="../uploads/pets/<?= htmlspecialchars($path) ?>" 
                                         class="d-block w-100 zoomable-img" 
                                         style="height: 450px; object-fit: cover;" 
                                         data-bs-toggle="modal" data-bs-target="#zoomModal"
                                         onclick="setZoomImage(this.src)">
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="carousel-item active">
                                <img src="https://via.placeholder.com/600x400?text=No+Photo" class="d-block w-100" style="height: 450px; object-fit: cover;">
                            </div>
                        <?php endif; ?>
                    </div>
                    <?php if(count($allPhotos) > 1): ?>
                        <button class="carousel-control-prev" type="button" data-bs-target="#petCarousel" data-bs-slide="prev"><span class="carousel-control-prev-icon"></span></button>
                        <button class="carousel-control-next" type="button" data-bs-target="#petCarousel" data-bs-slide="next"><span class="carousel-control-next-icon"></span></button>
                    <?php endif; ?>
                </div>

                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h1 class="fw-bold mb-0 text-dark"><?= htmlspecialchars($pet['name']) ?></h1>
                    <span class="badge bg-light text-dark border rounded-pill px-4 py-2">
                        <i class="bi bi-gender-<?= strtolower($pet['gender']) === 'male' ? 'male' : 'female' ?> me-1"></i> <?= htmlspecialchars($pet['gender']) ?>
                    </span>
                </div>
                <p class="text-muted fs-5 mb-4"><i class="bi bi-geo-alt-fill text-secondary me-1"></i> <?= htmlspecialchars($pet['shelterName']) ?></p>

                <div class="row g-3 mb-5">
                    <div class="col-6 col-md-3"><div class="info-box text-center small border"><strong><?= $lang['species'] ?? 'Species' ?></strong><br><?= htmlspecialchars($pet['species']) ?></div></div>
                    <div class="col-6 col-md-3"><div class="info-box text-center small border"><strong><?= $lang['breed'] ?? 'Breed' ?></strong><br><?= htmlspecialchars($pet['breed']) ?></div></div>
                    <div class="col-6 col-md-3"><div class="info-box text-center small border"><strong><?= $lang['size'] ?? 'Size' ?></strong><br><?= htmlspecialchars($pet['petSize'] ?? 'Medium') ?></div></div>
                    <div class="col-6 col-md-3"><div class="info-box text-center small border"><strong><?= $lang['age'] ?? 'Age' ?></strong><br><?= htmlspecialchars($pet['age']) ?> <?= $lang['years'] ?? 'Years' ?></div></div>
                </div>

                <h5 class="fw-bold mb-3"><?= $lang['health_bg'] ?? 'Health & Background' ?></h5>
                <div class="p-4 bg-light rounded-4 border">
                    <p class="mb-2"><strong><?= $lang['vaccines'] ?? 'Vaccines:' ?></strong> <?= !empty($pet['vaccine']) ? htmlspecialchars($pet['vaccine']) : ($lang['not_specified'] ?? "Not specified") ?></p>
                    <p class="mb-0 text-muted small"><strong><?= $lang['medical_history'] ?? 'Medical History:' ?></strong><br><?= nl2br(htmlspecialchars($pet['medicalRecord'])) ?></p>
                </div>
            </div>

            <div class="col-lg-5 p-4 p-md-5 bg-light border-start">
                <h4 class="fw-bold mb-4"><?= $lang['adopt_btn_text'] ?? 'Adopt' ?> <?= htmlspecialchars($pet['name']) ?></h4>
                
                <?php if($isLocked): ?>
                    <div class="text-center py-5">
                        <div class="bg-white border rounded-circle d-inline-flex p-4 mb-4 shadow-sm"><i class="bi bi-shield-lock fs-1 text-secondary"></i></div>
                        <h5 class="fw-bold"><?= $lang['app_status'] ?? 'Application Status' ?></h5>
                        <p class="text-muted small mb-4"><?= $lang['ongoing_request_msg'] ?? 'You have an ongoing request for this or another pet. Please complete it first.' ?></p>
                        <a href="dashboard.php?tab=my_requests" class="btn btn-grey w-100"><?= $lang['check_requests'] ?? 'Check My Requests' ?></a>
                    </div>
                <?php else: ?>
                    <div class="mb-4">
                        <h6 class="fw-bold text-dark mb-2"><?= $lang['requirements'] ?? 'Requirements:' ?></h6>
                        <ul class="ps-3 text-muted small">
                            <li><?= $lang['req_1'] ?? 'Copy of IC / Passport' ?></li>
                            <li><?= $lang['req_2'] ?? 'Housing photos (Fence, gate, garden)' ?></li>
                            <li><?= $lang['req_3'] ?? 'Proof of address (Utility bill)' ?></li>
                        </ul>
                    </div>

                    <form method="POST" enctype="multipart/form-data" id="adoptionForm">
                        <div class="upload-zone p-5 text-center mb-4" onclick="document.getElementById('docInput').click();">
                            <i class="bi bi-file-earmark-arrow-up fs-1 text-secondary mb-2 d-block"></i>
                            <h6 class="fw-bold mb-1"><?= $lang['upload_docs'] ?? 'Upload Documents' ?></h6>
                            <p class="text-muted extra-small mb-0"><?= $lang['upload_formats'] ?? 'PDF, PNG, JPG (Max 3)' ?></p>
                            <input type="file" name="docs[]" id="docInput" class="d-none" multiple accept=".pdf,.png,.jpg,.jpeg">
                        </div>
                        <div id="file-list" class="mb-4"></div>
                        <button type="submit" class="btn btn-grey w-100"><?= $lang['submit_app'] ?? 'Submit Application' ?></button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="zoomModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-xl">
        <div class="modal-content">
            <div class="modal-body text-center position-relative">
                <button type="button" class="btn-close btn-close-white position-absolute top-0 end-0 m-3" data-bs-dismiss="modal" aria-label="Close"></button>
                <img src="" id="zoomedImg" class="modal-img-full">
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
function setZoomImage(src) {
    document.getElementById('zoomedImg').src = src;
}

const docInput = document.getElementById('docInput');
const fileList = document.getElementById('file-list');

docInput?.addEventListener('change', function() {
    fileList.innerHTML = "";
    if (this.files.length > 3) {
        alert("Maximum 3 files allowed.");
        this.value = ""; return;
    }
    Array.from(this.files).forEach(file => {
        const div = document.createElement('div');
        div.className = "text-dark small fw-bold mb-1 p-2 bg-white rounded-3 border";
        div.innerHTML = `<i class="bi bi-file-earmark-check me-2 text-secondary"></i> ${file.name}`;
        fileList.appendChild(div);
    });
});
</script>
</body>
</html>