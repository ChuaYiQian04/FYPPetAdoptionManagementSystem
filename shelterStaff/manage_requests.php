<?php
session_start();
include "../config/db.php";

// 1. SECURITY: Check if user is logged in and is a shelter staff
if (!isset($_SESSION['user']) || strtolower($_SESSION['user']['role']) !== 'shelterstaff') {
    header("Location: ../public/login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['ajax_action']) && $_POST['ajax_action'] == 'predict_match') {
    // 1. Prepare the data payload for Python
    $payload = array(
        'preferences' => array(
            'housingType' => $_POST['housingType'],
            'experienceLevel' => $_POST['experienceLevel'],
            'petSizePreferences' => $_POST['petSizePreferences'],
            // Convert strings like "1" or "0" back to true/false booleans for Python
            'hasChildren' => filter_var($_POST['hasChildren'], FILTER_VALIDATE_BOOLEAN),
            'hasOtherPet' => filter_var($_POST['hasOtherPet'], FILTER_VALIDATE_BOOLEAN)
        ),
        // UPDATED: Sending Species and Size instead of Breed
        'pet_species' => $_POST['pet_species'],
        'pet_size' => $_POST['pet_size']
    );

    // 2. Send to Flask API
    $ch = curl_init('http://127.0.0.1:5000/calculate_match');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json'));
    
    $response = curl_exec($ch);
    curl_close($ch);
    
    // 3. Return the JSON response straight to the JavaScript
    echo $response;
    exit(); 
}

$userID = $_SESSION['user']['userID'];
$message = "";
$messageType = "";

// 2. FETCH STAFF ID
$staffQuery = $conn->prepare("SELECT staffID FROM staff WHERE userID = ?");
$staffQuery->bind_param("i", $userID);
$staffQuery->execute();
$staffResult = $staffQuery->get_result();

if ($staffResult->num_rows === 0) {
    die("Error: Staff profile not found.");
}
$staffID = $staffResult->fetch_assoc()['staffID'];

// 3. HANDLE APPROVE / REJECT ACTIONS
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    $reqID = intval($_POST['request_id']);
    $action = $_POST['action']; 

    if (in_array($action, ['Approved', 'Rejected'])) {
        $conn->begin_transaction();

        try {
            $infoQuery = $conn->prepare("
                SELECT ar.petID, ar.adopterID, p.name as petName, u.userID as adopterUserID 
                FROM adoptionrequest ar 
                JOIN pet p ON ar.petID = p.petID 
                JOIN adopter a ON ar.adopterID = a.adopterID
                JOIN user u ON a.userID = u.userID
                WHERE ar.adoptionRequestID = ?
            ");
            $infoQuery->bind_param("i", $reqID);
            $infoQuery->execute();
            $info = $infoQuery->get_result()->fetch_assoc();

            if ($action === 'Approved') {
                $updateReq = $conn->prepare("UPDATE adoptionrequest SET status = 'Approved' WHERE adoptionRequestID = ? AND staffID = ?");
                $updateReq->bind_param("ii", $reqID, $staffID);
                $updateReq->execute();

                $updatePet = $conn->prepare("UPDATE pet SET status = 'Unavailable' WHERE petID = ?");
                $updatePet->bind_param("i", $info['petID']);
                $updatePet->execute();

                $rejectOthers = $conn->prepare("UPDATE adoptionrequest SET status = 'Rejected' WHERE petID = ? AND status = 'Pending' AND adoptionRequestID != ?");
                $rejectOthers->bind_param("ii", $info['petID'], $reqID);
                $rejectOthers->execute();

                $msgApprove = "Congratulations! Your request for " . $info['petName'] . " is approved. You can now book your visit.";
                $notifApp = $conn->prepare("INSERT INTO notification (userID, title, message, type, isRead) VALUES (?, 'Request Approved', ?, 'AdoptionUpdate', 0)");
                $notifApp->bind_param("is", $info['adopterUserID'], $msgApprove);
                $notifApp->execute();

                $message = "Adoption approved! All other pending requests for " . htmlspecialchars($info['petName']) . " have been rejected.";
            } else {
                $updateReq = $conn->prepare("UPDATE adoptionrequest SET status = 'Rejected' WHERE adoptionRequestID = ? AND staffID = ?");
                $updateReq->bind_param("ii", $reqID, $staffID);
                $updateReq->execute();

                $msgRejSingle = "Regretfully, your application for " . $info['petName'] . " was not accepted.";
                $notifRejSingle = $conn->prepare("INSERT INTO notification (userID, title, message, type, isRead) VALUES (?, 'Request Rejected', ?, 'AdoptionUpdate', 0)");
                $notifRejSingle->bind_param("is", $info['adopterUserID'], $msgRejSingle);
                $notifRejSingle->execute();

                $message = "Request rejected.";
            }

            $conn->commit();
            $messageType = "success";

        } catch (Exception $e) {
            $conn->rollback();
            $message = "An error occurred: " . $e->getMessage();
            $messageType = "danger";
        }
    }
}

// 4. TAB LOGIC
$currentTab = isset($_GET['tab']) ? $_GET['tab'] : 'pending';
$statusFilter = ($currentTab === 'history') ? "IN ('Approved', 'Rejected', 'Cancelled')" : "= 'Pending'";

// 5. FETCH DATA (UPDATED: Added p.species and p.petSize)
$sql = "
    SELECT ar.*, p.name as petName, p.breed, p.species, p.petSize, u.name as adopterName, u.email as adopterEmail,
           pref.housingType, pref.experienceLevel, pref.petSizePreferences, pref.hasChildren, pref.hasOtherPet,
           (SELECT filePath FROM petphoto pp WHERE pp.petID = p.petID LIMIT 1) as image
    FROM adoptionrequest ar
    JOIN pet p ON ar.petID = p.petID
    JOIN adopter a ON ar.adopterID = a.adopterID
    JOIN user u ON a.userID = u.userID
    LEFT JOIN preferences pref ON a.adopterID = pref.adopterID
    WHERE ar.staffID = ? AND ar.status $statusFilter
    ORDER BY ar.adoptionRequestID DESC
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $staffID);
$stmt->execute();
$requests = $stmt->get_result();

$noti = $conn->query("SELECT COUNT(*) as total FROM adoptionrequest WHERE staffID = $staffID AND status = 'Pending'")->fetch_assoc()['total'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Requests | Staff</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        .pet-thumb { width: 45px; height: 45px; object-fit: cover; border-radius: 8px; }
        .nav-tabs .nav-link { border: none; color: #6c757d; font-weight: 600; padding: 1rem 1.5rem; }
        .nav-tabs .nav-link.active { color: #198754; border-bottom: 3px solid #198754; background: none; }
        .status-badge { font-size: 0.75rem; padding: 5px 12px; border-radius: 20px; font-weight: 600; }
        .btn-doc { font-size: 0.7rem; padding: 4px 8px; margin-bottom: 2px; display: block; width: 100%; text-align: left; }
        .match-badge { display: inline-block; padding: 5px 10px; border-radius: 20px; font-size: 0.8rem; font-weight: bold; margin-top: 5px;}
    </style>
</head>
<body class="bg-light">

<div class="d-flex">
    <?php include "sidebar.php"; ?>

    <div class="flex-grow-1 p-4 p-lg-5" style="height: 100vh; overflow-y: auto;">
        
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h4 class="fw-bold mb-1">Adoption Requests</h4>
                <p class="text-muted small">Process applications and supporting documents.</p>
            </div>
            <?php if($noti > 0): ?>
                <span class="badge bg-danger rounded-pill px-3 py-2 shadow-sm"><i class="bi bi-bell-fill me-2"></i><?= $noti ?> New</span>
            <?php endif; ?>
        </div>

        <?php if($message): ?>
            <div class="alert alert-<?= $messageType ?> alert-dismissible fade show border-0 shadow-sm mb-4">
                <i class="bi bi-info-circle-fill me-2"></i> <?= $message ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <ul class="nav nav-tabs mb-4">
            <li class="nav-item"><a class="nav-link <?= ($currentTab === 'pending') ? 'active' : '' ?>" href="?tab=pending">Active Applications</a></li>
            <li class="nav-item"><a class="nav-link <?= ($currentTab === 'history') ? 'active' : '' ?>" href="?tab=history">Processed History</a></li>
        </ul>

        <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Adopter Details</th>
                            <th>Target Pet & AI Match</th>
                            <th>Supporting Docs</th>
                            <th>Status</th>
                            <th class="text-end pe-4">Decision</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if($requests->num_rows > 0): ?>
                            <?php while($row = $requests->fetch_assoc()): ?>
                                <tr>
                                    <td class="ps-4">
                                        <div class="fw-bold small"><?= htmlspecialchars($row['adopterName']) ?></div>
                                        <div class="text-muted" style="font-size: 0.75rem;"><?= htmlspecialchars($row['adopterEmail']) ?></div>
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <?php $imgSrc = !empty($row['image']) ? "../uploads/pets/" . $row['image'] : "https://via.placeholder.com/50"; ?>
                                            <img src="<?= $imgSrc ?>" class="pet-thumb me-2 border">
                                            <div>
                                                <div class="fw-bold small"><?= htmlspecialchars($row['petName']) ?></div>
                                                <div class="text-muted small" style="font-size: 0.65rem;">
                                                    <?= htmlspecialchars($row['species']) ?> &bull; <?= htmlspecialchars($row['petSize'] ?? 'Medium') ?>
                                                </div>
                                                
                                                <?php if($row['status'] == 'Pending'): ?>
                                                    <?php if($row['housingType'] != null): ?>
                                                        <button class="btn btn-sm btn-outline-primary mt-1 predict-btn" style="font-size: 0.7rem; padding: 2px 6px;"
                                                            data-housing="<?= htmlspecialchars($row['housingType']) ?>"
                                                            data-exp="<?= htmlspecialchars($row['experienceLevel']) ?>"
                                                            data-size="<?= htmlspecialchars($row['petSizePreferences']) ?>"
                                                            data-kids="<?= htmlspecialchars($row['hasChildren']) ?>"
                                                            data-other="<?= htmlspecialchars($row['hasOtherPet']) ?>"
                                                            data-species="<?= htmlspecialchars($row['species']) ?>"
                                                            data-petsize="<?= htmlspecialchars($row['petSize'] ?? 'Medium') ?>">
                                                            <i class="bi bi-robot"></i> Predict Match
                                                        </button>
                                                        <div class="match-result-container d-none"></div>
                                                    <?php else: ?>
                                                        <span class="text-muted" style="font-size: 0.65rem; font-style: italic;">No preferences set</span>
                                                    <?php endif; ?>
                                                <?php endif; ?>

                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <?php 
                                        if($row['file']): 
                                            $files = explode(',', $row['file']);
                                            foreach($files as $index => $fileName):
                                        ?>
                                            <a href="../uploads/documents/<?= trim($fileName) ?>" target="_blank" class="btn btn-outline-primary btn-doc fw-bold">
                                                <i class="bi bi-file-earmark-pdf me-1"></i> Doc <?= $index + 1 ?>
                                            </a>
                                        <?php 
                                            endforeach;
                                        else: 
                                        ?>
                                            <span class="text-muted small italic">None</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php 
                                            $badge = 'bg-secondary';
                                            if($row['status'] == 'Pending') $badge = 'bg-warning text-dark';
                                            elseif($row['status'] == 'Approved') $badge = 'bg-success';
                                            elseif($row['status'] == 'Rejected') $badge = 'bg-danger';
                                        ?>
                                        <span class="status-badge <?= $badge ?>"><?= $row['status'] ?></span>
                                    </td>
                                    <td class="text-end pe-4">
                                        <?php if($row['status'] == 'Pending'): ?>
                                            <div class="d-flex justify-content-end gap-2">
                                                <form method="POST" onsubmit="return confirm('Approve this adopter? Pet status will be updated to Unavailable.');">
                                                    <input type="hidden" name="request_id" value="<?= $row['adoptionRequestID'] ?>">
                                                    <input type="hidden" name="action" value="Approved">
                                                    <button type="submit" class="btn btn-sm btn-success rounded-pill px-3">Approve</button>
                                                </form>
                                                <form method="POST" onsubmit="return confirm('Reject this application?');">
                                                    <input type="hidden" name="request_id" value="<?= $row['adoptionRequestID'] ?>">
                                                    <input type="hidden" name="action" value="Rejected">
                                                    <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-3">Reject</button>
                                                </form>
                                            </div>
                                        <?php else: ?>
                                            <span class="text-muted small">Processed</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="5" class="text-center py-5 text-muted small">No applications found.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
// JAVASCRIPT FOR HANDLING THE AI PREDICTION AJAX CALL
document.querySelectorAll('.predict-btn').forEach(button => {
    button.addEventListener('click', function() {
        const resultContainer = this.nextElementSibling;
        
        this.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Loading...';
        this.disabled = true;

        const formData = new FormData();
        formData.append('ajax_action', 'predict_match');
        formData.append('housingType', this.dataset.housing);
        formData.append('experienceLevel', this.dataset.exp);
        formData.append('petSizePreferences', this.dataset.size);
        formData.append('hasChildren', this.dataset.kids);
        formData.append('hasOtherPet', this.dataset.other);
        
        formData.append('pet_species', this.dataset.species);
        formData.append('pet_size', this.dataset.petsize);

        fetch(window.location.href, {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            this.classList.add('d-none');
            resultContainer.classList.remove('d-none');
            
            if (data.success) {
                let colorClass = 'bg-danger text-white';
                if (data.match_percentage >= 80) colorClass = 'bg-success text-white';
                else if (data.match_percentage >= 50) colorClass = 'bg-warning text-dark';

                resultContainer.innerHTML = `<span class="match-badge ${colorClass}"><i class="bi bi-stars"></i> AI Match: ${data.match_percentage}%</span>`;
            } else {
                resultContainer.innerHTML = `<span class="text-danger small"><i class="bi bi-x-circle"></i> AI Error</span>`;
                console.error(data.error);
            }
        })
        .catch(error => {
            this.innerHTML = '<i class="bi bi-robot"></i> Try Again';
            this.disabled = false;
            console.error('Error:', error);
        });
    });
});
</script>
</body>
</html>