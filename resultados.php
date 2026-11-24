<?php
declare(strict_types=1);
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/media.php';

$pdo = db();
$raceId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
$message = '';
$race = null;
$rows = [];
$podium = [];
$fastestLap = null;
$topTeams = [];
$available = true;
$panelRoute = !empty($insideAdminPanel);
$resultsUrl = $panelRoute ? 'admin.php?area=resultados' : 'resultados.php';
$resultsQuery = $panelRoute ? '&' : '?';

try {
    $races = $pdo->query("SELECT c.id,c.nome_gp,c.circuito,c.data_corrida,c.source_url,COUNT(r.id) AS total_resultados,MAX(CASE WHEN r.posicao=1 THEN p.nome END) AS vencedor,MAX(CASE WHEN r.posicao=1 THEN e.nome END) AS equipa_vencedor
        FROM corridas c JOIN resultados r ON r.corrida_id=c.id
        LEFT JOIN pilotos p ON p.id=r.piloto_id LEFT JOIN equipas e ON e.id=r.equipa_id
        WHERE c.estado='concluido' GROUP BY c.id ORDER BY c.data_corrida DESC,c.id DESC")->fetchAll();

    if ($raceId) {
        $query = $pdo->prepare("SELECT c.* FROM corridas c WHERE c.id=? AND c.estado='concluido' AND EXISTS (SELECT 1 FROM resultados r WHERE r.corrida_id=c.id)");
        $query->execute([$raceId]);
        $race = $query->fetch() ?: null;
        if (!$race) $message = 'Este Grande Prémio ainda não tem resultados publicados.';
        else {
            $query = $pdo->prepare("SELECT r.id,r.posicao,r.pontos,r.volta_rapida,r.volta_rapida_tempo,r.volta_rapida_numero,r.estado_resultado,r.voltas_completadas,r.tempo_final,r.posicao_grelha,r.source_url,
                    p.id AS piloto_id,p.nome AS piloto,p.numero,p.nacionalidade,p.foto,
                    e.id AS equipa_id,e.nome AS equipa,e.logo
                FROM resultados r JOIN pilotos p ON p.id=r.piloto_id LEFT JOIN equipas e ON e.id=r.equipa_id
                WHERE r.corrida_id=? ORDER BY (r.posicao IS NULL),r.posicao,r.voltas_completadas DESC,p.nome");
            $query->execute([$raceId]);
            $rows = $query->fetchAll();
            foreach ($rows as $row) {
                if ((int)$row['posicao'] >= 1 && (int)$row['posicao'] <= 3) $podium[(int)$row['posicao']] = $row;
                if ((int)$row['volta_rapida'] === 1) $fastestLap = $row;
            }
            $query = $pdo->prepare('SELECT e.id,e.nome,e.logo,SUM(r.pontos) AS pontos FROM resultados r JOIN equipas e ON e.id=r.equipa_id WHERE r.corrida_id=? GROUP BY e.id,e.nome,e.logo ORDER BY pontos DESC,e.nome');
            $query->execute([$raceId]);
            $teamScores = $query->fetchAll();
            $maxTeamPoints = (float)($teamScores[0]['pontos'] ?? 0);
            if ($maxTeamPoints > 0) $topTeams = array_values(array_filter($teamScores, static fn($team) => (float)$team['pontos'] === $maxTeamPoints));
        }
    }
} catch (PDOException $exception) {
    $available = false;
    $races = $rows = $podium = $topTeams = [];
}

$pageTitle = 'Resultados das corridas';
$activePage = 'resultados.php';
if (empty($insideAdminPanel)) require __DIR__ . '/includes/header.php';
?>
<section class="results-page">
    <div class="results-wrap">
        <header class="results-heading">
            <div><span class="eyebrow">CLASSIFICAÇÃO OFICIAL</span><h1>Resultados<span>.</span></h1><p>Resultados finais e pódios dos Grandes Prémios concluídos.</p></div>
            <?php if ($race): ?><a class="results-back" href="<?=$resultsUrl?>">← Todas as corridas</a><?php endif; ?>
        </header>

        <?php if (!$available): ?>
            <div class="results-empty">Não foi possível carregar os resultados. Confirma a ligação à base de dados.</div>
        <?php elseif ($message): ?>
            <div class="results-empty"><?=e($message)?> <a href="<?=$resultsUrl?>">Ver corridas concluídas</a></div>
        <?php endif; ?>

        <?php if ($race): ?>
            <section class="race-result-detail">
                <div class="race-result-title"><div><span class="eyebrow"><?=e(date('Y',strtotime($race['data_corrida'])))?> · RESULTADO FINAL</span><h2><?=e($race['nome_gp'])?></h2><p><?=e($race['circuito'])?> · <?=e(date('d.m.Y',strtotime($race['data_corrida'])))?></p></div><?php if(!empty($race['source_url'])):?><a href="<?=e($race['source_url'])?>" target="_blank" rel="noopener noreferrer">Fonte oficial ↗</a><?php endif;?></div>

                <?php if ($podium): ?>
                    <div class="race-podium" aria-label="Pódio do Grande Prémio">
                        <?php foreach ([2,1,3] as $place): if(empty($podium[$place])) continue; $driver=$podium[$place]; $photo=driverPhoto($driver['foto'],$driver['piloto']); $logo=teamLogo((int)$driver['equipa_id'],$driver['logo']); ?>
                            <article class="podium-card podium-place-<?=$place?>" style="--podium-team:<?=e(teamColor((int)$driver['equipa_id']))?>">
                                <span class="podium-rank"><?=$place===1?'VENCEDOR':$place.'º LUGAR'?></span>
                                <div class="podium-person"><?php if($photo):?><img src="<?=e($photo)?>" alt="<?=e($driver['piloto'])?>"><?php else:?><span><?=e(mb_substr($driver['piloto'],0,1))?></span><?php endif;?></div>
                                <strong class="podium-driver"><?=e($driver['piloto'])?></strong><span class="podium-team"><?php if($logo):?><img src="<?=e($logo)?>" alt=""><?php endif;?><?=e($driver['equipa']??'')?></span>
                                <b class="podium-points"><?=e(rtrim(rtrim(number_format((float)$driver['pontos'],1,'.',''),'0'),'.'))?> <small>PTS</small></b>
                                <div class="podium-step"><span><?=$place?></span></div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?><div class="results-empty">Ainda não há posições de pódio nesta classificação.</div><?php endif; ?>

                <div class="race-result-highlights">
                    <article class="result-highlight fastest-highlight"><span class="eyebrow">VOLTA MAIS RÁPIDA</span><?php if($fastestLap):$fastPhoto=driverPhoto($fastestLap['foto'],$fastestLap['piloto']);?><div class="highlight-main"><?php if($fastPhoto):?><img src="<?=e($fastPhoto)?>" alt=""><?php endif;?><div><strong><?=e($fastestLap['piloto'])?></strong><small><?=e($fastestLap['equipa']??'')?></small></div></div><?php if($fastestLap['volta_rapida_tempo']):?><b class="highlight-time"><?=e($fastestLap['volta_rapida_tempo'])?> <small>· volta <?= (int)$fastestLap['volta_rapida_numero']?></small></b><?php else:?><small>Registada na classificação desta corrida</small><?php endif;?><?php else:?><strong>Sem registo disponível</strong><?php endif;?></article>
                    <article class="result-highlight team-highlight"><span class="eyebrow">EQUIPA COM MAIS PONTOS</span><?php if($topTeams):?><div class="top-team-list"><?php foreach($topTeams as $team):$teamImage=teamLogo((int)$team['id'],$team['logo']);?><div class="highlight-main"><?php if($teamImage):?><img class="highlight-team-logo" src="<?=e($teamImage)?>" alt=""><?php endif;?><strong><?=e($team['nome'])?></strong><b><?=e(rtrim(rtrim(number_format((float)$team['pontos'],1,'.',''),'0'),'.'))?> <small>PTS</small></b></div><?php endforeach;?></div><?php else:?><strong>Sem pontos registados</strong><?php endif;?></article>
                </div>

                <section class="race-classification"><div class="race-classification-heading"><div><span class="eyebrow">CLASSIFICAÇÃO COMPLETA</span><h3>Resultado da corrida</h3></div><span><?=count($rows)?> pilotos</span></div>
                    <div class="table-wrap"><table class="data-table race-results-table"><thead><tr><th>Pos.</th><th>Piloto</th><th>Equipa</th><th>Voltas</th><th>Tempo / estado</th><th>Pontos</th></tr></thead><tbody><?php foreach($rows as $row):$label=match($row['estado_resultado']){'Retired'=>'Desistiu','Did not start'=>'Não arrancou','Did not finish'=>'Não terminou',default=>null};?><tr class="<?=$row['volta_rapida']?'has-fastest':''?>"><td><strong><?=$row['posicao']===null?'NC':(int)$row['posicao']?></strong></td><td><a href="piloto.php?id=<?=(int)$row['piloto_id']?>">#<?=e((string)$row['numero'])?> <?=e($row['piloto'])?></a><?php if($row['volta_rapida']):?><span class="fastest-tag">VR</span><?php endif;?></td><td><?=e($row['equipa']??'—')?></td><td><?=(int)$row['voltas_completadas']?></td><td><?=e($label??($row['tempo_final']?:'—'))?></td><td><strong><?=e(rtrim(rtrim(number_format((float)$row['pontos'],1,'.',''),'0'),'.'))?></strong></td></tr><?php endforeach;?></tbody></table></div>
                </section>
            </section>
        <?php endif; ?>

        <section class="results-archive"><div class="results-archive-heading"><div><span class="eyebrow">ARQUIVO DA TEMPORADA</span><h2>Grandes Prémios concluídos</h2></div><span><?=count($races??[])?> corridas</span></div>
            <?php if ($races): ?><div class="results-race-grid"><?php foreach($races as $item):?><a class="results-race-card<?=$raceId===(int)$item['id']?' selected':''?>" href="<?=$resultsUrl.$resultsQuery?>id=<?=(int)$item['id']?>"><span class="results-race-date"><?=e(date('d.m.Y',strtotime($item['data_corrida'])))?></span><strong><?=e($item['nome_gp'])?></strong><small><?=e($item['circuito'])?></small><span class="results-race-winner"><b>Vencedor</b><?=e($item['vencedor']??'Resultado disponível')?></span><span class="results-race-arrow">↗</span></a><?php endforeach;?></div><?php else:?><div class="results-empty">Ainda não há Grandes Prémios concluídos com resultados guardados.</div><?php endif;?>
        </section>
    </div>
</section>
<?php if (empty($insideAdminPanel)) require __DIR__ . '/includes/footer.php'; ?>
