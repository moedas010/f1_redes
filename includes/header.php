<?php
require_once __DIR__ . '/auth.php';
$pageTitle = $pageTitle ?? 'F1 Hub';
$activePage = $activePage ?? '';
$user = currentUser();
function e(?string $value): string { return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
?>
<!doctype html>
<html lang="pt-PT">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> | F1 Hub</title>
    <link rel="stylesheet" href="assets/css/style.css?v=<?= (int)filemtime(__DIR__.'/../assets/css/style.css') ?>">
    <link rel="stylesheet" href="assets/css/redesign.css?v=<?= (int)filemtime(__DIR__.'/../assets/css/redesign.css') ?>">
    <link rel="stylesheet" href="assets/css/ai-chat.css?v=<?= (int)filemtime(__DIR__.'/../assets/css/ai-chat.css') ?>">
    <?php if ($activePage === 'palpites.php'): ?><link rel="stylesheet" href="assets/css/fantasy.css?v=<?= (int)filemtime(__DIR__.'/../assets/css/fantasy.css') ?>"><?php endif; ?>
    <?php if ($activePage === 'comparar.php'): ?><link rel="stylesheet" href="assets/css/compare.css?v=<?= (int)filemtime(__DIR__.'/../assets/css/compare.css') ?>"><?php endif; ?>
    <?php if ($activePage === 'pilotos.php'): ?><link rel="stylesheet" href="assets/css/drivers.css?v=<?= (int)filemtime(__DIR__.'/../assets/css/drivers.css') ?>"><?php endif; ?>
    <?php if (str_starts_with($activePage, 'gestao-') || ($activePage === 'admin.php' && isset($_GET['area']) && in_array($_GET['area'], ['noticias','pilotos','equipas','incidentes','utilizadores'], true))): ?><link rel="stylesheet" href="assets/css/content-management.css?v=<?= (int)filemtime(__DIR__.'/../assets/css/content-management.css') ?>"><?php endif; ?>
    <?php if ($activePage === 'admin.php' && ($_GET['area'] ?? '') === 'utilizadores'): ?><link rel="stylesheet" href="assets/css/admin-users.css?v=<?= (int)filemtime(__DIR__.'/../assets/css/admin-users.css') ?>"><?php endif; ?>
    <?php if (in_array($activePage, ['loja.php','bilheteira.php'], true)): ?><link rel="stylesheet" href="assets/css/store-ticketing.css?v=<?= (int)filemtime(__DIR__.'/../assets/css/store-ticketing.css') ?>"><?php endif; ?>
    <?php if ($activePage === 'bilheteira.php'): ?><link rel="stylesheet" href="assets/css/ticketing-details.css?v=<?= (int)filemtime(__DIR__.'/../assets/css/ticketing-details.css') ?>"><?php endif; ?>
    <?php if ($activePage === 'resultados.php' || ($activePage === 'admin.php' && ($_GET['area'] ?? '') === 'resultados')): ?><link rel="stylesheet" href="assets/css/results.css?v=<?= (int)filemtime(__DIR__.'/../assets/css/results.css') ?>"><?php endif; ?>
    <?php if ($activePage === 'recordes.php' || $activePage === 'iceberg.php'): ?><link rel="stylesheet" href="assets/css/records.css?v=<?= (int)filemtime(__DIR__.'/../assets/css/records.css') ?>"><?php endif; ?>
    <?php if ($activePage === 'conduzir.php'): ?>
        <link rel="stylesheet" href="assets/css/drive.css?v=<?= (int)filemtime(__DIR__.'/../assets/css/drive.css') ?>">
        <script type="importmap">{"imports":{"three":"https://cdn.jsdelivr.net/npm/three@0.187.0/build/three.module.js","three/addons/":"https://cdn.jsdelivr.net/npm/three@0.187.0/examples/jsm/"}}</script>
    <?php endif; ?>
    <link rel="stylesheet" href="assets/css/mobile.css?v=<?= (int)filemtime(__DIR__.'/../assets/css/mobile.css') ?>">
</head>
<body class="<?= $activePage === 'index.php' ? 'home-page' : 'inner-page' ?><?= $activePage === 'conduzir.php' ? ' drive-experience' : '' ?>">
<header class="site-header<?= $activePage === 'index.php' ? ' site-header-home' : '' ?>">
    <a class="brand" href="index.php" aria-label="F1 Hub"><img class="brand-logo brand-logo-dark" src="assets/images/logo/logo_f1PT-white.png" alt="F1 Portugal"><img class="brand-logo brand-logo-light" src="assets/images/logo/logo_f1pt_preto.png" alt="F1 Portugal"></a>
    <button class="menu-toggle" type="button" aria-label="Abrir menu" aria-expanded="false">&#9776;</button>
    <nav class="main-nav" aria-label="Navegação principal">
        <?php $navigation=['corridas.php'=>'Calendário','resultados.php'=>'Resultados','noticias.php'=>'Notícias','recordes.php'=>'Recordes','pilotos.php'=>'Pilotos','equipas.php'=>'Equipas','conduzir.php'=>'3D','comparar.php'=>'Comparar'];$moreNavigation=['index.php'=>'Início','circuitos.php'=>'Circuitos','iceberg.php'=>'Iceberg da F1','piloto-do-dia.php'=>'Piloto do Dia','palpites.php'=>'Fantasy','ligas.php'=>'Ligas','bilheteira.php'=>'Bilheteira','loja.php'=>'Loja'];if($user){$moreNavigation['conta.php']='A minha conta';}if($user&&in_array($user['perfil'],['admin','editor'],true)){$moreNavigation['admin.php']='Painel';}foreach($navigation as $url=>$label): ?>
            <a href="<?=e($url)?>" class="<?=$activePage===$url?'active':''?>"><?=e($label)?></a>
        <?php endforeach; ?>
        <details class="nav-more standings-menu"><summary>Classificação <span aria-hidden="true">&#8964;</span></summary><div class="nav-more-menu"><a href="standings.php" class="<?=$activePage==='standings.php'?'active':''?>">Pilotos</a><a href="team-standings.php" class="<?=$activePage==='team-standings.php'?'active':''?>">Equipas</a></div></details>
        <details class="nav-more"><summary>Mais <span aria-hidden="true">&#8964;</span></summary><div class="nav-more-menu"><?php foreach($moreNavigation as $url=>$label):?><a href="<?=e($url)?>" class="<?=$activePage===$url?'active':''?>"><?=e($label)?></a><?php endforeach;?></div></details>
    </nav>
    <div class="header-account"><?php if($user):?><span class="account-name"><?=e($user['nome'])?></span><form action="logout.php" method="post" class="logout-form"><input type="hidden" name="_csrf" value="<?=e(csrfToken())?>"><button class="header-cta" type="submit">Sair</button></form><?php else:?><a class="header-cta" href="login.php">Entrar <span>&#8599;</span></a><?php endif;?></div>
</header>
<main>
