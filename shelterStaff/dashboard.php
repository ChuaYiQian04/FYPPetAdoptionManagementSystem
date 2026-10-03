<?php
session_start();
include "../config/db.php";

if (!isset($_SESSION['user']) || strtolower($_SESSION['user']['role']) !== 'shelterstaff') {
    header("Location: ../public/login.php");
    exit();
}

$staffName = $_SESSION['user']['name'];
$userID = $_SESSION['user']['userID'];

// 1. FETCH STAFF & SHELTER INFO
$staffQuery = $conn->prepare("SELECT staffID, shelterID FROM staff WHERE userID = ?");
$staffQuery->bind_param("i", $userID);
$staffQuery->execute();
$staffRes = $staffQuery->get_result()->fetch_assoc();
$staffID = $staffRes['staffID'];
$shelterID = $staffRes['shelterID'];

// 2. FETCH DASHBOARD STATS
$today = date('Y-m-d');

// Scheduled Today
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM appointment WHERE date = ? AND staffID = ? AND status = 'Scheduled'");
$stmt->bind_param("si", $today, $staffID);
$stmt->execute();
$todayCount = $stmt->get_result()->fetch_assoc()['total'];

// Pending Requests for this Shelter
$stmt2 = $conn->prepare("SELECT COUNT(*) as total FROM adoptionrequest ar JOIN pet p ON ar.petID = p.petID WHERE p.shelterID = ? AND ar.status = 'Pending'");
$stmt2->bind_param("i", $shelterID);
$stmt2->execute();
$pendingRequests = $stmt2->get_result()->fetch_assoc()['total'];

// Total Successful Adoptions
$stmt3 = $conn->prepare("SELECT COUNT(*) as total FROM pet WHERE shelterID = ? AND status = 'Adopted'");
$stmt3->bind_param("i", $shelterID);
$stmt3->execute();
$totalAdopted = $stmt3->get_result()->fetch_assoc()['total'];

// 3. CHART DATA (Total History Distribution)
$typeData = $conn->prepare("SELECT status, COUNT(*) as count FROM appointment WHERE staffID = ? GROUP BY status");
$typeData->bind_param("i", $staffID);
$typeData->execute();
$typeResult = $typeData->get_result();
$labels = []; $counts = [];
while($row = $typeResult->fetch_assoc()) {
    $labels[] = $row['status'];
    $counts[] = $row['count'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Shelter Staff Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.10/index.global.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>
        body { font-family: 'Inter', sans-serif; background-color: #f8f9fa; color: #212529; }
        .stat-card { border: none; border-radius: 20px; background: #fff; box-shadow: 0 4px 20px rgba(0,0,0,0.02); transition: 0.3s; }
        .stat-card:hover { transform: translateY(-5px); box-shadow: 0 8px 25px rgba(0,0,0,0.05); }
        .icon-square { width: 50px; height: 50px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.4rem; margin-bottom: 1rem; }
        
        #calendar { background: white; padding: 20px; border-radius: 20px; box-shadow: 0 4px 20px rgba(0,0,0,0.02); border: none; }
        .fc-toolbar-title { font-weight: 700 !important; color: #1a1d23; font-size: 1.25rem !important; }
        .fc-button-primary { background: #fff !important; border: 1px solid #dee2e6 !important; color: #444 !important; font-weight: 600 !important; }
        .fc-button-active { background: #198754 !important; color: #fff !important; border-color: #198754 !important; }
        .fc-daygrid-event { border: none !important; padding: 3px 8px !important; }
    </style>
</head>
<body>

<div class="d-flex" style="min-height: 100vh;">
    <?php include "sidebar.php"; ?>

    <div class="flex-grow-1 p-4 p-lg-5">
        <header class="d-flex justify-content-between align-items-center mb-5">
    <div>
        <h3 class="fw-bold mb-0">Staff Console</h3>
        <p class="text-muted small">Welcome back, <?= htmlspecialchars($staffName) ?></p>
    </div>
    <div class="d-flex gap-2">
        <a href="generate_staff_report.php" target="_blank" class="btn btn-dark btn-sm rounded-pill px-3 shadow-sm">
            <i class="bi bi-file-earmark-pdf me-2"></i>Export Report
        </a>
        <span class="badge bg-white text-dark shadow-sm px-3 py-2 rounded-pill border">
            <i class="bi bi-clock text-success me-2"></i><?= date('l, d M') ?>
        </span>
    </div>
</header>

        <div class="row g-4 mb-5">
            <div class="col-md-4">
                <div class="card stat-card p-4 border-start border-success border-4">
                    <div class="icon-square bg-success bg-opacity-10 text-success"><i class="bi bi-calendar-check-fill"></i></div>
                    <small class="text-muted fw-bold text-uppercase">Scheduled Today</small>
                    <h2 class="fw-bold mb-0 mt-1"><?= $todayCount ?></h2>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card stat-card p-4 border-start border-warning border-4">
                    <div class="icon-square bg-warning bg-opacity-10 text-warning"><i class="bi bi-file-earmark-text-fill"></i></div>
                    <small class="text-muted fw-bold text-uppercase">Needs Review</small>
                    <h2 class="fw-bold mb-0 mt-1"><?= $pendingRequests ?></h2>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card stat-card p-4 border-start border-primary border-4">
                    <div class="icon-square bg-primary bg-opacity-10 text-primary"><i class="bi bi-heart-fill"></i></div>
                    <small class="text-muted fw-bold text-uppercase">Successful Adoptions</small>
                    <h2 class="fw-bold mb-0 mt-1"><?= $totalAdopted ?></h2>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-lg-8">
                <div class="d-flex justify-content-between align-items-center mb-3 px-2">
                    <h5 class="fw-bold mb-0">Active Appointment Schedule</h5>
                    <small class="text-muted">Showing only 'Scheduled' visits</small>
                </div>
                <div id="calendar"></div>
            </div>

            <div class="col-lg-4">
                <div class="card border-0 shadow-sm rounded-4 p-4 mb-4">
                    <h6 class="fw-bold mb-4">Overall Visit Status</h6>
                    <div style="height: 220px;">
                        <?php if(empty($counts)): ?>
                            <div class="h-100 d-flex align-items-center justify-content-center text-muted small">No visit data yet</div>
                        <?php else: ?>
                            <canvas id="typeChart"></canvas>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="card border-0 shadow-sm rounded-4 p-4">
                    <h6 class="fw-bold mb-3">Quick Navigation</h6>
                    <div class="d-grid gap-2">
                        <a href="manage_requests.php" class="btn btn-light text-start py-2 border small fw-bold">
                            <i class="bi bi-card-checklist text-success me-2"></i> Adoption Requests
                        </a>
                        <a href="pet_directory.php" class="btn btn-light text-start py-2 border small fw-bold">
                            <i class="bi bi-plus-square text-primary me-2"></i> Pet Directory
                        </a>
                        <a href="manage_appointments.php" class="btn btn-light text-start py-2 border small fw-bold">
                            <i class="bi bi-calendar-event text-info me-2"></i> Manage Appointments
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // 1. Calendar Setup
    var calendarEl = document.getElementById('calendar');
    var calendar = new FullCalendar.Calendar(calendarEl, {
        initialView: 'dayGridMonth',
        themeSystem: 'standard',
        headerToolbar: {
            left: 'prev,next today',
            center: 'title',
            right: 'dayGridMonth,timeGridWeek'
        },
        events: 'fetch_events.php',
        height: 'auto',
        eventTimeFormat: { hour: 'numeric', minute: '2-digit', meridiem: 'short' },
        eventClick: function(info) {
            alert('Active Appointment:\n' + info.event.title);
        }
    });
    calendar.render();

    // 2. Status Chart Setup
    <?php if(!empty($counts)): ?>
    const ctx = document.getElementById('typeChart').getContext('2d');
    new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: <?= json_encode($labels) ?>,
            datasets: [{
                data: <?= json_encode($counts) ?>,
                backgroundColor: ['#0d6efd', '#198754', '#dc3545', '#ffc107', '#adb5bd'],
                hoverOffset: 15,
                borderWidth: 5,
                borderColor: '#ffffff'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '75%',
            plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, usePointStyle: true, padding: 15 } } }
        }
    });
    <?php endif; ?>
});
</script>

</body>
</html>