<?php
session_start();
include "../config/db.php";

// 1. SECURITY: Check if user is Shelter Admin
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'shelteradmin') {
    header("Location: ../public/login.php");
    exit();
}

// 2. CHECK INPUTS
if (!isset($_GET['id']) || !isset($_GET['current'])) {
    header("Location: shelter_staff.php");
    exit();
}

$targetUserID = intval($_GET['id']);
$currentStatus = $_GET['current'];
$adminID = $_SESSION['user']['userID'];

$newStatus = ($currentStatus === 'Active') ? 'Banned' : 'Active';

// 3. GET ADMIN'S SHELTER ID
$shelterQuery = $conn->prepare("SELECT shelterID FROM staff WHERE userID = ?");
$shelterQuery->bind_param("i", $adminID);
$shelterQuery->execute();
$shelterResult = $shelterQuery->get_result();

if ($shelterResult->num_rows === 0) {
    die("Error: You must be assigned to a shelter to manage staff.");
}
$currentShelterID = $shelterResult->fetch_assoc()['shelterID'];

// 4. VERIFY TARGET USER AND GET STAFF ID
$verifyQuery = $conn->prepare("
    SELECT s.staffID 
    FROM user u 
    JOIN staff s ON u.userID = s.userID 
    WHERE u.userID = ? AND s.shelterID = ? AND u.role = 'shelterstaff'
");
$verifyQuery->bind_param("ii", $targetUserID, $currentShelterID);
$verifyQuery->execute();
$vResult = $verifyQuery->get_result();

if ($vResult->num_rows === 0) {
    die("Error: Staff member not found or does not belong to your shelter.");
}
$targetStaffID = $vResult->fetch_assoc()['staffID'];

if ($newStatus === 'Banned') {
    $activeRequestCheck = $conn->prepare("
        SELECT COUNT(*) as active_count 
        FROM adoptionrequest 
        WHERE staffID = ? 
        AND status NOT IN ('Completed', 'Rejected', 'Cancelled')
    ");
    $activeRequestCheck->bind_param("i", $targetStaffID);
    $activeRequestCheck->execute();
    $activeRequests = $activeRequestCheck->get_result()->fetch_assoc()['active_count'];

    $activeApptCheck = $conn->prepare("
        SELECT COUNT(*) as active_count 
        FROM appointment 
        WHERE staffID = ? 
        AND status NOT IN ('Completed', 'Rejected', 'Cancelled', 'Adopted')
    ");
    $activeApptCheck->bind_param("i", $targetStaffID);
    $activeApptCheck->execute();
    $activeAppts = $activeApptCheck->get_result()->fetch_assoc()['active_count'];

    if ($activeRequests > 0 || $activeAppts > 0) {
        header("Location: shelter_staff.php?msg=cannot_deactivate&req=$activeRequests&appt=$activeAppts");
        exit();
    }
}

// 5. START TRANSACTION FOR STATUS UPDATE
$conn->begin_transaction();

try {
    $updateStatus = $conn->prepare("UPDATE user SET status = ? WHERE userID = ?");
    $updateStatus->bind_param("si", $newStatus, $targetUserID);
    $updateStatus->execute();

    $conn->commit();
    header("Location: shelter_staff.php?msg=status_changed");
    exit();

} catch (Exception $e) {
    $conn->rollback();
    die("Error during status transition: " . $e->getMessage());
}
?>