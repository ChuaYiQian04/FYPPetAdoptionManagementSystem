<?php
require_once "../config/role.php"; 
requireRole(['superadmin']); 
include "../config/db.php";

// 1. FETCH ALL SHELTER ADMINS
$sql = "SELECT u.userID, u.name as adminName, u.email, u.contact, u.status, s.name as shelterName 
        FROM user u 
        LEFT JOIN staff st ON u.userID = st.userID 
        LEFT JOIN shelter s ON st.shelterID = s.shelterID 
        WHERE u.role = 'shelteradmin' 
        ORDER BY u.userID DESC";

$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Shelter Admins</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        .stat-card { border: none; border-radius: 10px; }
        .status-badge { font-size: 0.8rem; padding: 5px 10px; border-radius: 20px; }
        .avatar-initial { width: 40px; height: 40px; display: flex; align-items: center; justify-content: center; border-radius: 50%; font-weight: bold; }
    </style>
</head>
<body class="bg-light">

<div class="d-flex" style="min-height: 100vh;">
    
    <?php include "sidebar.php"; ?>

    <div class="flex-grow-1 p-4" style="height: 100vh; overflow-y: auto;">
        
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h4 class="fw-bold mb-0">Shelter Administrators</h4>
                <small class="text-muted">Manage accounts for shelter managers</small>
            </div>
            <a href="add_shelter_admin.php" class="btn btn-primary"><i class="bi bi-person-plus-fill me-2"></i>New Admin</a>
        </div>

        <?php if (isset($_GET['msg'])): ?>
            <?php if ($_GET['msg'] == 'activated'): ?>
                <div class="alert alert-success alert-dismissible fade show shadow-sm border-0 mb-4" role="alert">
                    <i class="bi bi-check-circle-fill me-2"></i> Account activated successfully.
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php elseif ($_GET['msg'] == 'deactivated'): ?>
                <div class="alert alert-warning alert-dismissible fade show shadow-sm border-0 mb-4" role="alert">
                    <i class="bi bi-power me-2"></i> Account deactivated.
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php elseif ($_GET['msg'] == 'updated'): ?>
                <div class="alert alert-primary alert-dismissible fade show shadow-sm border-0 mb-4" role="alert">
                    <i class="bi bi-info-circle-fill me-2"></i> Details updated successfully!
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php elseif ($_GET['msg'] == 'added'): ?>
                <div class="alert alert-success alert-dismissible fade show shadow-sm border-0 mb-4" role="alert">
                    <i class="bi bi-check-circle-fill me-2"></i> New admin added!
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body p-2">
                <div class="input-group">
                    <span class="input-group-text bg-white border-0"><i class="bi bi-search text-muted"></i></span>
                    <input type="text" id="searchInput" class="form-control border-0" placeholder="Search admins by name, email, or shelter...">
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Administrator</th>
                            <th>Assigned Shelter</th>
                            <th>Contact</th>
                        </tr>
                    </thead>
                    <tbody id="adminTableBody">
                        <?php while($row = $result->fetch_assoc()): ?>
                        <tr class="admin-row">
                            <td class="ps-4">
                                <div class="d-flex align-items-center">
                                    <div class="avatar-initial bg-primary bg-opacity-10 text-primary me-3">
                                        <?= strtoupper(substr($row['adminName'], 0, 1)) ?>
                                    </div>
                                    <div>
                                        <div class="fw-bold text-dark"><?= htmlspecialchars($row['adminName']) ?></div>
                                        <small class="text-muted"><?= htmlspecialchars($row['email']) ?></small>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <?php if($row['shelterName']): ?>
                                    <span class="badge bg-info bg-opacity-10 text-info border border-info border-opacity-25">
                                        <i class="bi bi-shop me-1"></i> <?= htmlspecialchars($row['shelterName']) ?>
                                    </span>
                                <?php else: ?>
                                    <span class="badge bg-warning bg-opacity-10 text-warning border border-warning border-opacity-25">
                                        <i class="bi bi-exclamation-circle me-1"></i> Unassigned
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td><small><?= htmlspecialchars($row['contact']) ?></small></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</div>


<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // 1. Search Logic
    document.getElementById('searchInput').addEventListener('keyup', function() {
        const term = this.value.toLowerCase();
        document.querySelectorAll('.admin-row').forEach(row => {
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
            const adminName = button.getAttribute('data-name');
            
            const modalTitle = statusModal.querySelector('#modalTitle');
            const modalMessage = statusModal.querySelector('#modalMessage');
            const confirmBtn = statusModal.querySelector('#confirmBtn');
            
            if (currentStatus === 'Active') {
                modalTitle.textContent = "Deactivate Account?";
                modalTitle.className = "modal-title fw-bold text-danger";
                modalMessage.innerHTML = `Are you sure you want to <strong>deactivate</strong> the account for <strong>${adminName}</strong>?`;
                confirmBtn.className = "btn btn-danger fw-bold px-4";
                confirmBtn.textContent = "Deactivate";
            } else {
                modalTitle.textContent = "Activate Account?";
                modalTitle.className = "modal-title fw-bold text-success";
                modalMessage.innerHTML = `Are you sure you want to <strong>activate</strong> the account for <strong>${adminName}</strong>?`;
                confirmBtn.className = "btn btn-success fw-bold px-4";
                confirmBtn.textContent = "Activate";
            }

            confirmBtn.href = `status_shelter_admin.php?id=${userId}&current_status=${currentStatus}`;
        });
    }
});
</script>

</body>
</html>