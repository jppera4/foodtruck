<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once("header.php");
require_once("lib/db.php");
require_once("lib/lib.php");

$id_publicacao = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id_publicacao) { header("Location: index.php"); exit; }

$currentUserId = isset($_SESSION['id']) ? $_SESSION['id'] : null;
$currentUserIdRole = isset($_SESSION['idRole']) ? $_SESSION['idRole'] : null;

dbConnect(ConfigFile);

$sql = "SELECT p.*, o.url_ficheiro, u.name, pf.foto_perfil 
        FROM ft_publicacao p
        JOIN ft_objecto_media o ON p.id_publicacao = o.id_publicacao
        JOIN `auth-basic` u ON p.idUser = u.idUser
        LEFT JOIN ft_perfil pf ON p.idUser = pf.idUser
        WHERE p.id_publicacao = '$id_publicacao'";

if (!$currentUserId) { $sql .= " AND p.visibilidade = 'publico'"; }

$res = mysqli_query($ligacao, $sql);
if (!$res || mysqli_num_rows($res) === 0) {
    dbDisconnect();
    echo "<div class='main-container' style='padding: 40px; text-align: center;'><h2>Publicação indisponível.</h2></div>";
    exit;
}

$post = mysqli_fetch_array($res);
$fotoAutor = !empty($post['foto_perfil']) ? htmlspecialchars($post['foto_perfil']) : 'images/default_avatar.png';
$autorId = $post['idUser'];

$tags = (mysqli_num_rows(mysqli_query($ligacao, "SELECT tags_pesquisa FROM ft_metainformacao WHERE id_publicacao = '$id_publicacao'")) > 0) ? mysqli_fetch_array(mysqli_query($ligacao, "SELECT tags_pesquisa FROM ft_metainformacao WHERE id_publicacao = '$id_publicacao'"))['tags_pesquisa'] : "";
$totalLikes = mysqli_fetch_array(mysqli_query($ligacao, "SELECT COUNT(*) as total FROM ft_interacao WHERE id_publicacao = '$id_publicacao'"))['total'];

$euGostei = false; $euSigo = false; $isSaved = false;
if ($currentUserId) {
    $euGostei = (mysqli_num_rows(mysqli_query($ligacao, "SELECT * FROM ft_interacao WHERE id_publicacao = '$id_publicacao' AND idUser = '$currentUserId'")) > 0);
    $euSigo = (mysqli_num_rows(mysqli_query($ligacao, "SELECT * FROM ft_seguidor WHERE id_seguidor = '$currentUserId' AND id_seguido = '$autorId'")) > 0);
    $isSaved = (mysqli_num_rows(mysqli_query($ligacao, "SELECT * FROM ft_guardados WHERE idUser = '$currentUserId' AND id_publicacao = '$id_publicacao'")) > 0);
}

$resComentarios = mysqli_query($ligacao, "SELECT c.texto_comentario, c.data_hora, u.name, pf.foto_perfil FROM ft_comentario c JOIN `auth-basic` u ON c.idUser = u.idUser LEFT JOIN ft_perfil pf ON c.idUser = pf.idUser WHERE c.id_publicacao = '$id_publicacao' ORDER BY c.data_hora ASC");
$data_post = date("d M Y", strtotime($post['data_upload']));
dbDisconnect();
?>

<style>
    body { background-color: #fafafa; }
    .ig-container { display: flex; justify-content: center; align-items: center; padding: 40px 20px; min-height: calc(100vh - 80px); position: relative; }
    .ig-post-card { display: flex; background: #fff; border: 1px solid #dbdbdb; border-radius: 4px; max-width: 935px; width: 100%; height: 600px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); overflow: hidden; }
    .ig-media { flex: 1 1 60%; background: #000; display: flex; align-items: center; justify-content: center; }
    .ig-media img, .ig-media video { width: 100%; height: 100%; object-fit: contain; }
    .ig-sidebar { flex: 0 0 350px; display: flex; flex-direction: column; background: #fff; border-left: 1px solid #efefef; }
    .ig-header { display: flex; align-items: center; justify-content: flex-start; gap: 12px; padding: 14px 16px; border-bottom: 1px solid #efefef; }
    .ig-avatar { width: 36px; height: 36px; border-radius: 50%; object-fit: cover; border: 1px solid #dbdbdb; background: #e0e0e0; flex-shrink: 0; }
    .ig-username { font-weight: 600; color: #262626; font-size: 14px; text-decoration: none; }
    .btn-follow { font-size: 12px; font-weight: 600; color: #0095f6; background: transparent; border: none; cursor: pointer; text-decoration: none; margin-left: 5px; transition: 0.2s; }
    .btn-following { color: #262626; }
    .management-bar { padding: 10px 16px; display: flex; gap: 8px; justify-content: flex-end; background: #fff; border-bottom: 1px solid #efefef; }
    .btn-clean { background: transparent; border: 1px solid #dbdbdb; border-radius: 4px; padding: 5px 12px; font-size: 12px; font-weight: 600; color: #262626; cursor: pointer; transition: 0.2s; }
    .btn-clean-danger { color: #ed4956; border-color: transparent; }
    .btn-clean:hover { background: #fafafa; border-color: #a8a8a8; }
    .btn-clean-danger:hover { background: #fff; color: #c9302c; }
    .ig-comments { flex: 1; overflow-y: auto; padding: 16px; font-size: 14px; }
    .ig-caption { display: flex; align-items: flex-start; gap: 12px; margin-bottom: 16px; }
    .ig-caption-text { word-break: break-word; line-height: 1.5; color: #262626; }
    .ig-tags { color: #00376b; margin-top: 5px; display: block; }
    .ig-date { font-size: 12px; color: #8e8e8e; margin-top: 8px; }
    .ig-footer { padding: 12px 16px; border-top: 1px solid #efefef; }
    .ig-actions { display: flex; gap: 16px; margin-bottom: 8px; align-items: center; justify-content: space-between; }
    .ig-actions-left { display: flex; gap: 16px; align-items: center; }
    .ig-actions img { width: 24px; height: 24px; cursor: pointer; transition: 0.2s; }
    .ig-actions img:hover { transform: scale(1.1); } 
    .ig-likes { font-weight: 600; font-size: 14px; color: #262626; margin-bottom: 4px; }
    .ig-date-footer { font-size: 10px; color: #8e8e8e; text-transform: uppercase; }
    .ig-add-comment { display: flex; align-items: center; padding: 12px 16px; border-top: 1px solid #efefef; }
    .ig-add-comment input { flex: 1; border: none; outline: none; background: transparent; font-size: 14px; }
    .ig-add-comment button { background: transparent; border: none; color: #0095f6; font-weight: 600; cursor: pointer; opacity: 0.5; }
    .ig-back-btn { position: absolute; top: 20px; left: 40px; font-size: 16px; color: #262626; text-decoration: none; font-weight: 600; display: flex; align-items: center; gap: 6px; padding: 8px 12px; border-radius: 4px; }
</style>

<div class="ig-container">
    <a href="javascript:history.back()" class="ig-back-btn"><span>←</span> Voltar</a>

    <article class="ig-post-card">
        <div class="ig-media">
            <?php if ($post['tipo_media'] === 'video'): ?>
                <video src="<?= htmlspecialchars($post['url_ficheiro']) ?>" controls></video>
            <?php elseif ($post['tipo_media'] === 'audio'): ?>
                <audio src="<?= htmlspecialchars($post['url_ficheiro']) ?>" controls style="width: 80%;"></audio>
            <?php else: ?>
                <img src="<?= htmlspecialchars($post['url_ficheiro']) ?>" alt="Publicação">
            <?php endif; ?>
        </div>

        <div class="ig-sidebar">
            <header class="ig-header">
                <img src="<?= $fotoAutor ?>" class="ig-avatar" alt="Avatar">
                <div style="display: flex; align-items: center;">
                    <a href="perfil.php?id=<?= $autorId ?>" class="ig-username"><?= htmlspecialchars($post['name']) ?></a>
                    <?php if ($currentUserId && $currentUserId != $autorId): ?>
                        <span style="margin: 0 4px; color: #8e8e8e;">•</span>
                        <a href="#" class="btn-follow <?= $euSigo ? 'btn-following' : '' ?>" id="btn-seguir" data-autor-id="<?= $autorId ?>">
                            <?= $euSigo ? 'A seguir' : 'Seguir' ?>
                        </a>
                    <?php endif; ?>
                </div>
                
                <span id="badge-visibilidade" style="font-size:10px; padding:3px 8px; border-radius:12px; font-weight:bold; margin-left:auto; border: 1px solid #dbdbdb; <?= $post['visibilidade'] === 'privado' ? 'background:#f0f0f0; color:#8e8e8e;' : 'background:#e8f5e9; color:#2e7d32;' ?>">
                    <?= strtoupper($post['visibilidade']) ?>
                </span>
            </header>

            <?php if ($currentUserId && ($currentUserId == $autorId || $currentUserIdRole == 1)): ?>
                <div class="management-bar">
                    <button type="button" class="btn-clean" id="btn-visibility" data-post-id="<?= $id_publicacao ?>">
                        <?= $post['visibilidade'] === 'publico' ? 'Ocultar' : 'Tornar Público' ?>
                    </button>
                    <button type="button" class="btn-clean btn-clean-danger" id="btn-delete" data-post-id="<?= $id_publicacao ?>">Apagar</button>
                </div>
            <?php endif; ?>

            <div class="ig-comments">
                <div class="ig-caption">
                    <img src="<?= $fotoAutor ?>" class="ig-avatar" alt="Avatar">
                    <div class="ig-caption-text">
                        <a href="perfil.php?id=<?= $autorId ?>" class="ig-username" style="font-size:14px; margin-right:4px;"><?= htmlspecialchars($post['name']) ?></a>
                        <?= nl2br(htmlspecialchars($post['descricao'])) ?>
                        <?php if (!empty($tags)): ?>
                            <span class="ig-tags"><?= htmlspecialchars($tags) ?></span>
                        <?php endif; ?>
                        <div class="ig-date"><?= $data_post ?></div>
                    </div>
                </div>
                <hr style="border:0; border-top:1px solid #efefef; margin: 15px 0;">
                <?php while ($comentario = mysqli_fetch_array($resComentarios)): ?>
                    <?php $fotoComentador = !empty($comentario['foto_perfil']) ? htmlspecialchars($comentario['foto_perfil']) : 'images/default_avatar.png'; ?>
                    <div class="ig-caption" style="margin-bottom: 12px;">
                        <img src="<?= $fotoComentador ?>" class="ig-avatar" style="width: 28px; height: 28px;" alt="Avatar">
                        <div class="ig-caption-text">
                            <span class="ig-username" style="font-size:14px; margin-right:4px;"><?= htmlspecialchars($comentario['name']) ?></span>
                            <?= htmlspecialchars($comentario['texto_comentario']) ?>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>

            <section class="ig-footer">
                <div class="ig-actions" data-post-id="<?= $id_publicacao ?>" data-logged-in="<?= $currentUserId ? 'true' : 'false' ?>">
                    
                    <div class="ig-actions-left">
                        <img src="images/like_logo.png" id="like-icon" style="cursor: pointer; <?= $euGostei ? 'filter: invert(39%) sepia(85%) saturate(5411%) hue-rotate(345deg) brightness(101%) contrast(105%);' : '' ?>" alt="Gostar">
                        <img src="images/comentario_logo.png" onclick="document.getElementById('comment-input').focus();" alt="Comentar">
                        
                        <span style="color: #dbdbdb; user-select: none;">|</span>

                        <?php
                            $link_atual = urlencode("http://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]");
                            $titulo_post = urlencode("Olha que prato incrivel: " . $post['titulo']);
                        ?>
                        <a href="https://www.facebook.com/sharer/sharer.php?u=<?= $link_atual ?>" target="_blank" title="Partilhar no Facebook">
                            <img src="images/facebook_logo.png" alt="Facebook">
                        </a>
                        <a href="https://twitter.com/intent/tweet?url=<?= $link_atual ?>&text=<?= $titulo_post ?>" target="_blank" title="Partilhar no X/Twitter">
                            <img src="images/x_logo.png" alt="X/Twitter">
                        </a>
                        <a href="https://api.whatsapp.com/send?text=<?= $titulo_post ?> %2D <?= $link_atual ?>" target="_blank" title="Partilhar no WhatsApp">
                            <img src="images/whatsapp_logo.png" alt="WhatsApp">
                        </a>

                        <span style="color: #dbdbdb; user-select: none;">|</span>
                        
                        <a href="<?= htmlspecialchars($post['url_ficheiro']) ?>" download title="Transferir Ficheiro">
                            <img src="images/download_logo.png" alt="Download">
                        </a>
                    </div>
                    
                    <a href="#" id="btn-guardar" data-post-id="<?= $id_publicacao ?>" style="text-decoration: none; font-size: 14px; font-weight: 600; color: <?= $isSaved ? '#262626' : '#0095f6' ?>;">
                        <?= $isSaved ? 'Guardado' : 'Guardar' ?>
                    </a>
                </div>
                <div class="ig-likes" id="likes-count"><?= $totalLikes ?> <?= $totalLikes == 1 ? 'gosto' : 'gostos' ?></div>
                <div class="ig-date-footer">Publicado a <?= $data_post ?></div>
            </section>

            <?php if ($currentUserId): ?>
            <form action="processComentario.php" method="POST" class="ig-add-comment">
                <input type="hidden" name="id_publicacao" value="<?= $id_publicacao ?>">
                <input type="text" name="comentario" placeholder="Adiciona um comentário..." id="comment-input" required autocomplete="off">
                <button type="submit" id="post-comment-btn">Publicar</button>
            </form>
            <?php else: ?>
            <div class="ig-add-comment" style="justify-content: center; font-size:12px; color:#8e8e8e;">Inicia sessão para interagir.</div>
            <?php endif; ?>
        </div>
    </article>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const actionsContainer = document.querySelector('.ig-actions');

    // 1. AJAX: SEGUIR
    const btnSeguir = document.getElementById('btn-seguir');
    if (btnSeguir) {
        btnSeguir.addEventListener('click', function(e) {
            e.preventDefault();
            fetch('processFollow.php?id=' + this.getAttribute('data-autor-id'))
                .then(r => r.json()).then(d => {
                    if (d.success) {
                        btnSeguir.textContent = d.following ? 'A seguir' : 'Seguir';
                        if(d.following) btnSeguir.classList.add('btn-following');
                        else btnSeguir.classList.remove('btn-following');
                    }
                });
        });
    }

    // 2. AJAX: GOSTAR
    const likeIcon = document.getElementById('like-icon');
    const likesCount = document.getElementById('likes-count');
    if (likeIcon && actionsContainer) {
        likeIcon.addEventListener('click', function() {
            if (actionsContainer.getAttribute('data-logged-in') !== 'true') return alert('Inicia sessão para interagir.');
            fetch('processLike.php?id=' + actionsContainer.getAttribute('data-post-id') + '&ajax=1')
                .then(r => r.json()).then(d => {
                    if (d.success) {
                        likesCount.textContent = d.totalLikes + (d.totalLikes === 1 ? ' gosto' : ' gostos');
                        likeIcon.style.filter = d.liked ? 'invert(39%) sepia(85%) saturate(5411%) hue-rotate(345deg) brightness(101%) contrast(105%)' : '';
                    }
                });
        });
    }

    // 3. AJAX: MUDAR VISIBILIDADE
    const btnVisibility = document.getElementById('btn-visibility');
    const badgeVisibility = document.getElementById('badge-visibilidade');
    if (btnVisibility) {
        btnVisibility.addEventListener('click', function() {
            const postId = this.getAttribute('data-post-id');
            const formData = new FormData();
            formData.append('id_publicacao', postId);
            formData.append('action', 'toggle_visibility');
            formData.append('ajax', '1');

            fetch('processPostAction.php', { method: 'POST', body: formData })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        if (data.nova_visibilidade === 'publico') {
                            btnVisibility.textContent = 'Ocultar';
                            badgeVisibility.textContent = 'PÚBLICO';
                            badgeVisibility.style.background = '#e8f5e9';
                            badgeVisibility.style.color = '#2e7d32';
                        } else {
                            btnVisibility.textContent = 'Tornar Público';
                            badgeVisibility.textContent = 'PRIVADO';
                            badgeVisibility.style.background = '#f0f0f0';
                            badgeVisibility.style.color = '#8e8e8e';
                        }
                    }
                });
        });
    }

    // 4. AJAX: APAGAR POST
    const btnDelete = document.getElementById('btn-delete');
    if (btnDelete) {
        btnDelete.addEventListener('click', function() {
            if (confirm('Eliminar permanentemente este prato?')) {
                const postId = this.getAttribute('data-post-id');
                const formData = new FormData();
                formData.append('id_publicacao', postId);
                formData.append('action', 'delete');
                formData.append('ajax', '1');

                fetch('processPostAction.php', { method: 'POST', body: formData })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            window.location.href = 'index.php';
                        }
                    });
            }
        });
    }

    // 5. AJAX: GUARDAR 
    const btnGuardar = document.getElementById('btn-guardar');
    if (btnGuardar && actionsContainer) {
        btnGuardar.addEventListener('click', function(e) {
            e.preventDefault();
            if (actionsContainer.getAttribute('data-logged-in') !== 'true') return alert('Inicia sessão para interagir.');

            fetch('processGuardar.php?id=' + actionsContainer.getAttribute('data-post-id') + '&ajax=1')
                .then(r => r.json())
                .then(d => {
                    if (d.success) {
                        btnGuardar.textContent = d.saved ? 'Guardado' : 'Guardar';
                        btnGuardar.style.color = d.saved ? '#262626' : '#0095f6';
                    }
                }).catch(err => console.error("Erro no AJAX Guardar:", err));
        });
    }

    
    const input = document.getElementById('comment-input');
    const btn = document.getElementById('post-comment-btn');
    if(input && btn) { input.addEventListener('input', () => { btn.style.opacity = (input.value.trim().length > 0) ? '1' : '0.5'; }); }
});
</script>
</body>
</html>