<?php
require_once 'includes/db.php';

$stats = ['tournaments' => 0, 'users' => 0, 'teams' => 0, 'matches' => 0];
$featured_tournaments = [];

if ($pdo) {
    $stats['tournaments'] = (int)$pdo->query("SELECT COUNT(*) FROM tournaments")->fetchColumn();
    $stats['users'] = (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
    $stats['teams'] = (int)$pdo->query("SELECT COUNT(*) FROM teams")->fetchColumn();
    $stats['matches'] = (int)$pdo->query("SELECT COUNT(*) FROM matches WHERE status = 'Validado'")->fetchColumn();

    $stmt = $pdo->query("
        SELECT t.*, 
               (SELECT COUNT(*) FROM tournament_registrations tr WHERE tr.tournament_id = t.id AND tr.status = 'Confirmada') AS total_inscritos
        FROM tournaments t
        ORDER BY FIELD(t.status, 'Em Curso', 'Inscrições Abertas', 'Concluído'), t.start_date ASC
        LIMIT 3
    ");
    $featured_tournaments = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FragZone - Torneios de Counter-Strike 2</title>
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <main class="main-wrapper">
        <section class="hero-banner">
            <div class="hero-tag">PLATAFORMA DE TORNEIOS CS2 · INSCRIÇÃO GRATUITA</div>
            <h2>Organiza, Compete e Acompanha Torneios de Counter-Strike 2</h2>
            <p>Cria a tua equipa, inscreve-te gratuitamente nas competições oficiais da comunidade, acompanha o quadro de eliminatórias e consulta os resultados validados.</p>
            <div class="hero-actions">
                <a href="torneios.php" class="btn-primary-sm">Explorar Torneios ↗</a>
                <?php if (!is_logged_in()): ?>
                    <a href="register.php" class="btn-secondary-sm">Registar Jogador</a>
                <?php else: ?>
                    <a href="dashboard.php" class="btn-secondary-sm">O Meu Painel</a>
                <?php endif; ?>
            </div>
        </section>

        <!-- Estatísticas Dinâmicas da Base de Dados -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon-wrapper">🏆</div>
                <div class="stat-content">
                    <h4>Torneios</h4>
                    <p><?= $stats['tournaments'] ?> Registados</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon-wrapper">👥</div>
                <div class="stat-content">
                    <h4>Jogadores</h4>
                    <p><?= $stats['users'] ?> Ativos</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon-wrapper">🛡️</div>
                <div class="stat-content">
                    <h4>Equipas</h4>
                    <p><?= $stats['teams'] ?> Formadas</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon-wrapper">✅</div>
                <div class="stat-content">
                    <h4>Partidas Validadas</h4>
                    <p><?= $stats['matches'] ?> Jogos</p>
                </div>
            </div>
        </div>

        <div class="section-header">
            <div class="sub">ENTRA NA ARENA</div>
            <h3>Torneios em Destaque</h3>
        </div>

        <div class="cards-grid">
            <?php foreach ($featured_tournaments as $t): ?>
                <?php
                    $statusClass = 'badge-status-open';
                    if ($t['status'] === 'Em Curso') $statusClass = 'badge-status-live';
                    elseif ($t['status'] === 'Concluído') $statusClass = 'badge-status-closed';
                ?>
                <div class="t-card">
                    <div>
                        <div class="t-badge-group">
                            <span class="badge-cs2"><?= e($t['game']) ?> · <?= e($t['format']) ?></span>
                            <span class="<?= $statusClass ?>"><?= e($t['status']) ?></span>
                        </div>
                        <h4><?= e($t['name']) ?></h4>
                        <p class="desc"><?= e($t['description']) ?></p>
                    </div>
                    <div>
                        <div class="t-meta-row">
                            <span>📅 <?= date('d/m/Y', strtotime($t['start_date'])) ?></span>
                            <span>👥 <?= (int)$t['total_inscritos'] ?> / <?= (int)$t['max_participants'] ?> Vagas</span>
                        </div>
                        <a href="torneio_detalhe.php?id=<?= (int)$t['id'] ?>" class="btn-card-action">Ver Bracket e Detalhes ↗</a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </main>

    <?php include 'includes/footer.php'; ?>
</body>
</html>
