<?php
require_once("lib/db.php");

$token = filter_input(INPUT_GET, "token", FILTER_UNSAFE_RAW);

if (!$token) {
    die("Token inválido.");
}

dbConnect(ConfigFile);

$tokenHash = hash("sha256", $token);

$query = "SELECT idUser, registerDate FROM `auth-challenge` WHERE challenge = '$tokenHash'";
$res = mysqli_query($ligacao, $query);

if (mysqli_num_rows($res) == 1) {
    $row = mysqli_fetch_array($res);
    $idUser = $row['idUser'];
    $expires = $row['registerDate'];

    if (strtotime($expires) > time()) {
        mysqli_query($ligacao, "UPDATE `auth-basic` SET active = 1 WHERE idUser = '$idUser'");
        
        mysqli_query($ligacao, "DELETE FROM `auth-challenge` WHERE idUser = '$idUser'");
        
        echo "<h1>Conta ativada com sucesso!</h1><p>Podes agora fazer <a href='formLogin.php'>Login</a>.</p>";
    } else {
        echo "O token expirou. Faz novo registo.";
    }
} else {
    echo "Token inválido ou conta já ativada.";
}

dbDisconnect();
?>