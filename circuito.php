<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/track_assets.php';

$slug = isset($_GET['slug']) && is_string($_GET['slug']) ? $_GET['slug'] : '';
$stored = null;
$dbFailed = false;
try {
    $query = db()->prepare('SELECT * FROM circuitos WHERE slug = ?');
    $query->execute([$slug]);
    $stored = $query->fetch() ?: null;
} catch (PDOException $exception) {
    $dbFailed = true;
}

$catalogTrack = trackCatalog()[$slug] ?? null;
$track = $catalogTrack;
if ($track && $stored) {
    $track['length'] = (float) $stored['comprimento_km'];
    $track['laps'] = (int) $stored['numero_voltas'];
}
$trackImage = $track ? trackImagePath($slug) : null;
$hasHistory = $stored && isset($stored['ultimo_vencedor']);
$pageTitle = $track['name'] ?? 'Circuito';
$activePage = 'circuitos.php';
require __DIR__ . '/includes/header.php';
?>
<?php if (!$track): ?>
    <section class="container page-content"><div class="empty-state">Circuito não encontrado. <a href="circuitos.php">Ver todos os circuitos</a></div></section>
<?php else: ?>
    <div class="track-profile track-profile-redesign">
        <div class="container">
            <a class="track-back" href="circuitos.php">← Todos os circuitos</a>
            <header class="track-title-row">
                <div>
                    <span class="track-location"><?= e($track['city']) ?> <i>·</i> <?= e($track['country']) ?> <i>·</i> <?= e($track['region']) ?></span>
                    <h1><?= e($track['name']) ?></h1>
                    <p><?= e($track['gp']) ?> · Dados técnicos do circuito</p>
                </div>
                <a class="track-source" href="https://www.formula1.com/en/racing/2026/<?= e($track['official']) ?>" target="_blank" rel="noopener noreferrer">Página oficial F1 <span>↗</span></a>
            </header>

            <section class="track-showcase" aria-label="Mapa e dados técnicos">
                <div class="track-artwork">
                    <div class="track-map-label"><span>TRACK LAYOUT</span><b><?= (int) $track['turns'] ?> TURNS</b></div>
                    <?php if ($trackImage): ?><img src="<?= e($trackImage) ?>" alt="Traçado do circuito <?= e($track['name']) ?>"><?php endif; ?>
                    <span class="track-artwork-caption">Traçado do circuito <b>·</b> <?= e($track['city']) ?></span>
                </div>
                <div class="track-specs">
                    <div class="track-length"><span>Comprimento do circuito</span><strong><?= e(number_format((float) $track['length'], 3, ',', '.')) ?><small> km</small></strong></div>
                    <div class="track-spec-grid">
                        <article><span>Primeiro Grande Prémio</span><strong><?= (int) $track['first'] ?></strong></article>
                        <article><span>Número de voltas</span><strong><?= (int) $track['laps'] ?></strong></article>
                        <article><span>Volta mais rápida</span><?php if ($stored && !empty($stored['volta_recorde'])): ?><strong><?= e($stored['volta_recorde']) ?></strong><small><?= e($stored['recordista']) ?> (<?= (int) $stored['ano_recorde'] ?>)</small><?php else: ?><strong class="track-unavailable">—</strong><small>Registo por adicionar</small><?php endif; ?></article>
                        <article><span>Distância da corrida</span><?php if ($stored && !empty($stored['distancia_corrida_km'])): ?><strong><?= e(number_format((float) $stored['distancia_corrida_km'], 3, ',', '.')) ?><small> km</small></strong><?php else: ?><strong class="track-unavailable">—</strong><small>Registo por adicionar</small><?php endif; ?></article>
                    </div>
                    <p class="track-turns-note"><b><?= (int) $track['turns'] ?></b> curvas <span>·</span> <?= e($track['city']) ?>, <?= e($track['country']) ?></p>
                </div>
            </section>

            <section class="track-history" aria-label="História e recordes">
                <div class="track-history-heading"><span>História do Grande Prémio</span><small><?= $track['current'] ? 'Calendário de 2026' : 'Circuito fora do calendário de 2026' ?></small></div>
                <?php if ($hasHistory): ?>
                    <div class="track-history-grid">
                        <article><span>Último vencedor</span><strong><?= e($stored['ultimo_vencedor']) ?></strong><small><?= (int) $stored['ano_ultima_vitoria'] ?></small></article>
                        <article><span>Mais vitórias</span><strong><?= e($stored['mais_vitorias_piloto']) ?></strong><small><?= (int) $stored['mais_vitorias'] ?> vitórias</small></article>
                        <article><span>Mais pódios</span><strong><?= e($stored['mais_podios_pilotos']) ?></strong><small><?= (int) $stored['mais_podios'] ?> pódios</small></article>
                    </div>
                <?php else: ?>
                    <div class="track-history-empty"><?= $dbFailed ? 'Não foi possível consultar os recordes históricos.' : 'Os recordes históricos desta pista ainda não estão registados no projeto.' ?></div>
                <?php endif; ?>
            </section>
        </div>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
