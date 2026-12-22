<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once("header.php");
require_once("lib/db.php");

$currentUserId = isset($_SESSION['id']) ? $_SESSION['id'] : null;
if (!$currentUserId) {
    header("Location: formLogin.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <title>Minhas Notificações</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .notif-container { max-width: 600px; margin: 40px auto; background: #fff; border: 1px solid #dbdbdb; border-radius: 8px; padding: 20px; box-shadow: 0 4px 10px rgba(0,0,0,0.02); }
        .notif-title { font-size: 22px; font-weight: 600; margin-bottom: 20px; color: #262626; border-bottom: 1px solid #efefef; padding-bottom: 10px; }
        .notif-item { display: flex; align-items: center; justify-content: space-between; padding: 14px; border-bottom: 1px solid #fafafa; transition: 0.3s; background-color: #fbfcfe; border-left: 3px solid #0095f6; }
        .notif-left { display: flex; align-items: center; gap: 15px; flex-grow: 1; }
        .notif-icon { width: 40px; height: 40px; border-radius: 50%; display: flex; align-items: center; justify-content: center; flex-shrink: 0; overflow: hidden; }
        .icon-like { background: #ffebee; }
        .icon-comentario { background: #e3f2fd; }
        .icon-seguir { background: #e8f5e9; }
        .icon-default { background: #f5f5f5; }
        .img-logo { width: 22px; height: 22px; object-fit: contain; }
        .notif-text-link { color: #262626; text-decoration: none; font-size: 14px; font-weight: 500; display: block; width: 100%; }
        .notif-text-link:hover { color: #0095f6; }
        .notif-date { font-size: 11px; color: #8e8e8e; margin-top: 4px; }
        .btn-check-view { background: transparent; border: none; font-size: 20px; color: #262626; cursor: pointer; padding: 5px 10px; transition: 0.2s; }
        .btn-check-view:hover { transform: scale(1.2); color: #000; }
    </style>
</head>
<body>

<div class="notif-container">
    <div class="notif-title">Notificações Recentes</div>

    <?php
    dbConnect(ConfigFile);
    
    $sql = "SELECT * FROM ft_notificacao 
            WHERE idUser_destinatario = '$currentUserId' 
            AND lida = 0 
            ORDER BY data_hora DESC 
            LIMIT 30";
            
    $res = mysqli_query($ligacao, $sql);

    if ($res && mysqli_num_rows($res) > 0):
        while ($notif = mysqli_fetch_array($res)):
            
            $parts = explode('-', $notif['tipo_evento']);
            $tipoReal = $parts[0];
            $idPublicacao = isset($parts[1]) ? (int)$parts[1] : 0;
            
            $iconClass = 'icon-default'; 
  
            $iconLogo = '<img src="images/perfil_logo.png" class="img-logo" alt="Notificação">'; 
            $linkDestino = '#';
            
            if ($tipoReal === 'like' || $tipoReal === 'comentario') {
                $iconClass = ($tipoReal === 'like') ? 'icon-like' : 'icon-comentario';
                
                $iconLogo = ($tipoReal === 'like') 
                    ? '<img src="images/like_logo.png" class="img-logo" alt="Gosto">' 
                    : '<img src="images/comentario_logo.png" class="img-logo" alt="Comentário">';
                    
                $linkDestino = "post_detail.php?id=" . $idPublicacao;
                
            } elseif ($tipoReal === 'seguir') {
                $iconClass = 'icon-seguir'; 
                
            
                $iconLogo = '<img src="images/perfil_logo.png" class="img-logo" alt="Seguir">';
                $linkDestino = "perfil.php?id=" . $currentUserId;
            }
    ?>
        <div class="notif-item" id="notif-row-<?= $notif['id_notificacao'] ?>">
            <div class="notif-left">
                <div class="notif-icon <?= $iconClass ?>"><?= $iconLogo ?></div>
                <div style="flex-grow: 1;">
                    <a href="<?= $linkDestino ?>" class="notif-text-link">
                        <?= htmlspecialchars($notif['conteudo_texto']) ?>
                        <div class="notif-date"><?= date("d/m/Y H:i", strtotime($notif['data_hora'])) ?></div>
                    </a>
                </div>
            </div>
            <div>
                <button type="button" class="btn-check-view" title="Marcar como vista" 
                        data-id="<?= $notif['id_notificacao'] ?>" onclick="marcarComoLida(this)">✔</button>
            </div>
        </div>
    <?php 
        endwhile;
    else:
    ?>
        <p id="no-notif-msg" style="text-align: center; color: #8e8e8e; margin-top: 30px; font-size: 14px;">Não tens notificações pendentes. 🍽️</p>
    <?php 
    endif; 
    dbDisconnect(); 
    ?>
</div>

<script>
function marcarComoLida(button) {
    const notifId = button.getAttribute('data-id');
    const row = document.getElementById('notif-row-' + notifId);
    
    fetch('processNotificationRead.php?id=' + notifId)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                
             
                row.remove();
                
                const container = document.querySelector('.notif-container');
                if (document.querySelectorAll('.notif-item').length === 0) {
                    const msg = document.createElement('p');
                    msg.style.cssText = "text-align: center; color: #8e8e8e; margin-top: 30px; font-size: 14px;";
                    msg.textContent = "Não tens notificações pendentes. 🍽️";
                    container.appendChild(msg);
                }
            }
        })
        .catch(err => console.error('Erro ao arquivar:', err));
}
</script>
</body>
</html>