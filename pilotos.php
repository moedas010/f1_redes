<?php
declare(strict_types=1);
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/media.php';

$pdo = db();
$pageTitle = 'Pilotos';
$activePage = 'pilotos.php';
$season = (int)$pdo->query("SELECT COALESCE(MAX(YEAR(data_corrida)),YEAR(CURDATE())) FROM corridas WHERE estado='concluido'")->fetchColumn();
$driversQuery = $pdo->prepare("SELECT p.id,p.nome,p.numero,p.nacionalidade,p.foto,p.equipa_id,e.nome AS equipa,e.logo,
        COALESCE(s.partidas,0) AS partidas,COALESCE(s.pontos,0) AS pontos,COALESCE(s.vitorias,0) AS vitorias,
        COALESCE(s.podios,0) AS podios,COALESCE(s.voltas_rapidas,0) AS voltas_rapidas
    FROM pilotos p LEFT JOIN equipas e ON e.id=p.equipa_id
    LEFT JOIN (SELECT r.piloto_id,COUNT(DISTINCT r.corrida_id) partidas,COALESCE(SUM(r.pontos),0) pontos,
        SUM(r.posicao=1) vitorias,SUM(r.posicao BETWEEN 1 AND 3) podios,SUM(r.volta_rapida=1) voltas_rapidas
        FROM resultados r JOIN corridas c ON c.id=r.corrida_id WHERE YEAR(c.data_corrida)=? AND c.estado='concluido' GROUP BY r.piloto_id) s ON s.piloto_id=p.id
    ORDER BY COALESCE(s.pontos,0) DESC,p.numero,p.nome");
$driversQuery->execute([$season]);
$drivers = $driversQuery->fetchAll();
$teams = $pdo->query('SELECT DISTINCT e.id,e.nome FROM equipas e JOIN pilotos p ON p.equipa_id=e.id ORDER BY e.nome')->fetchAll();
$teamCount = count($teams);
$leader = $drivers[0] ?? null;
require __DIR__ . '/includes/header.php';
?>
<section class="drivers-page">
    <section class="drivers-hero"><div class="drivers-hero-inner"><div class="drivers-hero-copy"><span class="eyebrow">GRELHA DE PARTIDA · <?=e((string)$season)?></span><h1>Os pilotos<span>.</span></h1><p>Conhece a grelha, acompanha a época e compara os teus pilotos favoritos.</p><a class="drivers-compare-cta" href="comparar.php">Comparar pilotos <b>↗</b></a></div>
        <div class="drivers-hero-feature"><?php if($leader):$leadPhoto=driverPhoto($leader['foto'],$leader['nome']);?><span class="drivers-feature-label">LÍDER DA CLASSIFICAÇÃO</span><?php if($leadPhoto):?><img src="<?=e($leadPhoto)?>" alt="<?=e($leader['nome'])?>"><?php endif;?><div><small>#<?=e((string)$leader['numero'])?> · <?=e($leader['equipa']??'')?></small><strong><?=e($leader['nome'])?></strong><b><?=e(number_format((float)$leader['pontos'],0,',','.'))?> <small>PTS</small></b></div><?php endif;?></div>
    </div><div class="drivers-hero-stats"><div><strong><?=count($drivers)?></strong><span>PILOTOS</span></div><div><strong><?=$teamCount?></strong><span>EQUIPAS</span></div><div><strong><?=e((string)$season)?></strong><span>TEMPORADA</span></div></div></section>

    <section class="drivers-content"><div class="drivers-toolbar"><div><span class="eyebrow">TODOS OS PILOTOS</span><h2>A grelha</h2></div><div class="drivers-filters"><label class="drivers-search"><span aria-hidden="true">⌕</span><input type="search" id="driver-search" placeholder="Pesquisar piloto..."></label><label class="drivers-team-filter"><span class="visually-hidden">Filtrar equipa</span><select id="team-filter"><option value="">Todas as equipas</option><?php foreach($teams as $team):?><option value="<?=(int)$team['id']?>"><?=e($team['nome'])?></option><?php endforeach;?></select></label></div></div>
        <div class="drivers-grid" id="drivers-grid"><?php foreach($drivers as $driver):$photo=driverPhoto($driver['foto'],$driver['nome']);$logo=teamLogo((int)$driver['equipa_id'],$driver['logo']);?><article class="driver-card" data-name="<?=e(mb_strtolower($driver['nome'],'UTF-8'))?>" data-team="<?=e((string)($driver['equipa_id']??''))?>" style="--driver-team:<?=e(teamColor((int)$driver['equipa_id']))?>">
            <a class="driver-card-main" href="piloto.php?id=<?=(int)$driver['id']?>" aria-label="Ver perfil de <?=e($driver['nome'])?>">
                <div class="driver-card-top"><span class="driver-card-number">#<?=e((string)$driver['numero'])?></span><?php if($logo):?><img class="driver-card-logo" src="<?=e($logo)?>" alt="Equipa <?=e($driver['equipa']??'')?>"><?php endif;?></div>
                <span class="driver-card-ghost-number"><?=e((string)$driver['numero'])?></span><div class="driver-card-photo"><?php if($photo):?><img src="<?=e($photo)?>" alt="<?=e($driver['nome'])?>"><?php else:?><span><?=e(mb_substr($driver['nome'],0,1))?></span><?php endif;?></div>
                <div class="driver-card-info"><span class="driver-card-country"><?=e($driver['nacionalidade'])?></span><h3><?=e($driver['nome'])?></h3><span class="driver-card-team"><?=e($driver['equipa']??'Sem equipa')?></span></div>
                <div class="driver-card-stats"><div><strong><?=e(number_format((float)$driver['pontos'],0,',','.'))?></strong><small>PTS</small></div><div><strong><?=(int)$driver['vitorias']?></strong><small>VITÓRIAS</small></div><div><strong><?=(int)$driver['podios']?></strong><small>PÓDIOS</small></div></div>
                <span class="driver-card-arrow">Ver perfil <b>↗</b></span>
            </a><a class="driver-card-compare" href="comparar.php?a=<?=(int)$driver['id']?>">Comparar este piloto <span>＋</span></a>
        </article><?php endforeach;?></div><div class="drivers-no-results" id="drivers-no-results" hidden>Não encontrei pilotos com estes filtros.</div>
        <p class="drivers-data-note">Estatísticas baseadas nos resultados registados para a época <?=e((string)$season)?>.</p>
    </section>
</section>
<script>
(()=>{const search=document.getElementById('driver-search'),team=document.getElementById('team-filter'),cards=[...document.querySelectorAll('.driver-card')],empty=document.getElementById('drivers-no-results');const apply=()=>{const term=search.value.trim().toLocaleLowerCase('pt-PT'),teamId=team.value;let visible=0;for(const card of cards){const show=card.dataset.name.includes(term)&&(!teamId||card.dataset.team===teamId);card.hidden=!show;if(show)visible++;}empty.hidden=visible>0;};search.addEventListener('input',apply);team.addEventListener('change',apply);})();
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
