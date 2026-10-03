<?php
$currentPage = basename($_SERVER['PHP_SELF']);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$userName = $_SESSION['user']['name'] ?? 'Super Admin';
?>

<div class="d-flex flex-column flex-shrink-0 p-3 bg-white border-end" style="width: 280px; min-height: 100vh;">
    
    <a href="dashboard.php" class="d-flex align-items-center mb-3 mb-md-0 me-md-auto text-dark text-decoration-none">
        <div class="d-flex align-items-center justify-content-center p-2 bg-primary bg-opacity-10 rounded me-2 text-primary">
            <i class="bi bi-shield-lock-fill fs-4"></i>
        </div>
        <span class="fs-5 fw-bold">Super Admin</span>
    </a>
    
    <hr class="text-secondary opacity-25">
    
    <ul class="nav nav-pills flex-column mb-auto">
        
        <li class="nav-item mb-1">
            <a href="dashboard.php" class="nav-link d-flex align-items-center gap-2 
               <?= ($currentPage == 'dashboard.php') ? 'bg-primary bg-opacity-10 text-primary fw-bold' : 'text-secondary hover-bg-light' ?>">
                <i class="bi bi-speedometer2"></i>
                Dashboard
            </a>
        </li>

        <li class="nav-item mb-1">
            <a href="shelter.php" class="nav-link d-flex align-items-center gap-2 
               <?= ($currentPage == 'shelter.php' || $currentPage == 'add_shelter.php' || $currentPage == 'edit_shelter.php') ? 'bg-primary bg-opacity-10 text-primary fw-bold' : 'text-secondary hover-bg-light' ?>">
                <i class="bi bi-building"></i>
                Shelters
            </a>
        </li>

        <li class="nav-item mb-1">
            <a href="shelter_admin.php" class="nav-link d-flex align-items-center gap-2 
               <?= ($currentPage == 'shelter_admin.php') ? 'bg-primary bg-opacity-10 text-primary fw-bold' : 'text-secondary hover-bg-light' ?>">
                <i class="bi bi-people"></i>
                Users
            </a>
        </li>

        <li class="nav-item mb-1">
            <a href="feedback.php" class="nav-link d-flex align-items-center gap-2 
               <?= ($currentPage == 'feedback.php') ? 'bg-primary bg-opacity-10 text-primary fw-bold' : 'text-secondary hover-bg-light' ?>">
                <i class="bi bi-people"></i>
                FeedBack
            </a>
        </li>
    </ul>

    <hr class="text-secondary opacity-25">
    
    <div class="dropdown">
        <a href="#" class="d-flex align-items-center text-dark text-decoration-none dropdown-toggle" id="dropdownUser1" data-bs-toggle="dropdown" aria-expanded="false">
            <img src="https://ui-avatars.com/api/?name=<?= urlencode($userName) ?>&background=0d6efd&color=fff" alt="" width="32" height="32" class="rounded-circle me-2 border">
            <strong><?= htmlspecialchars($userName) ?></strong>
        </a>
        <ul class="dropdown-menu text-small shadow border-0" aria-labelledby="dropdownUser1">
            <li><a class="dropdown-item" href="profile.php">Profile</a></li>
            <li><hr class="dropdown-divider"></li>
            <li><a class="dropdown-item text-danger" href="../public/logout.php"><i class="bi bi-box-arrow-right me-2"></i>Sign out</a></li>
        </ul>
    </div>
</div>

<style>
    .hover-bg-light:hover {
        background-color: #f8f9fa;
        color: #000 !important;
    }
</style>