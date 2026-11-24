<?php
declare(strict_types=1);
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/media.php';

$pdo = db();
$pageTitle = 'Comparar pilotos';
$activePage = 'comparar.php';
$season = (int)$pdo->query("SELECT COALESCE(MAX(YEAR(data_corrida)),YEAR(CURDATE())) FROM corridas WHERE estado='concluido'")->fetchColumn();
$statsSql = "SELECT p.id,p.nome,p.numero,p.nacionalidade,p.foto,p.equipa_id,e.nome AS equipa,e.logo,
        COALESCE(r.partidas,0) AS partidas,COALESCE(r.pontos,0) AS pontos,COALESCE(r.vitorias,0) AS vitorias,
        COALESCE(r.podios,0) AS podios,COALESCE(r.voltas_rapidas,0) AS voltas_rapidas,r.melhor_posicao,r.media_posicao,
        COALESCE(r.abandonos,0) AS abandonos,COALESCE(q.poles,0) AS poles,COALESCE(s.sprint_pontos,0) AS sprint_pontos,
        COALESCE(s.sprint_podios,0) AS sprint_podios
    FROM pilotos p LEFT JOIN equipas e ON e.id=p.equipa_id
    LEFT JOIN (SELECT r.piloto_id,COUNT(DISTINCT r.corrida_id) partidas,COALESCE(SUM(r.pontos),0) pontos,
        SUM(r.posicao=1) vitorias,SUM(r.posicao BETWEEN 1 AND 3) podios,SUM(r.volta_rapida=1) voltas_rapidas,
        MIN(r.posicao) melhor_posicao,AVG(r.posicao) media_posicao,
        SUM(r.estado_resultado IN ('Retired','Did not start','Did not finish')) abandonos
        FROM resultados r JOIN corridas c ON c.id=r.corrida_id WHERE YEAR(c.data_corrida)=? AND c.estado='concluido' GROUP BY r.piloto_id) r ON r.piloto_id=p.id
    LEFT JOIN (SELECT q.piloto_id,COUNT(*) poles FROM resultados_qualificacao q JOIN corridas c ON c.id=q.corrida_id
        WHERE YEAR(c.data_corrida)=? AND c.estado='concluido' AND q.posicao=1 GROUP BY q.piloto_id) q ON q.piloto_id=p.id
    LEFT JOIN (SELECT s.piloto_id,SUM(s.pontos) sprint_pontos,SUM(s.posicao BETWEEN 1 AND 3) sprint_podios
        FROM resultados_sprint s JOIN corridas c ON c.id=s.corrida_id WHERE YEAR(c.data_corrida)=? AND c.estado='concluido' GROUP BY s.piloto_id) s ON s.piloto_id=p.id
    ORDER BY COALESCE(r.pontos,0) DESC,p.numero,p.nome";
$query = $pdo->prepare($statsSql);
$query->execute([$season,$season,$season]);
$drivers = $query->fetchAll();
$driverMap = [];
foreach ($drivers as $driver) $driverMap[(int)$driver['id']] = $driver;

$a = filter_input(INPUT_GET, 'a', FILTER_VALIDATE_INT) ?: 0;
$b = filter_input(INPUT_GET, 'b', FILTER_VALIDATE_INT) ?: 0;
$profiles = [];
if ($a && isset($driverMap[$a])) $profiles[] = $driverMap[$a];
if ($b && isset($driverMap[$b])) $profiles[] = $driverMap[$b];
$sameDriver = $a && $b && $a === $b;
$metricRows = [
    ['partidas','GPs concluídos','number',true],
    ['pontos','Pontos','number',true],
    ['vitorias','Vitórias','number',true],
    ['podios','Pódios','number',true],
    ['poles','Pole positions','number',true],
    ['voltas_rapidas','Voltas mais rápidas','number',true],
    ['sprint_pontos','Pontos em Sprint','number',true],
    ['sprint_podios','Pódios em Sprint','number',true],
    ['melhor_posicao','Melhor posição','position',false],
    ['media_posicao','Posição média','decimal-position',false],
    ['abandonos','Abandonos / DNS','number',false],
];

require __DIR__ . '/includes/header.php';
?>
<section class="compare-page">
    <div class="compare-wrap">
        <header class="compare-heading"><span class="eyebrow">HEAD TO HEAD · <?=e((string)$season)?></span><h1>Frente a <span>frente.</span></h1><p>Compara a época, os resultados e o ritmo dos pilotos.</p></header>
        <form class="compare-form" method="get">
            <label><span>Piloto 01</span><select name="a" required><option value="">Escolhe o primeiro piloto</option><?php foreach($drivers as $driver):?><option value="<?=(int)$driver['id']?>" <?=$a===(int)$driver['id']?'selected':''?>>#<?=e((string)$driver['numero'])?> · <?=e($driver['nome'])?></option><?php endforeach;?></select></label>
            <span class="compare-vs">VS</span>
            <label><span>Piloto 02</span><select name="b" required><option value="">Escolhe o segundo piloto</option><?php foreach($drivers as $driver):?><option value="<?=(int)$driver['id']?>" <?=$b===(int)$driver['id']?'selected':''?>>#<?=e((string)$driver['numero'])?> · <?=e($driver['nome'])?></option><?php endforeach;?></select></label>
            <button class="button button-primary" type="submit">Comparar pilotos <span>↗</span></button>
        </form>

        <?php if($sameDriver):?><div class="compare-empty"><span>MESMO PILOTO</span><strong>Escolhe dois pilotos diferentes</strong><p>Assim podes comparar os resultados lado a lado.</p></div>
        <?php elseif(count($profiles)===2):?>
            <section class="compare-showdown" aria-label="Comparação entre pilotos">
                <div class="compare-profile-row">
                    <?php foreach($profiles as $index=>$driver):$photo=driverPhoto($driver['foto'],$driver['nome']);$logo=teamLogo((int)$driver['equipa_id'],$driver['logo']);?><article class="compare-profile compare-profile-<?=$index===0?'left':'right'?>" style="--driver-color:<?=e(teamColor((int)$driver['equipa_id']))?>">
                        <span class="compare-profile-index">0<?=$index+1?> <i>/ <?=e((string)$season)?></i></span><span class="compare-profile-number">#<?=e((string)$driver['numero'])?></span>
                        <div class="compare-profile-photo"><?php if($photo):?><img src="<?=e($photo)?>" alt="<?=e($driver['nome'])?>"><?php else:?><span><?=e(mb_substr($driver['nome'],0,1))?></span><?php endif;?></div>
                        <div class="compare-profile-info"><span class="compare-nationality"><?=e($driver['nacionalidade'])?></span><h2><?=e($driver['nome'])?></h2><div class="compare-team"><?php if($logo):?><img src="<?=e($logo)?>" alt=""><?php endif;?><span><?=e($driver['equipa']??'Sem equipa')?></span></div>
                            <div class="compare-quick-stats"><div><strong><?=e(number_format((float)$driver['pontos'],0,',','.'))?></strong><small>PONTOS</small></div><div><strong><?=(int)$driver['vitorias']?></strong><small>VITÓRIAS</small></div><div><strong><?=(int)$driver['podios']?></strong><small>PÓDIOS</small></div></div>
                        </div>
                    </article><?php endforeach;?>
                </div>
                <div class="compare-metrics"><header><span>ESTATÍSTICAS DA ÉPOCA <?=e((string)$season)?></span><small>Melhor valor destacado em cada confronto</small></header>
                    <?php foreach($metricRows as [$key,$label,$format,$higher]):$left=$profiles[0][$key];$right=$profiles[1][$key];$leftNumeric=$left===null?null:(float)$left;$rightNumeric=$right===null?null:(float)$right;$leftValue=$leftNumeric===null?'—':($format==='position'?(int)$leftNumeric:($format==='decimal-position'?number_format($leftNumeric,1,',','.') :number_format($leftNumeric,0,',','.')));$rightValue=$rightNumeric===null?'—':($format==='position'?(int)$rightNumeric:($format==='decimal-position'?number_format($rightNumeric,1,',','.') :number_format($rightNumeric,0,',','.')));$leftBetter=$leftNumeric!==null&&$rightNumeric!==null&&($higher?$leftNumeric>$rightNumeric:$leftNumeric<$rightNumeric);$rightBetter=$leftNumeric!==null&&$rightNumeric!==null&&($higher?$rightNumeric>$leftNumeric:$rightNumeric<$leftNumeric);$equal=$leftNumeric!==null&&$rightNumeric!==null&&$leftNumeric===$rightNumeric;$max=max($leftNumeric??0,$rightNumeric??0);if($higher){$leftWidth=$max>0?max(8,($leftNumeric??0)/$max*100):0;$rightWidth=$max>0?max(8,($rightNumeric??0)/$max*100):0;}else{$min=min($leftNumeric??0,$rightNumeric??0);$range=$max-$min;$leftWidth=$leftNumeric===null?0:($range>0?35+65*($max-$leftNumeric)/$range:100);$rightWidth=$rightNumeric===null?0:($range>0?35+65*($max-$rightNumeric)/$range:100);}?>
                        <article class="compare-metric-row"><div class="compare-metric-value <?=$leftBetter?'is-better':''?>"><strong><?=$leftValue?></strong><div class="compare-bar"><i style="width:<?=$leftWidth?>%"></i></div></div><div class="compare-metric-label"><span><?=e($label)?></span><?php if($equal):?><small>EMPATE</small><?php elseif($leftBetter||$rightBetter):?><small>VANTAGEM</small><?php endif;?></div><div class="compare-metric-value right <?=$rightBetter?'is-better':''?>"><strong><?=$rightValue?></strong><div class="compare-bar"><i style="width:<?=$rightWidth?>%"></i></div></div></article>
                    <?php endforeach;?>
                </div>
                <p class="compare-note">Dados calculados a partir dos resultados guardados na base de dados da época <?=e((string)$season)?>.</p>
            </section>
        <?php else:?>
            <div class="compare-empty"><span>ESCOLHE DOIS PILOTOS</span><strong>Quem leva a melhor?</strong><p>Seleciona dois nomes acima para comparar pontos, vitórias, pódios, poles e resultados de Sprint.</p></div>
        <?php endif;?>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
