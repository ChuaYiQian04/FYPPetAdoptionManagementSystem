<?php
session_start();
include "../config/db.php";

if (!isset($_SESSION['user']) || strtolower($_SESSION['user']['role']) !== 'shelterstaff') {
    exit(json_encode([]));
}

$userID = $_SESSION['user']['userID'];

// Fetch staff ID
$staffQuery = $conn->prepare("SELECT staffID FROM staff WHERE userID = ?");
$staffQuery->bind_param("i", $userID);
$staffQuery->execute();
$staffID = $staffQuery->get_result()->fetch_assoc()['staffID'];

// Filter for 'Scheduled' only
$query = "
    SELECT app.appointmentID, p.name as petName, u.name as adopterName, app.date, app.time
    FROM appointment app
    JOIN adoptionrequest ar ON app.adoptionRequestID = ar.adoptionRequestID
    JOIN pet p ON ar.petID = p.petID
    JOIN adopter a ON app.adopterID = a.adopterID
    JOIN user u ON a.userID = u.userID
    WHERE app.staffID = ? AND app.status = 'Scheduled'
";

$stmt = $conn->prepare($query);
$stmt->bind_param("i", $staffID);
$stmt->execute();
$result = $stmt->get_result();

$events = [];
while($row = $result->fetch_assoc()) {
    $events[] = [
        'id'    => $row['appointmentID'],
        'title' => "Visit: " . $row['petName'] . " w/ " . $row['adopterName'],
        'start' => $row['date'] . 'T' . $row['time'],
        'color' => '#198754',
        'allDay' => false
    ];
}

echo json_encode($events);