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

// 2. FETCH STAFF ID
$staffQuery = $conn->prepare("SELECT staffID FROM staff WHERE userID = ?");
$staffQuery->bind_param("i", $userID);
$staffQuery->execute();
$staffResult = $staffQuery->get_result();

if ($staffResult->num_rows === 0) {
    die("Error: Staff profile not found.");
}
$staffID = $staffResult->fetch_assoc()['staffID'];

// 3. HANDLE STATUS UPDATES (POST)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    $apptID = intval($_POST['appointment_id']);
    $action = $_POST['action'];
    $petID = isset($_POST['pet_id']) ? intval($_POST['pet_id']) : 0;

    if (in_array($action, ['Adopted', 'Rejected']) && $petID > 0) {
        
        // Start a transaction since we are updating multiple tables
        $conn->begin_transaction();

        try {
            // Update the Appointment status
            $updateAppt = $conn->prepare("UPDATE appointment SET status = ? WHERE appointmentID = ? AND staffID = ?");
            $updateAppt->bind_param("sii", $action, $apptID, $staffID);
            $updateAppt->execute();

            // If the adoption was successful, update the Pet status so it is no longer 'Available'
            if ($action === 'Adopted') {
                $updatePet = $conn->prepare("UPDATE pet SET status = 'Adopted' WHERE petID = ?");
                $updatePet->bind_param("i", $petID);
                $updatePet->execute();
            }

            // Commit the transaction
            $conn->commit();

            if ($action === 'Adopted') {
                $message = "Success! The pet has been officially marked as Adopted.";
            } else {
                $message = "Appointment marked as Rejected.";
            }
            $messageType = "success";

        } catch (Exception $e) {
            $conn->rollback();
            $message = "Failed to update status. Please try again.";
            $messageType = "danger";
        }
    }
}

// 4. FETCH APPOINTMENTS FOR THIS STAFF
$sql = "
    SELECT a.appointmentID, a.date, a.time, a.status as apptStatus,
           u.name as adopterName, u.contact as adopterContact,
           p.petID, p.name as petName, p.species, p.breed
    FROM appointment a
    JOIN adopter ad ON a.adopterID = ad.adopterID
    JOIN user u ON ad.userID = u.userID
    JOIN adoptionrequest ar ON a.adoptionRequestID = ar.adoptionRequestID
    JOIN pet p ON ar.petID = p.petID
    WHERE a.staffID = ?
    ORDER BY 
        CASE a.status 
            WHEN 'Scheduled' THEN 1 
            ELSE 2 
        END, 
        a.date ASC, a.time ASC
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $staffID);
$stmt->execute();
$appointments = $stmt->get_result();

$timeSlots = [
    '09:00:00' => '9:00 AM - 11:00 AM',
    '11:00:00' => '11:00 AM - 1:00 PM',
    '13:00:00' => '1:00 PM - 3:00 PM',
    '15:00:00' => '3:00 PM - 5:00 PM',
    '17:00:00' => '5:00 PM - 7:00 PM'
];

$today = date('Y-m-d');
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Visit Schedule | Staff Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        .table-hover tbody tr:hover { background-color: #f8f9fa; }
        .status-badge { font-size: 0.75rem; padding: 5px 10px; border-radius: 20px; font-weight: 600; }
        .highlight-today { background-color: rgba(25, 135, 84, 0.05); border-left: 4px solid #198754; }
    </style>
</head>
<body class="bg-light">

<div class="d-flex" style="min-height: 100vh;">

    <?php include "sidebar.php"; ?>

    <div class="flex-grow-1 p-4 p-lg-5" style="height: 100vh; overflow-y: auto;">
        
        <div class="mb-4 d-flex justify-content-between align-items-center">
            <div>
                <h4 class="fw-bold mb-1 text-dark">Visit Schedule</h4>
                <p class="text-muted mb-0">Manage your upcoming adopter meet-and-greets.</p>
            </div>
            <div>
                <span class="badge bg-success bg-opacity-10 text-success fs-6 px-3 py-2 border border-success border-opacity-25">
                    <i class="bi bi-calendar3 me-2"></i>Today is <?= date('d M Y') ?>
                </span>
            </div>
        </div>

        <?php if($message): ?>
            <div class="alert alert-<?= $messageType ?> alert-dismissible fade show shadow-sm border-0 mb-4">
                <i class="bi <?= ($messageType == 'success') ? 'bi-check-circle-fill' : 'bi-exclamation-circle-fill' ?> me-2"></i> <?= $message ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4 text-uppercase text-muted small fw-bold py-3">Date & Time</th>
                            <th class="text-uppercase text-muted small fw-bold py-3">Adopter Details</th>
                            <th class="text-uppercase text-muted small fw-bold py-3">Visiting Pet</th>
                            <th class="text-uppercase text-muted small fw-bold py-3">Status</th>
                            <th class="text-end pe-4 text-uppercase text-muted small fw-bold py-3">Final Decision</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if($appointments->num_rows > 0): ?>
                            <?php while($row = $appointments->fetch_assoc()): ?>
                                <?php 
                                    $isToday = ($row['date'] === $today);
                                    $rowClass = $isToday ? 'highlight-today' : '';
                                ?>
                                <tr class="<?= $rowClass ?>">
                                    <td class="ps-4 py-3">
                                        <div class="fw-bold text-dark">
                                            <?= date('d M Y', strtotime($row['date'])) ?>
                                            <?php if($isToday): ?>
                                                <span class="badge bg-success ms-2" style="font-size:0.65rem;">TODAY</span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="text-muted small mt-1">
                                            <i class="bi bi-clock me-1 text-success"></i> 
                                            <?= $timeSlots[$row['time']] ?? $row['time'] ?>
                                        </div>
                                    </td>
                                    
                                    <td>
                                        <div class="fw-bold text-dark"><i class="bi bi-person me-2 text-muted"></i><?= htmlspecialchars($row['adopterName']) ?></div>
                                        <div class="text-muted small mt-1"><i class="bi bi-telephone me-2 text-muted"></i><?= htmlspecialchars($row['adopterContact']) ?></div>
                                    </td>
                                    
                                    <td>
                                        <div class="fw-bold text-dark"><i class="bi bi-hearts me-2 text-danger"></i><?= htmlspecialchars($row['petName']) ?></div>
                                        <div class="text-muted small mt-1"><?= htmlspecialchars($row['breed']) ?> • <?= htmlspecialchars($row['species']) ?></div>
                                    </td>
                                    
                                    <td>
                                        <?php if($row['apptStatus'] == 'Scheduled'): ?>
                                            <span class="status-badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25"><i class="bi bi-calendar-check me-1"></i>Scheduled</span>
                                        <?php elseif($row['apptStatus'] == 'Adopted'): ?>
                                            <span class="status-badge bg-success bg-opacity-10 text-success border border-success border-opacity-25"><i class="bi bi-check2-all me-1"></i>Adopted</span>
                                        <?php elseif($row['apptStatus'] == 'Rejected'): ?>
                                            <span class="status-badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25"><i class="bi bi-x-circle me-1"></i>Rejected</span>
                                        <?php else: ?>
                                            <span class="status-badge bg-light text-dark border"><?= htmlspecialchars($row['apptStatus']) ?></span>
                                        <?php endif; ?>
                                    </td>
                                    
                                    <td class="text-end pe-4">
                                        <?php if($row['apptStatus'] == 'Scheduled'): ?>
                                            <div class="d-flex justify-content-end gap-2">
                                                <form method="POST" action="" onsubmit="return confirm('Confirm adoption? This will permanently mark the pet as Adopted.');">
                                                    <input type="hidden" name="appointment_id" value="<?= $row['appointmentID'] ?>">
                                                    <input type="hidden" name="pet_id" value="<?= $row['petID'] ?>">
                                                    <input type="hidden" name="action" value="Adopted">
                                                    <button type="submit" class="btn btn-sm btn-outline-success fw-bold rounded-pill px-3" title="Approve Adoption">
                                                        <i class="bi bi-check-lg me-1"></i> Adopted
                                                    </button>
                                                </form>
                                                <form method="POST" action="" onsubmit="return confirm('Reject this adoption? The pet will remain available.');">
                                                    <input type="hidden" name="appointment_id" value="<?= $row['appointmentID'] ?>">
                                                    <input type="hidden" name="pet_id" value="<?= $row['petID'] ?>">
                                                    <input type="hidden" name="action" value="Rejected">
                                                    <button type="submit" class="btn btn-sm btn-outline-danger fw-bold rounded-pill px-3" title="Reject Adoption">
                                                        <i class="bi bi-x-lg me-1"></i> Reject
                                                    </button>
                                                </form>
                                            </div>
                                        <?php else: ?>
                                            <span class="text-muted small fst-italic">Processed</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="text-center py-5">
                                    <div class="text-muted">
                                        <i class="bi bi-calendar-x fs-1 opacity-25 d-block mb-3"></i>
                                        <h5 class="fw-bold">Your schedule is clear</h5>
                                        <p>You have no appointments assigned to you.</p>
                                    </div>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>