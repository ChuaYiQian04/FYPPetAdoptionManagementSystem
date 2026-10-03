<?php
session_start();
include "../config/db.php";

// 1. SECURITY: Check if user is Shelter Admin
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'shelteradmin') {
    header("Location: ../public/login.php");
    exit();
}

$adminID = $_SESSION['user']['userID'];

// 2. GET CURRENT SHELTER ID
$shelterQuery = $conn->prepare("SELECT shelterID FROM staff WHERE userID = ?");
$shelterQuery->bind_param("i", $adminID);
$shelterQuery->execute();
$shelterResult = $shelterQuery->get_result();

if ($shelterResult->num_rows === 0) {
    die("Error: You are not assigned to a shelter.");
}
$currentShelterID = $shelterResult->fetch_assoc()['shelterID'];

// 3. FETCH PETS FOR THIS SHELTER ONLY
$sql = "SELECT p.petID, p.name, p.species, p.breed, p.age, p.gender, p.status, 
               (SELECT filePath FROM petphoto pp WHERE pp.petID = p.petID LIMIT 1) as image 
        FROM pet p 
        WHERE p.shelterID = ? 
        ORDER BY p.petID DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $currentShelterID);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Pets | Shelter Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        .pet-thumb-container { position: relative; cursor: pointer; transition: transform 0.2s; width: 50px; height: 50px; }
        .pet-thumb-container:hover { transform: scale(1.1); }
        .pet-thumb { width: 100%; height: 100%; object-fit: cover; border-radius: 10px; border: 1px solid #dee2e6; }
        
        .zoom-overlay { 
            position: absolute; top: 0; left: 0; width: 100%; height: 100%; 
            background: rgba(0,0,0,0.3); border-radius: 10px; 
            display: flex; align-items: center; justify-content: center; 
            opacity: 0; transition: opacity 0.2s; color: white;
        }
        .pet-thumb-container:hover .zoom-overlay { opacity: 1; }
        
        .modal-body .zoomed-img { width: 100%; border-radius: 15px; box-shadow: 0 10px 30px rgba(0,0,0,0.1); }
    </style>
</head>
<body class="bg-light">

<div class="d-flex" style="min-height: 100vh;">

    <?php include "sidebar.php"; ?>

    <div class="flex-grow-1 p-4" style="height: 100vh; overflow-y: auto;">
        
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h4 class="fw-bold mb-0">My Pets</h4>
                <small class="text-muted">View Pets</small>
            </div>
        </div>

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body p-2">
                <div class="input-group">
                    <span class="input-group-text bg-white border-0"><i class="bi bi-search text-muted"></i></span>
                    <input type="text" id="searchInput" class="form-control border-0" placeholder="Search pets...">
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4 text-uppercase text-muted small fw-bold">Pet Profile</th>
                            <th class="text-uppercase text-muted small fw-bold">Details</th>
                            <th class="text-uppercase text-muted small fw-bold">Gender</th>
                            <th class="text-uppercase text-muted small fw-bold">Status</th>
                        </tr>
                    </thead>
                    <tbody id="petTableBody">
                        <?php while($row = $result->fetch_assoc()): ?>
                        <tr class="pet-row">
                            <td class="ps-4 py-3">
                                <div class="d-flex align-items-center">
                                    <?php 
                                        $imageFile = !empty($row['image']) ? htmlspecialchars($row['image']) : 'default.jpg';
                                        $imagePath = "../uploads/pets/" . $imageFile; 
                                    ?>
                                    <div class="pet-thumb-container me-3" 
                                         data-bs-toggle="modal" 
                                         data-bs-target="#imageZoomModal" 
                                         data-img-src="<?= $imagePath ?>" 
                                         data-pet-name="<?= htmlspecialchars($row['name']) ?>">
                                        
                                        <img src="<?= $imagePath ?>" class="pet-thumb" alt="Pet Image" 
                                             onerror="this.src='https://ui-avatars.com/api/?name=<?= urlencode($row['name']) ?>&background=f0f2f5&color=6c757d'">
                                        <div class="zoom-overlay">
                                            <i class="bi bi-zoom-in"></i>
                                        </div>
                                    </div>

                                    <div>
                                        <div class="fw-bold text-dark fs-6"><?= htmlspecialchars($row['name']) ?></div>
                                        <small class="text-muted"><?= htmlspecialchars($row['species']) ?></small>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="text-dark small"><i class="bi bi-tag me-1 text-muted"></i><?= htmlspecialchars($row['breed']) ?></div>
                                <div class="text-dark small"><i class="bi bi-calendar3 me-1 text-muted"></i><?= htmlspecialchars($row['age']) ?> Years</div>
                            </td>
                            <td>
                                <?php if(strtolower($row['gender']) == 'male'): ?>
                                    <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-10">Male</span>
                                <?php else: ?>
                                    <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-10">Female</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if($row['status'] == 'Available' || $row['status'] == 'Active'): ?>
                                    <span class="badge bg-success bg-opacity-10 text-success rounded-pill px-3">Available</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary bg-opacity-10 text-secondary rounded-pill px-3"><?= htmlspecialchars($row['status']) ?></span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="imageZoomModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content border-0 shadow-lg" style="border-radius: 20px;">
      <div class="modal-header border-0 pb-0">
        <h5 class="modal-title fw-bold" id="zoomModalLabel">Pet View</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body text-center p-4">
        <img src="" id="zoomedPetImage" class="zoomed-img img-fluid" alt="Zoomed Pet">
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // 1. Image Zoom Logic
    const zoomModal = document.getElementById('imageZoomModal');
    zoomModal.addEventListener('show.bs.modal', function (event) {
        const trigger = event.relatedTarget;
        const imgSrc = trigger.getAttribute('data-img-src');
        const petName = trigger.getAttribute('data-pet-name');
        
        document.getElementById('zoomedPetImage').src = imgSrc;
        document.getElementById('zoomModalLabel').innerText = "Viewing: " + petName;
    });

    // 2. Search Functionality
    document.getElementById('searchInput').addEventListener('keyup', function() {
        const term = this.value.toLowerCase();
        document.querySelectorAll('.pet-row').forEach(row => {
            row.style.display = row.textContent.toLowerCase().includes(term) ? '' : 'none';
        });
    });
});
</script>

</body>
</html>