<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once("lib/db.php");
require_once("lib/lib.php"); 

$id_seguido = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$currentUserId = isset($_SESSION['id']) ? $_SESSION['id'] : null;

if ($id_seguido <= 0 || !$currentUserId || $id_seguido == $currentUserId) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'error' => 'Acao invalida.']);
    exit;
}

dbConnect(ConfigFile);

$sqlCheck = "SELECT * FROM ft_seguidor WHERE id_seguidor = '$currentUserId' AND id_seguido = '$id_seguido'";
$resCheck = mysqli_query($ligacao, $sqlCheck);

$resUser = mysqli_query($ligacao, "SELECT name FROM `auth-basic` WHERE idUser = '$currentUserId'");
$nomeRemetente = ($resUser && mysqli_num_rows($resUser) > 0) ? mysqli_fetch_array($resUser)['name'] : 'Alguem';
$textoNotificacao = mysqli_real_escape_string($ligacao, "O utilizador $nomeRemetente comecou a seguir-te!");

if (mysqli_num_rows($resCheck) > 0) {
    // Deixa de seguir
    mysqli_query($ligacao, "DELETE FROM ft_seguidor WHERE id_seguidor = '$currentUserId' AND id_seguido = '$id_seguido'");
    $aSeguir = false;
    mysqli_query($ligacao, "DELETE FROM ft_notificacao WHERE idUser_destinatario = '$id_seguido' AND tipo_evento = 'seguir'");
} else {
    // A seguir
    mysqli_query($ligacao, "INSERT INTO ft_seguidor (id_seguidor, id_seguido) VALUES ('$currentUserId', '$id_seguido')");
    $aSeguir = true;

    mysqli_query($ligacao, "INSERT INTO ft_notificacao (idUser_destinatario, conteudo_texto, tipo_evento, lida) VALUES ('$id_seguido', '$textoNotificacao', 'seguir', 0)");
}

$totalSeguidores = mysqli_fetch_array(mysqli_query($ligacao, "SELECT COUNT(*) as total FROM ft_seguidor WHERE id_seguido = '$id_seguido'"))['total'];
dbDisconnect();

header('Content-Type: application/json');
echo json_encode(['success' => true, 'following' => $aSeguir, 'totalSeguidores' => (int)$totalSeguidores]);
exit;
?>