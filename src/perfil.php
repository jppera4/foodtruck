<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once("header.php");
require_once("lib/db.php");
require_once("lib/lib.php");

$perfil_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$currentUserId = isset($_SESSION['id']) ? $_SESSION['id'] : null;

if (!$perfil_id) {
    $perfil_id = $currentUserId;
    if (!$perfil_id) { header("Location: formLogin.php"); exit; }
}

dbConnect(ConfigFile);

$sqlUser = "SELECT u.name, p.biografia, p.foto_perfil, p.localizacao 
            FROM `auth-basic` u
            LEFT JOIN ft_perfil p ON u.idUser = p.idUser
            WHERE u.idUser = '$perfil_id'";
$user = mysqli_fetch_array(mysqli_query($ligacao, $sqlUser));

$foto_perfil = !empty($user['foto_perfil']) ? htmlspecialchars($user['foto_perfil']) : 'images/default_avatar.png';
$biografia = !empty($user['biografia']) ? htmlspecialchars($user['biografia']) : 'Este Chef ainda não escreveu uma biografia.';
$localizacao = !empty($user['localizacao']) ? $user['localizacao'] : '';

$sqlCount = "SELECT COUNT(*) as total FROM ft_publicacao WHERE idUser = '$perfil_id'";
$totalPosts = mysqli_fetch_array(mysqli_query($ligacao, $sqlCount))['total'];

$sqlSeguidores = "SELECT COUNT(*) as total FROM ft_seguidor WHERE id_seguido = '$perfil_id'";
$totalSeguidores = mysqli_fetch_array(mysqli_query($ligacao, $sqlSeguidores))['total'];

$sqlSeguidos = "SELECT COUNT(*) as total FROM ft_seguidor WHERE id_seguidor = '$perfil_id'";
$totalSeguidos = mysqli_fetch_array(mysqli_query($ligacao, $sqlSeguidos))['total'];

$euSigo = false;
if ($currentUserId && $currentUserId != $perfil_id) {
    $sqlVerifica = "SELECT * FROM ft_seguidor WHERE id_seguidor = '$currentUserId' AND id_seguido = '$perfil_id'";
    $euSigo = (mysqli_num_rows(mysqli_query($ligacao, $sqlVerifica)) > 0);
}

$sqlPosts = "SELECT p.id_publicacao, p.tipo_media, o.url_ficheiro 
             FROM ft_publicacao p
             JOIN ft_objecto_media o ON p.id_publicacao = o.id_publicacao
             WHERE p.idUser = '$perfil_id'
             ORDER BY p.data_upload DESC";
$resPosts = mysqli_query($ligacao, $sqlPosts);

$resGuardados = null;
$graficoDados = ['likes' => 0, 'comentarios' => 0, 'guardados' => 0];

if ($currentUserId == $perfil_id) {
    $sqlGuardados = "SELECT p.id_publicacao, p.tipo_media, o.url_ficheiro 
                     FROM ft_guardados g 
                     JOIN ft_publicacao p ON g.id_publicacao = p.id_publicacao 
                     JOIN ft_objecto_media o ON p.id_publicacao = o.id_publicacao 
                     WHERE g.idUser = '$currentUserId' 
                     ORDER BY g.data_hora DESC";
    $resGuardados = mysqli_query($ligacao, $sqlGuardados);

    $resLikes = mysqli_query($ligacao, "SELECT COUNT(*) as t FROM ft_interacao WHERE id_publicacao IN (SELECT id_publicacao FROM ft_publicacao WHERE idUser = '$perfil_id')");
    $graficoDados['likes'] = mysqli_fetch_array($resLikes)['t'];

    $resComms = mysqli_query($ligacao, "SELECT COUNT(*) as t FROM ft_comentario WHERE id_publicacao IN (SELECT id_publicacao FROM ft_publicacao WHERE idUser = '$perfil_id')");
    $graficoDados['comentarios'] = mysqli_fetch_array($resComms)['t'];

    $resSaves = mysqli_query($ligacao, "SELECT COUNT(*) as t FROM ft_guardados WHERE id_publicacao IN (SELECT id_publicacao FROM ft_publicacao WHERE idUser = '$perfil_id')");
    $graficoDados['guardados'] = mysqli_fetch_array($resSaves)['t'];
}

dbDisconnect();
?>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<style>
    body { background-color: #fafafa; }
    .profile-container { max-width: 935px; margin: 40px auto; padding: 0 20px; }
    .profile-header { display: flex; margin-bottom: 30px; align-items: center; border: none !important; box-shadow: none !important; }
    .profile-avatar-container { flex: 1; display: flex; justify-content: center; margin-right: 30px; }
    .profile-avatar { width: 150px; height: 150px; border-radius: 50%; object-fit: cover; border: 1px solid #dbdbdb; background: #e0e0e0; }
    .profile-info { flex: 2; border: none !important; }
    
    .profile-title-row { display: flex; align-items: center; margin-bottom: 20px; }
    .profile-username { font-size: 28px; font-weight: 300; margin-right: 20px; color: #262626; }
    
    .btn-edit-profile { border: 1px solid #dbdbdb; background: #efefef; padding: 6px 16px; border-radius: 6px; font-weight: 600; font-size: 14px; cursor: pointer; text-decoration: none; color: #262626; transition: 0.2s; }
    .btn-edit-profile:hover { background: #dbdbdb; }
    
    .btn-follow-profile { padding: 6px 20px; border-radius: 6px; font-weight: 600; font-size: 14px; cursor: pointer; border: none; transition: 0.2s; }
    .btn-follow-blue { background-color: #0095f6; color: #fff; }
    .btn-follow-blue:hover { background-color: #1877f2; }
    .btn-following-gray { background-color: #efefef; color: #262626; border: 1px solid #dbdbdb; }
    .btn-following-gray:hover { background-color: #dbdbdb; }
    
    .profile-stats { display: flex; gap: 40px; margin-bottom: 20px; font-size: 16px; }
    .profile-stats span { font-weight: 600; color: #262626; }
    
    .profile-bio { font-size: 14px; line-height: 1.5; color: #262626; border: none !important; }
    
    .maps-section { margin-bottom: 40px; border-radius: 8px; border: 1px solid #dbdbdb; background: #fff; padding: 15px; }
    .maps-title { font-size: 14px; font-weight: 600; color: #262626; margin-bottom: 15px; display: flex; align-items: center; gap: 6px; }
    .map-banner-container { position: relative; width: 100%; height: 200px; overflow: hidden; border-radius: 6px; background: #e9e9e9; }
    .map-iframe-fixed { position: absolute; top: -60px; left: 0; width: 100%; height: 350px; pointer-events: none; border: 0; }

    .profile-tabs { display: flex; justify-content: center; gap: 40px; border-top: 1px solid #efefef; margin-top: 20px; }
    .tab-btn { background: none; border: none; font-size: 12px; font-weight: 600; color: #8e8e8e; cursor: pointer; padding: 15px 0; letter-spacing: 1px; transition: 0.2s; border-top: 1px solid transparent; margin-top: -1px; text-transform: uppercase; }
    .tab-btn.active { color: #262626; border-top: 1px solid #262626; }
    .tab-content { display: none; margin-top: 10px; }
    .tab-content.active { display: block; }
    
    .profile-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 28px; }
    .profile-grid-item { position: relative; width: 100%; aspect-ratio: 1 / 1; background: #efefef; overflow: hidden; cursor: pointer; border-radius: 4px; }
    .profile-grid-item img, .profile-grid-item video { width: 100%; height: 100%; object-fit: cover; }
    .profile-grid-item-overlay { position: absolute; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.3); display: flex; justify-content: center; align-items: center; opacity: 0; transition: opacity 0.2s; color: white; font-weight: bold; font-size: 16px; }
    .profile-grid-item:hover .profile-grid-item-overlay { opacity: 1; }

    .chart-container { max-width: 400px; margin: 40px auto 20px; background: #fff; padding: 25px; border-radius: 8px; border: 1px solid #dbdbdb; box-shadow: 0 4px 15px rgba(0,0,0,0.02); }
    .chart-title { text-align: center; font-size: 16px; font-weight: 600; color: #262626; margin-bottom: 20px; }
</style>

<div class="profile-container">
    
    <div class="profile-header">
        <div class="profile-avatar-container">
            <img src="<?= $foto_perfil ?>" alt="Avatar" class="profile-avatar">
        </div>
        
        <div class="profile-info">
            <div class="profile-title-row">
                <h1 class="profile-username"><?= htmlspecialchars($user['name']) ?></h1>
                
                <?php if ($currentUserId && $currentUserId == $perfil_id): ?>
                    <a href="formEditProfile.php" class="btn-edit-profile">Editar perfil</a>
                <?php elseif ($currentUserId && $currentUserId != $perfil_id): ?>
                    <button type="button" class="btn-follow-profile <?= $euSigo ? 'btn-following-gray' : 'btn-follow-blue' ?>" id="btn-seguir-perfil" data-perfil-id="<?= $perfil_id ?>">
                        <?= $euSigo ? 'A seguir' : 'Seguir' ?>
                    </button>
                <?php endif; ?>
            </div>
            
            <div class="profile-stats">
                <div><span><?= $totalPosts ?></span> publicações</div>
                <div><span id="contador-seguidores"><?= $totalSeguidores ?></span> seguidores</div>
                <div><span><?= $totalSeguidos ?></span> a seguir</div>
            </div>
            
            <div class="profile-bio"><?= nl2br($biografia) ?></div>
        </div>
    </div>

    <?php if (!empty($localizacao)): ?>
        <div class="maps-section">
            <div class="maps-title">📍 Paragem Atual da FoodTruck: <span style="font-weight: normal; color: #666;"><?= htmlspecialchars($localizacao) ?></span></div>
            <div class="map-banner-container">
                <iframe class="map-iframe-fixed" src="https://maps.google.com/maps?q=<?= urlencode($localizacao) ?>&t=&z=15&ie=UTF8&iwloc=&output=embed" allowfullscreen></iframe>
            </div>
        </div>
    <?php endif; ?>

    <div class="profile-tabs">
        <button class="tab-btn active" onclick="switchTab('publicados', this)">Pratos Publicados</button>
        <?php if ($currentUserId == $perfil_id): ?>
            <button class="tab-btn" onclick="switchTab('guardados', this)">Guardados</button>
            <button class="tab-btn" onclick="switchTab('estatisticas', this)">Estatísticas</button>
        <?php endif; ?>
    </div>

    <div id="tab-publicados" class="tab-content active">
        <div class="profile-grid">
            <?php if (mysqli_num_rows($resPosts) > 0): ?>
                <?php while ($post = mysqli_fetch_array($resPosts)): ?>
                    <a href="post_detail.php?id=<?= $post['id_publicacao'] ?>" class="profile-grid-item">
                        <?php if ($post['tipo_media'] === 'video'): ?>
                            <video src="<?= htmlspecialchars($post['url_ficheiro']) ?>" muted></video>
                        <?php elseif ($post['tipo_media'] === 'audio'): ?>
                            <div style="display:flex; align-items:center; justify-content:center; height:100%; background:#f1f2f6; font-size:40px;">🎵</div>
                        <?php else: ?>
                            <img src="<?= htmlspecialchars($post['url_ficheiro']) ?>" alt="Prato">
                        <?php endif; ?>
                        <div class="profile-grid-item-overlay">Ver Receita</div>
                    </a>
                <?php endwhile; ?>
            <?php else: ?>
                <p style="grid-column: 1 / -1; text-align: center; color: #8e8e8e; margin-top: 40px;">Este utilizador ainda não publicou nada.</p>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($currentUserId == $perfil_id): ?>
        <div id="tab-guardados" class="tab-content">
            <div class="profile-grid">
                <?php if ($resGuardados && mysqli_num_rows($resGuardados) > 0): ?>
                    <?php while ($postG = mysqli_fetch_array($resGuardados)): ?>
                        <a href="post_detail.php?id=<?= $postG['id_publicacao'] ?>" class="profile-grid-item">
                            <?php if ($postG['tipo_media'] === 'video'): ?>
                                <video src="<?= htmlspecialchars($postG['url_ficheiro']) ?>" muted></video>
                            <?php elseif ($postG['tipo_media'] === 'audio'): ?>
                                <div style="display:flex; align-items:center; justify-content:center; height:100%; background:#f1f2f6; font-size:40px;">🎵</div>
                            <?php else: ?>
                                <img src="<?= htmlspecialchars($postG['url_ficheiro']) ?>" alt="Prato">
                            <?php endif; ?>
                            <div class="profile-grid-item-overlay">Ver Receita</div>
                        </a>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p style="grid-column: 1 / -1; text-align: center; color: #8e8e8e; margin-top: 40px;">Ainda não guardaste nenhum prato.</p>
                <?php endif; ?>
            </div>
        </div>

        <div id="tab-estatisticas" class="tab-content">
            
            <div class="chart-container">
                <div class="chart-title">Interações no Teu Conteúdo</div>
                
                <?php if ($graficoDados['likes'] == 0 && $graficoDados['comentarios'] == 0 && $graficoDados['guardados'] == 0): ?>
                    <p style="text-align: center; color: #8e8e8e; font-size: 14px; margin-top: 30px;">
                        Ainda não recebeste interações nos teus pratos.
                    </p>
                <?php else: ?>
                    <canvas id="graficoDonut"></canvas>
                <?php endif; ?>
            </div>

            <div style="text-align: center; margin-bottom: 25px;">
                <a href="download_batch.php" style="display: inline-block; padding: 10px 20px; background-color: #262626; color: #fff; text-decoration: none; border-radius: 6px; font-weight: bold; font-size: 13px; transition: 0.2s; box-shadow: 0 4px 6px rgba(0,0,0,0.1);">
                     Descarregar todas as minhas publicações (.ZIP)
                </a>
            </div>

        </div>
    <?php endif; ?>

</div>

<script>
    function switchTab(tabName, element) {
        document.querySelectorAll('.tab-content').forEach(tab => tab.classList.remove('active'));
        document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));
        
        document.getElementById('tab-' + tabName).classList.add('active');
        element.classList.add('active');
    }

    <?php if ($currentUserId == $perfil_id && ($graficoDados['likes'] > 0 || $graficoDados['comentarios'] > 0 || $graficoDados['guardados'] > 0)): ?>
        const ctx = document.getElementById('graficoDonut').getContext('2d');
        const graficoDonut = new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: ['Gostos Recebidos', 'Comentários', 'Vezes Guardado'],
                datasets: [{
                    data: [<?= $graficoDados['likes'] ?>, <?= $graficoDados['comentarios'] ?>, <?= $graficoDados['guardados'] ?>],
                    backgroundColor: ['#ed4956', '#0095f6', '#ffd700'],
                    hoverOffset: 6,
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: { position: 'bottom', labels: { padding: 20, font: { family: 'Arial', size: 13 } } }
                },
                cutout: '65%' 
            }
        });
    <?php endif; ?>

    const btnSeguirPerfil = document.getElementById('btn-seguir-perfil');
    const contadorSeguidores = document.getElementById('contador-seguidores');

    if (btnSeguirPerfil) {
        btnSeguirPerfil.addEventListener('click', function() {
            const perfilId = this.getAttribute('data-perfil-id');
            
            fetch('processFollow.php?id=' + perfilId)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        if (data.following) {
                            btnSeguirPerfil.textContent = 'A seguir';
                            btnSeguirPerfil.classList.remove('btn-follow-blue');
                            btnSeguirPerfil.classList.add('btn-following-gray');
                        } else {
                            btnSeguirPerfil.textContent = 'Seguir';
                            btnSeguirPerfil.classList.remove('btn-following-gray');
                            btnSeguirPerfil.classList.add('btn-follow-blue');
                        }
                        if (contadorSeguidores) {
                            contadorSeguidores.textContent = data.totalSeguidores;
                        }
                    }
                })
                .catch(err => console.error('Erro na ligação AJAX (Follow):', err));
        });
    }
</script>
</body>
</html>