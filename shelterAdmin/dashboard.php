<?php
session_start();
include "../config/db.php";

// 1. SECURITY: Check if user is Shelter Admin
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'shelteradmin') {
    header("Location: ../public/login.php");
    exit();
}

$adminID = $_SESSION['user']['userID'];
$userName = $_SESSION['user']['name'];

// 2. GET ASSIGNED SHELTER ID
$staffStmt = $conn->prepare("SELECT shelterID FROM staff WHERE userID = ?");
$staffStmt->bind_param("i", $adminID);
$staffStmt->execute();
$res = $staffStmt->get_result();

if($res->num_rows === 0) {
    die("Error: Account configuration error. You are not assigned to a shelter.");
}
$shelterID = $res->fetch_assoc()['shelterID'];

// 3. FETCH DASHBOARD STATS
$petCount = $conn->query("SELECT COUNT(*) as c FROM pet WHERE shelterID = $shelterID AND status='Available'")->fetch_assoc()['c'];
$staffCount = $conn->query("SELECT COUNT(*) as c FROM staff WHERE shelterID = $shelterID AND position='Staff'")->fetch_assoc()['c'];
$pendingCount = $conn->query("SELECT COUNT(*) as c FROM adoptionrequest ar JOIN pet p ON ar.petID = p.petID WHERE p.shelterID = $shelterID AND ar.status = 'Pending'")->fetch_assoc()['c'];
$totalAdoptions = $conn->query("SELECT COUNT(*) as c FROM adoptionrequest ar JOIN pet p ON ar.petID = p.petID WHERE p.shelterID = $shelterID AND ar.status = 'Completed'")->fetch_assoc()['c'];

// 4. FETCH STAFF PERFORMANCE DATA
$staffPerfQuery = $conn->prepare("
    SELECT u.name, COUNT(ar.adoptionRequestID) as completed_tasks
    FROM user u
    JOIN staff s ON u.userID = s.userID
    LEFT JOIN adoptionrequest ar ON s.staffID = ar.staffID AND ar.status = 'Completed'
    WHERE s.shelterID = ? AND u.role = 'shelterstaff'
    GROUP BY u.userID
    ORDER BY completed_tasks DESC
");
$staffPerfQuery->bind_param("i", $shelterID);
$staffPerfQuery->execute();
$perfResult = $staffPerfQuery->get_result();

$staffNames = [];
$taskCounts = [];
while($row = $perfResult->fetch_assoc()) {
    $staffNames[] = $row['name'];
    $taskCounts[] = $row['completed_tasks'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Shelter Dashboard | <?= htmlspecialchars($userName) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="bg-light">
<div class="d-flex" style="min-height: 100vh;">
    <?php include "sidebar.php"; ?>

    <div class="flex-grow-1 p-4" style="height: 100vh; overflow-y: auto;">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h4 class="fw-bold mb-0">Shelter Overview</h4>
                <p class="text-muted small">Managing Shelter</p>
            </div>
            <a href="generate_shelter_report.php" target="_blank" class="btn btn-dark shadow-sm">
                <i class="bi bi-file-earmark-pdf me-2"></i>Export PDF Report
            </a>
        </div>

        <div class="row g-4 mb-4">
            <div class="col-md-3">
                <div class="card border-0 shadow-sm p-3 h-100">
                    <small class="text-muted fw-bold">AVAILABLE PETS</small>
                    <h3 class="fw-bold mb-0 mt-2 text-primary"><?= $petCount ?></h3>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card border-0 shadow-sm p-3 h-100">
                    <small class="text-muted fw-bold">SHELTER STAFF</small>
                    <h3 class="fw-bold mb-0 mt-2 text-info"><?= $staffCount ?></h3>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card border-0 shadow-sm p-3 h-100">
                    <small class="text-muted fw-bold">PENDING REQUESTS</small>
                    <h3 class="fw-bold mb-0 mt-2 text-warning"><?= $pendingCount ?></h3>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card border-0 shadow-sm p-3 h-100">
                    <small class="text-muted fw-bold">TOTAL ADOPTIONS</small>
                    <h3 class="fw-bold mb-0 mt-2 text-success"><?= $totalAdoptions ?></h3>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm p-4 h-100">
                    <h6 class="fw-bold mb-4">Staff Performance (Completed Adoptions)</h6>
                    <canvas id="staffPerfChart" style="max-height: 300px;"></canvas>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm p-4 h-100">
                    <h6 class="fw-bold mb-3">Quick Management</h6>
                    <div class="d-grid gap-2">
                        <a href="pet.php" class="btn btn-outline-primary text-start p-3">
                            <i class="bi bi-paw me-2"></i>Manage Pets
                        </a>
                        <a href="shelter_staff.php" class="btn btn-outline-info text-start p-3">
                            <i class="bi bi-people me-2"></i>Manage Staff
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    const ctx = document.getElementById('staffPerfChart').getContext('2d');
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: <?= json_encode($staffNames) ?>,
            datasets: [{
                label: 'Adoptions Completed',
                data: <?= json_encode($taskCounts) ?>,
                backgroundColor: '#198754',
                borderRadius: 5
            }]
        },
        options: { responsive: true, scales: { y: { beginAtZero: true } } }
    });
</script>
</body>
</html>