<?php require_once("header.php"); ?>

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
    <div class="auth-card glass-effect">
        <h2>Iniciar Sessão</h2>
        
        <?php if (isset($_GET['err'])): ?>
            <div class='alert'><?= htmlspecialchars($_GET['err']) ?></div>
        <?php endif; ?>

        <form action="processFormLogin.php" method="POST">
            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" required>
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" required>
            </div>
            <button type="submit" class="btn-dark btn-full">ENTRAR</button>
        </form>

        <div class="auth-links">
            Ainda não tens conta? <a href="formRegister.php">Registar</a>
        </div>
    </div>
</div>

</body>
</html>