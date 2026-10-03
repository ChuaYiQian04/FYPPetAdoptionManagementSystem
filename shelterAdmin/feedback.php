<?php
session_start();
include "../config/db.php";

// 1. SECURITY: Check if user is Shelter Admin
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'shelteradmin') {
    header("Location: ../public/login.php");
    exit();
}

$currentUserID = $_SESSION['user']['userID'];

// 2. GET CURRENT SHELTER ID FOR THIS ADMIN
$shelterQuery = $conn->prepare("SELECT shelterID FROM staff WHERE userID = ?");
$shelterQuery->bind_param("i", $currentUserID);
$shelterQuery->execute();
$shelterResult = $shelterQuery->get_result();

if ($shelterResult->num_rows === 0) {
    die("Error: You are not assigned to a shelter.");
}
$currentShelterID = $shelterResult->fetch_assoc()['shelterID'];

$recordsPerPage = 10;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $recordsPerPage;

// Get Total Records for Pagination (Filtered by Shelter)
$countSql = "SELECT COUNT(f.feedbackID) as total 
             FROM feedback f
             JOIN adoptionrequest ar ON f.adoptionRequestID = ar.adoptionRequestID
             JOIN pet p ON ar.petID = p.petID
             WHERE p.shelterID = ?";
$countStmt = $conn->prepare($countSql);
$countStmt->bind_param("i", $currentShelterID);
$countStmt->execute();
$totalRecords = $countStmt->get_result()->fetch_assoc()['total'];
$totalPages = ceil($totalRecords / $recordsPerPage);

// 3. FETCH FEEDBACK FILTERED BY CURRENT SHELTER ID
$sql = "SELECT f.feedbackID, f.rating, f.comments, f.createdAt,
               p.name AS petName, 
               u_adopter.name AS adopterName,
               u_staff.name AS staffName
        FROM feedback f
        JOIN adoptionrequest ar ON f.adoptionRequestID = ar.adoptionRequestID
        JOIN pet p ON ar.petID = p.petID
        JOIN adopter a ON ar.adopterID = a.adopterID
        JOIN user u_adopter ON a.userID = u_adopter.userID
        JOIN staff st ON ar.staffID = st.staffID
        JOIN user u_staff ON st.userID = u_staff.userID
        WHERE p.shelterID = ?
        ORDER BY f.createdAt DESC 
        LIMIT ? OFFSET ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("iii", $currentShelterID, $recordsPerPage, $offset);
$stmt->execute();
$result = $stmt->get_result();

$avgQuery = $conn->prepare("
    SELECT AVG(f.rating) as avg_rating 
    FROM feedback f
    JOIN adoptionrequest ar ON f.adoptionRequestID = ar.adoptionRequestID
    JOIN pet p ON ar.petID = p.petID
    WHERE p.shelterID = ?
");
$avgQuery->bind_param("i", $currentShelterID);
$avgQuery->execute();
$avgRating = round($avgQuery->get_result()->fetch_assoc()['avg_rating'], 1);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Shelter Feedback | Shelter Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        .table-hover tbody tr:hover { background-color: #f8f9fa; }
        .star-rating i { color: #ffc107; font-size: 0.9rem; }
        .comment-cell { max-width: 350px; white-space: normal; }
        .stat-badge { font-size: 0.9rem; padding: 0.5rem 1rem; }
    </style>
</head>
<body class="bg-light">

<div class="d-flex" style="min-height: 100vh;">

    <?php include "sidebar.php"; ?>

    <div class="flex-grow-1 p-4" style="height: 100vh; overflow-y: auto;">
        
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h4 class="fw-bold mb-0">My Shelter's Feedback</h4>
                <small class="text-muted">Monitor adopter experiences and staff performance</small>
            </div>
            
            <div class="d-flex gap-2">
                <span class="badge bg-white text-dark border stat-badge shadow-sm">
                    <i class="bi bi-star-fill text-warning me-1"></i> Avg Rating: <?= $avgRating > 0 ? $avgRating : 'N/A' ?> / 5
                </span>
                <span class="badge bg-primary stat-badge shadow-sm">
                    <i class="bi bi-chat-left-text me-1"></i> Total Reviews: <?= $totalRecords ?>
                </span>
            </div>
        </div>

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body p-2">
                <div class="input-group">
                    <span class="input-group-text bg-white border-0"><i class="bi bi-search text-muted"></i></span>
                    <input type="text" id="searchInput" class="form-control border-0" placeholder="Search feedback by staff or adopter name...">
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4 text-uppercase text-muted small fw-bold">Date</th>
                            <th class="text-uppercase text-muted small fw-bold">Adopter & Pet</th>
                            <th class="text-uppercase text-muted small fw-bold">Staff Handled</th>
                            <th class="text-uppercase text-muted small fw-bold text-center">Rating</th>
                            <th class="text-uppercase text-muted small fw-bold">Comments</th>
                        </tr>
                    </thead>
                    <tbody id="feedbackTableBody">
                        <?php while($row = $result->fetch_assoc()): ?>
                        <tr class="feedback-row">
                            <td class="ps-4">
                                <span class="d-block fw-bold text-dark"><?= date('d M Y', strtotime($row['createdAt'])) ?></span>
                                <small class="text-muted"><?= date('h:i A', strtotime($row['createdAt'])) ?></small>
                            </td>

                            <td>
                                <div class="fw-bold text-dark"><i class="bi bi-person me-1"></i><?= htmlspecialchars($row['adopterName']) ?></div>
                                <span class="badge bg-info bg-opacity-10 text-info border border-info border-opacity-25 mt-1">
                                    <i class="bi bi-suit-heart-fill me-1"></i> Adopted: <?= htmlspecialchars($row['petName']) ?>
                                </span>
                            </td>
                            
                            <td>
                                <div class="text-primary fw-semibold"><i class="bi bi-person-badge me-1"></i><?= htmlspecialchars($row['staffName']) ?></div>
                            </td>

                            <td class="text-center">
                                <div class="star-rating">
                                    <?php for($i = 1; $i <= 5; $i++): ?>
                                        <i class="bi bi-star<?= ($i <= $row['rating']) ? '-fill' : '' ?>"></i>
                                    <?php endfor; ?>
                                </div>
                                <small class="text-muted d-block mt-1"><?= $row['rating'] ?> / 5</small>
                            </td>

                            <td class="comment-cell pe-4">
                                <p class="mb-0 small text-muted italic">"<?= htmlspecialchars($row['comments']) ?>"</p>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
                
                <?php if($result->num_rows == 0): ?>
                    <div class="text-center py-5 text-muted">
                        <i class="bi bi-chat-left-heart fs-1 opacity-25 d-block mb-3"></i>
                        <p>No feedback has been submitted for your shelter yet.</p>
                    </div>
                <?php endif; ?>
            </div>
            
            <?php if ($totalPages > 1): ?>
            <div class="card-footer bg-white border-0 py-3">
                <nav aria-label="Page navigation">
                    <ul class="pagination justify-content-end mb-0">
                        <li class="page-item <?= ($page <= 1) ? 'disabled' : '' ?>">
                            <a class="page-link" href="?page=<?= $page - 1 ?>" aria-label="Previous">
                                <span aria-hidden="true">&laquo;</span>
                            </a>
                        </li>
                        
                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                            <li class="page-item <?= ($page == $i) ? 'active' : '' ?>">
                                <a class="page-link <?= ($page == $i) ? 'bg-primary border-primary text-white' : '' ?>" href="?page=<?= $i ?>"><?= $i ?></a>
                            </li>
                        <?php endfor; ?>
                        
                        <li class="page-item <?= ($page >= $totalPages) ? 'disabled' : '' ?>">
                            <a class="page-link" href="?page=<?= $page + 1 ?>" aria-label="Next">
                                <span aria-hidden="true">&raquo;</span>
                            </a>
                        </li>
                    </ul>
                </nav>
            </div>
            <?php endif; ?>
            
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    document.getElementById('searchInput').addEventListener('keyup', function() {
        const term = this.value.toLowerCase();
        document.querySelectorAll('.feedback-row').forEach(row => {
            row.style.display = row.textContent.toLowerCase().includes(term) ? '' : 'none';
        });
    });
});
</script>

</body>
</html>