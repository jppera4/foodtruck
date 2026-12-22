<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once("lib/db.php");

$id_publicacao = filter_input(INPUT_POST, 'id_publicacao', FILTER_VALIDATE_INT);
$action = filter_input(INPUT_POST, 'action', FILTER_UNSAFE_RAW);
$isAjax = filter_input(INPUT_POST, 'ajax', FILTER_VALIDATE_INT);
$currentUserId = isset($_SESSION['id']) ? $_SESSION['id'] : null;
$currentUserIdRole = isset($_SESSION['idRole']) ? $_SESSION['idRole'] : null;

if (!$id_publicacao || !$action || !$currentUserId) {
    exit;
}

dbConnect(ConfigFile);

$sqlCheck = "SELECT idUser, visibilidade FROM ft_publicacao WHERE id_publicacao = '$id_publicacao'";
$resCheck = mysqli_query($ligacao, $sqlCheck);
if (!$resCheck || mysqli_num_rows($resCheck) === 0) exit;

$post = mysqli_fetch_array($resCheck);

// Segurança
if ($post['idUser'] != $currentUserId && $currentUserIdRole != 1) {
    exit;
}

if ($action === 'delete') {
    mysqli_query($ligacao, "DELETE FROM ft_objecto_media WHERE id_publicacao = '$id_publicacao'");
    mysqli_query($ligacao, "DELETE FROM ft_interacao WHERE id_publicacao = '$id_publicacao'");
    mysqli_query($ligacao, "DELETE FROM ft_comentario WHERE id_publicacao = '$id_publicacao'");
    mysqli_query($ligacao, "DELETE FROM ft_metainformacao WHERE id_publicacao = '$id_publicacao'");
    mysqli_query($ligacao, "DELETE FROM ft_publicacao WHERE id_publicacao = '$id_publicacao'");
    
    dbDisconnect();
    if ($isAjax) { echo json_encode(['success' => true, 'deleted' => true]); exit; }
    header("Location: index.php"); exit;

} elseif ($action === 'toggle_visibility') {
    $nova_visibilidade = ($post['visibilidade'] === 'publico') ? 'privado' : 'publico';
    mysqli_query($ligacao, "UPDATE ft_publicacao SET visibilidade = '$nova_visibilidade' WHERE id_publicacao = '$id_publicacao'");
    
    dbDisconnect();
    if ($isAjax) { echo json_encode(['success' => true, 'nova_visibilidade' => $nova_visibilidade]); exit; }
    header("Location: post_detail.php?id=" . $id_publicacao); exit;
}
?>