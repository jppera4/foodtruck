<?php 
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once("header.php"); 
require_once("lib/db.php");
require_once("lib/lib.php");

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
    <title>Os Meus Guardados</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .saved-header { max-width: 900px; margin: 40px auto 20px; text-align: center; }
        .saved-header h2 { font-size: 26px; color: #262626; margin-bottom: 5px; }
        .saved-header p { color: #8e8e8e; font-size: 14px; }
    </style>
</head>
<body>

<div class="saved-header">
    <h2>Os Meus Guardados</h2>
    <p>A tua coleção privada de receitas e pratos favoritos.</p>
</div>

<main class="feed-grid" style="max-width: 900px; margin: 0 auto; display: grid; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap: 20px;">
    <?php
    dbConnect(ConfigFile);

    $sql = "SELECT p.*, o.url_ficheiro, u.name, g.data_hora as data_guardado,
            (SELECT COUNT(*) FROM ft_interacao WHERE id_publicacao = p.id_publicacao) AS total_likes,
            (SELECT COUNT(*) FROM ft_comentario WHERE id_publicacao = p.id_publicacao) AS total_comentarios
            FROM ft_guardados g
            JOIN ft_publicacao p ON g.id_publicacao = p.id_publicacao
            JOIN ft_objecto_media o ON p.id_publicacao = o.id_publicacao
            JOIN `auth-basic` u ON p.idUser = u.idUser
            WHERE g.idUser = '$currentUserId'
            ORDER BY g.data_hora DESC";
    
    $res = mysqli_query($ligacao, $sql);

    if ($res && mysqli_num_rows($res) > 0) {
        while ($post = mysqli_fetch_array($res)) {
            $mediaHtml = '';
            if ($post['tipo_media'] === 'video') {
                $mediaHtml = '<video src="' . htmlspecialchars($post['url_ficheiro']) . '" class="post-image" style="object-fit: cover; height: 250px; width: 100%; background:#000;"></video>';
            } elseif ($post['tipo_media'] === 'audio') {
                $mediaHtml = '<div class="post-image" style="display:flex; align-items:center; justify-content:center; height:250px; background:#f1f2f6;">Áudio</div>';
            } else {
                $mediaHtml = '<img src="' . htmlspecialchars($post['url_ficheiro']) . '" class="post-image" alt="Prato" style="object-fit: cover; height: 250px; width: 100%;">';
            }

            echo '<article class="post-card" style="background: #fff; border: 1px solid #dbdbdb; border-radius: 8px; overflow: hidden;">
                    <a href="post_detail.php?id=' . $post['id_publicacao'] . '" style="text-decoration: none; color: inherit;">
                        ' . $mediaHtml . '
                        <div class="post-info" style="padding: 15px;">
                            <h4 class="post-title" style="margin:0 0 5px; font-size:16px;">' . htmlspecialchars($post['titulo']) . '</h4>
                            <div class="post-author" style="color: #8e8e8e; font-size: 13px; margin-bottom: 10px;">Por ' . htmlspecialchars($post['name']) . '</div>
                            <div class="post-stats" style="display: flex; gap: 10px; font-size: 13px; font-weight: 600;">
                                <span style="display: flex; align-items: center; gap: 4px;">
                                    <img src="images/like_logo.png" style="width: 14px; height: 14px;" alt="Like"> ' . $post['total_likes'] . '
                                </span>
                                <span style="display: flex; align-items: center; gap: 4px;">
                                    <img src="images/comentario_logo.png" style="width: 14px; height: 14px;" alt="Comentário"> ' . $post['total_comentarios'] . '
                                </span>
                            </div>
                        </div>
                    </a>
                  </article>';
        }
    } else {
        echo "<div style='grid-column: 1 / -1; text-align: center; padding: 50px; color: #8e8e8e; border: 1px solid #dbdbdb; border-radius: 8px; background: #fff;'>
                Ainda não guardaste nenhum prato! Explora o feed e usa o botão de guardar nas tuas receitas preferidas.
              </div>";
    }
    
    dbDisconnect();
    ?>
</main>
</body>
</html>