<?php
require_once __DIR__ . '/config/database.php';
$pageTitle = 'Corridas';
$activePage = 'corridas.php';
$rows = [];
$failed = false;
try {
    $rows = db()->query("SELECT c.*, (SELECT COUNT(*) FROM bilhetes b WHERE b.corrida_id=c.id AND b.stock>0) AS bilhetes,ci.slug AS circuito_slug FROM corridas c LEFT JOIN circuitos ci ON ci.circuito=c.circuito ORDER BY c.data_corrida")->fetchAll();
} catch (PDOException $exception) { $failed = true; }
require __DIR__ . '/includes/header.php';
?>
<section class="page-intro container"><span class="eyebrow">Calendário</span><h1>Corridas</h1><p>Consulta os Grandes Prémios da temporada e abre a ficha técnica dos circuitos.</p></section>
<section class="container page-content">
    <?php if ($failed): ?><div class="notice">Não foi possível ligar à base de dados.</div>
    <?php elseif ($rows): ?><div class="race-list"><?php foreach ($rows as $race): ?><article class="race-card"><div class="race-date"><strong><?= e(date('d',strtotime($race['data_corrida']))) ?></strong><span><?= e(date('M Y',strtotime($race['data_corrida']))) ?></span></div><div class="race-card-info"><small><?= e(str_replace('_',' ',$race['estado'])) ?></small><h2><?= e($race['nome_gp']) ?></h2><p><?= e($race['circuito']) ?></p></div><div class="race-card-links"><?php if ($race['circuito_slug']): ?><a class="text-link" href="circuito.php?slug=<?= e($race['circuito_slug']) ?>">Ficha do circuito ↗</a><?php endif; ?><?php if ((int)$race['bilhetes']>0): ?><a class="text-link" href="bilheteira.php?corrida=<?= (int)$race['id'] ?>">Bilhetes ↗</a><?php endif; ?></div></article><?php endforeach; ?></div><?php else: ?><div class="empty-state">O calendário aparecerá aqui quando a base de dados estiver ligada.</div><?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
