<?php
function webAppName() {
    return "/FoodTruck/"; 
}

function existUserField($field, $value, $tableSuffix) {
    global $ligacao;
    $db = $GLOBALS['configDataBase']->db;
    $valEsc = mysqli_real_escape_string($ligacao, $value);
    
    $query = "SELECT idUser FROM `$db`.`auth-basic` WHERE `$field` = '$valEsc'";
    $res = mysqli_query($ligacao, $query);
    $exists = mysqli_num_rows($res) > 0;
    
    mysqli_free_result($res);
    return $exists;
}

function isValid($username, $password, $tableSuffix) {
    global $ligacao;
    $db = $GLOBALS['configDataBase']->db;
    
    $userEsc = mysqli_real_escape_string($ligacao, $username);
    $passEsc = mysqli_real_escape_string($ligacao, $password);
    
    $query = "SELECT idUser FROM `$db`.`auth-basic` WHERE `name` = '$userEsc' AND `password` = '$passEsc' AND `active` = 1";
    $res = mysqli_query($ligacao, $query);
    
    if (mysqli_num_rows($res) == 1) {
        $row = mysqli_fetch_array($res);
        return $row['idUser'];
    }
    return 0;
}

function createPendingUserBasic($username, $email, $password, $tokenHash, $expiresAt) {
    global $ligacao;
    $db = $GLOBALS['configDataBase']->db;
    
    $userEsc = mysqli_real_escape_string($ligacao, $username);
    $emailEsc = mysqli_real_escape_string($ligacao, $email);
    $passEsc = mysqli_real_escape_string($ligacao, $password);
    
    mysqli_query($ligacao, "START TRANSACTION");
    
    $q1 = "INSERT INTO `$db`.`auth-basic` (`name`, `password`, `email`, `active`) VALUES ('$userEsc', '$passEsc', '$emailEsc', 0)";
    if (!mysqli_query($ligacao, $q1)) {
        mysqli_query($ligacao, "ROLLBACK");
        return ["ok" => false, "error" => mysqli_error($ligacao)];
    }
    
    $idUser = mysqli_insert_id($ligacao);
    
    $tokenEsc = mysqli_real_escape_string($ligacao, $tokenHash);
    $q2 = "INSERT INTO `$db`.`auth-challenge` (`idUser`, `challenge`, `registerDate`) VALUES ('$idUser', '$tokenEsc', '$expiresAt')";
    if (!mysqli_query($ligacao, $q2)) {
        mysqli_query($ligacao, "ROLLBACK");
        return ["ok" => false, "error" => "Erro no token"];
    }
    
    $q3 = "INSERT INTO `$db`.`auth-permissions` (`idRole`, `idUser`) VALUES ('3', '$idUser')";
    mysqli_query($ligacao, $q3);
    
    mysqli_query($ligacao, "COMMIT");
    return ["ok" => true, "id" => $idUser];
}
?>