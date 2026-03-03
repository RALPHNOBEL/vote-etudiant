<?php $title = "Administration - Connexion"; ?>
<?php ob_start(); ?>
<div class="admin-login">
    <h2>Connexion administrateur</h2>
    
    <?php if (isset($_SESSION['admin_flash_error'])): ?>
        <div class="error"><?= htmlspecialchars($_SESSION['admin_flash_error']); unset($_SESSION['admin_flash_error']); ?></div>
    <?php endif; ?>
    
    <form action="/admin/login" method="post">
        <div>
            <label for="email">Email :</label>
            <input type="email" name="email" id="email" required>
        </div>
        <div>
            <label for="mot_de_passe">Mot de passe :</label>
            <input type="password" name="mot_de_passe" id="mot_de_passe" required>
        </div>
        <button type="submit">Se connecter</button>
    </form>
</div>
<?php $content = ob_get_clean(); ?>
<?php require 'views/layout/header.php'; ?>
<?= $content ?>
<?php require 'views/layout/footer.php'; ?>