<?php
require_once "../libs/dompdf/autoload.inc.php";
use Dompdf\Dompdf;
use Dompdf\Options;

require_once "../config/role.php"; 
requireRole(['superadmin']); 
include "../config/db.php";

$totalPets = $conn->query("SELECT COUNT(*) as c FROM pet")->fetch_assoc()['c'];
$totalShelters = $conn->query("SELECT COUNT(*) as c FROM shelter")->fetch_assoc()['c'];
$totalAdmins = $conn->query("SELECT COUNT(*) as c FROM user WHERE role='shelteradmin'")->fetch_assoc()['c'];

$shelterReport = $conn->query("
    SELECT s.name, s.contact, s.status, s.operatingTime, u.name as adminName 
    FROM shelter s
    LEFT JOIN staff st ON s.shelterID = st.shelterID AND st.position = 'Manager'
    LEFT JOIN user u ON st.userID = u.userID
    ORDER BY s.name ASC
");

$html = '
<!DOCTYPE html>
<html>
<head>
    <style>
        body { font-family: sans-serif; color: #333; line-height: 1.5; }
        .header { text-align: center; border-bottom: 2px solid #444; padding-bottom: 10px; margin-bottom: 20px; }
        .title { font-size: 24px; font-weight: bold; text-transform: uppercase; }
        .meta { font-size: 12px; color: #666; }
        .stats-container { margin-bottom: 30px; width: 100%; }
        .stat-box { width: 30%; display: inline-block; background: #f8f9fa; padding: 15px; border-radius: 8px; text-align: center; border: 1px solid #ddd; }
        .table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        .table th, .table td { border: 1px solid #ddd; padding: 10px; text-align: left; font-size: 11px; }
        .table th { background-color: #f2f2f2; font-weight: bold; }
        .status-active { color: green; font-weight: bold; }
        .footer { position: fixed; bottom: 0; width: 100%; text-align: center; font-size: 10px; color: #999; }
    </style>
</head>
<body>
    <div class="header">
        <div class="title">System Management Report</div>
        <div class="meta">Generated on: ' . date("d M Y, h:i A") . ' | Authorized: Superadmin</div>
    </div>


    <h4>Shelter Administration Directory</h4>
    <table class="table">
        <thead>
            <tr>
                <th>Shelter Name</th>
                <th>Primary Admin</th>
                <th>Contact</th>
                <th>Hours</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>';

while($row = $shelterReport->fetch_assoc()) {
    $statusClass = ($row['status'] == 'Active') ? 'status-active' : '';
    $html .= '
        <tr>
            <td>' . htmlspecialchars($row['name']) . '</td>
            <td>' . ($row['adminName'] ?? 'Unassigned') . '</td>
            <td>' . $row['contact'] . '</td>
            <td>' . $row['operatingTime'] . '</td>
            <td class="' . $statusClass . '">' . $row['status'] . '</td>
        </tr>';
}

$html .= '
        </tbody>
    </table>
    <div class="footer">Confidential System Document - Page 1</div>
</body>
</html>';

// 3. INITIALIZE DOMPDF
$options = new Options();
$options->set('isRemoteEnabled', true);
$dompdf = new Dompdf($options);

$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();

// 4. OUTPUT TO BROWSER
$dompdf->stream("Shelter_Management_Report_" . date('Ymd') . ".pdf", ["Attachment" => false]);
?>