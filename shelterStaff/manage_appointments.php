<?php
session_start();
include "../config/db.php";

// 1. SECURITY: Check if user is logged in and is a staff member
if (!isset($_SESSION['user']) || strtolower($_SESSION['user']['role']) !== 'shelterstaff') {
    header("Location: ../public/login.php");
    exit();
}

$userID = $_SESSION['user']['userID'];
$message = "";
$messageType = "";

// 2. FETCH STAFF ID
$staffQuery = $conn->prepare("SELECT staffID FROM staff WHERE userID = ?");
$staffQuery->bind_param("i", $userID);
$staffQuery->execute();
$staffID = $staffQuery->get_result()->fetch_assoc()['staffID'];

// 3. HANDLE FINAL DECISION (Approve/Reject)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    $appID = intval($_POST['appointment_id']);
    $actionInput = $_POST['action']; // 'Approve' or 'Reject'
    $petID = intval($_POST['pet_id']);
    $adopterUserID = intval($_POST['adopter_user_id']);
    $petName = $_POST['pet_name'];

    // Map actions to database statuses
    $appointmentStatus = ($actionInput === 'Approve') ? 'Adopted' : 'Rejected';
    $petStatus = ($actionInput === 'Approve') ? 'Adopted' : 'Available';

    $conn->begin_transaction();
    try {
        // A. Update Appointment Status to Completed or Rejected
        $stmt = $conn->prepare("UPDATE appointment SET status = ? WHERE appointmentID = ? AND staffID = ?");
        $stmt->bind_param("sii", $appointmentStatus, $appID, $staffID);
        $stmt->execute();

        // B. Update the Pet Status
        $petStmt = $conn->prepare("UPDATE pet SET status = ? WHERE petID = ?");
        $petStmt->bind_param("si", $petStatus, $petID);
        $petStmt->execute();

        // C. Update the original Adoption Request status to match
        $reqUpdate = $conn->prepare("UPDATE adoptionrequest SET status = ? WHERE petID = ? AND adopterID = (SELECT adopterID FROM appointment WHERE appointmentID = ?)");
        $reqUpdate->bind_param("sii", $appointmentStatus, $petID, $appID);
        $reqUpdate->execute();

        // D. Notify Adopter
        $notifTitle = ($appointmentStatus === 'Completed') ? "Adoption Confirmed! 🎉" : "Adoption Update";
        $notifMsg = ($appointmentStatus === 'Completed') 
            ? "Congratulations! Your adoption of $petName is official and marked as Completed." 
            : "We regret to inform you that the adoption process for $petName was rejected after the visit.";
        
        $notifType = "AdoptionUpdate";
        $notifStmt = $conn->prepare("INSERT INTO notification (userID, title, message, type, isRead) VALUES (?, ?, ?, ?, 0)");
        $notifStmt->bind_param("isss", $adopterUserID, $notifTitle, $notifMsg, $notifType);
        $notifStmt->execute();

        $conn->commit();
        $message = "Process $appointmentStatus. The pet is now marked as $petStatus.";
        $messageType = "success";
    } catch (Exception $e) {
        $conn->rollback();
        $message = "Error: " . $e->getMessage();
        $messageType = "danger";
    }
}

// 4. TAB & FILTER LOGIC
$tab = isset($_GET['tab']) ? $_GET['tab'] : 'upcoming';
// Updated history filter to look for 'Completed'
$statusFilter = ($tab === 'history') ? "IN ('Adopted', 'Completed', 'Rejected', 'Cancelled')" : "= 'Scheduled'";

// 5. FETCH APPOINTMENTS
$sql = "SELECT app.*, p.name as petName, p.petID, u.name as adopterName, u.email as adopterEmail, u.userID as adopterUserID
        FROM appointment app
        JOIN adoptionrequest ar ON app.adoptionRequestID = ar.adoptionRequestID
        JOIN pet p ON ar.petID = p.petID
        JOIN adopter a ON app.adopterID = a.adopterID
        JOIN user u ON a.userID = u.userID
        WHERE app.staffID = ? AND app.status $statusFilter
        ORDER BY app.date ASC, app.time ASC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $staffID);
$stmt->execute();
$appointments = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Appointments | Staff</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        .nav-tabs .nav-link { border: none; color: #6c757d; font-weight: 600; padding: 1rem 1.5rem; }
        .nav-tabs .nav-link.active { color: #198754; border-bottom: 3px solid #198754; background: none; }
        .app-card { border: none; border-radius: 15px; background: #fff; border: 1px solid #eee; }
        .status-badge { font-size: 0.75rem; padding: 6px 14px; border-radius: 20px; font-weight: 700; text-transform: uppercase; }
    </style>
</head>
<body class="bg-light">

<div class="d-flex">
    <?php include "sidebar.php"; ?>

    <div class="flex-grow-1 p-4 p-lg-5">
        <div class="mb-4">
            <h3 class="fw-bold">Visit Management</h3>
            <p class="text-muted">Finalize the adoption journey after the physical meet-and-greet.</p>
        </div>

        <?php if($message): ?>
            <div class="alert alert-<?= $messageType ?> alert-dismissible fade show border-0 shadow-sm mb-4">
                <i class="bi bi-check-circle-fill me-2"></i> <?= $message ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <ul class="nav nav-tabs mb-4">
            <li class="nav-item">
                <a class="nav-link <?= ($tab === 'upcoming') ? 'active' : '' ?>" href="?tab=upcoming">Scheduled Visits</a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= ($tab === 'history') ? 'active' : '' ?>" href="?tab=history">Visit History</a>
            </li>
        </ul>

        <div class="row g-4">
            <?php if ($appointments->num_rows > 0): ?>
                <?php while($row = $appointments->fetch_assoc()): ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="card app-card shadow-sm p-4 h-100">
                            <div class="d-flex justify-content-between mb-3">
                                <span class="badge bg-white text-dark border px-2 py-1 small">
                                    <i class="bi bi-calendar3 me-1"></i> <?= date('d M', strtotime($row['date'])) ?>
                                </span>
                                <span class="badge bg-white text-dark border px-2 py-1 small">
                                    <i class="bi bi-clock me-1"></i> <?= date('h:i A', strtotime($row['time'])) ?>
                                </span>
                            </div>

                            <h5 class="fw-bold mb-1"><?= htmlspecialchars($row['adopterName']) ?></h5>
                            <p class="text-muted small mb-4"><?= htmlspecialchars($row['adopterEmail']) ?></p>
                            
                            <div class="p-3 bg-light rounded-3 mb-4">
                                <small class="text-muted text-uppercase fw-bold d-block mb-1" style="font-size: 0.65rem;">Visiting</small>
                                <span class="fw-bold"><?= htmlspecialchars($row['petName']) ?></span>
                            </div>

                            <?php if($tab === 'upcoming'): ?>
                                <div class="row g-2">
                                    <div class="col-6">
                                        <form method="POST">
                                            <input type="hidden" name="appointment_id" value="<?= $row['appointmentID'] ?>">
                                            <input type="hidden" name="pet_id" value="<?= $row['petID'] ?>">
                                            <input type="hidden" name="adopter_user_id" value="<?= $row['adopterUserID'] ?>">
                                            <input type="hidden" name="pet_name" value="<?= htmlspecialchars($row['petName']) ?>">
                                            <input type="hidden" name="action" value="Approve">
                                            <button type="submit" class="btn btn-success w-100 fw-bold rounded-pill btn-sm">Complete</button>
                                        </form>
                                    </div>
                                    <div class="col-6">
                                        <form method="POST">
                                            <input type="hidden" name="appointment_id" value="<?= $row['appointmentID'] ?>">
                                            <input type="hidden" name="pet_id" value="<?= $row['petID'] ?>">
                                            <input type="hidden" name="adopter_user_id" value="<?= $row['adopterUserID'] ?>">
                                            <input type="hidden" name="pet_name" value="<?= htmlspecialchars($row['petName']) ?>">
                                            <input type="hidden" name="action" value="Reject">
                                            <button type="submit" class="btn btn-outline-danger w-100 fw-bold rounded-pill btn-sm">Reject</button>
                                        </form>
                                    </div>
                                </div>
                            <?php else: ?>
                                <div class="text-center mt-2">
                                    <?php 
                                        $bClass = ($row['status'] == 'Completed' || $row['status'] == 'Adopted') ? 'bg-success' : 'bg-danger';
                                    ?>
                                    <span class="status-badge <?= $bClass ?> text-white"><?= $row['status'] ?></span>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="col-12 text-center py-5 text-muted">
                    <i class="bi bi-clipboard-x fs-1 opacity-25 d-block mb-3"></i>
                    <p>No visits found here.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>