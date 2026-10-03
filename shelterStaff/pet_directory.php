<?php
session_start();
include "../config/db.php";

// 1. SECURITY: Check if user is logged in and is a shelter staff
if (!isset($_SESSION['user']) || strtolower($_SESSION['user']['role']) !== 'shelterstaff') {
    header("Location: ../public/login.php");
    exit();
}

$userID = $_SESSION['user']['userID'];

// 2. FETCH SHELTER ID FOR THIS STAFF MEMBER
$staffQuery = $conn->prepare("SELECT shelterID FROM staff WHERE userID = ?");
$staffQuery->bind_param("i", $userID);
$staffQuery->execute();
$staffResult = $staffQuery->get_result();

if ($staffResult->num_rows === 0) {
    die("Error: Staff profile or shelter assignment not found.");
}
$shelterID = $staffResult->fetch_assoc()['shelterID'];

// 3. PAGINATION & SEARCH SETUP
$limit = 8; 
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? intval($_GET['page']) : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $limit;

$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$searchParam = "%$search%";
$isAjax = isset($_GET['ajax']) && $_GET['ajax'] == 1; 

// 4. GET TOTAL RECORD COUNT (Updated to allow searching by Size)
if (!empty($search)) {
    $countQuery = $conn->prepare("SELECT COUNT(petID) as total FROM pet WHERE shelterID = ? AND (name LIKE ? OR breed LIKE ? OR species LIKE ? OR petSize LIKE ?)");
    $countQuery->bind_param("issss", $shelterID, $searchParam, $searchParam, $searchParam, $searchParam);
} else {
    $countQuery = $conn->prepare("SELECT COUNT(petID) as total FROM pet WHERE shelterID = ?");
    $countQuery->bind_param("i", $shelterID);
}
$countQuery->execute();
$totalRecords = $countQuery->get_result()->fetch_assoc()['total'];
$totalPages = ceil($totalRecords / $limit);

// 5. FETCH PETS (Updated to allow searching by Size)
if (!empty($search)) {
    $petQuery = $conn->prepare("
        SELECT p.*, 
               (SELECT filePath FROM petphoto pp WHERE pp.petID = p.petID LIMIT 1) as image
        FROM pet p 
        WHERE p.shelterID = ? AND (p.name LIKE ? OR breed LIKE ? OR species LIKE ? OR petSize LIKE ?)
        ORDER BY CASE p.status WHEN 'Available' THEN 1 ELSE 2 END, p.petID DESC
        LIMIT ? OFFSET ?
    ");
    $petQuery->bind_param("issssii", $shelterID, $searchParam, $searchParam, $searchParam, $searchParam, $limit, $offset);
} else {
    $petQuery = $conn->prepare("
        SELECT p.*, 
               (SELECT filePath FROM petphoto pp WHERE pp.petID = p.petID LIMIT 1) as image
        FROM pet p 
        WHERE p.shelterID = ?
        ORDER BY CASE p.status WHEN 'Available' THEN 1 ELSE 2 END, p.petID DESC
        LIMIT ? OFFSET ?
    ");
    $petQuery->bind_param("iii", $shelterID, $limit, $offset);
}
$petQuery->execute();
$pets = $petQuery->get_result();

// 6. GENERATE THE PET GRID HTML
ob_start(); 
?>
<div class="row g-4 mb-5">
    <?php if($pets->num_rows > 0): ?>
        <?php while($pet = $pets->fetch_assoc()): ?>
            <div class="col-sm-6 col-lg-4 col-xl-3">
                <div class="card pet-card shadow-sm h-100 position-relative">
                    
                    <?php if($pet['status'] == 'Available'): ?>
                        <span class="badge bg-success status-badge">Available</span>
                    <?php elseif($pet['status'] == 'Adopted'): ?>
                        <span class="badge bg-secondary status-badge">Adopted</span>
                    <?php else: ?>
                        <span class="badge bg-warning text-dark status-badge"><?= htmlspecialchars($pet['status']) ?></span>
                    <?php endif; ?>

                    <?php $imgSrc = !empty($pet['image']) ? "../uploads/pets/" . htmlspecialchars($pet['image']) : "https://via.placeholder.com/400x300?text=No+Image"; ?>
                    <img src="<?= $imgSrc ?>" class="pet-img" alt="<?= htmlspecialchars($pet['name']) ?>" onerror="this.src='https://via.placeholder.com/400x300?text=No+Image'">
                    
                    <div class="card-body d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <h5 class="fw-bold mb-0 text-dark"><?= htmlspecialchars($pet['name']) ?></h5>
                            <?php if(strtolower($pet['gender']) == 'male'): ?>
                                <i class="bi bi-gender-male text-primary fs-5"></i>
                            <?php else: ?>
                                <i class="bi bi-gender-female text-danger fs-5"></i>
                            <?php endif; ?>
                        </div>
                        
                        <p class="text-muted small mb-3 fw-semibold">
                            <?= htmlspecialchars($pet['breed']) ?> &bull; 
                            <?= htmlspecialchars($pet['species']) ?> &bull; 
                            <?= htmlspecialchars($pet['petSize'] ?? 'Medium') ?>
                        </p>
                        
                        <div class="small mb-4 text-secondary">
                            <div class="mb-1"><i class="bi bi-calendar-check me-2 text-success"></i> Age: <?= htmlspecialchars($pet['age']) ?> years</div>
                            <div><i class="bi bi-file-medical me-2 text-success"></i> <?= htmlspecialchars($pet['vaccine']) ?></div>
                        </div>
                        
                        <?php if (in_array($pet['status'], ['Adopted', 'Unavailable'])): ?>
                            <button class="btn btn-light w-100 fw-bold mt-auto text-muted" disabled style="cursor: not-allowed;">
                                <i class="bi bi-lock-fill me-1"></i> Edit Locked
                            </button>
                        <?php else: ?>
                            <a href="edit_pet.php?id=<?= $pet['petID'] ?>" class="btn btn-outline-success w-100 fw-bold mt-auto">
                                <i class="bi bi-pencil-square me-1"></i> Edit Details
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <div class="col-12">
            <div class="text-center py-5 text-muted bg-white rounded-4 shadow-sm border">
                <i class="bi bi-search fs-1 opacity-25 d-block mb-3"></i>
                <h5 class="fw-bold">No pets found</h5>
                <p>Try a different search term or add a new pet.</p>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php if($totalPages > 1): ?>
    <nav>
        <ul class="pagination justify-content-center">
            <li class="page-item <?= ($page <= 1) ? 'disabled' : '' ?>">
                <a class="page-link" href="?page=<?= $page - 1 ?>&search=<?= urlencode($search) ?>">&laquo; Previous</a>
            </li>
            <?php for($i = 1; $i <= $totalPages; $i++): ?>
                <li class="page-item <?= ($page == $i) ? 'active' : '' ?>">
                    <a class="page-link" href="?page=<?= $i ?>&search=<?= urlencode($search) ?>"><?= $i ?></a>
                </li>
            <?php endfor; ?>
            <li class="page-item <?= ($page >= $totalPages) ? 'disabled' : '' ?>">
                <a class="page-link" href="?page=<?= $page + 1 ?>&search=<?= urlencode($search) ?>">Next &raquo;</a>
            </li>
        </ul>
    </nav>
<?php endif; ?>
<?php
$petGridHTML = ob_get_clean();

if ($isAjax) {
    echo $petGridHTML;
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Pet Directory | Staff</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        .pet-card { border: none; border-radius: 12px; transition: 0.3s; overflow: hidden; }
        .pet-card:hover { transform: translateY(-5px); box-shadow: 0 10px 20px rgba(0,0,0,0.1) !important; }
        .pet-img { height: 220px; object-fit: cover; width: 100%; }
        .status-badge { position: absolute; top: 15px; right: 15px; font-weight: 600; padding: 6px 12px; border-radius: 20px; box-shadow: 0 2px 5px rgba(0,0,0,0.2); }
        .page-link { color: #198754; }
        .page-item.active .page-link { background-color: #198754; border-color: #198754; color: white; }
    </style>
</head>
<body class="bg-light">

<div class="d-flex" style="min-height: 100vh;">
    <?php include "sidebar.php"; ?>

    <div class="flex-grow-1 p-4 p-lg-5" style="height: 100vh; overflow-y: auto;">
        
        <div class="row mb-4 align-items-center pb-3 border-bottom">
            <div class="col-lg-5 mb-3 mb-lg-0">
                <h4 class="fw-bold mb-1 text-dark">Pet Directory</h4>
                <p class="text-muted mb-0">Manage and view animals in your shelter.</p>
            </div>
            <div class="col-lg-7 text-end">
                <div class="d-flex justify-content-end gap-2">
                    <form id="searchForm" class="d-flex">
                        <div class="input-group shadow-sm">
                            <span class="input-group-text bg-white border-end-0 text-muted"><i class="bi bi-search"></i></span>
                            <input type="text" id="searchInput" class="form-control border-start-0 ps-0" placeholder="Live search..." value="<?= htmlspecialchars($search) ?>" autocomplete="off">
                        </div>
                    </form>
                    <a href="add_pet.php" class="btn btn-success fw-bold shadow-sm"><i class="bi bi-plus-lg me-1"></i> Add Pet</a>
                </div>
            </div>
        </div>

        <div id="petGridContainer">
            <?= $petGridHTML ?>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener("DOMContentLoaded", function() {
    const searchInput = document.getElementById("searchInput");
    const petGridContainer = document.getElementById("petGridContainer");
    let debounceTimer;

    searchInput.addEventListener("input", function() {
        clearTimeout(debounceTimer);
        const query = this.value;
        debounceTimer = setTimeout(() => {
            fetch(`pet_directory.php?ajax=1&search=${encodeURIComponent(query)}`)
                .then(response => response.text())
                .then(html => { petGridContainer.innerHTML = html; });
        }, 300);
    });
});
</script>
</body>
</html>