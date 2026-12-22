<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once("lib/db.php");
require_once("lib/lib.php"); 

$id_publicacao = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$isAjax = isset($_GET['ajax']) ? (int)$_GET['ajax'] : 0;
$currentUserId = isset($_SESSION['id']) ? $_SESSION['id'] : null;

if ($id_publicacao <= 0 || !$currentUserId) {
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'error' => 'Pedido invalido.']);
        exit;
    }
    header("Location: index.php");
    exit;
}

dbConnect(ConfigFile);

$sqlCheck = "SELECT * FROM ft_guardados WHERE id_publicacao = '$id_publicacao' AND idUser = '$currentUserId'";
$resCheck = mysqli_query($ligacao, $sqlCheck);

if (mysqli_num_rows($resCheck) > 0) {
    
    mysqli_query($ligacao, "DELETE FROM ft_guardados WHERE id_publicacao = '$id_publicacao' AND idUser = '$currentUserId'");
    $saved = false;
} else {
    
    $agora = date("Y-m-d H:i:s");
    mysqli_query($ligacao, "INSERT INTO ft_guardados (idUser, id_publicacao, data_hora) VALUES ('$currentUserId', '$id_publicacao', '$agora')");
    $saved = true;
}

dbDisconnect();

if ($isAjax) {
    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'saved' => $saved]);
    exit;
}

header("Location: post_detail.php?id=" . $id_publicacao);
exit;
?>