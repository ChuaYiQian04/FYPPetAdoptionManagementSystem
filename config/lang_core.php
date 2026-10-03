<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (isset($_GET['lang'])) {
    $allowed_langs = ['en', 'ms', 'zh'];
    if (in_array($_GET['lang'], $allowed_langs)) {
        $_SESSION['lang'] = $_GET['lang'];
    }
}

if (!isset($_SESSION['lang'])) {
    $_SESSION['lang'] = 'en';
}

$langFile = __DIR__ . '/../lang/' . $_SESSION['lang'] . '.php';
if (file_exists($langFile)) {
    require_once $langFile;
} else {
    die("Language file missing.");
}
?>