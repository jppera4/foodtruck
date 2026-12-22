<?php 
require_once("header.php"); 
require_once("lib/db.php");
require_once("lib/lib.php");
?>

<div class="main-container">
    
    <aside class="sidebar">
        <form action="index.php" method="GET" id="form-filtros">
            <?php if (isset($_GET['busca']) && !empty($_GET['busca'])): ?>
                <input type="hidden" name="busca" value="<?= htmlspecialchars($_GET['busca']) ?>">
            <?php endif; ?>

            <h3>Filtros</h3>
            
            <div class="filter-group">
                <h4>Conteúdo</h4>
                <label class="filter-option"><input type="checkbox" name="media[]" value="imagem" onchange="this.form.submit()" <?= (isset($_GET['media']) && in_array('imagem', $_GET['media'])) ? 'checked' : '' ?>> Imagens</label>
                <label class="filter-option"><input type="checkbox" name="media[]" value="video" onchange="this.form.submit()" <?= (isset($_GET['media']) && in_array('video', $_GET['media'])) ? 'checked' : '' ?>> Vídeos</label>
                <label class="filter-option"><input type="checkbox" name="media[]" value="audio" onchange="this.form.submit()" <?= (isset($_GET['media']) && in_array('audio', $_GET['media'])) ? 'checked' : '' ?>> Áudios</label>
            </div>

            <div class="filter-group">
                <h4>Tipo de Comida</h4>
                <label class="filter-option"><input type="checkbox" name="comida[]" value="Sushi" onchange="this.form.submit()" <?= (isset($_GET['comida']) && in_array('Sushi', $_GET['comida'])) ? 'checked' : '' ?>> Sushi</label>
                <label class="filter-option"><input type="checkbox" name="comida[]" value="Hamburgueres" onchange="this.form.submit()" <?= (isset($_GET['comida']) && in_array('Hamburgueres', $_GET['comida'])) ? 'checked' : '' ?>> Hambúrgueres</label>
                <label class="filter-option"><input type="checkbox" name="comida[]" value="Asiatica" onchange="this.form.submit()" <?= (isset($_GET['comida']) && in_array('Asiatica', $_GET['comida'])) ? 'checked' : '' ?>> Asiática</label>
                <label class="filter-option"><input type="checkbox" name="comida[]" value="Sobremesas" onchange="this.form.submit()" <?= (isset($_GET['comida']) && in_array('Sobremesas', $_GET['comida'])) ? 'checked' : '' ?>> Sobremesas</label>
                <label class="filter-option"><input type="checkbox" name="comida[]" value="Vegetariano" onchange="this.form.submit()" <?= (isset($_GET['comida']) && in_array('Vegetariano', $_GET['comida'])) ? 'checked' : '' ?>> Vegetariano</label>
            </div>
        </form>
    </aside>

    <main class="feed-grid">
        <?php
        dbConnect(ConfigFile);
        
        $user_esta_logado = isset($_SESSION['id']) ? true : false;
        $currentUserId = $user_esta_logado ? $_SESSION['id'] : null;

        $sql = "SELECT p.*, o.url_ficheiro, u.name,
                (SELECT COUNT(*) FROM ft_interacao WHERE id_publicacao = p.id_publicacao) AS total_likes,
                (SELECT COUNT(*) FROM ft_comentario WHERE id_publicacao = p.id_publicacao) AS total_comentarios
                FROM ft_publicacao p
                JOIN ft_objecto_media o ON p.id_publicacao = o.id_publicacao
                JOIN `auth-basic` u ON p.idUser = u.idUser 
                WHERE 1=1";
        
        if (!$user_esta_logado) {
            $sql .= " AND p.visibilidade = 'publico'";
        }
        
        if (isset($_GET['busca']) && !empty(trim($_GET['busca']))) {
            $busca_limpa = mysqli_real_escape_string($ligacao, trim($_GET['busca']));
            $sql .= " AND p.titulo LIKE '%$busca_limpa%'";
        }

        if (isset($_GET['media']) && is_array($_GET['media'])) {
            $medias_limpas = array_map(function($m) use ($ligacao) { return mysqli_real_escape_string($ligacao, $m); }, $_GET['media']);
            $lista_medias = "'" . implode("','", $medias_limpas) . "'";
            $sql .= " AND p.tipo_media IN ($lista_medias)";
        }

        if (isset($_GET['comida']) && is_array($_GET['comida'])) {
            $comidas_limpas = array_map(function($c) use ($ligacao) { return mysqli_real_escape_string($ligacao, $c); }, $_GET['comida']);
            $lista_comidas = "'" . implode("','", $comidas_limpas) . "'";
            $sql .= " AND p.tipo_comida IN ($lista_comidas)";
        }

        $sql .= " ORDER BY p.data_upload DESC";
        $res = mysqli_query($ligacao, $sql);

        if (!$res) {
            echo "<div style='padding: 20px; width: 100%; grid-column: 1 / -1; text-align: center; border: 1px solid #e74c3c; background: #fadbd8; border-radius: 8px;'>
                    <h3 style='color: #c0392b;'>Aviso do Sistema</h3>
                    <p style='color: #2c3e50; font-family: monospace;'>" . mysqli_error($ligacao) . "</p>
                  </div>";
        } elseif (mysqli_num_rows($res) > 0) {
            while ($post = mysqli_fetch_array($res)) {
                $idPub = $post['id_publicacao'];
                $mediaHtml = '';
                if ($post['tipo_media'] === 'video') {
                    $mediaHtml = '<video src="' . htmlspecialchars($post['url_ficheiro']) . '" class="post-image" style="object-fit: cover; height: 250px; background:#000;" controls></video>';
                } elseif ($post['tipo_media'] === 'audio') {
                    $mediaHtml = '<div class="post-image" style="display:flex; align-items:center; justify-content:center; height:250px; background:#f1f2f6;"><audio src="' . htmlspecialchars($post['url_ficheiro']) . '" controls style="width: 90%;"></audio></div>';
                } else {
                    $mediaHtml = '<img src="' . htmlspecialchars($post['url_ficheiro']) . '" class="post-image" alt="Prato">';
                }

                $badgePrivado = (isset($post['visibilidade']) && $post['visibilidade'] === 'privado') ? ' <span style="font-size:11px; background:#e74c3c; color:#fff; padding:2px 5px; border-radius:4px; margin-left:5px; font-weight:bold;">Privado</span>' : '';

                echo '<article class="post-card">
                        <a href="post_detail.php?id=' . $idPub . '" style="text-decoration: none; color: inherit; display: block; height: 100%;">
                            ' . $mediaHtml . '
                            <div class="post-info">
                                <h4 class="post-title">' . htmlspecialchars($post['titulo']) . $badgePrivado . '</h4>
                                <div class="post-author">Por ' . htmlspecialchars($post['name']) . '</div>
                                <div class="post-stats">
                                    <span class="stat-item"><img src="images/like_logo.png" class="icon-action" alt="Like"> ' . $post['total_likes'] . '</span>
                                    <span class="stat-item"><img src="images/comentario_logo.png" class="icon-action" alt="Comentário"> ' . $post['total_comentarios'] . '</span>
                                </div>
                            </div>
                        </a>
                      </article>';
            }
        } else {
            
        }
        dbDisconnect();
        ?>
    </main>
</div>
</body>
</html>