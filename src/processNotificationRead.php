<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once("lib/db.php");
require_once("lib/lib.php"); 

$id_notificacao = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$currentUserId = isset($_SESSION['id']) ? $_SESSION['id'] : null;

if (!$id_notificacao || !$currentUserId) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false]);
    exit;
}

dbConnect(ConfigFile);

$sql = "UPDATE ft_notificacao SET lida = 1 WHERE id_notificacao = '$id_notificacao' AND idUser_destinatario = '$currentUserId'";
$success = mysqli_query($ligacao, $sql);

dbDisconnect();

header('Content-Type: application/json');
echo json_encode(['success' => (bool)$success]);
exit;
?>