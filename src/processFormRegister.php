<?php
require_once("lib/db.php");
require_once("lib/lib.php");
require_once("lib/lib-mail-v2.php");

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$email = filter_input(INPUT_POST, "email", FILTER_VALIDATE_EMAIL);
$username = filter_input(INPUT_POST, "username", FILTER_UNSAFE_RAW);
$password = filter_input(INPUT_POST, "password", FILTER_UNSAFE_RAW);
$passwordConfirm = filter_input(INPUT_POST, "password2", FILTER_UNSAFE_RAW);

$recaptchaResponse = filter_input(INPUT_POST, 'g-recaptcha-response', FILTER_UNSAFE_RAW);
$secretKey = getenv("RECAPTCHA_SECRET_KEY");

if (empty($recaptchaResponse)) {
    header("Location: formRegister.php?err=" . urlencode("Por favor, clica na caixa 'Não sou um robô'."));
    exit;
}

$verifyUrl = "https://www.google.com/recaptcha/api/siteverify?secret={$secretKey}&response={$recaptchaResponse}";
$verifyResponse = file_get_contents($verifyUrl);
$responseData = json_decode($verifyResponse);

if (!$responseData->success) {
    header("Location: formRegister.php?err=" . urlencode("A verificação do Google falhou. Tenta novamente."));
    exit;
}

if (!$email || !$username || !$password || !$passwordConfirm) {
    header("Location: formRegister.php?err=" . urlencode("Preenche todos os campos obrigatórios."));
    exit;
}

if ($password !== $passwordConfirm) {
    header("Location: formRegister.php?err=" . urlencode("As passwords não coincidem."));
    exit;
}

dbConnect(ConfigFile);


if (existUserField("email", $email, "basic") || existUserField("name", $username, "basic")) {
    header("Location: formRegister.php?err=" . urlencode("Este utilizador ou email já existe."));
    exit;
}

$token = bin2hex(random_bytes(32));
$tokenHash = hash("sha256", $token);
$expiresAt = date("Y-m-d H:i:s", time() + 86400);

$r = createPendingUserBasic($username, $email, password_hash($password, PASSWORD_DEFAULT), $tokenHash, $expiresAt);

if ($r["ok"]) {
    $confirmUrl = rtrim(getenv("APP_URL"), "/") . "/confirm.php?token=" . urlencode($token);
    

    $smtpUser = getenv("SMTP_USER");
    $smtpPassword = getenv("SMTP_PASSWORD");
    $mailFrom = getenv("MAIL_FROM");
    
    $assunto = "Confirmação de Registo - FoodTruck";
    $mensagem = "Olá $username!\n\nBem-vindo à rede social FoodTruck!\n\nPara ativara a tua conta, clica no link abaixo:\n$confirmUrl\n\nObrigado!";

   
    $sent = sendAuthEmail(
        getenv("SMTP_HOST"), (int) getenv("SMTP_SSL"), (int) getenv("SMTP_PORT"), 30,
        $smtpUser, $smtpPassword, $mailFrom, "FoodTruck", 
        $email, NULL, NULL, 
        $assunto, $mensagem, false, NULL
    );

    if ($sent) {
        header("Location: formLogin.php?err=" . urlencode("Registo quase concluído! Vai ao teu e-mail clicar no link de ativação."));
    } else {
        header("Location: formLogin.php?err=" . urlencode("Conta criada, mas ocorreu um erro a enviar o e-mail de ativação."));
    }

} else {
    header("Location: formRegister.php?err=" . urlencode("Erro ao gravar utilizador."));
}

dbDisconnect();
?>