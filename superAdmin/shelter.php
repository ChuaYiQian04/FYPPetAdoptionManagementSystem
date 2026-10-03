<?php
require_once "../config/role.php"; 
requireRole(['superadmin']); 
include "../config/db.php";

// Fetch all shelters (Order by newest first by default)
$sql = "SELECT * FROM shelter ORDER BY shelterID DESC";
$result = $conn->query($sql);

// Summary Stats
$totalShelters = $conn->query("SELECT COUNT(*) as c FROM shelter")->fetch_assoc()['c'];
$activeShelters = $conn->query("SELECT COUNT(*) as c FROM shelter WHERE status='Active'")->fetch_assoc()['c'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Shelter Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        .stat-card { border: none; border-radius: 10px; }
        .status-badge { font-size: 0.8rem; padding: 5px 10px; border-radius: 20px; }
        .page-link { cursor: pointer; }
        
        .sortable { cursor: pointer; user-select: none; position: relative; }
        .sortable:hover { background-color: #f1f1f1; color: #0d6efd; }
        .sort-icon { font-size: 0.8em; margin-left: 5px; opacity: 0.3; }
        .sort-active .sort-icon { opacity: 1; color: #0d6efd; }
    </style>
</head>
<body class="bg-light">

<div class="d-flex" style="min-height: 100vh;">
    
    <?php include "sidebar.php"; ?>

    <div class="flex-grow-1 p-4" style="height: 100vh; overflow-y: auto;">
        
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h4 class="fw-bold mb-0">Shelter Management</h4>
                <small class="text-muted">Manage all shelters in the system</small>
            </div>
            <a href="add_shelter.php" class="btn btn-primary"><i class="bi bi-plus-lg me-2"></i>Add Shelter</a>
        </div>

        <?php if (isset($_GET['msg'])): ?>
            <?php if ($_GET['msg'] == 'activated'): ?>
                <div class="alert alert-success alert-dismissible fade show shadow-sm border-0 mb-4" role="alert">
                    <i class="bi bi-check-circle-fill me-2"></i> Shelter activated successfully.
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php elseif ($_GET['msg'] == 'deactivated'): ?>
                <div class="alert alert-warning alert-dismissible fade show shadow-sm border-0 mb-4" role="alert">
                    <i class="bi bi-power me-2"></i> Shelter deactivated.
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php elseif ($_GET['msg'] == 'updated'): ?>
                <div class="alert alert-primary alert-dismissible fade show shadow-sm border-0 mb-4" role="alert">
                    <i class="bi bi-info-circle-fill me-2"></i> Details updated successfully!
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php elseif ($_GET['msg'] == 'added'): ?>
                <div class="alert alert-success alert-dismissible fade show shadow-sm border-0 mb-4" role="alert">
                    <i class="bi bi-check-circle-fill me-2"></i> New shelter added!
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <?php if(isset($_GET['error']) && $_GET['error'] == 'has_active_requests'): ?>
            <div class="alert alert-danger alert-dismissible fade show shadow-sm border-0 mb-4" role="alert">
                <i class="bi bi-shield-lock-fill me-2 fs-5" style="vertical-align: middle;"></i> 
                <strong>Action Blocked:</strong> Cannot deactivate this shelter. There are currently pending adoption requests or scheduled appointments for its pets. Please ask the shelter staff to clear them first.
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="row g-3 mb-4">
            <div class="col-md-3">
                <div class="card stat-card shadow-sm p-3">
                    <div class="d-flex justify-content-between">
                        <div><small class="text-muted">Total Shelters</small><h3 class="fw-bold mb-0"><?= $totalShelters ?></h3></div>
                        <div class="p-3 bg-primary bg-opacity-10 text-primary rounded"><i class="bi bi-building"></i></div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stat-card shadow-sm p-3">
                    <div class="d-flex justify-content-between">
                        <div><small class="text-muted">Active Shelters</small><h3 class="fw-bold mb-0"><?= $activeShelters ?></h3></div>
                        <div class="p-3 bg-success bg-opacity-10 text-success rounded"><i class="bi bi-check-circle"></i></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-body p-0">
                <div class="p-3 border-bottom">
                    <div class="input-group">
                        <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                        <input type="text" id="searchInput" class="form-control border-start-0 border-end-0 ps-0" placeholder="Type to search...">
                        <button class="btn btn-white border border-start-0" type="button" id="clearBtn" style="display: none;">
                            <i class="bi bi-x-lg text-muted"></i>
                        </button>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" id="shelterTable">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3 sortable" data-column="0">
                                    Shelter Name <i class="bi bi-arrow-down-up sort-icon"></i>
                                </th>
                                <th class="sortable" data-column="1">
                                    Location <i class="bi bi-arrow-down-up sort-icon"></i>
                                </th>
                                <th>Contact</th> 
                                <th class="sortable" data-column="3">
                                    Status <i class="bi bi-arrow-down-up sort-icon"></i>
                                </th>
                                <th class="text-end pe-3">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="tableBody">
                            <?php while($row = $result->fetch_assoc()): ?>
                            <tr class="shelter-row">
                                <td class="ps-3">
                                    <div class="d-flex align-items-center">
                                        <div class="p-2 bg-primary bg-opacity-10 rounded me-3 text-primary"><i class="bi bi-house-door"></i></div>
                                        <div>
                                            <div class="fw-bold text-dark data-name"><?= htmlspecialchars($row['name']) ?></div>
                                            <small class="text-muted">Open: <?= htmlspecialchars($row['operatingTime']) ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <small class="d-block text-truncate data-address" style="max-width: 250px;">
                                        <i class="bi bi-geo-alt me-1 text-danger"></i> <?= htmlspecialchars($row['address']) ?>
                                    </small>
                                </td>
                                <td><small><?= htmlspecialchars($row['contact']) ?></small></td>
                                <td>
                                    <?php if($row['status'] == 'Active'): ?>
                                        <span class="status-badge bg-success bg-opacity-10 text-success data-status"><i class="bi bi-check-circle-fill me-1"></i> Active</span>
                                    <?php else: ?>
                                        <span class="status-badge bg-danger bg-opacity-10 text-danger data-status"><i class="bi bi-x-circle-fill me-1"></i> Inactive</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end pe-3">
                                    <a href="edit_shelter.php?id=<?= $row['shelterID'] ?>" class="btn btn-sm btn-outline-primary border-0"><i class="bi bi-pencil"></i></a>
                                    <a href="status_shelter.php?id=<?= $row['shelterID'] ?>&current=<?= $row['status'] ?>" class="btn btn-sm <?= ($row['status'] == 'Active') ? 'btn-outline-danger' : 'btn-outline-success' ?> border-0" onclick="return confirm('Are you sure you want to change the status of this shelter?');">
                                        <i class="bi <?= ($row['status'] == 'Active') ? 'bi-toggle-on' : 'bi-toggle-off' ?> fs-5"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                    
                    <div id="noResults" class="text-center py-4 text-muted" style="display: none;">
                        <i class="bi bi-search fs-1 d-block mb-2"></i> No matching records found.
                    </div>
                </div>

                <div class="d-flex justify-content-between align-items-center p-3 border-top" id="paginationContainer">
                    <small class="text-muted">Showing <span id="startRange">0</span> to <span id="endRange">0</span> of <span id="totalRows">0</span> entries</small>
                    <nav>
                        <ul class="pagination pagination-sm mb-0" id="paginationControls"></ul>
                    </nav>
                </div>
            </div>
        </div>

    </div> 
</div> 

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('searchInput');
    const clearBtn = document.getElementById('clearBtn');
    
    // Capture rows immediately
    let allRows = Array.from(document.querySelectorAll('.shelter-row')); 
    let filteredRows = [...allRows]; 
    
    const rowsPerPage = 10; 
    let currentPage = 1;
    let currentSort = { column: null, direction: 'asc' };

    document.querySelectorAll('.sortable').forEach(header => {
        header.addEventListener('click', () => {
            const columnIndex = header.getAttribute('data-column');
            
            // Toggle direction
            if (currentSort.column === columnIndex) {
                currentSort.direction = currentSort.direction === 'asc' ? 'desc' : 'asc';
            } else {
                currentSort.column = columnIndex;
                currentSort.direction = 'asc';
            }

            // Update UI Icons
            updateSortIcons(header, currentSort.direction);

            // Sort Data
            filteredRows.sort((rowA, rowB) => {
                const cellA = rowA.children[columnIndex].textContent.trim().toLowerCase();
                const cellB = rowB.children[columnIndex].textContent.trim().toLowerCase();

                if (cellA < cellB) return currentSort.direction === 'asc' ? -1 : 1;
                if (cellA > cellB) return currentSort.direction === 'asc' ? 1 : -1;
                return 0;
            });

            currentPage = 1;
            updatePagination();
        });
    });

    function updateSortIcons(clickedHeader, direction) {
        document.querySelectorAll('.sort-icon').forEach(icon => {
            icon.className = 'bi bi-arrow-down-up sort-icon'; 
            icon.closest('th').classList.remove('text-primary');
        });

        const icon = clickedHeader.querySelector('.sort-icon');
        icon.className = direction === 'asc' ? 'bi bi-sort-alpha-down sort-icon' : 'bi bi-sort-alpha-down-alt sort-icon';
        clickedHeader.classList.add('text-primary');
    }

    function performSearch() {
        const term = searchInput.value.toLowerCase().trim();
        
        filteredRows = allRows.filter(row => {
            return row.textContent.toLowerCase().includes(term);
        });

        currentPage = 1; 
        updatePagination();
        clearBtn.style.display = term.length > 0 ? 'block' : 'none';
    }

    function updatePagination() {
        const totalItems = filteredRows.length;
        const totalPages = Math.ceil(totalItems / rowsPerPage) || 1;
        
        if (currentPage > totalPages) currentPage = 1;

        const start = (currentPage - 1) * rowsPerPage;
        const end = start + rowsPerPage;
        const visibleSlice = filteredRows.slice(start, end);

        const tableBody = document.getElementById('tableBody');
        tableBody.innerHTML = ''; 
        
        if(totalItems > 0) {
            visibleSlice.forEach(row => {
                row.style.display = ''; 
                tableBody.appendChild(row);
            });
            document.getElementById('noResults').style.display = 'none';
            document.getElementById('paginationContainer').style.display = 'flex';
        } else {
            document.getElementById('noResults').style.display = 'block';
            document.getElementById('paginationContainer').style.display = 'none';
        }

        document.getElementById('startRange').textContent = totalItems === 0 ? 0 : start + 1;
        document.getElementById('endRange').textContent = Math.min(end, totalItems);
        document.getElementById('totalRows').textContent = totalItems;

        renderButtons(totalPages);
    }

    function renderButtons(totalPages) {
        const ul = document.getElementById('paginationControls');
        ul.innerHTML = '';
        if (totalPages <= 1) return;

        const createBtn = (text, page, isActive = false, isDisabled = false) => {
            const li = document.createElement('li');
            li.className = `page-item ${isActive ? 'active' : ''} ${isDisabled ? 'disabled' : ''}`;
            li.innerHTML = `<a class="page-link">${text}</a>`;
            if (!isDisabled) {
                li.onclick = () => { currentPage = page; updatePagination(); };
            }
            ul.appendChild(li);
        };

        createBtn('Previous', currentPage - 1, false, currentPage === 1);
        for (let i = 1; i <= totalPages; i++) {
            createBtn(i, i, i === currentPage);
        }
        createBtn('Next', currentPage + 1, false, currentPage === totalPages);
    }

    searchInput.addEventListener('keyup', performSearch);
    clearBtn.addEventListener('click', () => {
        searchInput.value = '';
        performSearch();
    });

    updatePagination();
});
</script>

</body>
</html>