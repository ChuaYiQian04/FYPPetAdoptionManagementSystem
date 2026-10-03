<?php
require_once "../libs/dompdf/autoload.inc.php"; //
use Dompdf\Dompdf;
use Dompdf\Options;

session_start();
include "../config/db.php";

// 1. SECURITY
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'shelteradmin') {
    die("Unauthorized.");
}

$adminID = $_SESSION['user']['userID'];
$adminName = $_SESSION['user']['name'];

// Get Shelter ID
$res = $conn->query("SELECT shelterID FROM staff WHERE userID = $adminID");
$shelterID = $res->fetch_assoc()['shelterID'];

// 2. FETCH DATA
$shelter = $conn->query("SELECT * FROM shelter WHERE shelterID = $shelterID")->fetch_assoc();
$staffData = $conn->query("
    SELECT u.name, u.email, s.position, 
    (SELECT COUNT(*) FROM adoptionrequest ar WHERE ar.staffID = s.staffID AND ar.status = 'Completed') as adoptions
    FROM staff s 
    JOIN user u ON s.userID = u.userID 
    WHERE s.shelterID = $shelterID AND u.role = 'shelterstaff'
");

// 3. HTML FOR PDF
$html = '
<style>
    body { font-family: sans-serif; color: #333; }
    .header { text-align: center; border-bottom: 2px solid #444; margin-bottom: 20px; }
    .table { width: 100%; border-collapse: collapse; margin-top: 10px; }
    .table th, .table td { border: 1px solid #ddd; padding: 10px; text-align: left; font-size: 12px; }
    .table th { background-color: #f2f2f2; }
</style>
<div class="header">
    <h2>' . htmlspecialchars($shelter['name']) . ' Management Report</h2>
    <p>Admin: ' . htmlspecialchars($adminName) . ' | Generated: ' . date("d M Y") . '</p>
</div>
<h4>Staff Performance Summary</h4>
<table class="table">
    <thead>
        <tr>
            <th>Employee Name</th>
            <th>Email</th>
            <th>Position</th>
            <th>Completed Adoptions</th>
        </tr>
    </thead>
    <tbody>';

while($row = $staffData->fetch_assoc()) {
    $html .= '<tr>
        <td>' . htmlspecialchars($row['name']) . '</td>
        <td>' . htmlspecialchars($row['email']) . '</td>
        <td>' . htmlspecialchars($row['position']) . '</td>
        <td>' . $row['adoptions'] . '</td>
    </tr>';
}

$html .= '</tbody></table>';

// 4. RENDER PDF
$dompdf = new Dompdf();
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();
$dompdf->stream("Shelter_Admin_Report.pdf", ["Attachment" => false]);