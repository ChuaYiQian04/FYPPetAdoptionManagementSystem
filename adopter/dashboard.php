<?php
session_start();
include "../config/db.php";
include "../config/lang_core.php";

$isGuest = true;
if (isset($_SESSION['user']) && strtolower($_SESSION['user']['role']) === 'adopter') {
    $isGuest = false;
}

$userID = null;
$userName = 'Guest';
$adopterID = null;
$unreadCount = 0;
$pendingCount = 0;

if (!$isGuest) {
    $userID = $_SESSION['user']['userID'];
    $userName = $_SESSION['user']['name'];

    // FETCH ADOPTER ID
    $adopterQuery = $conn->prepare("SELECT adopterID FROM adopter WHERE userID = ?");
    $adopterQuery->bind_param("i", $userID);
    $adopterQuery->execute();
    $adopterID = $adopterQuery->get_result()->fetch_assoc()['adopterID'];

    // FETCH PENDING COUNT
    $pendingQuery = $conn->prepare("SELECT COUNT(*) as count FROM adoptionrequest WHERE adopterID = ? AND status IN ('Pending', 'Approved')");
    $pendingQuery->bind_param("i", $adopterID);
    $pendingQuery->execute();
    $pendingCount = $pendingQuery->get_result()->fetch_assoc()['count'];

    // FETCH UNREAD NOTIFICATIONS
    $unreadQuery = $conn->prepare("SELECT COUNT(*) as total FROM notification WHERE userID = ? AND isRead = 0");
    $unreadQuery->bind_param("i", $userID);
    $unreadQuery->execute();
    $unreadCount = $unreadQuery->get_result()->fetch_assoc()['total'];
}

$currentTab = isset($_GET['tab']) ? $_GET['tab'] : 'browse';
if ($isGuest) {
    $currentTab = 'browse';
}

$availQuery = $conn->query("
    SELECT COUNT(p.petID) as count 
    FROM pet p 
    JOIN shelter s ON p.shelterID = s.shelterID 
    WHERE p.status = 'Available' AND s.status = 'Active'
");
$availablePetsCount = $availQuery->fetch_assoc()['count'];

$ai_recommendation = null;
$ai_error = null;

if ($currentTab == 'pet_suggestion') {
    $prefQuery = $conn->prepare("SELECT * FROM preferences WHERE adopterID = ? LIMIT 1");
    $prefQuery->bind_param("i", $adopterID);
    $prefQuery->execute();
    $prefResult = $prefQuery->get_result();

    if ($prefResult->num_rows > 0) {
        $preferences = $prefResult->fetch_assoc();
        
        $payload = json_encode([
            'housingType' => $preferences['housingType'],
            'experienceLevel' => $preferences['experienceLevel'],
            'petSizePreferences' => $preferences['petSizePreferences'],
            'hasChildren' => (bool)$preferences['hasChildren'],
            'hasOtherPet' => (bool)$preferences['hasOtherPet']
        ]);

        $ch = curl_init('http://127.0.0.1:5000/predict');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
        curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json'));
        $response = curl_exec($ch);
        curl_close($ch);

        if ($response) {
            $result = json_decode($response, true);
            if ($result && isset($result['success']) && $result['success'] == true) {
                $ai_recommendation = $result;
                $rec_species = $result['recommended_species'];
                $rec_size = $result['recommended_size'];

                $sql = "SELECT p.*, p.name as petName, s.name as shelterName,
                               (SELECT filePath FROM petphoto pp WHERE pp.petID = p.petID LIMIT 1) as image
                        FROM pet p
                        JOIN shelter s ON p.shelterID = s.shelterID
                        WHERE p.status = 'Available' AND p.species = ? AND s.status = 'Active'
                        ORDER BY (p.petSize = ?) DESC, p.petID DESC";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("ss", $rec_species, $rec_size);
            } else {
                $ai_error = "AI model error: " . ($result['error'] ?? "Unknown Error");
                $sql = "SELECT p.* FROM pet p WHERE 1=0"; 
                $stmt = $conn->prepare($sql);
            }
        } else {
            $ai_error = "Could not connect to the AI engine. Please ensure the Python server is running.";
            $sql = "SELECT p.* FROM pet p WHERE 1=0";
            $stmt = $conn->prepare($sql);
        }
    } else {
        $ai_error = "You need to fill out your adoption preferences in your profile before getting an AI suggestion!";
        $sql = "SELECT p.* FROM pet p WHERE 1=0";
        $stmt = $conn->prepare($sql);
    }

} elseif ($currentTab == 'my_requests') {
    $sql = "SELECT ar.*, p.name as petName, p.species, p.breed, s.name as shelterName,
                   (SELECT filePath FROM petphoto pp WHERE pp.petID = p.petID LIMIT 1) as image
            FROM adoptionrequest ar
            JOIN pet p ON ar.petID = p.petID
            JOIN shelter s ON p.shelterID = s.shelterID
            WHERE ar.adopterID = ? AND ar.status IN ('Pending', 'Approved')
            ORDER BY ar.adoptionRequestID DESC";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $adopterID);
} elseif ($currentTab == 'my_appointments') {
    $sql = "SELECT app.*, p.name as petName, p.breed, s.name as shelterName,
                   (SELECT filePath FROM petphoto pp WHERE pp.petID = p.petID LIMIT 1) as image
            FROM appointment app
            JOIN adoptionrequest ar ON app.adoptionRequestID = ar.adoptionRequestID
            JOIN pet p ON ar.petID = p.petID
            JOIN shelter s ON p.shelterID = s.shelterID
            WHERE app.adopterID = ? AND app.status = 'Scheduled'
            ORDER BY app.date ASC, app.time ASC";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $adopterID);
} elseif ($currentTab == 'request_history') {
    $sql = "SELECT ar.*, p.name as petName, p.species, p.breed, s.name as shelterName,
                   (SELECT filePath FROM petphoto pp WHERE pp.petID = p.petID LIMIT 1) as image
            FROM adoptionrequest ar
            JOIN pet p ON ar.petID = p.petID
            JOIN shelter s ON p.shelterID = s.shelterID
            WHERE ar.adopterID = ? AND ar.status IN ('Rejected', 'Cancelled')
            ORDER BY ar.adoptionRequestID DESC";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $adopterID);
} elseif ($currentTab == 'adoption_history') {
    $sql = "SELECT app.*, ar.adoptionRequestID, p.name as petName, p.species, s.name as shelterName,
                   f.feedbackID, f.rating, f.comments,
                   (SELECT filePath FROM petphoto pp WHERE pp.petID = p.petID LIMIT 1) as image
            FROM appointment app
            JOIN adoptionrequest ar ON app.adoptionRequestID = ar.adoptionRequestID
            JOIN pet p ON ar.petID = p.petID
            JOIN shelter s ON p.shelterID = s.shelterID
            LEFT JOIN feedback f ON ar.adoptionRequestID = f.adoptionRequestID
            WHERE app.adopterID = ? AND app.status IN ('Adopted', 'Rejected')
            ORDER BY app.date DESC";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $adopterID);
} else {
    $sql = "SELECT p.*, p.name as petName, s.name as shelterName,
                   (SELECT filePath FROM petphoto pp WHERE pp.petID = p.petID LIMIT 1) as image
            FROM pet p
            JOIN shelter s ON p.shelterID = s.shelterID
            WHERE p.status = 'Available' AND s.status = 'Active'
            ORDER BY p.petID DESC";
    $stmt = $conn->prepare($sql);
}

$stmt->execute();
$dataResult = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?= $lang['dashboard_title'] ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { 
            background-color: #f8f9fa; 
            font-family: 'Inter', sans-serif;
            background-image: url("data:image/svg+xml,%3Csvg width='40' height='40' viewBox='0 0 40 40' xmlns='http://www.w3.org/2000/svg'%3E%3Cpath d='M20 22.5c1.38 0 2.5-1.12 2.5-2.5s-1.12-2.5-2.5-2.5-2.5 1.12-2.5 2.5 1.12 2.5 2.5 2.5zm5-5.5c1.1 0 2-.9 2-2s-.9-2-2-2-2 .9-2 2 .9 2 2 2zm-10 0c1.1 0 2-.9 2-2s-.9-2-2-2-2 .9-2 2 .9 2 2 2zm5 11c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4z' fill='%230d6efd' fill-opacity='0.05' fill-rule='evenodd'/%3E%3C/svg%3E");
            background-attachment: fixed;
        }
        .stat-card { border: 1px solid rgba(0,0,0,0.05); border-radius: 12px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); background: #fff; }
        .custom-nav { border-bottom: 1px solid #dee2e6; margin-bottom: 2rem; }
        .custom-nav .nav-link { color: #6c757d; border: none; font-weight: 500; padding: 1rem 1.2rem; position: relative; transition: 0.3s; background: none; }
        .custom-nav .nav-link:hover { color: #0d6efd; }
        .custom-nav .nav-link.active { color: #0d6efd; font-weight: 600; }
        .custom-nav .nav-link.active::after { content: ""; position: absolute; bottom: 0; left: 0; width: 100%; height: 3px; background-color: #0d6efd; }
        .pet-card { border: 1px solid rgba(0,0,0,0.05); border-radius: 15px; transition: 0.3s; background: #fff; overflow: hidden; position: relative; }
        .pet-card:hover { transform: translateY(-5px); box-shadow: 0 8px 25px rgba(0,0,0,0.1); }
        .pet-img { height: 180px; object-fit: cover; width: 100%; }
        .notif-btn { background: #fff; border: 1px solid #dee2e6; color: #444; width: 40px; height: 40px; display: flex; align-items: center; justify-content: center; border-radius: 50%; position: relative; transition: 0.2s; }
        .notif-badge { position: absolute; top: -2px; right: -2px; padding: 4px 6px; font-size: 10px; border: 2px solid #fff; }
        .ai-banner { background: linear-gradient(135deg, #e0c3fc 0%, #8ec5fc 100%); color: #333; border-radius: 15px; padding: 20px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); }
        .ai-badge { position: absolute; top: 10px; right: 10px; background: rgba(255, 255, 255, 0.9); padding: 5px 10px; border-radius: 20px; font-size: 12px; font-weight: bold; color: #6f42c1; box-shadow: 0 2px 5px rgba(0,0,0,0.1); z-index: 10; }
        .star-filled { color: #ffc107; }
    </style>
</head>
<body>

<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold mb-0"><?= $lang['dashboard_title'] ?></h3>
            <p class="text-muted small"><?= !$isGuest ? $lang['welcome_back'] : $lang['welcome'] ?>, <?= htmlspecialchars($userName) ?></p>
        </div>
        <div class="d-flex align-items-center gap-3">
            
            <div class="dropdown">
                <a href="#" class="btn btn-light border rounded-pill px-3 fw-bold text-decoration-none dropdown-toggle" data-bs-toggle="dropdown">
                    <i class="bi bi-globe me-1"></i> <?= strtoupper($_SESSION['lang']) ?>
                </a>
                <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 mt-2">
    <li><a class="dropdown-item" href="?tab=<?= $currentTab ?>&lang=en">English</a></li>
    <li><a class="dropdown-item" href="?tab=<?= $currentTab ?>&lang=ms">Bahasa Melayu</a></li>
    <li><a class="dropdown-item" href="?tab=<?= $currentTab ?>&lang=zh">中文</a></li> </ul>
                </ul>
            </div>

            <?php if (!$isGuest): ?>
                <a href="notifications.php" class="notif-btn text-decoration-none shadow-sm" title="Notifications">
                    <i class="bi bi-bell"></i>
                    <?php if($unreadCount > 0): ?><span class="badge rounded-pill bg-danger notif-badge"><?= $unreadCount ?></span><?php endif; ?>
                </a>
                <div class="dropdown">
                    <a href="#" class="d-flex align-items-center text-decoration-none dropdown-toggle" data-bs-toggle="dropdown">
                        <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center fw-bold" style="width: 35px; height: 35px;"><?= strtoupper(substr($userName, 0, 1)) ?></div>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end border-0 shadow-lg mt-2">
                        <li><a class="dropdown-item" href="profile.php"><i class="bi bi-person me-2"></i> <?= $lang['my_profile'] ?? 'My Profile' ?></a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item text-danger" href="../public/logout.php"><i class="bi bi-box-arrow-right me-2"></i> <?= $lang['logout'] ?? 'Logout' ?></a></li>
                    </ul>
                </div>
            <?php else: ?>
                <a href="../public/login.php" class="btn btn-primary rounded-pill px-4 fw-bold shadow-sm"><?= $lang['login_to_adopt'] ?></a>
            <?php endif; ?>
        </div>
    </div>

    <div class="row g-4 mb-5 d-flex align-items-stretch">
        <div class="col-md-4">
            <div class="card stat-card p-3 h-100 d-flex flex-column justify-content-between">
                <div><small class="text-muted fw-bold"><?= $lang['available_pets'] ?></small><h2 class="fw-bold mb-0 mt-2"><?= $availablePetsCount ?></h2></div>
            </div>
        </div>
        <?php if (!$isGuest): ?>
        <div class="col-md-4">
            <div class="card stat-card p-3 h-100 d-flex flex-column justify-content-between">
                <div class="d-flex justify-content-between align-items-start">
                    <div><small class="text-muted fw-bold"><?= $lang['active_apps'] ?></small><h2 class="fw-bold mb-0 mt-2"><?= $pendingCount ?></h2></div>
                    <i class="bi bi-file-earmark-text fs-3 text-warning"></i>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <ul class="nav custom-nav">
        <li class="nav-item"><a class="nav-link <?= ($currentTab == 'browse') ? 'active' : '' ?>" href="?tab=browse"><?= $lang['nav_browse'] ?></a></li>
        <li class="nav-item">
            <a class="nav-link <?= ($currentTab == 'pet_suggestion') ? 'active' : '' ?>" href="<?= $isGuest ? '../public/login.php' : '?tab=pet_suggestion' ?>">
                <i class="bi bi-stars text-warning me-1"></i> <?= $lang['nav_suggestions'] ?>
            </a>
        </li>
        <li class="nav-item"><a class="nav-link <?= ($currentTab == 'my_requests') ? 'active' : '' ?>" href="<?= $isGuest ? '../public/login.php' : '?tab=my_requests' ?>"><?= $lang['nav_requests'] ?></a></li>
        <li class="nav-item"><a class="nav-link <?= ($currentTab == 'my_appointments') ? 'active' : '' ?>" href="<?= $isGuest ? '../public/login.php' : '?tab=my_appointments' ?>"><?= $lang['nav_appointments'] ?></a></li>
        <li class="nav-item"><a class="nav-link <?= ($currentTab == 'request_history') ? 'active' : '' ?>" href="<?= $isGuest ? '../public/login.php' : '?tab=request_history' ?>"><?= $lang['nav_req_history'] ?></a></li>
        <li class="nav-item"><a class="nav-link <?= ($currentTab == 'adoption_history') ? 'active' : '' ?>" href="<?= $isGuest ? '../public/login.php' : '?tab=adoption_history' ?>"><?= $lang['nav_adopt_history'] ?></a></li>
    </ul>

    <?php if ($currentTab == 'pet_suggestion'): ?>
        <?php if ($ai_error): ?>
            <div class="alert alert-warning shadow-sm border-0 mb-4"><i class="bi bi-exclamation-triangle-fill me-2"></i><?= $ai_error ?></div>
        <?php elseif ($ai_recommendation): ?>
            <div class="ai-banner mb-4 d-flex align-items-center">
                <i class="bi bi-robot fs-1 me-3 text-dark"></i>
                <div>
                    <h5 class="fw-bold mb-1"><?= $lang['ai_found_match'] ?></h5>
                    <p class="mb-0"><?= $lang['ai_recommend_prefix'] ?> <b><?= htmlspecialchars($ai_recommendation['recommended_size']) ?></b>-<?= $lang['ai_size_suffix'] ?> <b><?= htmlspecialchars($ai_recommendation['recommended_species']) ?></b>.</p>
                </div>
            </div>
        <?php endif; ?>
    <?php endif; ?>

    <div class="row g-4">
        <?php if ($dataResult->num_rows > 0): ?>
            <?php while($row = $dataResult->fetch_assoc()): ?>
                <div class="col-md-4">
                    <div class="card pet-card shadow-sm h-100">
                        <?php if($currentTab == 'pet_suggestion' && isset($ai_recommendation) && isset($row['petSize']) && $row['petSize'] == $ai_recommendation['recommended_size']): ?>
                            <div class="ai-badge"><i class="bi bi-stars"></i> <?= $lang['top_match'] ?></div>
                        <?php endif; ?>

                        <?php $img = !empty($row['image']) ? "../uploads/pets/".$row['image'] : "https://via.placeholder.com/300x200?text=No+Photo"; ?>
                        <img src="<?= $img ?>" class="pet-img" alt="Pet">
                        
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <h5 class="fw-bold mb-0"><?= htmlspecialchars($row['petName'] ?? $row['name']) ?></h5>
                                <?php if(isset($row['status'])): ?>
                                    <?php 
                                        $badgeClass = 'bg-primary';
                                        if($row['status'] == 'Adopted') $badgeClass = 'bg-success';
                                        if($row['status'] == 'Rejected') $badgeClass = 'bg-danger';
                                    ?>
                                    <span class="badge <?= $badgeClass ?> bg-opacity-10 text-<?= str_replace('bg-', '', $badgeClass) ?> rounded-pill px-3"><?= $row['status'] ?></span>
                                <?php endif; ?>
                            </div>
                            <p class="text-muted small mb-2"><i class="bi bi-geo-alt text-danger me-1"></i> <?= htmlspecialchars($row['shelterName']) ?></p>
                            
                            <p class="text-muted small mb-3">
                                <strong><?= $lang['species'] ?>:</strong> <?= htmlspecialchars($row['species'] ?? '') ?> <br>
                                <strong><?= $lang['breed'] ?>:</strong> <?= htmlspecialchars($row['breed'] ?? '') ?> <br>
                                <strong><?= $lang['size'] ?>:</strong> <?= htmlspecialchars($row['petSize'] ?? 'Not Specified') ?>
                            </p>
                            
                            <?php if ($isGuest): ?>
                                <a href="../public/login.php" class="btn btn-outline-primary w-100 rounded-pill fw-bold"><?= $lang['login_to_view'] ?></a>
                            <?php else: ?>
                                <?php if($currentTab == 'my_appointments'): ?>
                                    <div class="p-2 bg-light rounded-3 mb-3 small fw-bold text-center">
                                        <i class="bi bi-calendar-event me-2"></i><?= date('d M Y', strtotime($row['date'])) ?> &bull; <?= date('h:i A', strtotime($row['time'])) ?>
                                    </div>

                                <?php elseif($currentTab == 'browse' || $currentTab == 'pet_suggestion'): ?>
                                    <a href="view_pet.php?id=<?= $row['petID'] ?>" class="btn btn-outline-primary w-100 rounded-pill fw-bold"><?= $lang['btn_view_details'] ?></a>
                                
                                <?php elseif($currentTab == 'my_requests' && $row['status'] == 'Approved'): ?>
                                    <a href="book_appointment.php?req_id=<?= $row['adoptionRequestID'] ?>" class="btn btn-primary w-100 rounded-pill fw-bold"><?= $lang['btn_book_visit'] ?></a>
                                
                                <?php elseif($currentTab == 'adoption_history'): ?>
                                    <?php if($row['status'] == 'Adopted'): ?>
                                        <?php if(!empty($row['feedbackID'])): ?>
                                            <div class="mt-2 p-2 bg-light rounded shadow-sm border">
                                                <div class="mb-1 text-warning">
                                                    <?php for($i=1; $i<=5; $i++): ?>
                                                        <i class="bi bi-star<?= ($i <= $row['rating']) ? '-fill' : '' ?>"></i>
                                                    <?php endfor; ?>
                                                </div>
                                                <p class="small text-muted mb-0 italic">"<?= htmlspecialchars($row['comments']) ?>"</p>
                                            </div>
                                        <?php else: ?>
                                            <a href="give_feedback.php?req_id=<?= $row['adoptionRequestID'] ?>" class="btn btn-warning w-100 rounded-pill fw-bold"><?= $lang['btn_rate'] ?></a>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <p class="text-muted small italic text-center mb-0"><?= $lang['visit_completed'] ?> <?= date('d M Y', strtotime($row['date'])) ?></p>
                                    <?php endif; ?>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="col-12 text-center py-5 text-muted">
                <i class="bi bi-inbox fs-1 opacity-25 d-block mb-3"></i>
                <p><?= $lang['no_records'] ?></p>
            </div>
        <?php endif; ?>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>