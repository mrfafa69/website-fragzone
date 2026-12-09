<?php
require_once 'includes/db.php';

$filtro_formato = $_GET['formato'] ?? '';
$filtro_estado = $_GET['estado'] ?? '';
$tournaments = [];

if ($pdo) {
    $sql = "SELECT t.*, 
            (SELECT COUNT(*) FROM tournament_registrations tr WHERE tr.tournament_id = t.id AND tr.status = 'Confirmada') AS total_inscritos
            FROM tournaments t WHERE 1=1";
    $params = [];

    if ($filtro_formato !== '') {
        $sql .= " AND t.format = ?";
        $params[] = $filtro_formato;
    }
    if ($filtro_estado !== '') {
        $sql .= " AND t.status = ?";
        $params[] = $filtro_estado;
    }

    $sql .= " ORDER BY FIELD(t.status, 'Em Curso', 'Inscrições Abertas', 'Concluído'), t.start_date ASC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $tournaments = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Torneios - FragZone</title>
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <main class="main-wrapper">
        <div class="section-header-row">
            <div class="section-header" style="margin-bottom:0;">
                <div class="sub">COMPETIÇÕES GRATUITAS CS2</div>
                <h3>Todos os Torneios</h3>
            </div>
            <?php if (has_role(['admin', 'organizer'])): ?>
                <a href="admin.php#criar-torneio" class="btn-primary-sm">+ Criar Torneio</a>
            <?php endif; ?>
        </div>

        <!-- Filtros -->
        <form method="GET" class="filter-bar">
            <select name="formato" class="form-select">
                <option value="">Todos os Formatos</option>
                <option value="Equipas 5v5" <?= $filtro_formato === 'Equipas 5v5' ? 'selected' : '' ?>>Equipas 5v5</option>
                <option value="Individual 1v1" <?= $filtro_formato === 'Individual 1v1' ? 'selected' : '' ?>>Individual 1v1</option>
            </select>
            <select name="estado" class="form-select">
                <option value="">Todos os Estados</option>
                <option value="Inscrições Abertas" <?= $filtro_estado === 'Inscrições Abertas' ? 'selected' : '' ?>>Inscrições Abertas</option>
                <option value="Em Curso" <?= $filtro_estado === 'Em Curso' ? 'selected' : '' ?>>Em Curso</option>
                <option value="Concluído" <?= $filtro_estado === 'Concluído' ? 'selected' : '' ?>>Concluído</option>
            </select>
            <button type="submit" class="btn-secondary-sm">Filtrar</button>
            <?php if ($filtro_formato || $filtro_estado): ?>
                <a href="torneios.php" class="btn-ghost">Limpar</a>
            <?php endif; ?>
        </form>

        <div class="cards-grid">
            <?php if (count($tournaments) > 0): ?>
                <?php foreach ($tournaments as $t): ?>
                    <?php
                        $statusClass = 'badge-status-open';
                        if ($t['status'] === 'Em Curso') $statusClass = 'badge-status-live';
                        elseif ($t['status'] === 'Concluído') $statusClass = 'badge-status-closed';
                    ?>
                    <div class="t-card">
                        <div>
                            <div class="t-badge-group">
                                <span class="badge-cs2"><?= e($t['format']) ?></span>
                                <span class="<?= $statusClass ?>"><?= e($t['status']) ?></span>
                            </div>
                            <h4><?= e($t['name']) ?></h4>
                            <p class="desc"><?= e($t['description']) ?></p>
                        </div>
                        <div>
                            <div class="t-meta-row">
                                <span>📅 <?= date('d/m/Y', strtotime($t['start_date'])) ?></span>
                                <span>👥 <?= (int)$t['total_inscritos'] ?> / <?= (int)$t['max_participants'] ?></span>
                                <span>🎟️ <?= e($t['entry_fee']) ?></span>
                            </div>
                            <a href="torneio_detalhe.php?id=<?= (int)$t['id'] ?>" class="btn-card-action">Abrir Torneio & Quadro Eliminatório ↗</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="panel-box"><p style="color:var(--text-muted);">Nenhum torneio encontrado com os filtros selecionados.</p></div>
            <?php endif; ?>
        </div>
    </main>

    <?php include 'includes/footer.php'; ?>
</body>
</html>
