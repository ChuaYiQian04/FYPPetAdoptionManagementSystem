<?php
include "../config/db.php";

$response = [
    'emailExists' => false,
    'invalidEmail' => false,
    'invalidPhone' => false,
    'invalidName' => false
];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = trim($_POST['email'] ?? '');
    $contact = trim($_POST['contact'] ?? '');
    $name = trim($_POST['name'] ?? '');

    if (!empty($email)) {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $response['invalidEmail'] = true;
        } else {
            $stmt = $conn->prepare("SELECT userID FROM user WHERE email = ?");
            $stmt->bind_param("s", $email);
            $stmt->execute();
            if ($stmt->get_result()->num_rows > 0) {
                $response['emailExists'] = true;
            }
        }
    }

    if (!empty($contact) && !preg_match("/^01[0-9]{1}-[0-9]{7,8}$/", $contact)) {
        $response['invalidPhone'] = true;
    }

    if (!empty($name) && !preg_match("/^[a-zA-Z\s]+$/", $name)) {
        $response['invalidName'] = true;
    }
}

header('Content-Type: application/json');
echo json_encode($response);