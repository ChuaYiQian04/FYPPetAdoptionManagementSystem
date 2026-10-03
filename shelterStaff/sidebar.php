<?php
$currentPage = basename($_SERVER['PHP_SELF']);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$userName = $_SESSION['user']['name'] ?? 'Shelter Staff';
$uID = $_SESSION['user']['userID']; 

$unreadQuery = $conn->prepare("SELECT COUNT(*) as total FROM notification WHERE userID = ? AND isRead = 0");
$unreadQuery->bind_param("i", $uID);
$unreadQuery->execute();
$unreadCount = $unreadQuery->get_result()->fetch_assoc()['total'];
?>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<script src='https://kit.fontawesome.com/a076d05399.js' crossorigin='anonymous'></script>
<div class="d-flex flex-column flex-shrink-0 p-3 bg-white border-end" style="width: 280px; min-height: 100vh;">
    
    <a href="dashboard.php" class="d-flex align-items-center mb-3 mb-md-0 me-md-auto text-dark text-decoration-none">
        <div class="d-flex align-items-center justify-content-center p-2 bg-success bg-opacity-10 rounded me-2 text-success">
            <i class="bi bi-person-badge-fill fs-4"></i>
        </div>
        <span class="fs-5 fw-bold">Shelter Staff</span>
    </a>
    
    <hr class="text-secondary opacity-25">
    
    <ul class="nav nav-pills flex-column mb-auto">
        <li class="nav-item mb-1">
            <a href="dashboard.php" class="nav-link d-flex align-items-center gap-2 
                <?= ($currentPage == 'dashboard.php') ? 'bg-success bg-opacity-10 text-success fw-bold' : 'text-secondary hover-bg-light' ?>">
                <i class="bi bi-speedometer2"></i> Dashboard
            </a>
        </li>

        <li class="nav-item mb-1">
            <a href="notifications.php" class="nav-link d-flex align-items-center justify-content-between gap-2 
                <?= ($currentPage == 'notifications.php') ? 'bg-success bg-opacity-10 text-success fw-bold' : 'text-secondary hover-bg-light' ?>">
                <div>
                    <i class="bi bi-bell me-2"></i> Notifications
                </div>
                <?php if($unreadCount > 0): ?>
                    <span class="badge rounded-pill bg-danger"><?= $unreadCount ?></span>
                <?php endif; ?>
            </a>
        </li>

        <li class="nav-item mb-1">
            <a href="manage_requests.php" class="nav-link d-flex align-items-center gap-2 
                <?= ($currentPage == 'manage_requests.php') ? 'bg-success bg-opacity-10 text-success fw-bold' : 'text-secondary hover-bg-light' ?>">
                <i class="bi bi-envelope-paper"></i> Adoption Requests
            </a>
        </li>

        <li class="nav-item mb-1">
            <a href="manage_appointments.php" class="nav-link d-flex align-items-center gap-2 
                <?= ($currentPage == 'manage_appointments.php') ? 'bg-success bg-opacity-10 text-success fw-bold' : 'text-secondary hover-bg-light' ?>">
                <i class="bi bi-calendar-check"></i> Meet & Greet Visits
            </a>
        </li>

        <li class="nav-item mb-1">
    <a href="pet_directory.php" class="nav-link d-flex align-items-center gap-2 
        <?= ($currentPage == 'pet_directory.php') ? 'bg-success bg-opacity-10 text-success fw-bold' : 'text-secondary hover-bg-light' ?>">
        <i class="bi bi-balloon-heart"></i> Pet Directory
    </a>
</li>
    </ul>

    <hr class="text-secondary opacity-25">
    
    <div class="dropdown">
        <a href="#" class="d-flex align-items-center text-dark text-decoration-none dropdown-toggle" id="dropdownUser1" data-bs-toggle="dropdown" aria-expanded="false">
            <img src="https://ui-avatars.com/api/?name=<?= urlencode($userName) ?>&background=198754&color=fff" alt="" width="32" height="32" class="rounded-circle me-2 border">
            <strong><?= htmlspecialchars($userName) ?></strong>
        </a>
        <ul class="dropdown-menu text-small shadow border-0" aria-labelledby="dropdownUser1">
            <li><a class="dropdown-item" href="profile.php">Profile</a></li>
            <li><hr class="dropdown-divider"></li>
            <li><a class="dropdown-item text-danger" href="../public/logout.php"><i class="bi bi-box-arrow-right me-2"></i>Sign out</a></li>
        </ul>
    </div>
</div>