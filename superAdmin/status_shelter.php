<?php
require_once "../config/role.php";
requireRole(['superadmin']);
include "../config/db.php";

if (isset($_GET['id']) && isset($_GET['current'])) {
    $id = intval($_GET['id']);
    $currentStatus = trim($_GET['current']);
    
    if (strtolower($currentStatus) === 'active') {
        
        // Check 1: Are there any Pending or Approved adoption requests?
        $reqQuery = $conn->prepare("
            SELECT COUNT(*) as active_reqs
            FROM adoptionrequest ar
            JOIN pet p ON ar.petID = p.petID
            WHERE p.shelterID = ? AND ar.status IN ('Pending', 'Approved')
        ");
        $reqQuery->bind_param("i", $id);
        $reqQuery->execute();
        $reqResult = $reqQuery->get_result()->fetch_assoc();

        // Check 2: Are there any Scheduled appointments?
        $appQuery = $conn->prepare("
            SELECT COUNT(*) as active_apps
            FROM appointment app
            JOIN adoptionrequest ar ON app.adoptionRequestID = ar.adoptionRequestID
            JOIN pet p ON ar.petID = p.petID
            WHERE p.shelterID = ? AND app.status = 'Scheduled'
        ");
        $appQuery->bind_param("i", $id);
        $appQuery->execute();
        $appResult = $appQuery->get_result()->fetch_assoc();

        if ($reqResult['active_reqs'] > 0 || $appResult['active_apps'] > 0) {
            header("Location: shelter.php?error=has_active_requests");
            exit();
        }

        $newStatus = 'Inactive';
        $msg = 'deactivated'; 
        
    } else {
        $newStatus = 'Active';
        $msg = 'activated';   
    }
    
    $stmt = $conn->prepare("UPDATE shelter SET status = ? WHERE shelterID = ?");
    $stmt->bind_param("si", $newStatus, $id);
    
    if ($stmt->execute()) {
        header("Location: shelter.php?msg=" . $msg);
    } else {
        echo "Error updating status: " . $conn->error;
    }
    exit();
}
?>