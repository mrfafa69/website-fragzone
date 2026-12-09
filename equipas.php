<?php
require_once 'includes/db.php';

$msg = '';
$msg_type = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && is_logged_in() && $pdo) {
    if (!verify_csrf()) {
        $msg = "Erro de validação de segurança (CSRF).";
        $msg_type = 'danger';
    } else {
        $action = $_POST['action'] ?? '';

        // Criar Equipa
        if ($action === 'create_team') {
            $name = trim($_POST['name'] ?? '');
            $tag = strtoupper(trim($_POST['tag'] ?? ''));
            $desc = trim($_POST['description'] ?? '');

            if (strlen($name) < 3 || strlen($tag) < 2 || strlen($tag) > 6) {
                $msg = "O nome da equipa deve ter pelo menos 3 caracteres e a TAG entre 2 e 6 letras.";
                $msg_type = 'danger';
            } else {
                try {
                    $pdo->beginTransaction();
                    $stmt = $pdo->prepare("INSERT INTO teams (name, tag, description, captain_id) VALUES (?, ?, ?, ?)");
                    $stmt->execute([$name, $tag, $desc, $_SESSION['user_id']]);
                    $team_id = (int)$pdo->lastInsertId();

                    $mStmt = $pdo->prepare("INSERT INTO team_members (team_id, user_id, member_role) VALUES (?, ?, 'Capitão')");
                    $mStmt->execute([$team_id, $_SESSION['user_id']]);
                    $pdo->commit();
                    $msg = "Equipa [$tag] $name criada com sucesso!";
                } catch (Exception $ex) {
                    $pdo->rollBack();
                    $msg = "Já existe uma equipa com esse nome.";
                    $msg_type = 'danger';
                }
            }
        }

        // Juntar-se a Equipa existente
        if ($action === 'join_team') {
            $team_id = (int)($_POST['team_id'] ?? 0);
            $cntStmt = $pdo->prepare("SELECT COUNT(*) FROM team_members WHERE team_id = ?");
            $cntStmt->execute([$team_id]);
            $total_membros = (int)$cntStmt->fetchColumn();

            if ($total_membros >= 7) {
                $msg = "Esta equipa já atingiu o limite máximo de 7 jogadores (5 titulares + 2 suplentes).";
                $msg_type = 'danger';
            } else {
                try {
                    $jStmt = $pdo->prepare("INSERT INTO team_members (team_id, user_id, member_role) VALUES (?, ?, 'Titular')");
                    $jStmt->execute([$team_id, $_SESSION['user_id']]);
                    $msg = "Entraste na equipa com sucesso!";
                } catch (Exception $ex) {
                    $msg = "Já pertences a esta equipa.";
                    $msg_type = 'danger';
                }
            }
        }
    }
}

$teams = [];
if ($pdo) {
    $stmt = $pdo->query("
        SELECT t.*, u.username AS captain_name,
               (SELECT COUNT(*) FROM team_members tm WHERE tm.team_id = t.id) AS member_count
        FROM teams t
        JOIN users u ON t.captain_id = u.id
        ORDER BY t.created_at DESC
    ");
    $teams = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Equipas - FragZone</title>
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <main class="main-wrapper">
        <div class="section-header">
            <div class="sub">E-SPORTS ROSTERS CS2</div>
            <h3>Equipas Registadas</h3>
        </div>

        <?php if ($msg): ?>
            <div class="alert alert-<?= $msg_type ?>"><?= e($msg) ?></div>
        <?php endif; ?>

        <?php if (is_logged_in()): ?>
            <div class="panel-box" style="margin-bottom:36px;">
                <h3 style="margin-bottom:16px;">Criar Nova Equipa 5v5</h3>
                <form method="POST" class="grid-form">
                    <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                    <input type="hidden" name="action" value="create_team">
                    <div class="form-field" style="margin-bottom:0;">
                        <label>Nome da Equipa</label>
                        <input type="text" name="name" placeholder="Ex: Lusitania Five" required>
                    </div>
                    <div class="form-field" style="margin-bottom:0;">
                        <label>TAG (2 a 6 letras)</label>
                        <input type="text" name="tag" maxlength="6" placeholder="Ex: LUS" required>
                    </div>
                    <div class="form-field" style="margin-bottom:0;">
                        <label>Descrição / Lema</label>
                        <input type="text" name="description" placeholder="Equipa competitiva de CS2">
                    </div>
                    <div style="display:flex; align-items:flex-end;">
                        <button type="submit" class="btn-primary-sm" style="border:none; cursor:pointer; width:100%; height:46px;">Criar Equipa</button>
                    </div>
                </form>
            </div>
        <?php endif; ?>

        <div class="cards-grid">
            <?php foreach ($teams as $tm): ?>
                <?php
                    $mList = [];
                    if ($pdo) {
                        $ms = $pdo->prepare("SELECT u.username, tm.member_role FROM team_members tm JOIN users u ON tm.user_id = u.id WHERE tm.team_id = ?");
                        $ms->execute([$tm['id']]);
                        $mList = $ms->fetchAll();
                    }
                ?>
                <div class="t-card">
                    <div>
                        <div class="t-badge-group">
                            <span class="badge-cs2">[<?= e($tm['tag']) ?>]</span>
                            <span class="role-badge"><?= (int)$tm['member_count'] ?> / 7 Jogadores</span>
                        </div>
                        <h4><?= e($tm['name']) ?></h4>
                        <p class="desc"><?= e($tm['description'] ?: 'Sem descrição definida.') ?></p>

                        <div class="roster-box">
                            <small style="color:var(--text-muted); font-weight:700; display:block; margin-bottom:6px;">LINEUP ATUAL:</small>
                            <?php foreach ($mList as $mb): ?>
                                <span class="member-pill"><?= e($mb['username']) ?> (<?= e($mb['member_role']) ?>)</span>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div>
                        <div class="t-meta-row">
                            <span>👑 Capitão: <strong><?= e($tm['captain_name']) ?></strong></span>
                            <?php if (is_logged_in()): ?>
                                <form method="POST" style="margin:0;">
                                    <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                                    <input type="hidden" name="action" value="join_team">
                                    <input type="hidden" name="team_id" value="<?= (int)$tm['id'] ?>">
                                    <button type="submit" class="btn-mini">Entrar na Equipa</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </main>

    <?php include 'includes/footer.php'; ?>
</body>
</html>
