<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once("lib/db.php");
require_once("lib/lib.php"); 

$id_publicacao = isset($_POST['id_publicacao']) ? (int)$_POST['id_publicacao'] : 0;
$texto_comentario = isset($_POST['comentario']) ? trim($_POST['comentario']) : '';
$currentUserId = isset($_SESSION['id']) ? $_SESSION['id'] : null;

if ($id_publicacao <= 0 || $texto_comentario === '' || !$currentUserId) {
    if ($id_publicacao > 0) {
        header("Location: post_detail.php?id=" . $id_publicacao);
    } else {
        header("Location: index.php");
    }
    exit;
}

dbConnect(ConfigFile);

$texto_comentario_clean = mysqli_real_escape_string($ligacao, $texto_comentario);
$agora = date("Y-m-d H:i:s");

$sqlInsertComment = "INSERT INTO ft_comentario (id_publicacao, idUser, texto_comentario, data_hora) 
                      VALUES ('$id_publicacao', '$currentUserId', '$texto_comentario_clean', '$agora')";
                      
if (mysqli_query($ligacao, $sqlInsertComment)) {
    
    $resOwner = mysqli_query($ligacao, "SELECT idUser FROM ft_publicacao WHERE id_publicacao = '$id_publicacao'");
    if ($resOwner && mysqli_num_rows($resOwner) > 0) {
        $id_destinatario = mysqli_fetch_array($resOwner)['idUser'];
        
        if ($id_destinatario != $currentUserId) {
            $resUser = mysqli_query($ligacao, "SELECT name FROM `auth-basic` WHERE idUser = '$currentUserId'");
            $nomeRemetente = ($resUser && mysqli_num_rows($resUser) > 0) ? mysqli_fetch_array($resUser)['name'] : 'Alguem';

            $textoNotificacao = mysqli_real_escape_string($ligacao, "O utilizador $nomeRemetente comentou a tua publicacao.");
            $tipo_evento = "comentario-" . $id_publicacao;
            
            $sqlNotif = "INSERT INTO ft_notificacao (idUser_destinatario, conteudo_texto, tipo_evento, lida) 
                         VALUES ('$id_destinatario', '$textoNotificacao', '$tipo_evento', 0)";
            mysqli_query($ligacao, $sqlNotif);
        }
    }
}

dbDisconnect();
header("Location: post_detail.php?id=" . $id_publicacao);
exit;
?>