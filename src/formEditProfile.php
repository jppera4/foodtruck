<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once("header.php");
require_once("lib/db.php");
require_once("lib/lib.php");

if (!isset($_SESSION['id'])) {
    header("Location: formLogin.php");
    exit;
}

$userId = $_SESSION['id'];
dbConnect(ConfigFile);

$sql = "SELECT * FROM ft_perfil WHERE idUser = '$userId'";
$res = mysqli_query($ligacao, $sql);

$biografia = "";
$preferencias = "";
$foto_perfil = "";
$localizacao = "";

if ($res && mysqli_num_rows($res) > 0) {
    $perfil = mysqli_fetch_array($res);
    $biografia = $perfil['biografia'];
    $preferencias = $perfil['preferencias'];
    $foto_perfil = $perfil['foto_perfil'];
    $localizacao = $perfil['localizacao'];
}
dbDisconnect();
?>

<style>
    body { background-color: #fafafa; }
    .edit-profile-wrapper { max-width: 600px; margin: 40px auto; background: #fff; border: 1px solid #dbdbdb; border-radius: 4px; padding: 30px; box-shadow: 0 4px 12px rgba(0,0,0,0.05); }
    .edit-profile-wrapper h2 { margin-bottom: 25px; text-align: center; color: #262626; font-weight: 400; }
    .current-avatar-container { display: flex; justify-content: center; align-items: center; flex-direction: column; margin-bottom: 25px; }
    .current-avatar { width: 100px; height: 100px; border-radius: 50%; object-fit: cover; border: 1px solid #dbdbdb; background: #e0e0e0; margin-bottom: 10px; }
    .form-group { margin-bottom: 20px; display: flex; flex-direction: column; }
    .form-group label { font-weight: 600; margin-bottom: 8px; color: #262626; font-size: 14px; }
    .form-group input[type="text"], .form-group textarea { padding: 10px; border: 1px solid #dbdbdb; border-radius: 4px; font-size: 14px; outline: none; background: #fafafa; transition: border 0.3s; }
    .form-group input[type="text"]:focus, .form-group textarea:focus { border-color: #262626; background: #fff; }
    .form-group textarea { resize: vertical; height: 100px; }
</style>

<div class="main-container" style="display: block;">
    <div class="edit-profile-wrapper">
        <h2>Editar Perfil</h2>

        <?php if (isset($_GET['err'])): ?>
            <div class='alert' style="background:#fff0f0; color:#d93838; padding:10px; border-radius:4px; margin-bottom:15px; border:1px solid #ffd2d2;">
                <?= htmlspecialchars($_GET['err']) ?>
            </div>
        <?php endif; ?>

        <form action="processEditProfile.php" method="POST" enctype="multipart/form-data">
            
            <div class="current-avatar-container">
                <img src="<?= !empty($foto_perfil) ? htmlspecialchars($foto_perfil) : 'images/default_avatar.png' ?>" class="current-avatar" alt="Avatar">
            </div>

            <div class="form-group">
                <label>Alterar Foto de Perfil</label>
                <input type="file" name="avatar" accept="image/*">
            </div>

            <div class="form-group">
                <label>Localização / Paragem da FoodTruck 📍</label>
                <input type="text" name="localizacao" value="<?= htmlspecialchars($localizacao) ?>" placeholder="Ex: Taberna Teresa à esquina, Alcácer do Sal">
            </div>

            <div class="form-group">
                <label>Preferências Culinárias</label>
                <input type="text" name="preferencias" value="<?= htmlspecialchars($preferencias) ?>" placeholder="Ex: #sushi">
            </div>

            <div class="form-group">
                <label>Biografia / Descrição</label>
                <textarea name="biografia"><?= htmlspecialchars($biografia) ?></textarea>
            </div>

            <div style="display: flex; gap: 15px; margin-top: 30px;">
                <a href="perfil.php" class="btn-edit-profile" style="flex: 1; text-align: center; padding: 10px; line-height: 20px; border: 1px solid #dbdbdb; text-decoration:none; color:#262626; border-radius:4px; font-weight:600;">Cancelar</a>
                <button type="submit" class="btn-dark" style="flex: 2; padding: 10px; font-weight: 600; border-radius: 4px; cursor: pointer;">Guardar Alterações</button>
            </div>
        </form>
    </div>
</div>
</body>
</html>