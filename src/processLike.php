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

$sqlCheck = "SELECT * FROM ft_interacao WHERE id_publicacao = '$id_publicacao' AND idUser = '$currentUserId'";
$resCheck = mysqli_query($ligacao, $sqlCheck);

$resOwner = mysqli_query($ligacao, "SELECT idUser FROM ft_publicacao WHERE id_publicacao = '$id_publicacao'");
$id_destinatario = ($resOwner && mysqli_num_rows($resOwner) > 0) ? mysqli_fetch_array($resOwner)['idUser'] : null;

$resUser = mysqli_query($ligacao, "SELECT name FROM `auth-basic` WHERE idUser = '$currentUserId'");
$nomeRemetente = ($resUser && mysqli_num_rows($resUser) > 0) ? mysqli_fetch_array($resUser)['name'] : 'Alguem';

$textoNotificacao = mysqli_real_escape_string($ligacao, "O utilizador $nomeRemetente gostou da tua publicacao!");
$tipo_evento = "like-" . $id_publicacao;

if (mysqli_num_rows($resCheck) > 0) {
    // Remove o Like
    mysqli_query($ligacao, "DELETE FROM ft_interacao WHERE id_publicacao = '$id_publicacao' AND idUser = '$currentUserId'");
    $liked = false;

    if ($id_destinatario) {
        mysqli_query($ligacao, "DELETE FROM ft_notificacao WHERE idUser_destinatario = '$id_destinatario' AND tipo_evento = '$tipo_evento'");
    }
} else {

    $agora = date("Y-m-d H:i:s");
    mysqli_query($ligacao, "INSERT INTO ft_interacao (idUser, id_publicacao, data_hora) VALUES ('$currentUserId', '$id_publicacao', '$agora')");
    $liked = true;


    if ($id_destinatario && $id_destinatario != $currentUserId) {
        mysqli_query($ligacao, "INSERT INTO ft_notificacao (idUser_destinatario, conteudo_texto, tipo_evento, lida) VALUES ('$id_destinatario', '$textoNotificacao', '$tipo_evento', 0)");
    }
}

$totalLikes = mysqli_fetch_array(mysqli_query($ligacao, "SELECT COUNT(*) as total FROM ft_interacao WHERE id_publicacao = '$id_publicacao'"))['total'];
dbDisconnect();

if ($isAjax) {
    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'liked' => $liked, 'totalLikes' => (int)$totalLikes]);
    exit;
}

header("Location: post_detail.php?id=" . $id_publicacao);
exit;
?>