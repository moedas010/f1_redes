<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/track_assets.php';

$pageTitle = 'Circuitos';
$activePage = 'circuitos.php';
$catalog = trackCatalog();
$currentCount = count(array_filter($catalog, static fn(array $item): bool => $item['current']));
$layouts = [
    ['Abu Dhabi', 'abu-dhabi'], ['Australia', 'australia'], ['Austria', 'austria'],
    ['Azerbaijan', 'azerbaijan'], ['Bahrain', 'bahrain'], ['Belgium', 'spa'],
    ['Brazil', 'brazil'], ['Canada', 'canada'], ['China', 'china'],
    ['Emila Romagna', 'imola'], ['Great Britain', 'silverstone'], ['Hungary', 'hungary'],
    ['Italy', 'monza'], ['Japan', 'japan'], ['Las Vegas', 'vegas'],
    ['Mexico', 'mexico'], ['Miami', 'miami'], ['Monaco', 'monaco'],
    ['Netherlands', 'netherlands'], ['Qatar', 'qatar'], ['Saudi Arabia', 'saudi'],
    ['Singapore', 'singapore'], ['Spain - Bar', 'spain'], ['Spain - Mad', 'madrid'],
    ['United States', 'usa'],
];
require __DIR__ . '/includes/header.php';
?>
<section class="layouts-page">
    <div class="layouts-topline"><span>02 · Circuitos</span><span>F1 HUB / CAMPEONATO</span></div>
    <div class="layouts-panel container">
        <div class="layouts-content">
            <header class="layouts-heading"><h1>Calendário F1&nbsp;&nbsp;Temporada 2026</h1></header>
            <p class="layouts-count"><?= count($layouts) ?> CIRCUITOS <i>&middot;</i> <?= $currentCount ?> NO CALENDÁRIO 2026</p>
            <div class="circuits-grid layouts-grid">
                <?php foreach ($layouts as [$filePrefix, $slug]): $track = $catalog[$slug] ?? null; if (!$track) continue; $matches = glob(__DIR__ . '/assets/images/tracks/mini/' . $filePrefix . '*.png'); if (!$matches) continue; $filename = basename($matches[0]); ?>
                    <a class="circuit-tile layout-tile" href="circuito.php?slug=<?= e($slug) ?>" aria-label="Abrir perfil do circuito <?= e($track['name']) ?>">
                        <span class="layout-map"><img src="<?= e('assets/images/tracks/mini/' . rawurlencode($filename)) ?>" alt="Traçado de <?= e($track['name']) ?>" loading="lazy"></span>
                        <span class="layout-title"><strong><?= e($track['city']) ?> <i><?= e($track['country']) ?></i></strong><small><?= e($track['gp']) ?></small></span>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
