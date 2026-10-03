<?php
include "../config/db.php";

if (isset($_POST['date']) && isset($_POST['staffID'])) {
    $date = $_POST['date'];
    $staffID = intval($_POST['staffID']);

    $stmt = $conn->prepare("SELECT time FROM appointment WHERE staffID = ? AND date = ? AND status IN ('Scheduled', 'Adopted')");
    $stmt->bind_param("is", $staffID, $date);
    $stmt->execute();
    $result = $stmt->get_result();

    $bookedTimes = [];
    while ($row = $result->fetch_assoc()) {
        $bookedTimes[] = $row['time'];
    }

    echo json_encode($bookedTimes);
}
?>