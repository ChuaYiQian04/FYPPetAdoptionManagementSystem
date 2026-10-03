<?php
session_start();
include "../config/db.php";
include "../config/lang_core.php";

if (!isset($_SESSION['user']) || strtolower($_SESSION['user']['role']) !== 'adopter') {
    header("Location: ../public/login.php");
    exit();
}

$userID = $_SESSION['user']['userID'];

if (isset($_GET['action'])) {
    if ($_GET['action'] == 'read_single' && isset($_GET['id'])) {
        $notifID = intval($_GET['id']);
        $updateStmt = $conn->prepare("UPDATE notification SET isRead = 1 WHERE notificationID = ? AND userID = ?");
        $updateStmt->bind_param("ii", $notifID, $userID);
        $updateStmt->execute();
        
        header("Location: notifications.php");
        exit();
    } elseif ($_GET['action'] == 'read_all') {
        $updateAllStmt = $conn->prepare("UPDATE notification SET isRead = 1 WHERE userID = ? AND isRead = 0");
        $updateAllStmt->bind_param("i", $userID);
        $updateAllStmt->execute();
        
        header("Location: notifications.php");
        exit();
    }
}

$notifQuery = $conn->prepare("SELECT * FROM notification WHERE userID = ? ORDER BY notificationID DESC");
$notifQuery->bind_param("i", $userID);
$notifQuery->execute();
$notifs = $notifQuery->get_result();

$unreadQuery = $conn->prepare("SELECT COUNT(*) as count FROM notification WHERE userID = ? AND isRead = 0");
$unreadQuery->bind_param("i", $userID);
$unreadQuery->execute();
$unreadCount = $unreadQuery->get_result()->fetch_assoc()['count'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $lang['page_title_notif'] ?? 'My Notifications' ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { 
            background-color: #f8f9fa; 
            font-family: 'Inter', sans-serif;
            background-image: url("data:image/svg+xml,%3Csvg width='40' height='40' viewBox='0 0 40 40' xmlns='http://www.w3.org/2000/svg'%3E%3Cpath d='M20 22.5c1.38 0 2.5-1.12 2.5-2.5s-1.12-2.5-2.5-2.5-2.5 1.12-2.5 2.5 1.12 2.5 2.5 2.5zm5-5.5c1.1 0 2-.9 2-2s-.9-2-2-2-2 .9-2 2 .9 2 2 2zm-10 0c1.1 0 2-.9 2-2s-.9-2-2-2-2 .9-2 2 .9 2 2 2zm5 11c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4z' fill='%230d6efd' fill-opacity='0.05' fill-rule='evenodd'/%3E%3C/svg%3E");
            background-attachment: fixed;
        }
        .back-btn { font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; padding: 8px 16px; background: #fff; border: 1px solid #dee2e6; border-radius: 8px; color: #495057; transition: 0.2s; }
        .back-btn:hover { background: #f8f9fa; color: #0d6efd; border-color: #0d6efd; }
        
        .notif-card { border: none; border-radius: 16px; transition: 0.3s; margin-bottom: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.03); }
        .notif-card:hover { transform: translateY(-2px); box-shadow: 0 8px 20px rgba(0,0,0,0.08); }
        .unread { border-left: 5px solid #0d6efd !important; background-color: #fff; }
        .read { background-color: #f8f9fa; border: 1px solid #e4e4e7; opacity: 0.85; }
        
        .icon-circle { width: 45px; height: 45px; display: flex; align-items: center; justify-content: center; border-radius: 50%; flex-shrink: 0; }
    </style>
</head>
<body>

<div class="container py-5" style="max-width: 800px;">
    
    <div class="d-flex justify-content-between align-items-center mb-4">
        <a href="dashboard.php" class="back-btn shadow-sm"><i class="bi bi-arrow-left me-2"></i> <?= $lang['back_to_dashboard'] ?? 'Dashboard' ?></a>
        
        <div class="dropdown">
            <a href="#" class="btn btn-light border rounded-pill px-3 fw-bold text-decoration-none dropdown-toggle btn-sm shadow-sm" data-bs-toggle="dropdown">
                <i class="bi bi-globe me-1"></i> <?= strtoupper($_SESSION['lang']) ?>
            </a>
            <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 mt-2">
                <li><a class="dropdown-item" href="?lang=en">English</a></li>
                <li><a class="dropdown-item" href="?lang=ms">Bahasa Melayu</a></li>
                <li><a class="dropdown-item" href="?lang=zh">中文</a></li> </ul>
            </ul>
        </div>
    </div>

    <div class="d-flex justify-content-between align-items-end mb-4">
        <div>
            <h3 class="fw-bold mb-1 text-dark"><?= $lang['notif_header'] ?? 'Notifications' ?></h3>
            <p class="text-muted small mb-0"><?= $lang['notif_subtitle'] ?? 'Stay updated on your adoption requests and appointments.' ?></p>
        </div>
        <?php if($unreadCount > 0): ?>
            <a href="?action=read_all" class="btn btn-primary btn-sm rounded-pill px-3 fw-bold shadow-sm">
                <i class="bi bi-check-all me-1"></i> <?= $lang['btn_mark_all'] ?? 'Mark All as Read' ?>
            </a>
        <?php endif; ?>
    </div>

    <div class="list-group rounded-4 border-0">
        <?php if($notifs->num_rows > 0): ?>
            <?php while($row = $notifs->fetch_assoc()): ?>
                <?php 
                    $iconClass = "bi-bell-fill";
                    $bgClass = "bg-primary";
                    if (stripos($row['title'], 'Approved') !== false || stripos($row['title'], 'Success') !== false) {
                        $iconClass = "bi-check-circle-fill"; $bgClass = "bg-success";
                    } elseif (stripos($row['title'], 'Rejected') !== false || stripos($row['title'], 'Cancelled') !== false) {
                        $iconClass = "bi-x-circle-fill"; $bgClass = "bg-danger";
                    } elseif (stripos($row['title'], 'Appointment') !== false) {
                        $iconClass = "bi-calendar-event-fill"; $bgClass = "bg-warning text-dark";
                    }
                ?>
                <div class="list-group-item p-4 <?= $row['isRead'] ? 'read' : 'unread' ?> notif-card">
                    <div class="d-flex align-items-start">
                        <div class="icon-circle <?= $bgClass ?> bg-opacity-10 text-<?= str_replace(['bg-', ' text-dark'], '', $bgClass) ?> me-3">
                            <i class="bi <?= $iconClass ?> fs-5"></i>
                        </div>
                        <div class="flex-grow-1">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <h6 class="fw-bold mb-0 text-dark"><?= htmlspecialchars($row['title']) ?></h6>
                                <?php if(!$row['isRead']): ?>
                                    <a href="?action=read_single&id=<?= $row['notificationID'] ?>" class="btn btn-sm btn-light border rounded-circle" title="Mark as read">
                                        <i class="bi bi-check2 text-primary"></i>
                                    </a>
                                <?php endif; ?>
                            </div>
                            <p class="mb-0 text-muted small lh-lg"><?= htmlspecialchars($row['message']) ?></p>
                            
                            <?php if(isset($row['createdAt'])): ?>
                                <small class="text-black-50" style="font-size: 0.7rem; mt-2 d-block">
                                    <i class="bi bi-clock me-1"></i> <?= date('d M Y, h:i A', strtotime($row['createdAt'])) ?>
                                </small>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="text-center py-5 mt-4">
                <div class="bg-white border rounded-circle d-inline-flex p-4 mb-3 shadow-sm">
                    <i class="bi bi-bell-slash fs-1 text-muted opacity-50"></i>
                </div>
                <h5 class="fw-bold text-dark"><?= $lang['no_notifs'] ?? 'All caught up!' ?></h5>
                <p class="text-muted small"><?= $lang['no_notifs_desc'] ?? "You don't have any notifications right now." ?></p>
            </div>
        <?php endif; ?>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>