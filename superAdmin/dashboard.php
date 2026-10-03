<?php
require_once "../config/role.php"; 
requireRole(['superadmin']); 
include "../config/db.php";


// Pet Stats
$totalPets = $conn->query("SELECT COUNT(*) as c FROM pet")->fetch_assoc()['c'];
$availablePets = $conn->query("SELECT COUNT(*) as c FROM pet WHERE status='Available'")->fetch_assoc()['c'];
$adoptedPets = $conn->query("SELECT COUNT(*) as c FROM pet WHERE status='Adopted'")->fetch_assoc()['c'];
$otherPets = $totalPets - ($availablePets + $adoptedPets);

// Shelter & User Stats
$totalShelters = $conn->query("SELECT COUNT(*) as c FROM shelter")->fetch_assoc()['c'];
$totalShelterAdmins = $conn->query("SELECT COUNT(*) as c FROM user WHERE role='shelteradmin'")->fetch_assoc()['c'];

// Pet Distribution by Species (Bar Chart)
$petQuery = $conn->query("SELECT species, 
    SUM(CASE WHEN status = 'Available' THEN 1 ELSE 0 END) as active,
    SUM(CASE WHEN status != 'Available' THEN 1 ELSE 0 END) as inactive 
    FROM pet GROUP BY species");

$species = []; $activeCount = []; $inactiveCount = [];
while($row = $petQuery->fetch_assoc()){
    $species[] = ucfirst($row['species']);
    $activeCount[] = $row['active'];
    $inactiveCount[] = $row['inactive'];
}

// --- 2. REPORT DATA: Shelters & Their Admins ---
$shelterReport = $conn->query("
    SELECT s.name as shelterName, s.contact, s.status, u.name as adminName, u.email as adminEmail
    FROM shelter s
    LEFT JOIN staff st ON s.shelterID = st.shelterID AND st.position = 'Manager'
    LEFT JOIN user u ON st.userID = u.userID AND u.role = 'shelteradmin'
    ORDER BY s.name ASC
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Superadmin | Analytics & Reports</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .stat-card { border: none; border-radius: 15px; background: #fff; transition: 0.3s; }
        .stat-card:hover { transform: translateY(-5px); box-shadow: 0 10px 20px rgba(0,0,0,0.05); }
        .icon-box { width: 50px; height: 50px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; }
        .table-card { border-radius: 15px; border: none; }
        @media print { .sidebar, .btn-print, .nav-tabs { display: none !important; } .main-content { width: 100% !important; margin: 0 !important; } }
    </style>
</head>
<body class="bg-light">

<div class="d-flex" style="min-height: 100vh;">
    <?php include "sidebar.php"; ?>

    <div class="flex-grow-1 p-4 p-lg-5 main-content" style="height: 100vh; overflow-y: auto;">
        
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h4 class="fw-bold mb-0">Superadmin Overview</h4>
                <p class="text-muted mb-0">Global system statistics and shelter administration.</p>
            </div>
            <a href="generate_report.php" target="_blank" class="btn btn-dark shadow-sm">
    <i class="bi bi-file-earmark-pdf me-2"></i>Generate Professional PDF
</a>
        </div>

        <div class="row g-4 mb-4">
            <div class="col-md-3">
                <div class="card stat-card shadow-sm p-4 h-100">
                    <small class="text-muted fw-bold text-uppercase">Total Pets</small>
                    <div class="d-flex justify-content-between align-items-end">
                        <h2 class="fw-bold mb-0"><?= $totalPets ?></h2>
                        <div class="icon-box bg-primary bg-opacity-10 text-primary"><i class="bi bi-paw"></i></div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stat-card shadow-sm p-4 h-100">
                    <small class="text-muted fw-bold text-uppercase">Shelters</small>
                    <div class="d-flex justify-content-between align-items-end">
                        <h2 class="fw-bold mb-0"><?= $totalShelters ?></h2>
                        <div class="icon-box bg-warning bg-opacity-10 text-warning"><i class="bi bi-house-door"></i></div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stat-card shadow-sm p-4 h-100">
                    <small class="text-muted fw-bold text-uppercase">Shelter Admins</small>
                    <div class="d-flex justify-content-between align-items-end">
                        <h2 class="fw-bold mb-0"><?= $totalShelterAdmins ?></h2>
                        <div class="icon-box bg-info bg-opacity-10 text-info"><i class="bi bi-person-badge"></i></div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stat-card shadow-sm p-4 h-100 border-start border-success border-4">
                    <small class="text-muted fw-bold text-uppercase">Server</small>
                    <h5 class="text-success fw-bold mb-0 mt-2">Active</h5>
                </div>
            </div>
        </div>

        <div class="row g-4 mb-5">
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm p-4 h-100">
                    <h6 class="fw-bold mb-4">Species Population Analysis</h6>
                    <div style="height: 300px;"><canvas id="petChart"></canvas></div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card border-0 shadow-sm p-4 h-100">
                    <h6 class="fw-bold mb-4">Global Adoption Status</h6>
                    <div style="height: 250px;"><canvas id="statusDonut"></canvas></div>
                </div>
            </div>
        </div>

        <div class="card table-card shadow-sm mb-4">
            <div class="card-header bg-white p-4 border-bottom">
                <h6 class="fw-bold mb-0 text-dark">Management Report: Shelter Administration</h6>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="bg-light">
                            <tr>
                                <th class="ps-4">Shelter Name</th>
                                <th>Primary Admin</th>
                                <th>Admin Contact</th>
                                <th>Shelter Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($s = $shelterReport->fetch_assoc()): ?>
                                <tr>
                                    <td class="ps-4 fw-bold"><?= htmlspecialchars($s['shelterName']) ?></td>
                                    <td><?= $s['adminName'] ? htmlspecialchars($s['adminName']) : '<span class="text-muted italic small">No Admin Assigned</span>' ?></td>
                                    <td><?= $s['adminEmail'] ? htmlspecialchars($s['adminEmail']) : '-' ?></td>
                                    <td>
                                        <span class="badge rounded-pill <?= ($s['status'] == 'Active') ? 'bg-success bg-opacity-10 text-success' : 'bg-secondary bg-opacity-10 text-secondary' ?>">
                                            <?= $s['status'] ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    // 1. BAR CHART
    const ctxBar = document.getElementById('petChart').getContext('2d');
    new Chart(ctxBar, {
        type: 'bar',
        data: {
            labels: <?= json_encode($species) ?>,
            datasets: [{
                label: 'Available',
                data: <?= json_encode($activeCount) ?>,
                backgroundColor: '#0d6efd',
                borderRadius: 8
            }, {
                label: 'Non-Available',
                data: <?= json_encode($inactiveCount) ?>,
                backgroundColor: '#e9ecef',
                borderRadius: 8
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: { y: { beginAtZero: true, grid: { color: '#f8f9fa' } }, x: { grid: { display: false } } }
        }
    });

    // 2. DONUT CHART
    const ctxDonut = document.getElementById('statusDonut').getContext('2d');
    new Chart(ctxDonut, {
        type: 'doughnut',
        data: {
            labels: ['Available', 'Adopted', 'Other'],
            datasets: [{
                data: [<?= $availablePets ?>, <?= $adoptedPets ?>, <?= $otherPets ?>],
                backgroundColor: ['#198754', '#0d6efd', '#adb5bd'],
                hoverOffset: 15,
                borderWidth: 0
            }]
        },
        options: {
            responsive: true,
            cutout: '75%',
            plugins: { legend: { position: 'bottom', labels: { usePointStyle: true, padding: 20 } } }
        }
    });
});
</script>

</body>
</html>