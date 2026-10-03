<?php
require_once "../libs/dompdf/autoload.inc.php"; 
use Dompdf\Dompdf;
use Dompdf\Options;

session_start();
include "../config/db.php";

// 1. SECURITY: Shelter Staff Only
if (!isset($_SESSION['user']) || strtolower($_SESSION['user']['role']) !== 'shelterstaff') {
    die("Access Denied.");
}

$userID = $_SESSION['user']['userID'];
$staffName = $_SESSION['user']['name'];

// 2. FETCH STAFF & SHELTER CONTEXT
$staffQuery = $conn->prepare("
    SELECT s.staffID, s.shelterID, sh.name as shelterName 
    FROM staff s 
    JOIN shelter sh ON s.shelterID = sh.shelterID 
    WHERE s.userID = ?
");
$staffQuery->bind_param("i", $userID);
$staffQuery->execute();
$staffContext = $staffQuery->get_result()->fetch_assoc();
$staffID = $staffContext['staffID'];
$shelterID = $staffContext['shelterID'];
$shelterName = $staffContext['shelterName'];

// 3. FETCH DETAILED DATA

// A. Adoption Requests (Date removed from display logic later)
$reqs = $conn->query("
    SELECT ar.adoptionRequestID, p.name as petName, u.name as adopterName, ar.status
    FROM adoptionrequest ar
    JOIN pet p ON ar.petID = p.petID
    JOIN adopter ad ON ar.adopterID = ad.adopterID
    JOIN user u ON ad.userID = u.userID
    WHERE ar.staffID = $staffID AND ar.status != 'Completed'
    ORDER BY ar.adoptionRequestID DESC
");

// B. Upcoming Appointments
$appts = $conn->query("
    SELECT a.date, a.time, p.name as petName, u.name as adopterName, a.status
    FROM appointment a
    JOIN adoptionrequest ar ON a.adoptionRequestID = ar.adoptionRequestID
    JOIN pet p ON ar.petID = p.petID
    JOIN adopter ad ON a.adopterID = ad.adopterID
    JOIN user u ON ad.userID = u.userID
    WHERE a.staffID = $staffID AND a.date >= CURDATE()
    ORDER BY a.date ASC, a.time ASC
");

// C. Pet Inventory
$pets = $conn->query("
    SELECT name, species, breed, status 
    FROM pet 
    WHERE shelterID = $shelterID AND status != 'Adopted'
    ORDER BY species, name ASC
");

// 4. CONSTRUCT PDF HTML
$html = '
<html>
<head>
    <style>
        body { font-family: "Helvetica", sans-serif; color: #333; font-size: 11px; }
        .header { text-align: center; border-bottom: 2px solid #198754; padding-bottom: 10px; margin-bottom: 20px; }
        .section-title { background: #f8f9fa; padding: 6px; font-weight: bold; margin-top: 15px; border-left: 4px solid #198754; font-size: 13px; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th, td { border: 1px solid #eee; padding: 8px; text-align: left; }
        th { background: #f4f4f4; font-size: 9px; text-transform: uppercase; }
        .no-record { text-align: center; color: #999; font-style: italic; }
        .footer { position: fixed; bottom: 0; width: 100%; text-align: center; font-size: 9px; color: #999; }
    </style>
</head>
<body>
    <div class="header">
        <h2 style="margin:0; color:#198754;">' . htmlspecialchars($shelterName) . '</h2>
        <p style="margin:5px 0;">Staff Operations Report: ' . htmlspecialchars($staffName) . '</p>
        <p style="font-size: 10px; color: #666;">Generated: ' . date("d M Y, h:i A") . '</p>
    </div>

    <div class="section-title">Active Adoption Requests</div>
    <table>
        <thead><tr><th>Req ID</th><th>Pet Name</th><th>Adopter Name</th><th>Status</th></tr></thead>
        <tbody>';
        if ($reqs->num_rows > 0) {
            while($r = $reqs->fetch_assoc()) {
                $html .= '<tr><td>#'.$r['adoptionRequestID'].'</td><td>'.$r['petName'].'</td><td>'.$r['adopterName'].'</td><td>'.$r['status'].'</td></tr>';
            }
        } else {
            $html .= '<tr><td colspan="4" class="no-record">No active adoption requests found.</td></tr>';
        }
$html .= '</tbody></table>

    <div class="section-title">Upcoming Appointments</div>
    <table>
        <thead><tr><th>Date</th><th>Time</th><th>Pet</th><th>Adopter</th><th>Status</th></tr></thead>
        <tbody>';
        if ($appts->num_rows > 0) {
            while($a = $appts->fetch_assoc()) {
                $html .= '<tr><td>'.$a['date'].'</td><td>'.$a['time'].'</td><td>'.$a['petName'].'</td><td>'.$a['adopterName'].'</td><td>'.$a['status'].'</td></tr>';
            }
        } else {
            $html .= '<tr><td colspan="5" class="no-record">No upcoming appointments scheduled.</td></tr>';
        }
$html .= '</tbody></table>

    <div class="section-title">Shelter Pet Inventory</div>
    <table>
        <thead><tr><th>Pet Name</th><th>Species</th><th>Breed</th><th>Current Status</th></tr></thead>
        <tbody>';
        if ($pets->num_rows > 0) {
            while($p = $pets->fetch_assoc()) {
                $html .= '<tr><td>'.$p['name'].'</td><td>'.$p['species'].'</td><td>'.$p['breed'].'</td><td>'.$p['status'].'</td></tr>';
            }
        } else {
            $html .= '<tr><td colspan="4" class="no-record">No pets currently in inventory.</td></tr>';
        }
$html .= '</tbody></table>

    <div class="footer">Confidential Staff Document - Page 1</div>
</body>
</html>';

$dompdf = new Dompdf();
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();
$dompdf->stream("Staff_Full_Report.pdf", ["Attachment" => false]);