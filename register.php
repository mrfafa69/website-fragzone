<?php
require_once 'includes/db.php';

if (is_logged_in()) {
    header("Location: dashboard.php");
    exit;
}

$msg = '';
$msg_type = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $msg = "Falha de segurança (CSRF).";
        $msg_type = 'danger';
    } else {
        $u = trim($_POST['username'] ?? '');
        $e = trim($_POST['email'] ?? '');
        $steam = trim($_POST['steam_id'] ?? '');
        $p = $_POST['password'] ?? '';

        if (strlen($u) < 3 || strlen($p) < 6) {
            $msg = "O utilizador deve ter pelo menos 3 caracteres e a palavra-passe 6 caracteres.";
            $msg_type = 'danger';
        } elseif (!filter_var($e, FILTER_VALIDATE_EMAIL)) {
            $msg = "Endereço de email inválido.";
            $msg_type = 'danger';
        } elseif ($pdo) {
            try {
                $stmt = $pdo->prepare("INSERT INTO users (username, email, steam_id, password_hash, role) VALUES (?, ?, ?, ?, 'player')");
                $stmt->execute([$u, $e, $steam ?: null, password_hash($p, PASSWORD_BCRYPT)]);
                $msg = "Conta criada com sucesso! Já podes iniciar sessão.";
            } catch (Exception $ex) {
                $msg = "Esse nome de utilizador ou email já está registado.";
                $msg_type = 'danger';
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
    <title>Criar Conta - FragZone</title>
</head>
<body>
    <?php include 'includes/header.php'; ?>
    <main class="main-wrapper">
        <div class="auth-box">
            <h2>Criar Conta</h2>
            <?php if ($msg): ?>
                <div class="alert alert-<?= $msg_type ?>">
                    <?= e($msg) ?>
                    <?php if ($msg_type === 'success'): ?> <a href="login.php" style="color:#fff; text-decoration:underline;">Entrar agora</a><?php endif; ?>
                </div>
            <?php endif; ?>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                <div class="form-field">
                    <label>Nickname / Utilizador *</label>
                    <input type="text" name="username" minlength="3" required>
                </div>
                <div class="form-field">
                    <label>Email *</label>
                    <input type="email" name="email" required>
                </div>
                <div class="form-field">
                    <label>Steam ID (Opcional)</label>
                    <input type="text" name="steam_id" placeholder="Ex: STEAM_0:1:12345678">
                </div>
                <div class="form-field">
                    <label>Palavra-passe (mín. 6 caracteres) *</label>
                    <input type="password" name="password" minlength="6" required>
                </div>
                <button type="submit" class="btn-block">Criar Conta Gratuita</button>
            </form>
        </div>
    </main>
    <?php include 'includes/footer.php'; ?>
</body>
</html>
