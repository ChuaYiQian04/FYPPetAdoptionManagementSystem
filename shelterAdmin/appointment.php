<?php
session_start();
include "../config/db.php";

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'shelteradmin') {
    header("Location: ../public/login.php");
    exit();
}

$adminID = $_SESSION['user']['userID'];

$shelterQuery = $conn->prepare("SELECT shelterID FROM staff WHERE userID = ?");
$shelterQuery->bind_param("i", $adminID);
$shelterQuery->execute();
$currentShelterID = $shelterQuery->get_result()->fetch_assoc()['shelterID'];

$sql = "SELECT a.appointmentID, a.date, a.time, a.status, a.reason, 
               u.name as visitorName, u.contact as visitorContact, 
               st_user.name as staffName
        FROM appointment a
        JOIN user u ON a.userID = u.userID
        LEFT JOIN staff st ON a.staffID = st.staffID
        LEFT JOIN user st_user ON st.userID = st_user.userID
        WHERE a.shelterID = ? 
        ORDER BY a.date DESC, a.time ASC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $currentShelterID);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Appointments | Shelter Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="d-flex" style="min-height: 100vh;">

    <?php include "sidebar.php"; ?>

    <div class="flex-grow-1 p-4" style="height: 100vh; overflow-y: auto;">
        
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h4 class="fw-bold mb-0">Appointments</h4>
                <small class="text-muted">Scheduled visits and meetings</small>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Date & Time</th>
                            <th>Visitor</th>
                            <th>Reason</th>
                            <th>Assigned Staff</th>
                            <th>Status</th>
                            <th class="text-end pe-4">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($row = $result->fetch_assoc()): ?>
                        <tr>
                            <td class="ps-4">
                                <div class="fw-bold text-dark"><?= date("M d, Y", strtotime($row['date'])) ?></div>
                                <small class="text-muted"><?= date("h:i A", strtotime($row['time'])) ?></small>
                            </td>
                            <td>
                                <div class="fw-bold text-dark"><?= htmlspecialchars($row['visitorName']) ?></div>
                                <small class="text-muted"><?= htmlspecialchars($row['visitorContact']) ?></small>
                            </td>
                            <td><?= htmlspecialchars($row['reason']) ?></td>
                            <td>
                                <?php if($row['staffName']): ?>
                                    <span class="badge bg-info bg-opacity-10 text-info border border-info border-opacity-10">
                                        <?= htmlspecialchars($row['staffName']) ?>
                                    </span>
                                <?php else: ?>
                                    <span class="text-muted small">Unassigned</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if($row['status'] == 'Confirmed'): ?>
                                    <span class="badge bg-success bg-opacity-10 text-success">Confirmed</span>
                                <?php elseif($row['status'] == 'Pending'): ?>
                                    <span class="badge bg-warning bg-opacity-10 text-warning">Pending</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary bg-opacity-10 text-secondary"><?= htmlspecialchars($row['status']) ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end pe-4">
                                <button class="btn btn-sm btn-outline-secondary border-0"><i class="bi bi-pencil"></i></button>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                        
                        <?php if($result->num_rows == 0): ?>
                            <tr><td colspan="6" class="text-center py-5 text-muted">No appointments found.</td></tr>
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