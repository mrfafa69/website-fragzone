<?php
require_once 'includes/db.php';

$id = (int)($_GET['id'] ?? 0);
$msg = '';
$msg_type = 'success';

if (!$pdo || $id <= 0) {
    header("Location: torneios.php");
    exit;
}

// Buscar dados do torneio
$stmt = $pdo->prepare("SELECT * FROM tournaments WHERE id = ?");
$stmt->execute([$id]);
$torneio = $stmt->fetch();

if (!$torneio) {
    header("Location: torneios.php");
    exit;
}

// Processar ações POST (Inscrição ou Submissão de Resultado)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && is_logged_in()) {
    if (!verify_csrf()) {
        $msg = "Pedido inválido (falha na verificação de segurança CSRF).";
        $msg_type = 'danger';
    } else {
        $action = $_POST['action'] ?? '';

        // A) INSCREVER NO TORNEIO
        if ($action === 'register_tournament' && $torneio['status'] === 'Inscrições Abertas') {
            $stmtCount = $pdo->prepare("SELECT COUNT(*) FROM tournament_registrations WHERE tournament_id = ? AND status = 'Confirmada'");
            $stmtCount->execute([$id]);
            $atual = (int)$stmtCount->fetchColumn();

            if ($atual >= (int)$torneio['max_participants']) {
                $msg = "Este torneio já atingiu o limite máximo de participantes.";
                $msg_type = 'danger';
            } elseif ($torneio['format'] === 'Individual 1v1') {
                // Verificar duplicado
                $chk = $pdo->prepare("SELECT id FROM tournament_registrations WHERE tournament_id = ? AND user_id = ?");
                $chk->execute([$id, $_SESSION['user_id']]);
                if ($chk->fetch()) {
                    $msg = "Já estás inscrito neste torneio individual!";
                    $msg_type = 'danger';
                } else {
                    $ins = $pdo->prepare("INSERT INTO tournament_registrations (tournament_id, user_id, status) VALUES (?, ?, 'Confirmada')");
                    $ins->execute([$id, $_SESSION['user_id']]);
                    $msg = "Inscrição individual confirmada com sucesso!";
                }
            } else {
                // Equipas 5v5 (apenas o capitão inscreve a equipa)
                $team_id = (int)($_POST['team_id'] ?? 0);
                $chkTeam = $pdo->prepare("SELECT id, name FROM teams WHERE id = ? AND captain_id = ?");
                $chkTeam->execute([$team_id, $_SESSION['user_id']]);
                $team = $chkTeam->fetch();

                if (!$team) {
                    $msg = "Apenas o capitão da equipa pode efetuar a inscrição.";
                    $msg_type = 'danger';
                } else {
                    $chkDup = $pdo->prepare("SELECT id FROM tournament_registrations WHERE tournament_id = ? AND team_id = ?");
                    $chkDup->execute([$id, $team_id]);
                    if ($chkDup->fetch()) {
                        $msg = "A equipa {$team['name']} já está inscrita neste torneio.";
                        $msg_type = 'danger';
                    } else {
                        $ins = $pdo->prepare("INSERT INTO tournament_registrations (tournament_id, team_id, status) VALUES (?, ?, 'Confirmada')");
                        $ins->execute([$id, $team_id]);
                        $msg = "Equipa " . e($team['name']) . " inscrita com sucesso!";
                    }
                }
            }
        }

        // B) SUBMETER RESULTADO DA PARTIDA (Fica 'Aguardando Validação' até o Admin aprovar)
        if ($action === 'report_score') {
            $match_id = (int)($_POST['match_id'] ?? 0);
            $score1 = max(0, min(99, (int)($_POST['score1'] ?? 0)));
            $score2 = max(0, min(99, (int)($_POST['score2'] ?? 0)));

            if ($score1 === $score2) {
                $msg = "No CS2 as eliminatórias não podem terminar empatadas (inclui rondas de Overtime).";
                $msg_type = 'danger';
            } else {
                $mStmt = $pdo->prepare("SELECT * FROM matches WHERE id = ? AND tournament_id = ?");
                $mStmt->execute([$match_id, $id]);
                $match = $mStmt->fetch();

                if ($match && $match['status'] !== 'Validado' && $match['participant1_name'] !== 'A definir' && $match['participant2_name'] !== 'A definir') {
                    $winner = ($score1 > $score2) ? $match['participant1_name'] : $match['participant2_name'];
                    $upd = $pdo->prepare("UPDATE matches SET score1 = ?, score2 = ?, winner_name = ?, status = 'Aguardando Validação' WHERE id = ?");
                    $upd->execute([$score1, $score2, $winner, $match_id]);
                    $msg = "Resultado submetido ($score1 - $score2). Aguarda agora validação da administração.";
                }
            }
        }
    }
}

// Listar inscritos
if ($torneio['format'] === 'Individual 1v1') {
    $regStmt = $pdo->prepare("
        SELECT tr.*, u.username AS participant_name, u.steam_id
        FROM tournament_registrations tr
        JOIN users u ON tr.user_id = u.id
        WHERE tr.tournament_id = ? AND tr.status = 'Confirmada'
        ORDER BY tr.registered_at ASC
    ");
} else {
    $regStmt = $pdo->prepare("
        SELECT tr.*, CONCAT('[', tm.tag, '] ', tm.name) AS participant_name, u.username AS captain_name
        FROM tournament_registrations tr
        JOIN teams tm ON tr.team_id = tm.id
        JOIN users u ON tm.captain_id = u.id
        WHERE tr.tournament_id = ? AND tr.status = 'Confirmada'
        ORDER BY tr.registered_at ASC
    ");
}
$regStmt->execute([$id]);
$inscritos = $regStmt->fetchAll();

// Equipas onde o utilizador logado é capitão
$my_captain_teams = [];
if (is_logged_in() && $torneio['format'] === 'Equipas 5v5') {
    $tStmt = $pdo->prepare("SELECT id, name, tag FROM teams WHERE captain_id = ?");
    $tStmt->execute([$_SESSION['user_id']]);
    $my_captain_teams = $tStmt->fetchAll();
}

// Buscar partidas agrupadas por ronda
$mStmt = $pdo->prepare("SELECT * FROM matches WHERE tournament_id = ? ORDER BY round_number ASC, match_order ASC");
$mStmt->execute([$id]);
$all_matches = $mStmt->fetchAll();

$rounds = [];
foreach ($all_matches as $m) {
    $rounds[$m['round_number']]['name'] = $m['round_name'];
    $rounds[$m['round_number']]['matches'][] = $m;
}

// Verificar vencedor final
$champion = null;
if (!empty($rounds)) {
    $lastRound = end($rounds);
    if (count($lastRound['matches']) === 1 && $lastRound['matches'][0]['status'] === 'Validado') {
        $champion = $lastRound['matches'][0]['winner_name'];
    }
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($torneio['name']) ?> - FragZone</title>
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <main class="main-wrapper">
        <a href="torneios.php" class="back-link">← Voltar aos Torneios</a>

        <?php if ($msg): ?>
            <div class="alert alert-<?= $msg_type ?>"><?= e($msg) ?></div>
        <?php endif; ?>

        <?php if ($champion): ?>
            <div class="champion-banner">
                <span>🏆 CAMPEÃO DO TORNEIO</span>
                <h2><?= e($champion) ?></h2>
            </div>
        <?php endif; ?>

        <div class="hero-banner" style="padding:36px;">
            <div class="t-badge-group" style="justify-content:flex-start; gap:12px;">
                <span class="badge-cs2"><?= e($torneio['game']) ?> · <?= e($torneio['format']) ?></span>
                <span class="role-badge"><?= e($torneio['status']) ?></span>
                <span class="role-badge" style="color:#10b981; border-color:rgba(16,185,129,0.3); background:rgba(16,185,129,0.12);"><?= e($torneio['entry_fee']) ?></span>
            </div>
            <h2 style="font-size:32px; margin-top:8px;"><?= e($torneio['name']) ?></h2>
            <p><?= e($torneio['description']) ?></p>
            <div class="t-meta-row" style="max-width:650px;">
                <span>📅 Data: <strong><?= date('d/m/Y', strtotime($torneio['start_date'])) ?></strong></span>
                <span>👥 Inscritos: <strong><?= count($inscritos) ?> / <?= (int)$torneio['max_participants'] ?></strong></span>
                <span>🏅 Prémio: <strong><?= e($torneio['prize']) ?></strong></span>
            </div>
        </div>

        <!-- SECÇÃO DE INSCRIÇÃO -->
        <?php if ($torneio['status'] === 'Inscrições Abertas'): ?>
            <div class="panel-box" style="margin-bottom:32px;">
                <h3 style="margin-bottom:12px;">Inscrição Gratuita</h3>
                <?php if (!is_logged_in()): ?>
                    <p style="color:var(--text-muted);">Para te inscreveres neste torneio precisas de <a href="login.php" style="color:#c084fc;">iniciar sessão</a> ou <a href="register.php" style="color:#c084fc;">criar uma conta</a>.</p>
                <?php elseif ($torneio['format'] === 'Individual 1v1'): ?>
                    <form method="POST">
                        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                        <input type="hidden" name="action" value="register_tournament">
                        <p style="color:var(--text-muted); margin-bottom:14px;">Vais inscrever-te como jogador individual: <strong><?= e($_SESSION['username']) ?></strong>.</p>
                        <button type="submit" class="btn-primary-sm" style="border:none; cursor:pointer;">Confirmar Inscrição 1v1</button>
                    </form>
                <?php else: ?>
                    <?php if (count($my_captain_teams) > 0): ?>
                        <form method="POST" class="inline-form">
                            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                            <input type="hidden" name="action" value="register_tournament">
                            <select name="team_id" class="form-select" required>
                                <?php foreach ($my_captain_teams as $mt): ?>
                                    <option value="<?= (int)$mt['id'] ?>">[<?= e($mt['tag']) ?>] <?= e($mt['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" class="btn-primary-sm" style="border:none; cursor:pointer;">Inscrever Equipa</button>
                        </form>
                    <?php else: ?>
                        <p style="color:var(--text-muted);">Apenas capitães de equipa podem inscrever equipas 5v5. <a href="equipas.php" style="color:#c084fc;">Cria a tua equipa aqui</a>.</p>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <!-- QUADRO DE ELIMINATÓRIAS (BRACKET) -->
        <div class="section-header">
            <div class="sub">PROGRESSÃO DA COMPETIÇÃO</div>
            <h3>Quadro de Eliminatórias</h3>
        </div>

        <?php if (count($rounds) > 0): ?>
            <div class="bracket-wrapper">
                <?php foreach ($rounds as $rNum => $roundData): ?>
                    <div class="bracket-round">
                        <div class="round-title"><?= e($roundData['name']) ?></div>
                        <?php foreach ($roundData['matches'] as $m): ?>
                            <div class="match-card">
                                <div class="match-header">
                                    <span>Jogo #<?= (int)$m['match_order'] ?></span>
                                    <span class="match-status status-<?= strtolower(str_replace(' ', '-', $m['status'])) ?>">
                                        <?= e($m['status']) ?>
                                    </span>
                                </div>

                                <?php
$p1 = $m['participant1_name'] ?? 'A definir';
$p2 = $m['participant2_name'] ?? 'A definir';
$winner = $m['winner_name'] ?? null;
$s1 = $m['score1'] ?? null;
$s2 = $m['score2'] ?? null;
?>
<div class="match-team <?= ($winner && $winner === $p1) ? 'winner' : '' ?>">
    <span><?= e($p1) ?></span>
    <strong><?= $s1 !== null ? (int)$s1 : '-' ?></strong>
</div>
<div class="match-team <?= ($winner && $winner === $p2) ? 'winner' : '' ?>">
    <span><?= e($p2) ?></span>
    <strong><?= $s2 !== null ? (int)$s2 : '-' ?></strong>
</div><span><?= e($m['participant2_name']) ?></span>
                                    <strong><?= $m['score2'] !== null ? (int)$m['score2'] : '-' ?></strong>
                                </div>

                                <!-- Formulário para jogadores reportarem resultado se ainda não estiver validado -->
                                <?php if (is_logged_in() && $m['status'] !== 'Validado' && $m['participant1_name'] !== 'A definir' && $m['participant2_name'] !== 'A definir'): ?>
                                    <details class="report-details">
                                        <summary>Submeter Resultado CS2</summary>
                                        <form method="POST" class="score-form">
                                            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                                            <input type="hidden" name="action" value="report_score">
                                            <input type="hidden" name="match_id" value="<?= (int)$m['id'] ?>">
                                            <input type="number" name="score1" min="0" max="99" placeholder="Rondas P1" required>
                                            <span>:</span>
                                            <input type="number" name="score2" min="0" max="99" placeholder="Rondas P2" required>
                                            <button type="submit" class="btn-mini">Enviar</button>
                                        </form>
                                    </details>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="panel-box" style="margin-bottom:32px;">
                <p style="color:var(--text-muted);">O quadro de eliminatórias ainda não foi gerado pela organização. Assim que as inscrições encerrarem, os confrontos aparecerão aqui.</p>
            </div>
        <?php endif; ?>

        <!-- LISTA DE PARTICIPANTES INSCRITOS -->
        <div class="section-header" style="margin-top:40px;">
            <div class="sub">LISTA OFICIAL</div>
            <h3>Participantes Inscritos (<?= count($inscritos) ?>)</h3>
        </div>

        <div class="table-card">
            <table class="app-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Participante / Equipa</th>
                        <th><?= $torneio['format'] === 'Individual 1v1' ? 'Steam ID' : 'Capitão' ?></th>
                        <th>Estado</th>
                        <th>Data de Inscrição</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($inscritos) > 0): ?>
                        <?php foreach ($inscritos as $idx => $ins): ?>
                            <tr>
                                <td><?= $idx + 1 ?></td>
                                <td><strong><?= e($ins['participant_name']) ?></strong></td>
                                <td><?= e($torneio['format'] === 'Individual 1v1' ? ($ins['steam_id'] ?: 'Não associado') : $ins['captain_name']) ?></td>
                                <td><span class="badge-status-open"><?= e($ins['status']) ?></span></td>
                                <td><?= date('d/m/Y H:i', strtotime($ins['registered_at'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="5" style="text-align:center; color:var(--text-muted);">Ainda não existem inscritos neste torneio.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>

    <?php include 'includes/footer.php'; ?>
</body>
</html>
