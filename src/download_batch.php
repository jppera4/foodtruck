<?php
session_start();
require_once("lib/db.php");

if (!isset($_SESSION['id'])) {
    header("Location: formLogin.php");
    exit;
}

$userId = $_SESSION['id'];
dbConnect(ConfigFile);

$sql = "SELECT o.url_ficheiro 
        FROM ft_publicacao p 
        JOIN ft_objecto_media o ON p.id_publicacao = o.id_publicacao 
        WHERE p.idUser = '$userId'";
$res = mysqli_query($ligacao, $sql);

if (!$res || mysqli_num_rows($res) === 0) {
    dbDisconnect();
    die("Ainda não tens ficheiros publicados para descarregar.");
}

$zip = new ZipArchive();
$zipFileName = "Os_Meus_Pratos_FoodTruck.zip";
$zipFilePath = sys_get_temp_dir() . "/" . $zipFileName;

if ($zip->open($zipFilePath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== TRUE) {
    die("Erro ao criar o ficheiro ZIP.");
}

while ($row = mysqli_fetch_assoc($res)) {
    $filePath = $row['url_ficheiro'];
    if (file_exists($filePath)) {
        $zip->addFile($filePath, basename($filePath));
    }
}

$zip->close();
dbDisconnect();

header('Content-Type: application/zip');
header('Content-Disposition: attachment; filename="' . $zipFileName . '"');
header('Content-Length: ' . filesize($zipFilePath));
readfile($zipFilePath);

unlink($zipFilePath);
exit;
?>