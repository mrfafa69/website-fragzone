<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<nav style="background: #1e1e1e; padding: 15px 30px; margin-bottom: 25px; border-bottom: 2px solid #00ffcc; font-family: Arial, sans-serif; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 4px 10px rgba(0,0,0,0.5);">
    <div>
        <a href="index.php" style="color: #00ffcc; text-decoration: none; font-size: 22px; font-weight: bold; margin-right: 25px;">FragZone</a>
        <a href="index.php" style="color: #fff; margin-right: 15px; text-decoration: none;">Início</a>
        <a href="jogadores.php" style="color: #fff; margin-right: 15px; text-decoration: none;">Jogadores</a>
    </div>
    <div>
        <?php if (isset($_SESSION['user_id'])): ?>
            <span style="color: #aaa; margin-right: 15px;">Olá, <strong style="color:#fff;"><?= htmlspecialchars($_SESSION['username']) ?></strong></span>
            <a href="dashboard.php" style="color: #00ffcc; margin-right: 15px; text-decoration: none;">Dashboard</a>
            <a href="logout.php" style="color: #ff4d4d; text-decoration: none;">Logout</a>
        <?php else: ?>
            <a href="login.php" style="color: #00ffcc; margin-right: 15px; text-decoration: none;">Login</a>
            <a href="register.php" style="background: #00ffcc; color: #000; padding: 8px 16px; border-radius: 4px; text-decoration: none; font-weight: bold;">Registar</a>
        <?php endif; ?>
    </div>
</nav>
