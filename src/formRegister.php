<?php require_once("header.php"); ?>

<script src="https://www.google.com/recaptcha/api.js" async defer></script>

<div class="feed-blur-bg">
    <div class="main-container">
        <aside class="sidebar" style="background: #e0e0e0;"></aside>
        <main class="feed-grid">
            <article class="post-card"><div class="post-image" style="height: 250px; background: #d1d8e0;"></div></article>
            <article class="post-card"><div class="post-image" style="height: 450px; background: #a5b1c2;"></div></article>
            <article class="post-card"><div class="post-image" style="height: 320px; background: #fed330;"></div></article>
        </main>
    </div>
</div>

<div class="auth-wrapper overlay-mode">
    <div class="auth-card glass-effect" style="max-width: 450px; margin: 40px 0;">
        <h2>Criar Conta</h2>

        <?php if (isset($_GET['err'])): ?>
            <div class='alert'><?= htmlspecialchars($_GET['err']) ?></div>
        <?php endif; ?>

        <form action="processFormRegister.php" method="POST" enctype="multipart/form-data">
            
            <div class="form-group">
                <label>Nome Completo / Username</label>
                <input type="text" name="username" required>
            </div>
            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" required>
            </div>
            <div class="form-group" style="display: flex; gap: 10px;">
                <div style="flex: 1;">
                    <label>Password</label>
                    <input type="password" name="password" required>
                </div>
                <div style="flex: 1;">
                    <label>Confirmar</label>
                    <input type="password" name="password2" required>
                </div>
            </div>

            <div class="divider"></div>

            <div class="form-group">
                <label>Foto de Perfil (Opcional)</label>
                <input type="file" name="profile_pic" accept="image/*" class="file-upload">
            </div>

            <div class="form-group">
                <label>Comida Preferida</label>
                <div class="preferences-grid">
                    <label><input type="checkbox" name="pref[]" value="Sushi"> Sushi</label>
                    <label><input type="checkbox" name="pref[]" value="Hamburgueres"> Hambúrgueres</label>
                    <label><input type="checkbox" name="pref[]" value="Asiatica"> Asiática</label>
                    <label><input type="checkbox" name="pref[]" value="Sobremesas"> Sobremesas</label>
                </div>
            </div>
            
            <div class="form-group" style="margin-top: 20px; display: flex; justify-content: center;">
                <div class="g-recaptcha" data-sitekey="<?= htmlspecialchars(getenv('RECAPTCHA_SITE_KEY')) ?>"></div>
            </div>

            <button type="submit" class="btn-dark btn-full">CONCLUIR REGISTO</button>
        </form>

        <div class="auth-links">
            Já tens conta? <a href="formLogin.php">Entrar</a>
        </div>
    </div>
</div>

</body>
</html>