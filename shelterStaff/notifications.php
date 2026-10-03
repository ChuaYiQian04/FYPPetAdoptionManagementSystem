<?php
session_start();
include "../config/db.php";

if (!isset($_SESSION['user']) || strtolower($_SESSION['user']['role']) !== 'shelterstaff') {
    header("Location: ../public/login.php");
    exit();
}

$uID = $_SESSION['user']['userID'];

// 1. Mark Single Notification as Read
if (isset($_GET['action']) && $_GET['action'] == 'read_single' && isset($_GET['id'])) {
    $notifID = intval($_GET['id']);
    $update = $conn->prepare("UPDATE notification SET isRead = 1 WHERE notificationID = ? AND userID = ?");
    $update->bind_param("ii", $notifID, $uID);
    $update->execute();
    header("Location: notifications.php");
    exit();
}

// 2. Mark All as Read
if (isset($_GET['action']) && $_GET['action'] == 'readall') {
    $update = $conn->prepare("UPDATE notification SET isRead = 1 WHERE userID = ?");
    $update->bind_param("i", $uID);
    $update->execute();
    header("Location: notifications.php");
    exit();
}

// Fetch notifications
$notifQuery = $conn->prepare("SELECT * FROM notification WHERE userID = ? ORDER BY notificationID DESC");
$notifQuery->bind_param("i", $uID);
$notifQuery->execute();
$notifications = $notifQuery->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Notifications | Staff Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        .notif-item { transition: background 0.2s; border-left: 4px solid transparent; }
        .notif-unread { background-color: #fff; border-left-color: #198754 !important; }
        .notif-read { background-color: #f8f9fa; opacity: 0.8; }
        .btn-read { color: #198754; border-color: #198754; }
        .btn-read:hover { background-color: #198754; color: #fff; }
    </style>
</head>
<body class="bg-light">

<div class="d-flex">
    <?php include "sidebar.php"; ?>

    <div class="flex-grow-1 p-4 p-lg-5" style="height: 100vh; overflow-y: auto;">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h4 class="fw-bold mb-1">Notifications</h4>
                <p class="text-muted mb-0">Manage your alerts and updates.</p>
            </div>
            <?php if($notifications->num_rows > 0): ?>
                <a href="?action=readall" class="btn btn-success btn-sm fw-bold rounded-pill px-3 shadow-sm">
                    Mark all as read
                </a>
            <?php endif; ?>
        </div>

        <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
            <div class="list-group list-group-flush">
                <?php if ($notifications->num_rows > 0): ?>
                    <?php while($row = $notifications->fetch_assoc()): ?>
                        <div class="list-group-item p-4 border-0 border-bottom notif-item <?= $row['isRead'] ? 'notif-read' : 'notif-unread' ?>">
                            <div class="d-flex justify-content-between align-items-center">
                                <div class="me-3">
                                    <h6 class="fw-bold mb-1 <?= $row['isRead'] ? 'text-secondary' : 'text-dark' ?>">
                                        <?= htmlspecialchars($row['title']) ?> 
                                        <span class="badge bg-light text-dark fw-normal border ms-2 small"><?= htmlspecialchars($row['type']) ?></span>
                                    </h6>
                                    <p class="mb-0 text-muted small"><?= htmlspecialchars($row['message']) ?></p>
                                </div>
                                
                                <div class="flex-shrink-0">
                                    <?php if(!$row['isRead']): ?>
                                        <a href="?action=read_single&id=<?= $row['notificationID'] ?>" 
                                           class="btn btn-sm btn-outline-success rounded-circle" 
                                           title="Mark as read">
                                            <i class="bi bi-check-lg"></i>
                                        </a>
                                    <?php else: ?>
                                        <span class="text-muted small"><i class="bi bi-check2-all"></i> Read</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="p-5 text-center text-muted">
                        <i class="bi bi-bell-slash fs-1 d-block mb-3 opacity-25"></i>
                        <h5 class="fw-bold">No notifications found</h5>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>