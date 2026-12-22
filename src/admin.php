<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once("lib/db.php");
require_once("lib/lib.php");

$has_access = false;
if (isset($_SESSION['idRole']) && $_SESSION['idRole'] == 1) {
    $has_access = true;
}


if ($has_access && $_SERVER['REQUEST_METHOD'] === 'POST') {
    dbConnect(ConfigFile);
    
   
    if (isset($_POST['update_role'])) {
        $target_user = mysqli_real_escape_string($ligacao, $_POST['user_id']);
        $new_role = mysqli_real_escape_string($ligacao, $_POST['new_role']);
        
        $check_exist = mysqli_query($ligacao, "SELECT * FROM `auth-permissions` WHERE idUser = '$target_user'");
        if (mysqli_num_rows($check_exist) > 0) {
            mysqli_query($ligacao, "UPDATE `auth-permissions` SET idRole = '$new_role' WHERE idUser = '$target_user'");
        } else {
            mysqli_query($ligacao, "INSERT INTO `auth-permissions` (idUser, idRole) VALUES ('$target_user', '$new_role')");
        }
        $msg_success = "Cargo de utilizador atualizado com sucesso!";
        if (isset($_SESSION['id']) && $_SESSION['id'] == $target_user) {
            $_SESSION['idRole'] = $new_role;
        }
    }
    

    if (isset($_POST['update_settings'])) {
        $settings = [
            'db_host' => $_POST['db_host'],
            'db_user' => $_POST['db_user'],
            'db_name' => $_POST['db_name'],
            'smtp_server' => $_POST['smtp_server'],
            'smtp_port' => $_POST['smtp_port'],
            'smtp_email' => $_POST['smtp_email']
        ];
        
        foreach ($settings as $chave => $valor) {
            $chave_clean = mysqli_real_escape_string($ligacao, $chave);
            $valor_clean = mysqli_real_escape_string($ligacao, $valor);
            mysqli_query($ligacao, "UPDATE ft_configuracao SET valor = '$valor_clean' WHERE chave = '$chave_clean'");
        }
        $msg_success = "Configuracoes do sistema atualizadas com sucesso!";
    }
    
    dbDisconnect();
}


$config = [];
if ($has_access) {
    dbConnect(ConfigFile);
    $resConfig = mysqli_query($ligacao, "SELECT * FROM ft_configuracao");
    if($resConfig) {
        while ($row = mysqli_fetch_array($resConfig)) {
            $config[$row['chave']] = $row['valor'];
        }
    }
    dbDisconnect();
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <title>Painel de Gestao - FoodTruck</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .admin-layout { max-width: 1000px; margin: 40px auto; padding: 0 20px; display: flex; flex-direction: column; gap: 30px; }
        .admin-box { background: #fff; padding: 25px; border-radius: 8px; border: 1px solid #dbdbdb; box-shadow: 0 4px 12px rgba(0,0,0,0.02); }
        .admin-box h3 { margin-top: 0; border-bottom: 1px solid #efefef; padding-bottom: 10px; margin-bottom: 20px; color: #262626; font-size: 18px; }
        .pin-container { max-width: 350px; margin: 100px auto; text-align: center; background: #fff; padding: 40px; border-radius: 8px; border: 1px solid #dbdbdb; }
        .admin-table { width: 100%; border-collapse: collapse; }
        .admin-table th, .admin-table td { border-bottom: 1px solid #efefef; padding: 12px; text-align: left; font-size: 14px; }
        .admin-table th { background: #f9f9f9; font-weight: 600; }
        .badge { padding: 4px 8px; border-radius: 4px; font-size: 11px; font-weight: bold; }
        .role-1 { background: #ffeaa7; color: #d63031; }
        .role-2 { background: #dff9fb; color: #0984e3; }
        .role-3 { background: #f5f5f5; color: #2d3436; }
        .form-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px; }
        .form-group { display: flex; flex-direction: column; gap: 6px; }
        .form-group label { font-size: 13px; font-weight: 600; color: #262626; }
        .form-group input { padding: 8px 12px; border: 1px solid #dbdbdb; border-radius: 6px; outline: none; font-size: 14px; }
    </style>
</head>
<body>

<?php require_once("header.php"); ?>

<?php if (!$has_access): ?>
    <div class="pin-container">
        <h2>Area Restrita 🔒</h2>
        <p style="color: #666; font-size: 14px;">Esta página é só para administradores.</p>
    </div>
<?php else: ?>
    <div class="admin-layout">
        <div style="display: flex; justify-content: space-between; align-items: center;">
            <h2>Painel de Administracao Geral</h2>
            <a href="index.php" style="text-decoration: none; color: #0095f6; font-weight: bold; font-size: 14px;">← Voltar ao Feed</a>
        </div>

        <?php if (isset($msg_success)): ?>
            <div style="background: #e8f5e9; color: #2e7d32; padding: 12px; border-radius: 6px; font-weight: bold; font-size: 14px; border: 1px solid #c8e6c9;"><?= $msg_success ?></div>
        <?php endif; ?>

        <div class="admin-box">
            <h3>Definicoes do Sistema (Base de Dados & Correio Eletronico)</h3>
            <form action="admin.php" method="POST">
                <div class="form-grid">
                    <div class="form-group">
                        <label>Host da Base de Dados</label>
                        <input type="text" name="db_host" value="<?= htmlspecialchars($config['db_host'] ?? '') ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Utilizador da Base de Dados</label>
                        <input type="text" name="db_user" value="<?= htmlspecialchars($config['db_user'] ?? '') ?>" required>
                    </div>
                    <div class="form-group" style="grid-column: span 2;">
                        <label>Nome da Base de Dados</label>
                        <input type="text" name="db_name" value="<?= htmlspecialchars($config['db_name'] ?? '') ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Servidor SMTP (Email)</label>
                        <input type="text" name="smtp_server" value="<?= htmlspecialchars($config['smtp_server'] ?? '') ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Porta SMTP</label>
                        <input type="text" name="smtp_port" value="<?= htmlspecialchars($config['smtp_port'] ?? '') ?>" required>
                    </div>
                    <div class="form-group" style="grid-column: span 2;">
                        <label>Email de Suporte do Sistema</label>
                        <input type="email" name="smtp_email" value="<?= htmlspecialchars($config['smtp_email'] ?? '') ?>" required>
                    </div>
                </div>
                <div style="margin-top: 20px; text-align: right;">
                    <button type="submit" name="update_settings" class="btn-dark" style="padding: 8px 20px; border-radius: 6px;">Guardar Configuracoes</button>
                </div>
            </form>
        </div>

        <div class="admin-box">
            <h3>Gestao de Utilizadores & Permissoes</h3>
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Nome de Utilizador</th>
                        <th>E-mail</th>
                        <th>Nivel Atual</th>
                        <th>Alterar Cargo</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    dbConnect(ConfigFile);
                    $sql_users = "SELECT u.idUser, u.name, u.email, p.idRole 
                                  FROM `auth-basic` u 
                                  LEFT JOIN `auth-permissions` p ON u.idUser = p.idUser 
                                  ORDER BY u.name ASC";
                    $res_users = mysqli_query($ligacao, $sql_users);

                    while ($user = mysqli_fetch_array($res_users)):
                        $role = isset($user['idRole']) ? $user['idRole'] : 3;
                        $role_name = "Utilizador (Role 3)";
                        if ($role == 1) $role_name = "Administrador (Role 1)";
                        if ($role == 2) $role_name = "Simpatizante (Role 2)";
                    ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($user['name']) ?></strong></td>
                        <td><?= htmlspecialchars($user['email']) ?></td>
                        <td><span class="badge role-<?= $role ?>"><?= $role_name ?></span></td>
                        <td>
                            <form action="admin.php" method="POST" style="display: flex; gap: 5px; margin: 0;">
                                <input type="hidden" name="user_id" value="<?= $user['idUser'] ?>">
                                <select name="new_role" style="padding: 4px; border-radius: 4px; border: 1px solid #dbdbdb;">
                                    <option value="3" <?= $role == 3 ? 'selected' : '' ?>>Utilizador (Role 3)</option>
                                    <option value="2" <?= $role == 2 ? 'selected' : '' ?>>Simpatizante (Role 2)</option>
                                    <option value="1" <?= $role == 1 ? 'selected' : '' ?>>Administrador (Role 1)</option>
                                </select>
                                <button type="submit" name="update_role" class="btn-dark" style="padding: 4px 10px; font-size: 12px; border-radius: 4px;">Guardar</button>
                            </form>
                        </td>
                    </tr>
                    <?php endwhile; dbDisconnect(); ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

</body>
</html>