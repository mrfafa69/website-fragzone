<?php
require_once 'includes/db.php';

$q = trim($_GET['q'] ?? '');
$jogadores = [];

if ($pdo) {
    $sql = "SELECT u.id, u.username, u.steam_id, u.role, u.created_at,
                   (SELECT GROUP_CONCAT(CONCAT('[', t.tag, '] ', t.name) SEPARATOR ', ')
                    FROM team_members tm JOIN teams t ON tm.team_id = t.id WHERE tm.user_id = u.id) AS equipas
            FROM users u";
    if ($q !== '') {
        $sql .= " WHERE u.username LIKE ? OR u.steam_id LIKE ?";
        $stmt = $pdo->prepare($sql . " ORDER BY u.id ASC");
        $stmt->execute(["%$q%", "%$q%"]);
    } else {
        $stmt = $pdo->query($sql . " ORDER BY u.id ASC");
    }
    $jogadores = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Comunidade de Jogadores - FragZone</title>
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <main class="main-wrapper">
        <div class="section-header-row">
            <div class="section-header" style="margin-bottom:0;">
                <div class="sub">COMUNIDADE CS2</div>
                <h3>Jogadores Registados</h3>
            </div>

            <form method="GET" class="inline-form">
                <input type="text" name="q" value="<?= e($q) ?>" placeholder="Pesquisar nickname ou SteamID..." class="form-input-sm">
                <button type="submit" class="btn-secondary-sm">Pesquisar</button>
            </form>
        </div>

        <div class="table-card">
            <table class="app-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Jogador</th>
                        <th>Steam ID</th>
                        <th>Equipa(s)</th>
                        <th>Cargo</th>
                        <th>Membro Desde</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($jogadores) > 0): ?>
                        <?php foreach ($jogadores as $j): ?>
                        <tr>
                            <td>#<?= (int)$j['id'] ?></td>
                            <td><strong><?= e($j['username']) ?></strong></td>
                            <td><code><?= e($j['steam_id'] ?: '—') ?></code></td>
                            <td><?= e($j['equipas'] ?: 'Agente Livre') ?></td>
                            <td><span class="role-badge"><?= e($j['role']) ?></span></td>
                            <td><?= date('d/m/Y', strtotime($j['created_at'])) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="6" style="text-align:center;">Nenhum jogador encontrado.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>

    <?php include 'includes/footer.php'; ?>
</body>
</html>
