<?php
session_start();
include "../config/db.php";

// 1. SECURITY: Check if user is Shelter Admin
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'shelteradmin') {
    header("Location: ../public/login.php");
    exit();
}

$currentUserID = $_SESSION['user']['userID'];

// 2. GET CURRENT SHELTER ID
$shelterQuery = $conn->prepare("SELECT shelterID FROM staff WHERE userID = ?");
$shelterQuery->bind_param("i", $currentUserID);
$shelterQuery->execute();
$shelterResult = $shelterQuery->get_result();

if ($shelterResult->num_rows === 0) {
    die("Error: You are not assigned to a shelter.");
}
$currentShelterID = $shelterResult->fetch_assoc()['shelterID'];

// --- PAGINATION SETTINGS ---
$recordsPerPage = 10;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $recordsPerPage;

// Get Total Records for Pagination
$countSql = "SELECT COUNT(s.staffID) as total 
             FROM staff s 
             JOIN user u ON s.userID = u.userID 
             WHERE s.shelterID = ? AND u.role = 'shelterstaff'";
$countStmt = $conn->prepare($countSql);
$countStmt->bind_param("i", $currentShelterID);
$countStmt->execute();
$totalRecords = $countStmt->get_result()->fetch_assoc()['total'];
$totalPages = ceil($totalRecords / $recordsPerPage);

// 3. FETCH 'SHELTERSTAFF' FOR THIS SHELTER WITH LIMIT & OFFSET
$sql = "SELECT s.staffID, u.userID, u.name, u.email, u.contact, u.role, u.status, s.position 
        FROM staff s 
        JOIN user u ON s.userID = u.userID 
        WHERE s.shelterID = ? AND u.role = 'shelterstaff' 
        ORDER BY s.staffID DESC 
        LIMIT ? OFFSET ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("iii", $currentShelterID, $recordsPerPage, $offset);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Staff | Shelter Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        .avatar-initial { width: 40px; height: 40px; display: flex; align-items: center; justify-content: center; border-radius: 50%; font-weight: bold; }
        .table-hover tbody tr:hover { background-color: #f8f9fa; }
    </style>
</head>
<body class="bg-light">

<div class="d-flex" style="min-height: 100vh;">

    <?php include "sidebar.php"; ?>

    <div class="flex-grow-1 p-4" style="height: 100vh; overflow-y: auto;">
        
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h4 class="fw-bold mb-0">My Staff</h4>
                <small class="text-muted">Manage shelter employees</small>
            </div>
            <a href="add_shelter_staff.php" class="btn btn-success fw-bold">
                <i class="bi bi-person-plus-fill me-2"></i>Add New Staff
            </a>
        </div>

        <?php if (isset($_GET['msg'])): ?>
    <?php if ($_GET['msg'] == 'cannot_deactivate'): ?>
        <div class="alert alert-danger alert-dismissible fade show shadow-sm border-0 mb-4" role="alert">
            <div class="d-flex align-items-center">
                <i class="bi bi-exclamation-triangle-fill me-3 fs-4"></i>
                <div>
                    <h6 class="fw-bold mb-0">Cannot Deactivate Staff</h6>
                    <small>
                        This employee has <strong><?= htmlspecialchars($_GET['req'] ?? 0) ?></strong> active adoption requests 
                        and <strong><?= htmlspecialchars($_GET['appt'] ?? 0) ?></strong> active appointments. 
                        Please complete or reassign these tasks first.
                    </small>
                </div>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php else: ?>
        <div class="alert alert-success alert-dismissible fade show shadow-sm border-0 mb-4">
            <i class="bi bi-check-circle-fill me-2"></i>
            <?php 
                if($_GET['msg'] == 'added') echo "New staff member added successfully.";
                elseif($_GET['msg'] == 'updated') echo "Staff details updated.";
                elseif($_GET['msg'] == 'deleted') echo "Staff member removed.";
                elseif($_GET['msg'] == 'status_changed') echo "Staff status updated successfully.";
            ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
<?php endif; ?>
        

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body p-2">
                <div class="input-group">
                    <span class="input-group-text bg-white border-0"><i class="bi bi-search text-muted"></i></span>
                    <input type="text" id="searchInput" class="form-control border-0" placeholder="Search current page staff by name, email, or position...">
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4 text-uppercase text-muted small fw-bold">Employee</th>
                            <th class="text-uppercase text-muted small fw-bold">Position</th>
                            <th class="text-uppercase text-muted small fw-bold">Contact</th>
                            <th class="text-uppercase text-muted small fw-bold">Status</th>
                            <th class="text-end pe-4 text-uppercase text-muted small fw-bold">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="staffTableBody">
                        <?php while($row = $result->fetch_assoc()): ?>
                        <tr class="staff-row">
                            <td class="ps-4">
                                <div class="d-flex align-items-center">
                                    <div class="avatar-initial bg-success bg-opacity-10 text-success me-3">
                                        <?= strtoupper(substr($row['name'], 0, 1)) ?>
                                    </div>
                                    <div>
                                        <div class="fw-bold text-dark"><?= htmlspecialchars($row['name']) ?></div>
                                        <small class="text-muted"><?= htmlspecialchars($row['email']) ?></small>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary border-opacity-10">
                                    <?= htmlspecialchars($row['position']) ?>
                                </span>
                            </td>
                            <td><small><?= htmlspecialchars($row['contact']) ?></small></td>
                            <td>
                                <?php if($row['status'] == 'Active'): ?>
                                    <span class="badge bg-success bg-opacity-10 text-success rounded-pill px-3">Active</span>
                                <?php else: ?>
                                    <span class="badge bg-danger bg-opacity-10 text-danger rounded-pill px-3">Banned</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end pe-4">
                                <div class="btn-group">
                                    <button type="button" 
                                        class="btn btn-sm <?= ($row['status'] == 'Active') ? 'btn-outline-warning' : 'btn-outline-success' ?> border-0" 
                                        data-bs-toggle="modal" 
                                        data-bs-target="#statusModal"
                                        data-userid="<?= $row['userID'] ?>"
                                        data-status="<?= $row['status'] ?>"
                                        data-name="<?= htmlspecialchars($row['name']) ?>"
                                        title="<?= ($row['status'] == 'Active') ? 'Deactivate' : 'Activate' ?>">
                                        <i class="bi <?= ($row['status'] == 'Active') ? 'bi-slash-circle' : 'bi-check-circle' ?>"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
                
                <?php if($result->num_rows == 0): ?>
                    <div class="text-center py-5 text-muted">
                        <i class="bi bi-people fs-1 opacity-25"></i>
                        <p class="mt-2">No staff members found.</p>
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
                                <a class="page-link <?= ($page == $i) ? 'bg-success border-success text-white' : 'text-success' ?>" href="?page=<?= $i ?>"><?= $i ?></a>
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

<div class="modal fade" id="statusModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header border-0 pb-0">
        <h5 class="modal-title fw-bold" id="modalTitle">Confirm Status Change</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body py-4">
        <p class="mb-0 text-muted" id="modalMessage">Are you sure you want to change this user's status?</p>
      </div>
      <div class="modal-footer border-0 pt-0">
        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
        <a href="#" id="confirmBtn" class="btn btn-primary fw-bold">Confirm</a>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // 1. Search Functionality (Filters current page only)
    document.getElementById('searchInput').addEventListener('keyup', function() {
        const term = this.value.toLowerCase();
        document.querySelectorAll('.staff-row').forEach(row => {
            row.style.display = row.textContent.toLowerCase().includes(term) ? '' : 'none';
        });
    });

    // 2. Modal Logic
    const statusModal = document.getElementById('statusModal');
    if (statusModal) {
        statusModal.addEventListener('show.bs.modal', function(event) {
            const button = event.relatedTarget;
            const userId = button.getAttribute('data-userid');
            const currentStatus = button.getAttribute('data-status');
            const name = button.getAttribute('data-name');
            
            const modalTitle = statusModal.querySelector('#modalTitle');
            const modalMessage = statusModal.querySelector('#modalMessage');
            const confirmBtn = statusModal.querySelector('#confirmBtn');
            
            if (currentStatus === 'Active') {
                modalTitle.textContent = "Deactivate Staff Account?";
                modalTitle.classList.add('text-danger');
                modalMessage.innerHTML = `Are you sure you want to <strong>deactivate</strong> <strong>${name}</strong>? They will not be able to log in.`;
                confirmBtn.className = "btn btn-danger fw-bold";
                confirmBtn.textContent = "Deactivate";
            } else {
                modalTitle.textContent = "Activate Staff Account?";
                modalTitle.classList.remove('text-danger');
                modalTitle.classList.add('text-success');
                modalMessage.innerHTML = `Are you sure you want to <strong>activate</strong> <strong>${name}</strong>?`;
                confirmBtn.className = "btn btn-success fw-bold";
                confirmBtn.textContent = "Activate";
            }
            
            confirmBtn.href = `status_shelter_staff.php?id=${userId}&current=${currentStatus}`;
        });
    }
});
</script>

</body>
</html>