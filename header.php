<?php
$current_page = basename($_SERVER['PHP_SELF']);
?>
<link rel="stylesheet" href="css/style.css">
<script src="js/script.js" defer></script>

<header class="navbar site-header">
    <a href="index.php" class="brand-link">
        <div class="brand">
            <div class="brand-logo">FZ</div>
            <div class="brand-text">
                <h1>FRAGZONE</h1>
                <span>CS2 TOURNAMENTS</span>
            </div>
        </div>
    </a>

    <button class="menu-toggle" aria-label="Abrir Menu" aria-expanded="false">☰</button>

    <nav class="nav-links">
        <a href="index.php" class="<?= $current_page === 'index.php' ? 'active' : '' ?>">Início</a>
        <a href="torneios.php" class="<?= in_array($current_page, ['torneios.php', 'torneio_detalhe.php']) ? 'active' : '' ?>">Torneios</a>
        <a href="equipas.php" class="<?= $current_page === 'equipas.php' ? 'active' : '' ?>">Equipas</a>
        <a href="jogadores.php" class="<?= $current_page === 'jogadores.php' ? 'active' : '' ?>">Jogadores</a>

        <?php if (is_logged_in()): ?>
            <a href="dashboard.php" class="<?= $current_page === 'dashboard.php' ? 'active' : '' ?>">Painel</a>
            <?php if (has_role(['admin', 'organizer'])): ?>
                <a href="admin.php" class="nav-admin <?= $current_page === 'admin.php' ? 'active' : '' ?>">Administração</a>
            <?php endif; ?>
            <a href="logout.php" class="nav-logout">Sair (<?= e($_SESSION['username']) ?>)</a>
        <?php else: ?>
            <a href="login.php" class="<?= $current_page === 'login.php' ? 'active' : '' ?>">Entrar</a>
            <a href="register.php" class="btn-primary-sm">Criar Conta</a>
        <?php endif; ?>
    </nav>
</header>

<?php if (!empty($db_error)): ?>
    <div class="main-wrapper" style="margin-bottom:0;">
        <div class="alert alert-danger">⚠️ <?= e($db_error) ?></div>
    </div>
<?php endif; ?>
