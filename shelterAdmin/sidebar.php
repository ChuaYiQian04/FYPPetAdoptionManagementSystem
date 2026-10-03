<?php
$currentPage = basename($_SERVER['PHP_SELF']);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$userName = $_SESSION['user']['name'] ?? 'Shelter Admin';
?>

<div class="d-flex flex-column flex-shrink-0 p-3 bg-white border-end" style="width: 280px; min-height: 100vh;">
    
    <a href="shelterAdmin.php" class="d-flex align-items-center mb-3 mb-md-0 me-md-auto text-dark text-decoration-none">
        <div class="d-flex align-items-center justify-content-center p-2 bg-success bg-opacity-10 rounded me-2 text-success">
            <i class="bi bi-house-heart-fill fs-4"></i>
        </div>
        <span class="fs-5 fw-bold">Shelter Admin</span>
    </a>
    
    <hr class="text-secondary opacity-25">
    
    <ul class="nav nav-pills flex-column mb-auto">
        
        <li class="nav-item mb-1">
            <a href="dashboard.php" class="nav-link d-flex align-items-center gap-2 
               <?= ($currentPage == 'shelterAdmin.php' || $currentPage == 'dashboard.php') ? 'bg-success bg-opacity-10 text-success fw-bold' : 'text-secondary hover-bg-light' ?>">
                <i class="bi bi-speedometer2"></i>
                Dashboard
            </a>
        </li>

        <li class="nav-item mb-1">
            <a href="pet.php" class="nav-link d-flex align-items-center gap-2 
               <?= ($currentPage == 'pet.php' || $currentPage == 'add_pet.php' || $currentPage == 'edit_pet.php') ? 'bg-success bg-opacity-10 text-success fw-bold' : 'text-secondary hover-bg-light' ?>">
                <i class="bi bi-balloon-heart"></i>
                Pets
            </a>
        </li>

        <li class="nav-item mb-1">
            <a href="shelter_staff.php" class="nav-link d-flex align-items-center gap-2 
               <?= ($currentPage == 'shelter_staff.php' || $currentPage == 'add_staff.php' || $currentPage == 'edit_staff.php') ? 'bg-success bg-opacity-10 text-success fw-bold' : 'text-secondary hover-bg-light' ?>">
                <i class="bi bi-people"></i>
                Staff
            </a>
        </li>

        <li class="nav-item mb-1">
            <a href="feedback.php" class="nav-link d-flex align-items-center gap-2 
               <?= ($currentPage == 'feedback.php') ? 'bg-success bg-opacity-10 text-success fw-bold' : 'text-secondary hover-bg-light' ?>">
                <i class="bi bi-people"></i>
                FeedBack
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
            <li><a class="dropdown-item" href="profile.php">My Profile</a></li>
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