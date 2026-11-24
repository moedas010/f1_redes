<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/media.php';

$pageTitle = 'Classificação de pilotos';
$activePage = 'standings.php';
$seasonRows = [];
$season = (int)date('Y');
$databaseError = false;
try {
    $rows = db()->query('SELECT ps.temporada,ps.pontos,p.id,p.nome,p.numero,p.nacionalidade,p.equipa_id,e.nome AS equipa FROM piloto_estatisticas_temporada ps JOIN pilotos p ON p.id=ps.piloto_id LEFT JOIN equipas e ON e.id=p.equipa_id ORDER BY ps.temporada DESC,ps.pontos DESC,p.nome')->fetchAll();
    if ($rows) {
        $season = (int)$rows[0]['temporada'];
        $seasonRows = array_values(array_filter($rows, static fn(array $row): bool => (int)$row['temporada'] === $season));
    }
} catch (PDOException $exception) {
    try {
        $rows = db()->query('SELECT YEAR(c.data_corrida) AS temporada,SUM(r.pontos) AS pontos,p.id,p.nome,p.numero,p.nacionalidade,p.equipa_id,e.nome AS equipa FROM resultados r JOIN corridas c ON c.id=r.corrida_id JOIN pilotos p ON p.id=r.piloto_id LEFT JOIN equipas e ON e.id=p.equipa_id GROUP BY YEAR(c.data_corrida),p.id ORDER BY temporada DESC,pontos DESC,p.nome')->fetchAll();
        if ($rows) {
            $season = (int)$rows[0]['temporada'];
            $seasonRows = array_values(array_filter($rows, static fn(array $row): bool => (int)$row['temporada'] === $season));
        }
    } catch (PDOException $fallbackException) { $databaseError = true; }
}
$portraitAliases = ['verstappen'=>'verstappen','norris'=>'lando','piastri'=>'piastri','leclerc'=>'leclerc','hamilton'=>'hamilton','russell'=>'russel','antonelli'=>'kimi','alonso'=>'alonso','stroll'=>'strol','gasly'=>'gasly','colapinto'=>'colapinto','albon'=>'albon','sainz'=>'sainz','lawson'=>'lawson','hadjar'=>'isak','bearman'=>'bearman','hulkenberg'=>'nico','bortoleto'=>'bortoleto','tsunoda'=>'isak','perez'=>'perez','bottas'=>'botas','lindblad'=>'lindblad','ocon'=>'ocon'];
$portraitFor = static function (string $name) use ($portraitAliases): ?string {
    $ascii = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $name) ?: $name;
    $parts = preg_split('/[^a-z]+/i', strtolower($ascii), -1, PREG_SPLIT_NO_EMPTY);
    $key = $portraitAliases[$parts ? end($parts) : ''] ?? null;
    $file = $key ? __DIR__ . '/assets/images/drivers/perfl/' . $key . '_.png' : '';
    return $file && is_file($file) ? 'assets/images/drivers/perfl/' . rawurlencode($key . '_.png') : null;
};
require __DIR__ . '/includes/header.php';
?>
<section class="standings-page">
    <div class="standings-wrap">
        <header class="standings-heading"><span class="eyebrow">F1 HUB / CAMPEONATO</span><h1>Classificação de pilotos <em><?= (int)$season ?></em></h1><p>Classificação dos pilotos no campeonato.</p></header>
        <?php if ($databaseError): ?><div class="notice">N&atilde;o foi poss&iacute;vel carregar a classifica&ccedil;&atilde;o.</div>
        <?php elseif (!$seasonRows): ?><div class="standings-empty">Ainda n&atilde;o existem resultados de campeonato registados.</div>
        <?php else: ?>
            <div class="driver-standings-grid" aria-label="Classifica&ccedil;&atilde;o dos pilotos">
                <?php foreach ($seasonRows as $index => $driver): $portrait = $portraitFor((string)$driver['nome']); ?>
                    <article class="driver-standings-card" style="--slot-team:<?= e(teamColor((int)$driver['equipa_id'])) ?>">
                        <div class="driver-standings-portrait"><?php if ($portrait): ?><img src="<?= e($portrait) ?>" alt="<?= e($driver['nome']) ?>" loading="lazy"><?php endif; ?></div>
                        <div class="driver-standings-info"><small><?= e($driver['equipa'] ?? 'F1 Team') ?></small><h2><?= e($driver['nome']) ?></h2><span><?= e($driver['nacionalidade'] ?? '') ?> <i>&middot;</i> #<?= (int)$driver['numero'] ?></span></div>
                        <div class="driver-standings-rank"><small><?= number_format((float)$driver['pontos'], 0, ',', '.') ?> PTS</small><strong><?= $index + 1 ?><sup>º</sup></strong></div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
