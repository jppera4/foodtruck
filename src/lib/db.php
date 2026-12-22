<?php
define("ConfigFile", null); // a configuração vem de variáveis de ambiente

$ligacao = null;
$configDataBase = null;

function loadConfigurationDataBase($configFile) {
    global $configDataBase;

    if ($configDataBase == null) {
        $configDataBase = (object) [
            'host'     => getenv('DB_HOST') ?: 'db',
            'port'     => getenv('DB_PORT') ?: '3306',
            'db'       => getenv('DB_NAME') ?: 'foodtruck_db',
            'username' => getenv('DB_USER') ?: '',
            'password' => getenv('DB_PASSWORD') ?: '',
        ];
    }
}

function dbConnect($configFile, $setCharSet = true) {
    global $configDataBase;
    global $ligacao;

    loadConfigurationDataBase($configFile);

    $host = strval($configDataBase->host);
    $port = intval($configDataBase->port);
    $username = strval($configDataBase->username);
    $password = strval($configDataBase->password);
    $db = strval($configDataBase->db);

    $ligacao = mysqli_connect($host, $username, $password, $db, $port)
            or die("Could not connect to data base server ($host)");

    if ($setCharSet == true) {
        mysqli_set_charset($ligacao, 'utf8mb4');
    }
}

function dbDisconnect() {
    global $ligacao;
    if ($ligacao) mysqli_close($ligacao);
}

function dbGetLastError() {
    global $ligacao;
    return "[" . mysqli_errno($ligacao) . "] " . mysqli_error($ligacao);
}
?>