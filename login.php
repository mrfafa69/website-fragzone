<?php
require_once 'includes/db.php';

if (is_logged_in()) {
    header("Location: dashboard.php");
    exit;
}

$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $err = "Falha de verificação de segurança. Recarrega a página.";
    } else {
        $u = trim($_POST['username'] ?? '');
        $p = $_POST['password'] ?? '';
        if ($u && $p && $pdo) {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
            $stmt->execute([$u]);
            $user = $stmt->fetch();
            if ($user && password_verify($p, $user['password_hash'])) {
                session_regenerate_id(true);
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = $user['role'];
                header("Location: dashboard.php");
                exit;
            } else {
                $err = "Nome de utilizador ou palavra-passe incorretos.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar Sessão - FragZone</title>
</head>
<body>
    <?php include 'includes/header.php'; ?>
    <main class="main-wrapper">
        <div class="auth-box">
            <h2>Iniciar Sessão</h2>
            <?php if ($err): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endif; ?>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                <div class="form-field">
                    <label>Nome de Utilizador</label>
                    <input type="text" name="username" required>
                </div>
                <div class="form-field">
                    <label>Palavra-passe</label>
                    <input type="password" name="password" required>
                </div>
                <button type="submit" class="btn-block">Entrar na Plataforma</button>
            </form>
            <p style="margin-top:18px; font-size:13px; color:var(--text-muted); text-align:center;">
                Ainda não tens conta? <a href="register.php" style="color:#c084fc;">Regista-te gratuitamente</a>
            </p>
        </div>
    </main>
    <?php include 'includes/footer.php'; ?>
</body>
</html>
