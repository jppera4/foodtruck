<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


if (!isset($_SESSION['id'])) {
    $_SESSION['locationAfterAuth'] = $_SERVER['REQUEST_URI'];
    header("Location: formLogin.php");
    exit();
}
?>