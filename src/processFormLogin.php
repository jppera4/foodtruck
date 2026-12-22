<?php
// processFormLogin.php
require_once("lib/db.php");
require_once("lib/lib.php");

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Valida os dados do formulário
$email = filter_input(INPUT_POST, "email", FILTER_VALIDATE_EMAIL);
$password = filter_input(INPUT_POST, "password", FILTER_UNSAFE_RAW);

if (!$email || !$password) {
    header("Location: formLogin.php?err=" . urlencode("Por favor, preenche todos os campos."));
    exit;
}

dbConnect(ConfigFile);

// Protege contra SQL Injection
$emailClean = mysqli_real_escape_string($ligacao, $email);


$sql = "SELECT * FROM `auth-basic` WHERE `email` = '$emailClean'";
$res = mysqli_query($ligacao, $sql);

if (mysqli_num_rows($res) === 1) {
    $user = mysqli_fetch_array($res);

  
    if ((int)$user['active'] !== 1) {
        header("Location: formLogin.php?err=" . urlencode("Esta conta ainda não foi ativa. Verifica a tua caixa de e-mail!"));
        exit;
    }

    if (password_verify($password, $user['password'])) {
        
        $_SESSION['id'] = $user['idUser']; 
        $_SESSION['username'] = $user['name'];

        if (isset($_SESSION['locationAfterAuth'])) {
            $redirect = $_SESSION['locationAfterAuth'];
            unset($_SESSION['locationAfterAuth']);
            header("Location: " . $redirect);
        } else {
            header("Location: index.php");
        }
        exit;

    } else {
        header("Location: formLogin.php?err=" . urlencode("Password incorreta."));
        exit;
    }
} else {
    header("Location: formLogin.php?err=" . urlencode("Não existe nenhuma conta com este e-mail."));
    exit;
}

dbDisconnect();
?>