<?php
include_once __DIR__ . "/session.php";

function requireRole($roles = []) {
    if (!isset($_SESSION['user'])) {
        header("Location: /public/login.php");
        exit();
    }

    $userRole = $_SESSION['user']['role'];

    if (!in_array($userRole, $roles)) {
        header("Location: /public/login.php");
        exit();
    }
}
