<?php
session_start();
include "../config/db.php";

// 1. SECURITY: Check if user is Shelter Admin
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'shelteradmin') {
    header("Location: ../public/login.php");
    exit();
}

$adminID = $_SESSION['user']['userID'];

// 2. GET SHELTER ID
$shelterQuery = $conn->prepare("SELECT shelterID FROM staff WHERE userID = ?");
$shelterQuery->bind_param("i", $adminID);
$shelterQuery->execute();
$shelterResult = $shelterQuery->get_result();
if ($shelterResult->num_rows === 0) die("Error: Admin not assigned to a shelter.");
$currentShelterID = $shelterResult->fetch_assoc()['shelterID'];

// 3. FETCH ADOPTION REQUESTS
// Join: Request -> Pet (Filter by Shelter) -> User (Adopter Details)
$sql = "SELECT ar.requestID, ar.date, ar.status, p.name as petName, p.image, u.name as adopterName, u.email, u.contact
        FROM adoptionrequest ar
        JOIN pet p ON ar.petID = p.petID
        JOIN user u ON ar.userID = u.userID
        WHERE p.shelterID = ?
        ORDER BY ar.date DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $currentShelterID);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Adoption Requests | Shelter Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        .pet-thumb { width: 50px; height: 50px; object-fit: cover; border-radius: 8px; }
        .status-badge { font-size: 0.8rem; padding: 5px 10px; border-radius: 20px; }
    </style>
</head>
<body class="bg-light">

<div class="d-flex" style="min-height: 100vh;">

    <?php include "sidebar.php"; ?>

    <div class="flex-grow-1 p-4" style="height: 100vh; overflow-y: auto;">
        
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h4 class="fw-bold mb-0">Adoption Requests</h4>
                <small class="text-muted">Manage incoming applications</small>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Pet</th>
                            <th>Adopter</th>
                            <th>Contact Info</th>
                            <th>Date Applied</th>
                            <th>Status</th>
                            <th class="text-end pe-4">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($row = $result->fetch_assoc()): ?>
                        <tr>
                            <td class="ps-4">
                                <div class="d-flex align-items-center">
                                    <img src="../assets/img/pets/<?= htmlspecialchars($row['image']) ?>" class="pet-thumb me-3" alt="Pet">
                                    <div class="fw-bold text-dark"><?= htmlspecialchars($row['petName']) ?></div>
                                </div>
                            </td>
                            <td><?= htmlspecialchars($row['adopterName']) ?></td>
                            <td>
                                <div class="small text-muted"><i class="bi bi-envelope me-1"></i><?= htmlspecialchars($row['email']) ?></div>
                                <div class="small text-muted"><i class="bi bi-telephone me-1"></i><?= htmlspecialchars($row['contact']) ?></div>
                            </td>
                            <td><?= date("M d, Y", strtotime($row['date'])) ?></td>
                            <td>
                                <?php if($row['status'] == 'Pending'): ?>
                                    <span class="status-badge bg-warning bg-opacity-10 text-warning">Pending</span>
                                <?php elseif($row['status'] == 'Approved'): ?>
                                    <span class="status-badge bg-success bg-opacity-10 text-success">Approved</span>
                                <?php else: ?>
                                    <span class="status-badge bg-danger bg-opacity-10 text-danger">Rejected</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end pe-4">
                                <div class="btn-group">
                                    <a href="view_request.php?id=<?= $row['requestID'] ?>" class="btn btn-sm btn-outline-primary border-0" title="View Details">
                                        <i class="bi bi-eye"></i> View
                                    </a>
                                    <?php if($row['status'] == 'Pending'): ?>
                                        <a href="process_request.php?id=<?= $row['requestID'] ?>&action=approve" class="btn btn-sm btn-outline-success border-0" onclick="return confirm('Approve this request?')">
                                            <i class="bi bi-check-lg"></i>
                                        </a>
                                        <a href="process_request.php?id=<?= $row['requestID'] ?>&action=reject" class="btn btn-sm btn-outline-danger border-0" onclick="return confirm('Reject this request?')">
                                            <i class="bi bi-x-lg"></i>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; ?>

                        <?php if($result->num_rows == 0): ?>
                            <tr><td colspan="6" class="text-center py-5 text-muted">No adoption requests found.</td></tr>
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