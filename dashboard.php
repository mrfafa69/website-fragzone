<?php
require_once 'includes/db.php';

if (!is_logged_in()) {
    header("Location: login.php");
    exit;
}

$msg = '';
$msg_type = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pdo) {
    if (!verify_csrf()) {
        $msg = "Falha na verificação de segurança.";
        $msg_type = 'danger';
    } else {
        $steam_id = trim($_POST['steam_id'] ?? '');
        $upd = $pdo->prepare("UPDATE users SET steam_id = ? WHERE id = ?");
        $upd->execute([$steam_id ?: null, $_SESSION['user_id']]);
        $msg = "Perfil atualizado com sucesso!";
    }
}

$user = null;
$my_teams = [];
$my_tournaments = [];

if ($pdo) {
    $uStmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $uStmt->execute([$_SESSION['user_id']]);
    $user = $uStmt->fetch();

    $tStmt = $pdo->prepare("
        SELECT t.id, t.name, t.tag, tm.member_role
        FROM team_members tm
        JOIN teams t ON tm.team_id = t.id
        WHERE tm.user_id = ?
    ");
    $tStmt->execute([$_SESSION['user_id']]);
    $my_teams = $tStmt->fetchAll();

    $trStmt = $pdo->prepare("
        SELECT DISTINCT tour.id, tour.name, tour.format, tour.start_date, tour.status
        FROM tournament_registrations tr
        JOIN tournaments tour ON tr.tournament_id = tour.id
        LEFT JOIN team_members tm ON tr.team_id = tm.team_id
        WHERE tr.user_id = ? OR tm.user_id = ?
        ORDER BY tour.start_date DESC
    ");
    $trStmt->execute([$_SESSION['user_id'], $_SESSION['user_id']]);
    $my_tournaments = $trStmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Painel do Jogador - FragZone</title>
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <main class="main-wrapper">
        <div class="section-header">
            <div class="sub">ÁREA PESSOAL</div>
            <h3>Painel de <?= e($_SESSION['username']) ?></h3>
        </div>

        <?php if ($msg): ?>
            <div class="alert alert-<?= $msg_type ?>"><?= e($msg) ?></div>
        <?php endif; ?>

        <div class="dashboard-grid">
            <!-- Perfil e SteamID -->
            <div class="panel-box">
                <h4 style="margin-bottom:14px;">Dados da Conta & CS2</h4>
                <p style="margin-bottom:8px; color:var(--text-muted);">Email: <strong style="color:#fff;"><?= e($user['email'] ?? '') ?></strong></p>
                <p style="margin-bottom:18px; color:var(--text-muted);">Cargo: <span class="role-badge"><?= e($_SESSION['role']) ?></span></p>

                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                    <div class="form-field">
                        <label>Steam ID (para identificação nas partidas de CS2)</label>
                        <input type="text" name="steam_id" value="<?= e($user['steam_id'] ?? '') ?>" placeholder="Ex: STEAM_0:1:12345678">
                    </div>
                    <button type="submit" class="btn-primary-sm" style="border:none; cursor:pointer;">Guardar Perfil</button>
                </form>
            </div>

            <!-- As Minhas Equipas -->
            <div class="panel-box">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px;">
                    <h4>As Minhas Equipas</h4>
                    <a href="equipas.php" style="color:#c084fc; font-size:13px; text-decoration:none;">Gerir Equipas ↗</a>
                </div>
                <?php if (count($my_teams) > 0): ?>
                    <ul class="clean-list">
                        <?php foreach ($my_teams as $mt): ?>
                            <li>
                                <strong>[<?= e($mt['tag']) ?>] <?= e($mt['name']) ?></strong>
                                <span class="role-badge"><?= e($mt['member_role']) ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <p style="color:var(--text-muted);">Ainda não fazes parte de nenhuma equipa.</p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Histórico de Torneios -->
        <div class="section-header" style="margin-top:36px;">
            <div class="sub">COMPETIÇÕES</div>
            <h3>Os Meus Torneios</h3>
        </div>

        <div class="table-card">
            <table class="app-table">
                <thead>
                    <tr>
                        <th>Torneio</th>
                        <th>Formato</th>
                        <th>Data</th>
                        <th>Estado</th>
                        <th>Ação</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($my_tournaments) > 0): ?>
                        <?php foreach ($my_tournaments as $tour): ?>
                            <tr>
                                <td><strong><?= e($tour['name']) ?></strong></td>
                                <td><?= e($tour['format']) ?></td>
                                <td><?= date('d/m/Y', strtotime($tour['start_date'])) ?></td>
                                <td><span class="role-badge"><?= e($tour['status']) ?></span></td>
                                <td><a href="torneio_detalhe.php?id=<?= (int)$tour['id'] ?>" style="color:#c084fc;">Abrir Bracket ↗</a></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="5" style="text-align:center; color:var(--text-muted);">Ainda não estás inscrito em nenhum torneio.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>

    <?php include 'includes/footer.php'; ?>
</body>
</html>
