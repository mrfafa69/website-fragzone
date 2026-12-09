<?php
require_once 'includes/db.php';

if (!has_role(['admin', 'organizer'])) {
    header("Location: index.php");
    exit;
}

$msg = '';
$msg_type = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pdo) {
    if (!verify_csrf()) {
        $msg = "Falha de segurança (CSRF).";
        $msg_type = 'danger';
    } else {
        $action = $_POST['action'] ?? '';

        // 1. CRIAR NOVO TORNEIO
        if ($action === 'create_tournament') {
            $name = trim($_POST['name'] ?? '');
            $desc = trim($_POST['description'] ?? '');
            $format = $_POST['format'] ?? 'Equipas 5v5';
            $prize = trim($_POST['prize'] ?? 'Troféu Digital');
            $max_p = (int)($_POST['max_participants'] ?? 8);
            $start_date = $_POST['start_date'] ?? date('Y-m-d');

            if ($name !== '') {
                $stmt = $pdo->prepare("INSERT INTO tournaments (name, description, format, prize, max_participants, start_date, created_by) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$name, $desc, $format, $prize, $max_p, $start_date, $_SESSION['user_id']]);
                $msg = "Torneio '$name' criado com sucesso!";
            }
        }

        // 2. GERAR CONFRONTOS ELIMINATÓRIOS AUTOMATICAMENTE
        if ($action === 'generate_bracket') {
            $t_id = (int)($_POST['tournament_id'] ?? 0);
            $tStmt = $pdo->prepare("SELECT * FROM tournaments WHERE id = ?");
            $tStmt->execute([$t_id]);
            $t = $tStmt->fetch();

            if ($t) {
                if ($t['format'] === 'Individual 1v1') {
                    $pStmt = $pdo->prepare("SELECT u.username AS pname FROM tournament_registrations tr JOIN users u ON tr.user_id = u.id WHERE tr.tournament_id = ? AND tr.status = 'Confirmada'");
                } else {
                    $pStmt = $pdo->prepare("SELECT CONCAT('[', tm.tag, '] ', tm.name) AS pname FROM tournament_registrations tr JOIN teams tm ON tr.team_id = tm.id WHERE tr.tournament_id = ? AND tr.status = 'Confirmada'");
                }
                $pStmt->execute([$t_id]);
                $participants = $pStmt->fetchAll(PDO::FETCH_COLUMN);

                if (count($participants) < 2) {
                    $msg = "São necessários pelo menos 2 inscritos para gerar confrontos.";
                    $msg_type = 'danger';
                } else {
                    shuffle($participants);
                    // Limpar jogos anteriores se existirem
                    $pdo->prepare("DELETE FROM matches WHERE tournament_id = ?")->execute([$t_id]);

                    $total = count($participants);
                    $roundName = ($total <= 2) ? 'Grande Final' : (($total <= 4) ? 'Meias-Finais' : 'Quartos de Final');

                    $order = 1;
                    for ($i = 0; $i < $total; $i += 2) {
                        $p1 = $participants[$i];
                        $p2 = $participants[$i + 1] ?? 'BYE (Apurado)';
                        $winner = ($p2 === 'BYE (Apurado)') ? $p1 : null;
                        $st = ($p2 === 'BYE (Apurado)') ? 'Validado' : 'Agendado';

                        $insM = $pdo->prepare("INSERT INTO matches (tournament_id, round_number, round_name, match_order, participant1_name, participant2_name, winner_name, status) VALUES (?, 1, ?, ?, ?, ?, ?, ?)");
                        $insM->execute([$t_id, $roundName, $order++, $p1, $p2, $winner, $st]);
                    }

                    // Criar ronda seguinte vazia se houver mais de 2 participantes
                    if ($total > 2) {
                        $nextRoundName = ($total <= 4) ? 'Grande Final' : 'Meias-Finais';
                        $nextMatches = (int)ceil(($total / 2) / 2);
                        for ($j = 1; $j <= $nextMatches; $j++) {
                            $insNext = $pdo->prepare("INSERT INTO matches (tournament_id, round_number, round_name, match_order, participant1_name, participant2_name, status) VALUES (?, 2, ?, ?, 'A definir', 'A definir', 'Agendado')");
                            $insNext->execute([$t_id, $nextRoundName, $j]);
                        }
                    }

                    $pdo->prepare("UPDATE tournaments SET status = 'Em Curso' WHERE id = ?")->execute([$t_id]);
                    $msg = "Quadro eliminatório gerado e torneio colocado 'Em Curso'!";
                }
            }
        }

        // 3. VALIDAR RESULTADO E AVANÇAR VENCEDOR PARA A RONDA SEGUINTE
        if ($action === 'validate_match') {
            $m_id = (int)($_POST['match_id'] ?? 0);
            $score1 = (int)($_POST['score1'] ?? 0);
            $score2 = (int)($_POST['score2'] ?? 0);

            $mStmt = $pdo->prepare("SELECT * FROM matches WHERE id = ?");
            $mStmt->execute([$m_id]);
            $m = $mStmt->fetch();

            if ($m && $score1 !== $score2) {
                $winner = ($score1 > $score2) ? $m['participant1_name'] : $m['participant2_name'];

                $upd = $pdo->prepare("UPDATE matches SET score1 = ?, score2 = ?, winner_name = ?, status = 'Validado', validated_by = ? WHERE id = ?");
                $upd->execute([$score1, $score2, $winner, $_SESSION['user_id'], $m_id]);

                // Avançar vencedor automaticamente para a ronda seguinte
                $nextRound = (int)$m['round_number'] + 1;
                $nextOrder = (int)ceil($m['match_order'] / 2);
                $isSlot1 = ($m['match_order'] % 2 === 1);

                $nStmt = $pdo->prepare("SELECT * FROM matches WHERE tournament_id = ? AND round_number = ? AND match_order = ?");
                $nStmt->execute([$m['tournament_id'], $nextRound, $nextOrder]);
                $nextMatch = $nStmt->fetch();

                if ($nextMatch) {
                    $col = $isSlot1 ? 'participant1_name' : 'participant2_name';
                    $pdo->prepare("UPDATE matches SET $col = ? WHERE id = ?")->execute([$winner, $nextMatch['id']]);
                } else {
                    // Era a final! Marcar torneio como Concluído
                    $pdo->prepare("UPDATE tournaments SET status = 'Concluído' WHERE id = ?")->execute([$m['tournament_id']]);
                }

                $msg = "Resultado validado ($score1 - $score2)! Vencedor ($winner) avançou no quadro.";
            }
        }

        // 4. ALTERAR CARGO DE UTILIZADOR (Apenas Admin)
        if ($action === 'change_role' && has_role(['admin'])) {
            $u_id = (int)($_POST['user_id'] ?? 0);
            $new_role = $_POST['role'] ?? 'player';
            if (in_array($new_role, ['player', 'organizer', 'admin'], true) && $u_id !== (int)$_SESSION['user_id']) {
                $pdo->prepare("UPDATE users SET role = ? WHERE id = ?")->execute([$new_role, $u_id]);
                $msg = "Cargo do utilizador atualizado com sucesso.";
            }
        }
    }
}

$tournaments = $pdo ? $pdo->query("SELECT * FROM tournaments ORDER BY id DESC")->fetchAll() : [];
$matches = $pdo ? $pdo->query("
    SELECT m.*, t.name AS tournament_name 
    FROM matches m 
    JOIN tournaments t ON m.tournament_id = t.id 
    WHERE m.participant1_name != 'A definir' AND m.participant2_name != 'A definir'
    ORDER BY FIELD(m.status, 'Aguardando Validação', 'Agendado', 'Validado'), m.id DESC
")->fetchAll() : [];
$users = ($pdo && has_role(['admin'])) ? $pdo->query("SELECT id, username, email, role FROM users ORDER BY id ASC")->fetchAll() : [];
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administração - FragZone</title>
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <main class="main-wrapper">
        <div class="section-header">
            <div class="sub">CONTROLO E GESTÃO</div>
            <h3>Área de Administração</h3>
        </div>

        <?php if ($msg): ?>
            <div class="alert alert-<?= $msg_type ?>"><?= e($msg) ?></div>
        <?php endif; ?>

        <!-- 1. CRIAR TORNEIO -->
        <div class="panel-box" id="criar-torneio" style="margin-bottom:36px;">
            <h4 style="margin-bottom:16px;">Criar Novo Torneio CS2</h4>
            <form method="POST" class="grid-form">
                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                <input type="hidden" name="action" value="create_tournament">

                <div class="form-field" style="margin-bottom:0;">
                    <label>Nome do Torneio</label>
                    <input type="text" name="name" placeholder="Ex: FragZone Spring Cup" required>
                </div>
                <div class="form-field" style="margin-bottom:0;">
                    <label>Formato</label>
                    <select name="format" class="form-select" style="width:100%; height:46px;">
                        <option value="Equipas 5v5">Equipas 5v5</option>
                        <option value="Individual 1v1">Individual 1v1</option>
                    </select>
                </div>
                <div class="form-field" style="margin-bottom:0;">
                    <label>Máx. Participantes</label>
                    <select name="max_participants" class="form-select" style="width:100%; height:46px;">
                        <option value="4">4 (Meias-Finais)</option>
                        <option value="8" selected>8 (Quartos de Final)</option>
                        <option value="16">16 (Oitavos de Final)</option>
                    </select>
                </div>
                <div class="form-field" style="margin-bottom:0;">
                    <label>Data de Início</label>
                    <input type="date" name="start_date" value="<?= date('Y-m-d') ?>" required>
                </div>
                <div class="form-field" style="margin-bottom:0;">
                    <label>Prémio / Reconhecimento</label>
                    <input type="text" name="prize" value="Troféu Digital + Destaque">
                </div>
                <div class="form-field" style="margin-bottom:0;">
                    <label>Descrição</label>
                    <input type="text" name="description" placeholder="Regras básicas, mapas e horário">
                </div>
                <div style="display:flex; align-items:flex-end;">
                    <button type="submit" class="btn-primary-sm" style="border:none; cursor:pointer; width:100%; height:46px;">Publicar Torneio</button>
                </div>
            </form>
        </div>

        <!-- 2. GERAR CONFRONTOS -->
        <div class="section-header">
            <div class="sub">SORTEIO E ELIMINATÓRIAS</div>
            <h3>Gerar Confrontos dos Torneios</h3>
        </div>
        <div class="table-card" style="margin-bottom:36px;">
            <table class="app-table">
                <thead>
                    <tr>
                        <th>Torneio</th>
                        <th>Formato</th>
                        <th>Estado</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($tournaments as $t): ?>
                        <tr>
                            <td><strong><?= e($t['name']) ?></strong></td>
                            <td><?= e($t['format']) ?></td>
                            <td><span class="role-badge"><?= e($t['status']) ?></span></td>
                            <td style="display:flex; gap:10px; align-items:center;">
                                <form method="POST" style="margin:0;">
                                    <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                                    <input type="hidden" name="action" value="generate_bracket">
                                    <input type="hidden" name="tournament_id" value="<?= (int)$t['id'] ?>">
                                    <button type="submit" class="btn-mini">Gerar Confrontos</button>
                                </form>
                                <a href="torneio_detalhe.php?id=<?= (int)$t['id'] ?>" style="color:#c084fc; font-size:13px;">Ver Bracket ↗</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- 3. VALIDAR RESULTADOS DAS PARTIDAS -->
        <div class="section-header">
            <div class="sub">ARBITRAGEM</div>
            <h3>Validação de Resultados</h3>
        </div>
        <div class="table-card" style="margin-bottom:36px;">
            <table class="app-table">
                <thead>
                    <tr>
                        <th>Torneio</th>
                        <th>Ronda</th>
                        <th>Confronto</th>
                        <th>Estado</th>
                        <th>Validar Resultado</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($matches) > 0): ?>
                        <?php foreach ($matches as $m): ?>
                            <tr>
                                <td><?= e($m['tournament_name']) ?></td>
                                <td><?= e($m['round_name']) ?></td>
                                <td><strong><?= e($m['participant1_name']) ?></strong> vs <strong><?= e($m['participant2_name']) ?></strong></td>
                                <td><span class="role-badge"><?= e($m['status']) ?></span></td>
                                <td>
                                    <?php if ($m['status'] !== 'Validado'): ?>
                                        <form method="POST" class="score-form" style="margin:0;">
                                            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                                            <input type="hidden" name="action" value="validate_match">
                                            <input type="hidden" name="match_id" value="<?= (int)$m['id'] ?>">
                                            <input type="number" name="score1" value="<?= $m['score1'] !== null ? (int)$m['score1'] : '' ?>" min="0" max="99" required style="width:65px;">
                                            <span>-</span>
                                            <input type="number" name="score2" value="<?= $m['score2'] !== null ? (int)$m['score2'] : '' ?>" min="0" max="99" required style="width:65px;">
                                            <button type="submit" class="btn-mini" style="background:#10b981; color:#000;">Validar</button>
                                        </form>
                                    <?php else: ?>
                                        <strong style="color:#10b981;"><?= (int)$m['score1'] ?> - <?= (int)$m['score2'] ?> (Vencedor: <?= e($m['winner_name']) ?>)</strong>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="5" style="text-align:center; color:var(--text-muted);">Sem partidas ativas para validar.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- 4. GESTÃO DE CONTAS E PERMISSÕES (APENAS ADMIN) -->
        <?php if (has_role(['admin'])): ?>
            <div class="section-header">
                <div class="sub">CONTROLO DE ACESSOS</div>
                <h3>Permissões de Utilizadores</h3>
            </div>
            <div class="table-card">
                <table class="app-table">
                    <thead>
                        <tr>
                            <th>Utilizador</th>
                            <th>Email</th>
                            <th>Cargo Atual</th>
                            <th>Alterar Permissão</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $u): ?>
                            <tr>
                                <td><strong><?= e($u['username']) ?></strong></td>
                                <td><?= e($u['email']) ?></td>
                                <td><span class="role-badge"><?= e($u['role']) ?></span></td>
                                <td>
                                    <?php if ((int)$u['id'] !== (int)$_SESSION['user_id']): ?>
                                        <form method="POST" class="inline-form" style="margin:0;">
                                            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                                            <input type="hidden" name="action" value="change_role">
                                            <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                                            <select name="role" class="form-select" style="padding:6px 10px;">
                                                <option value="player" <?= $u['role'] === 'player' ? 'selected' : '' ?>>player</option>
                                                <option value="organizer" <?= $u['role'] === 'organizer' ? 'selected' : '' ?>>organizer</option>
                                                <option value="admin" <?= $u['role'] === 'admin' ? 'selected' : '' ?>>admin</option>
                                            </select>
                                            <button type="submit" class="btn-mini">Guardar</button>
                                        </form>
                                    <?php else: ?>
                                        <span style="color:var(--text-muted); font-size:13px;">(A tua conta)</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </main>

    <?php include 'includes/footer.php'; ?>
</body>
</html>
