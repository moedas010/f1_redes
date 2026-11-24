<?php
declare(strict_types=1);
ob_start();
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
requireLogin();
$user = currentUser();
if (!in_array($user['perfil'], ['admin', 'editor'], true)) { http_response_code(403); exit('Acesso reservado à equipa editorial.'); }
$pageTitle = 'Painel de administração';
$activePage = 'admin.php';
$managerPages = ['noticias'=>'gestao-noticias.php','pilotos'=>'gestao-pilotos.php','equipas'=>'gestao-equipas.php','resultados'=>'resultados.php','incidentes'=>'gestao-penalizacoes.php','utilizadores'=>'gestao-utilizadores.php'];
if ($user['perfil'] !== 'admin') unset($managerPages['utilizadores']);
$panelArea = isset($_GET['area']) && isset($managerPages[$_GET['area']]) ? $_GET['area'] : '';
$insideAdminPanel = $panelArea !== '';
$stats = [];
$recent = [];
$available = true;
try {
    $pdo = db();
    foreach ([
        'Notícias publicadas' => "SELECT COUNT(*) FROM noticias WHERE estado='publicado'",
        'Pilotos' => 'SELECT COUNT(*) FROM pilotos',
        'Equipas' => 'SELECT COUNT(*) FROM equipas',
        'Corridas' => 'SELECT COUNT(*) FROM corridas',
        'Utilizadores' => 'SELECT COUNT(*) FROM utilizadores',
        'Produtos ativos' => 'SELECT COUNT(*) FROM loja_produtos WHERE ativo=1',
        'Bilhetes vendidos' => 'SELECT COALESCE(SUM(quantidade),0) FROM encomendas',
        'Encomendas da loja' => 'SELECT COUNT(*) FROM loja_encomendas',
    ] as $label => $sql) {
        try { $stats[$label] = (int)$pdo->query($sql)->fetchColumn(); }
        catch (PDOException) { $stats[$label] = null; }
    }

    try {
        $recent = $pdo->query("SELECT a.acao,a.entidade,a.entidade_id,a.criado_em,u.nome FROM auditoria_eventos a LEFT JOIN utilizadores u ON u.id=a.utilizador_id ORDER BY a.criado_em DESC LIMIT 8")->fetchAll();
    } catch (PDOException) { $available = false; }
} catch (PDOException) { $stats = []; $available = false; }
require __DIR__ . '/includes/header.php';
?>
<section class="community-page"><div class="community-wrap">
<header class="community-heading"><span class="eyebrow">F1 Hub · Administração</span><h1>Painel de controlo<span>.</span></h1><p>Resumo do portal e atalhos para as áreas de gestão.</p></header>
<?php if (!$stats): ?><div class="community-alert">Não foi possível ligar à base de dados. Confirma a configuração em config/database.php.</div><?php else: ?>
<div class="admin-stat-grid"><?php foreach ($stats as $label=>$value): ?><article><span><?= e($label) ?></span><strong><?= $value === null ? '—' : number_format($value, 0, ',', '.') ?></strong></article><?php endforeach; ?></div>
<div class="admin-shortcuts"><a href="admin.php?area=noticias"><strong>Notícias</strong><span>Criar, editar, publicar e remover notícias →</span></a><a href="admin.php?area=pilotos"><strong>Pilotos</strong><span>Adicionar, editar e mudar pilotos de equipa →</span></a><a href="admin.php?area=equipas"><strong>Equipas</strong><span>Adicionar equipas e editar logótipos e dados →</span></a><a href="admin.php?area=resultados"><strong>Resultados</strong><span>Consultar classificação e pódio de todas as corridas concluídas →</span></a><a href="admin.php?area=incidentes"><strong>Penalizações e incidentes</strong><span>Registar decisões e desistências →</span></a><?php if($user['perfil']==='admin'):?><a href="admin.php?area=utilizadores"><strong>Utilizadores</strong><span>Gerir favoritos e remover contas →</span></a><?php endif;?><a href="noticias.php"><strong>Moderação de comentários</strong><span>Rever comentários da comunidade →</span></a><a href="loja.php"><strong>Loja oficial</strong><span>Consultar catálogo e stock →</span></a><a href="bilheteira.php"><strong>Bilheteira</strong><span>Ver corridas e disponibilidade →</span></a><a href="palpites.php"><strong>Fantasy F1</strong><span>Consultar palpites e pontuação →</span></a><a href="ligas.php"><strong>Ligas</strong><span>Abrir classificações da comunidade →</span></a></div>
<?php if ($insideAdminPanel): ?><section class="admin-embedded-manager"><?php $panelTabs=['noticias'=>'Notícias','pilotos'=>'Pilotos','equipas'=>'Equipas','resultados'=>'Resultados','incidentes'=>'Penalizações'];if($user['perfil']==='admin')$panelTabs['utilizadores']='Utilizadores';?><nav class="admin-area-tabs" aria-label="Áreas do painel"><?php foreach($panelTabs as $key=>$label):?><a class="<?=$panelArea===$key?'active':''?>" href="admin.php?area=<?=e($key)?>"><?=e($label)?></a><?php endforeach;?></nav><?php require __DIR__ . '/' . $managerPages[$panelArea]; ?></section><?php endif; ?>
<section class="admin-audit"><div class="section-heading"><div><span class="eyebrow">Rastreabilidade</span><h2>Atividade recente</h2></div></div>
<?php if (!$available): ?><p class="community-empty">Importa database/feature_migration.sql para consultar a auditoria.</p><?php elseif (!$recent): ?><p class="community-empty">Ainda não há ações registadas.</p><?php else: ?><div class="table-wrap"><table class="data-table"><thead><tr><th>Data</th><th>Utilizador</th><th>Ação</th><th>Registo</th></tr></thead><tbody><?php foreach ($recent as $event): ?><tr><td><?= e(date('d.m.Y H:i', strtotime($event['criado_em']))) ?></td><td><?= e($event['nome'] ?? 'Sistema') ?></td><td><?= e(str_replace('_', ' ', $event['acao'])) ?></td><td><?= e($event['entidade']) ?> #<?= (int)($event['entidade_id'] ?? 0) ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
</section><?php endif; ?></div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
