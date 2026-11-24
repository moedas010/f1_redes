<?php
declare(strict_types=1);
require_once __DIR__.'/config/database.php';
require_once __DIR__.'/includes/auth.php';
require_once __DIR__.'/includes/media.php';

const FANTASY_BUDGET = 60.0;
$pageTitle='Fantasy F1';$activePage='palpites.php';$user=currentUser();$pdo=db();$season=(int)date('Y');$error='';$message='';

$drivers=$pdo->query("SELECT p.id,p.nome,p.numero,p.equipa_id,e.nome equipa,mp.price_m,COALESCE(SUM(r.pontos),0) points FROM pilotos p JOIN fantasy_market_prices mp ON mp.piloto_id=p.id LEFT JOIN equipas e ON e.id=p.equipa_id LEFT JOIN resultados r ON r.piloto_id=p.id GROUP BY p.id,mp.price_m,e.nome ORDER BY mp.price_m DESC,p.nome")->fetchAll();
$cars=$pdo->query("SELECT e.id,e.nome,e.motor,e.logo,mp.price_m,COALESCE(SUM(r.pontos),0) points FROM equipas e JOIN fantasy_market_prices mp ON mp.equipa_id=e.id LEFT JOIN resultados r ON r.equipa_id=e.id GROUP BY e.id,mp.price_m ORDER BY mp.price_m DESC,e.nome")->fetchAll();
$driverById=[];foreach($drivers as $driver){$driverById[(int)$driver['id']]=$driver;}
$carById=[];foreach($cars as $car){$carById[(int)$car['id']]=$car;}

if($_SERVER['REQUEST_METHOD']==='POST'){
    if(!$user){header('Location: login.php');exit;}
    $first=filter_input(INPUT_POST,'driver_1_id',FILTER_VALIDATE_INT)?:0;
    $second=filter_input(INPUT_POST,'driver_2_id',FILTER_VALIDATE_INT)?:0;
    $car=filter_input(INPUT_POST,'car_team_id',FILTER_VALIDATE_INT)?:0;
    if(!validCsrfToken($_POST['_csrf']??null)){$error='A sessão expirou. Atualiza a página e tenta novamente.';}
    elseif(!$first||!$second||!$car||$first===$second){$error='Escolhe dois pilotos diferentes e um carro.';}
    elseif(!isset($driverById[$first],$driverById[$second],$carById[$car])){$error='Uma das escolhas já não está disponível.';}
    else{
        $cost=(float)$driverById[$first]['price_m']+(float)$driverById[$second]['price_m']+(float)$carById[$car]['price_m'];
        if($cost>FANTASY_BUDGET){$error='A equipa excede o orçamento de '.number_format(FANTASY_BUDGET,1,',','.').' M.';}
        else{
            try{
                $save=$pdo->prepare('INSERT INTO fantasy_rosters(utilizador_id,season,driver_1_id,driver_2_id,car_team_id) VALUES(?,?,?,?,?) ON DUPLICATE KEY UPDATE driver_1_id=VALUES(driver_1_id),driver_2_id=VALUES(driver_2_id),car_team_id=VALUES(car_team_id)');
                $save->execute([$user['id'],$season,$first,$second,$car]);
                $message='A tua equipa Fantasy foi guardada.';
            }catch(PDOException $exception){$error='Não foi possível guardar a equipa. Tenta novamente.';}
        }
    }
}

$saved=null;$totalPoints=0;$leaderboard=[];
if($user){$q=$pdo->prepare('SELECT * FROM fantasy_rosters WHERE utilizador_id=? AND season=?');$q->execute([$user['id'],$season]);$saved=$q->fetch()?:null;}
if($saved){
    $totalPoints=(float)$driverById[(int)$saved['driver_1_id']]['points']+(float)$driverById[(int)$saved['driver_2_id']]['points']+(float)$carById[(int)$saved['car_team_id']]['points'];
}
$leaderboard=$pdo->prepare("SELECT u.id,u.nome,(COALESCE((SELECT SUM(r.pontos) FROM resultados r WHERE r.piloto_id=fr.driver_1_id),0)+COALESCE((SELECT SUM(r.pontos) FROM resultados r WHERE r.piloto_id=fr.driver_2_id),0)+COALESCE((SELECT SUM(r.pontos) FROM resultados r WHERE r.equipa_id=fr.car_team_id),0)) fantasy_points FROM fantasy_rosters fr JOIN utilizadores u ON u.id=fr.utilizador_id WHERE fr.season=? ORDER BY fantasy_points DESC,u.nome ASC LIMIT 10");$leaderboard->execute([$season]);$leaderboard=$leaderboard->fetchAll();

$selected1=(int)($_POST['driver_1_id']??($saved['driver_1_id']??0));$selected2=(int)($_POST['driver_2_id']??($saved['driver_2_id']??0));$selectedCar=(int)($_POST['car_team_id']??($saved['car_team_id']??0));
require __DIR__.'/includes/header.php';
?>
<section class="page-intro container fantasy-intro"><span class="eyebrow">FANTASY F1 · <?= $season ?></span><h1>Monta a tua equipa.</h1><p>Escolhe dois pilotos e um carro sem ultrapassar os <strong>60 milhões</strong>. Os pontos acompanham os resultados reais da temporada.</p></section>
<section class="container page-content fantasy-page">
    <div class="fantasy-rules"><div><b>60 M</b><span>ORÇAMENTO</span></div><div><b>2</b><span>PILOTOS</span></div><div><b>1</b><span>CARRO / EQUIPA</span></div><p>Preços em milhões virtuais. Pontuação = pontos dos dois pilotos + pontos de construtores do carro escolhido.</p></div>
    <?php if($error):?><div class="form-error" role="alert"><?=e($error)?></div><?php endif;?><?php if($message):?><div class="form-success" role="status"><?=e($message)?></div><?php endif;?>
    <?php if(!$user):?><div class="login-prompt"><div><span class="eyebrow">A tua equipa, as tuas escolhas</span><h2>Entra para começar</h2><p>Os preços e resultados estão disponíveis para consulta. Inicia sessão para guardar a tua equipa.</p></div><a class="button button-primary" href="login.php">Iniciar sessão <span>↗</span></a></div><?php else:?>
    <div class="fantasy-builder-grid"><section class="fantasy-builder"><div class="fantasy-section-title"><div><span class="eyebrow">CONSTRUTOR DE EQUIPA · <?=e($user['nome'])?></span><h2><?=$saved?'A tua equipa':'Nova equipa'?></h2></div><?php if($saved):?><div class="fantasy-score"><strong><?=number_format($totalPoints,0,',','.')?></strong><small>PTS</small></div><?php endif;?></div>
        <form method="post" class="fantasy-form" id="fantasy-form"><input type="hidden" name="_csrf" value="<?=e(csrfToken())?>">
            <label class="fantasy-select-card"><span class="fantasy-pick-index">01</span><span class="fantasy-field-copy"><b>Primeiro piloto</b><small>Seleciona um piloto da grelha</small></span><select name="driver_1_id" required><option value="">Escolher piloto</option><?php foreach($drivers as $driver):?><option value="<?=(int)$driver['id']?>" data-price="<?=e((string)$driver['price_m'])?>" <?=$selected1===(int)$driver['id']?'selected':''?>><?=e($driver['nome'])?> · <?=e($driver['equipa']??'Sem equipa')?> · <?=number_format((float)$driver['price_m'],1,',','.')?> M</option><?php endforeach;?></select></label>
            <label class="fantasy-select-card"><span class="fantasy-pick-index">02</span><span class="fantasy-field-copy"><b>Segundo piloto</b><small>Tem de ser diferente do primeiro</small></span><select name="driver_2_id" required><option value="">Escolher piloto</option><?php foreach($drivers as $driver):?><option value="<?=(int)$driver['id']?>" data-price="<?=e((string)$driver['price_m'])?>" <?=$selected2===(int)$driver['id']?'selected':''?>><?=e($driver['nome'])?> · <?=e($driver['equipa']??'Sem equipa')?> · <?=number_format((float)$driver['price_m'],1,',','.')?> M</option><?php endforeach;?></select></label>
            <label class="fantasy-select-card"><span class="fantasy-pick-index">03</span><span class="fantasy-field-copy"><b>Carro / equipa</b><small>Pontos de construtores da equipa</small></span><select name="car_team_id" required><option value="">Escolher carro</option><?php foreach($cars as $car):?><option value="<?=(int)$car['id']?>" data-price="<?=e((string)$car['price_m'])?>" <?=$selectedCar===(int)$car['id']?'selected':''?>><?=e($car['nome'])?> · <?=number_format((float)$car['price_m'],1,',','.')?> M</option><?php endforeach;?></select></label>
            <div class="fantasy-budget-card"><div class="fantasy-budget-top"><span>Orçamento utilizado</span><strong><span id="fantasy-cost">0,0</span> <small>/ 60,0 M</small></strong></div><div class="fantasy-budget-track"><span id="fantasy-budget-fill"></span></div><small id="fantasy-budget-left">Escolhe os três elementos da equipa.</small></div>
            <button class="button button-primary fantasy-save" type="submit"><?=$saved?'Atualizar equipa':'Guardar equipa'?> <span>↗</span></button>
        </form>
    </section>
    <aside class="fantasy-roster-card"><span class="eyebrow">A TUA ESCALAÇÃO</span><h2><?= $saved?'Temporada '.$season:'Ainda sem equipa' ?></h2><?php if($saved):$d1=$driverById[(int)$saved['driver_1_id']];$d2=$driverById[(int)$saved['driver_2_id']];$team=$carById[(int)$saved['car_team_id']];?><div class="fantasy-roster-item"><small>PILOTO 01</small><strong><?=e($d1['nome'])?></strong><span><?=number_format((float)$d1['price_m'],1,',','.')?> M · <?=number_format((float)$d1['points'],0,',','.')?> pts</span></div><div class="fantasy-roster-item"><small>PILOTO 02</small><strong><?=e($d2['nome'])?></strong><span><?=number_format((float)$d2['price_m'],1,',','.')?> M · <?=number_format((float)$d2['points'],0,',','.')?> pts</span></div><div class="fantasy-roster-item"><small>CARRO / CONSTRUTOR</small><strong><?=e($team['nome'])?></strong><span><?=number_format((float)$team['price_m'],1,',','.')?> M · <?=number_format((float)$team['points'],0,',','.')?> pts</span></div><div class="fantasy-roster-total"><span>Preço total</span><b><?=number_format((float)$d1['price_m']+(float)$d2['price_m']+(float)$team['price_m'],1,',','.')?> M</b></div><?php else:?><p>Escolhe dois pilotos e uma equipa no construtor. O resumo e o total aparecem aqui.</p><?php endif;?></aside></div>
    <?php endif;?>
    <div class="fantasy-catalog-grid"><section class="fantasy-catalog"><div class="fantasy-section-title"><div><span class="eyebrow">MERCADO DE PILOTOS</span><h2>Preços & pontos</h2></div></div><div class="table-wrap"><table class="data-table"><thead><tr><th>Piloto</th><th>Equipa</th><th>Preço</th><th>Pontos</th></tr></thead><tbody><?php foreach($drivers as $driver):?><tr><td><?=e($driver['nome'])?></td><td><?=e($driver['equipa']??'—')?></td><td><strong><?=number_format((float)$driver['price_m'],1,',','.')?> M</strong></td><td><?=number_format((float)$driver['points'],0,',','.')?></td></tr><?php endforeach;?></tbody></table></div></section><section class="fantasy-catalog"><div class="fantasy-section-title"><div><span class="eyebrow">MERCADO DE CARROS</span><h2>Construtores</h2></div></div><div class="table-wrap"><table class="data-table"><thead><tr><th>Carro / equipa</th><th>Preço</th><th>Pontos</th></tr></thead><tbody><?php foreach($cars as $car):?><tr><td><?=e($car['nome'])?></td><td><strong><?=number_format((float)$car['price_m'],1,',','.')?> M</strong></td><td><?=number_format((float)$car['points'],0,',','.')?></td></tr><?php endforeach;?></tbody></table></div></section></div>
    <section class="fantasy-leaderboard"><div class="fantasy-section-title"><div><span class="eyebrow">CLASSIFICAÇÃO DA COMUNIDADE</span><h2>Fantasy leaderboard</h2></div></div><?php if($leaderboard):?><div class="table-wrap"><table class="data-table"><thead><tr><th>Pos.</th><th>Utilizador</th><th>Pontos da equipa</th></tr></thead><tbody><?php foreach($leaderboard as $rank=>$row):?><tr><td><?=($rank+1)?></td><td><?=e($row['nome'])?></td><td><strong><?=number_format((float)$row['fantasy_points'],0,',','.')?> pts</strong></td></tr><?php endforeach;?></tbody></table></div><?php else:?><div class="empty-state">Ainda não há equipas Fantasy registadas nesta temporada.</div><?php endif;?></section>
</section>
<script>
(()=>{const form=document.getElementById('fantasy-form');if(!form)return;const selects=[...form.querySelectorAll('select')],costEl=document.getElementById('fantasy-cost'),fill=document.getElementById('fantasy-budget-fill'),left=document.getElementById('fantasy-budget-left'),button=form.querySelector('button[type=submit]');const format=n=>n.toLocaleString('pt-PT',{minimumFractionDigits:1,maximumFractionDigits:1});function update(){let cost=0,complete=true;for(const select of selects){const option=select.selectedOptions[0];if(!select.value){complete=false;continue;}cost+=Number(option.dataset.price||0);}if(selects[0].value&&selects[1].value&&selects[0].value===selects[1].value){left.textContent='Escolhe dois pilotos diferentes.';left.classList.add('is-error');button.disabled=true;}else if(cost>60){left.textContent='Orçamento excedido em '+format(cost-60)+' M.';left.classList.add('is-error');button.disabled=true;}else{left.textContent=complete?'Restam '+format(60-cost)+' M no orçamento.':'Escolhe os três elementos da equipa.';left.classList.remove('is-error');button.disabled=false;}costEl.textContent=format(cost);fill.style.width=Math.min(100,cost/60*100)+'%';fill.classList.toggle('is-over',cost>60);}selects.forEach(s=>s.addEventListener('change',update));update();})();
</script>
<?php require __DIR__.'/includes/footer.php'; ?>
