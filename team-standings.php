<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/media.php';

$pageTitle = 'Classificação de equipas';
$activePage = 'team-standings.php';
$teamRows = [];
$season = (int)date('Y');
$databaseError = false;
try {
    $rows = db()->query('SELECT ps.temporada,SUM(ps.pontos) AS pontos,e.id,e.nome,e.pais FROM piloto_estatisticas_temporada ps JOIN pilotos p ON p.id=ps.piloto_id JOIN equipas e ON e.id=p.equipa_id GROUP BY ps.temporada,e.id,e.nome,e.pais ORDER BY ps.temporada DESC,pontos DESC,e.nome')->fetchAll();
    if ($rows) {
        $season = (int)$rows[0]['temporada'];
        $teamRows = array_values(array_filter($rows, static fn(array $row): bool => (int)$row['temporada'] === $season));
    }
} catch (PDOException $exception) {
    try {
        $rows = db()->query('SELECT YEAR(c.data_corrida) AS temporada,SUM(r.pontos) AS pontos,e.id,e.nome,e.pais FROM resultados r JOIN corridas c ON c.id=r.corrida_id JOIN equipas e ON e.id=r.equipa_id GROUP BY YEAR(c.data_corrida),e.id,e.nome,e.pais ORDER BY temporada DESC,pontos DESC,e.nome')->fetchAll();
        if ($rows) {
            $season = (int)$rows[0]['temporada'];
            $teamRows = array_values(array_filter($rows, static fn(array $row): bool => (int)$row['temporada'] === $season));
        }
    } catch (PDOException $fallbackException) { $databaseError = true; }
}
require __DIR__ . '/includes/header.php';
?>
<section class="team-standings-page">
    <div class="team-standings-wrap">
        <header class="team-standings-heading"><span class="eyebrow">F1 HUB / CONSTRUTORES</span><h1>Equipas <em><?= (int)$season ?></em></h1><p>Equipas e monolugares por ordem no campeonato de construtores.</p></header>
        <?php if ($databaseError): ?><div class="notice">N&atilde;o foi poss&iacute;vel carregar a classifica&ccedil;&atilde;o das equipas.</div>
        <?php elseif (!$teamRows): ?><div class="standings-empty">Ainda n&atilde;o existem pontos de equipas registados nesta temporada.</div>
        <?php else: ?>
            <div class="team-standings-grid" aria-label="Classifica&ccedil;&atilde;o das equipas">
                <?php foreach ($teamRows as $index => $team): $logo = teamLogo((int)$team['id']); $car = teamCar((int)$team['id']); ?>
                    <a class="team-standings-card" href="equipa.php?id=<?= (int)$team['id'] ?>" style="--slot-team:<?= e(teamColor((int)$team['id'])) ?>">
                        <span class="team-standings-rank"><?= str_pad((string)($index + 1), 2, '0', STR_PAD_LEFT) ?><small>CONSTRUTORES</small></span>
                        <span class="team-standings-name"><?php if ($logo): ?><img src="<?= e($logo) ?>" alt="" loading="lazy"><?php endif; ?><strong><?= e($team['nome']) ?></strong><small><?= number_format((float)$team['pontos'], 0, ',', '.') ?> PTS</small></span>
                        <?php if ($car): ?><img class="team-standings-car" src="<?= e($car) ?>" alt="Monolugar <?= e($team['nome']) ?>" loading="lazy"><?php endif; ?>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
