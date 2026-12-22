<?php
session_start();
require_once("lib/db.php");
require_once("lib/lib.php");

if (!isset($_SESSION['id'])) {
    header("Location: formLogin.php");
    exit;
}

$userId = $_SESSION['id'];

$preferencias = isset($_POST['preferencias']) ? $_POST['preferencias'] : '';
$biografia = isset($_POST['biografia']) ? $_POST['biografia'] : '';
$localizacao = isset($_POST['localizacao']) ? $_POST['localizacao'] : '';

dbConnect(ConfigFile);

$preferenciasClean = mysqli_real_escape_string($ligacao, trim($preferencias));
$biografiaClean = mysqli_real_escape_string($ligacao, trim($biografia));
$localizacaoClean = mysqli_real_escape_string($ligacao, trim($localizacao));

$checkSql = "SELECT foto_perfil FROM ft_perfil WHERE idUser = '$userId'";
$checkRes = mysqli_query($ligacao, $checkSql);
$jaExistePerfil = (mysqli_num_rows($checkRes) > 0);

$caminhoFoto = "";
if ($jaExistePerfil) {
    $row = mysqli_fetch_array($checkRes);
    $caminhoFoto = $row['foto_perfil'];
}

if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
    $fileTmpPath = $_FILES['avatar']['tmp_name'];
    $fileName = $_FILES['avatar']['name'];
    $fileNameCmps = explode(".", $fileName);
    $fileExtension = strtolower(end($fileNameCmps));
    
    $allowed = array('jpg', 'jpeg', 'png', 'gif');
    if (in_array($fileExtension, $allowed)) {
        $newFileName = 'avatar_' . $userId . '_' . time() . '.' . $fileExtension;
        $dest_path = 'uploads/' . $newFileName;
        if (move_uploaded_file($fileTmpPath, $dest_path)) {
            $caminhoFoto = $dest_path;
        }
    }
}

if ($jaExistePerfil) {
    $sqlSave = "UPDATE ft_perfil 
                SET biografia = '$biografiaClean', 
                    preferencias = '$preferenciasClean', 
                    foto_perfil = '$caminhoFoto', 
                    localizacao = '$localizacaoClean'
                WHERE idUser = '$userId'";
} else {
    $sqlSave = "INSERT INTO ft_perfil (idUser, biografia, preferencias, foto_perfil, localizacao) 
                VALUES ('$userId', '$biografiaClean', '$preferenciasClean', '$caminhoFoto', '$localizacaoClean')";
}

if (mysqli_query($ligacao, $sqlSave)) {
    dbDisconnect();
    header("Location: perfil.php");
    exit;
} else {
    $error = mysqli_error($ligacao);
    dbDisconnect();
    header("Location: formEditProfile.php?err=" . urlencode("Erro ao guardar: " . $error));
    exit;
}
?>