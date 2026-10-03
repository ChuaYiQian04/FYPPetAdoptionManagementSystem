<?php
include "../config/db.php";

$response = [
    'nameExists' => false, 
    'invalidTime' => false, 
    'invalidPhone' => false,
    'addressEmpty' => false
];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = trim($_POST['name'] ?? '');
    $operatingTime = trim($_POST['operatingTime'] ?? '');
    $contact = trim($_POST['contact'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $shelterID = isset($_POST['shelterID']) ? intval($_POST['shelterID']) : 0;

    // 1. Name Uniqueness (Excluding current ID for edits)
    if (!empty($name)) {
        $sql = "SELECT shelterID FROM shelter WHERE name = ? AND shelterID != ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("si", $name, $shelterID);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $response['nameExists'] = true;
        }
    }

    // 2. Address Empty Check
    if (empty($address)) {
        $response['addressEmpty'] = true;
    }

    // 3. Operating Time Regex (9AM - 6PM)
    $timePattern = "/^(\d{1,2}(:\d{2})?\s?(AM|PM))\s?-\s?(\d{1,2}(:\d{2})?\s?(AM|PM))$/i";
    if (!empty($operatingTime) && !preg_match($timePattern, $operatingTime)) {
        $response['invalidTime'] = true;
    }

    // 4. Phone Validation (01x-xxxxxxx)
    $phonePattern = "/^01[0-9]{1}-[0-9]{7,8}$/";
    if (!empty($contact) && !preg_match($phonePattern, $contact)) {
        $response['invalidPhone'] = true;
    }
}

header('Content-Type: application/json');
echo json_encode($response);