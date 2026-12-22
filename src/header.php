<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$lang_atual = 'pt';
if (isset($_COOKIE['googtrans']) && $_COOKIE['googtrans'] === '/pt/en') {
    $lang_atual = 'en';
}

$totalNotificacoesPorLer = 0;

if (isset($_SESSION['id'])) {
    require_once("lib/db.php");
    dbConnect(ConfigFile);
    
    $sessao_user_id = mysqli_real_escape_string($ligacao, $_SESSION['id']);
    
    $resRole = mysqli_query($ligacao, "SELECT idRole FROM `auth-permissions` WHERE idUser = '$sessao_user_id'");
    if ($resRole && mysqli_num_rows($resRole) > 0) {
        $_SESSION['idRole'] = mysqli_fetch_array($resRole)['idRole'];
    } else {
        $_SESSION['idRole'] = 3;
    }
    

    $sqlNotifCount = "SELECT COUNT(*) as total FROM ft_notificacao WHERE idUser_destinatario = '$sessao_user_id' AND lida = 0";
    $resNotifCount = mysqli_query($ligacao, $sqlNotifCount);
    if ($resNotifCount) {
        $totalNotificacoesPorLer = mysqli_fetch_array($resNotifCount)['total'];
    }
    
    dbDisconnect();
}
?>
<!DOCTYPE html>
<html lang="<?= $lang_atual ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FoodTruck</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .badge-notif { background: #ed4956; color: #fff; font-size: 11px; font-weight: bold; padding: 2px 6px; border-radius: 10px; margin-left: 5px; }
        
        #google_translate_element { display: none !important; }
        .goog-te-banner-frame { display: none !important; }
        body { top: 0px !important; }
        .goog-tooltip { display: none !important; }
        .goog-tooltip:hover { display: none !important; }
        .goog-text-highlight { background-color: transparent !important; box-shadow: none !important; }

        .bolinha-lang {
            position: fixed;
            bottom: 30px;
            left: 30px;
            width: 50px;
            height: 50px;
            background: #262626;
            color: #fff;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 14px;
            cursor: pointer;
            z-index: 99999;
            box-shadow: 0 4px 10px rgba(0,0,0,0.3);
            transition: 0.3s;
            border: none;
        }
        .bolinha-lang:hover {
            transform: scale(1.1);
            background: #0095f6;
        }
    </style>
</head>
<body>

<header>
    <a href="index.php" class="logo-container">
        <img src="images/FoodTruck_logo.png" alt="Logo" class="logo-img" onerror="this.style.display='none'">
        <span class="logo-text">FOODTRUCK</span>
    </a>

    <form action="index.php" method="GET" style="display: inline-block; flex-grow: 1; max-width: 500px; margin: 0 30px;">
        <input type="text" name="busca" class="search-bar" placeholder="Pesquisar pratos..." 
               value="<?= isset($_GET['busca']) ? htmlspecialchars($_GET['busca']) : '' ?>" 
               style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #dbdbdb; outline: none;">
    </form>

    <?php if(isset($_SESSION['id'])): ?>
        <div class="header-actions">
            <a href="notificacoes.php" style="display: flex; align-items: center; font-weight: <?= $totalNotificacoesPorLer > 0 ? '600' : 'normal' ?>;">
                Notificações <?php if($totalNotificacoesPorLer > 0): ?><span class="badge-notif"><?= $totalNotificacoesPorLer ?></span><?php endif; ?>
            </a>
            
            <?php if(isset($_SESSION['idRole']) && ($_SESSION['idRole'] == 1 || $_SESSION['idRole'] == 2)): ?>
                <a href="formUpload.php" class="btn-dark" style="margin-right: 15px; padding: 8px 15px; border-radius: 8px;">+ Criar Post</a>
            <?php endif; ?>

            <a href="perfil.php" title="Meu Perfil" class="profile-link">
                <img src="images/perfil_logo.png" alt="Perfil" class="profile-icon-img" onerror="this.style.background='#ccc'">
            </a>
            
            <?php if(isset($_SESSION['idRole']) && $_SESSION['idRole'] == 1): ?>
                <a href="admin.php" title="Painel Admin" style="text-decoration:none; margin-right:15px; font-size:18px;">🔒</a>
            <?php endif; ?>
            
            <a href="logout.php" class="btn-dark">Sair</a>
        </div>
    <?php else: ?>
        <div class="header-actions" style="display: flex; align-items: center; gap: 15px;">
            <a href="formLogin.php">Entrar</a>
            <a href="formRegister.php" class="btn-dark">Registar</a>
            <a href="admin.php" title="Acesso Restrito" style="text-decoration: none; font-size: 18px; margin-left: 5px;">🔒</a>
        </div>
    <?php endif; ?>
</header>

<button class="bolinha-lang" onclick="toggleIdioma('<?= $lang_atual ?>')">
    <?= $lang_atual === 'en' ? 'PT' : 'EN' ?>
</button>

<div id="google_translate_element"></div>

<script type="text/javascript">

    function toggleIdioma(idiomaAtual) {
        var idiomaAlvo = (idiomaAtual === 'en') ? 'pt' : 'en';

        document.cookie = "googtrans=/pt/" + idiomaAlvo + "; path=/";
        document.cookie = "googtrans=/pt/" + idiomaAlvo + "; path=/; domain=" + window.location.hostname;
        
        window.location.reload();
    }

    function googleTranslateElementInit() {
        new google.translate.TranslateElement({
            pageLanguage: 'pt',
            includedLanguages: 'pt,en',
            autoDisplay: false
        }, 'google_translate_element');
    }
</script>
<script type="text/javascript" src="//translate.google.com/translate_a/element.js?cb=googleTranslateElementInit"></script>