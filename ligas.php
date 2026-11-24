<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
requireLogin();
$user = currentUser();
$pageTitle = 'Ligas privadas';
$activePage = 'ligas.php';
$message = '';
$error = '';
$available = true;
try {
    $pdo = db();
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!validCsrfToken($_POST['_csrf'] ?? null)) $error='A sessão expirou. Atualiza a página.';
        elseif (($_POST['acao'] ?? '') === 'criar') {
            $name = trim((string)($_POST['nome'] ?? ''));
            if (mb_strlen($name,'UTF-8') < 3 || mb_strlen($name,'UTF-8') > 100) $error='O nome da liga deve ter entre 3 e 100 caracteres.';
            else {
                $pdo->beginTransaction();
                $code = strtoupper(substr(bin2hex(random_bytes(8)),0,12));
                $insert=$pdo->prepare('INSERT INTO palpites_ligas (nome,codigo_acesso,criador_id) VALUES (?,?,?)');$insert->execute([$name,$code,$user['id']]);$leagueId=(int)$pdo->lastInsertId();
                $member=$pdo->prepare('INSERT INTO palpites_ligas_membros (liga_id,utilizador_id) VALUES (?,?)');$member->execute([$leagueId,$user['id']]);
                $pdo->commit();$message='Liga criada. Partilha o código '.$code.' com os teus amigos.';
            }
        } elseif (($_POST['acao'] ?? '') === 'entrar') {
            $code=strtoupper(trim((string)($_POST['codigo'] ?? '')));
            $league=$pdo->prepare('SELECT id FROM palpites_ligas WHERE codigo_acesso=?');$league->execute([$code]);$leagueId=$league->fetchColumn();
            if (!$leagueId) $error='Esse código de liga não existe.';
            else {$join=$pdo->prepare('INSERT IGNORE INTO palpites_ligas_membros (liga_id,utilizador_id) VALUES (?,?)');$join->execute([(int)$leagueId,$user['id']]);$message='Já fazes parte desta liga.';}
        } elseif (($_POST['acao'] ?? '') === 'palpite') {
            $leagueId=filter_input(INPUT_POST,'liga_id',FILTER_VALIDATE_INT);$raceId=filter_input(INPUT_POST,'corrida_id',FILTER_VALIDATE_INT);$picks=[(int)($_POST['p1']??0),(int)($_POST['p2']??0),(int)($_POST['p3']??0)];
            $member=$pdo->prepare('SELECT COUNT(*) FROM palpites_ligas_membros WHERE liga_id=? AND utilizador_id=?');$member->execute([(int)$leagueId,$user['id']]);
            $race=$pdo->prepare("SELECT COUNT(*) FROM corridas c WHERE c.id=? AND c.estado='pendente' AND NOT EXISTS (SELECT 1 FROM resultados r WHERE r.corrida_id=c.id)");$race->execute([(int)$raceId]);
            $drivers=$pdo->prepare('SELECT COUNT(*) FROM pilotos WHERE id IN (?,?,?)');$drivers->execute($picks);
            if (!$leagueId || !$raceId || !(int)$member->fetchColumn() || !(int)$race->fetchColumn() || count(array_unique($picks))!==3 || (int)$drivers->fetchColumn()!==3) $error='Confirma a liga, a corrida e escolhe três pilotos diferentes.';
            else {$save=$pdo->prepare('INSERT INTO palpites_ligas_resultados (liga_id,utilizador_id,corrida_id,p1_piloto_id,p2_piloto_id,p3_piloto_id) VALUES (?,?,?,?,?,?) ON DUPLICATE KEY UPDATE p1_piloto_id=VALUES(p1_piloto_id),p2_piloto_id=VALUES(p2_piloto_id),p3_piloto_id=VALUES(p3_piloto_id)');$save->execute([$leagueId,$user['id'],$raceId,...$picks]);$message='Palpite da liga guardado.';}
        }
    }
    $query=$pdo->prepare('SELECT l.id,l.nome,l.codigo_acesso,l.criador_id FROM palpites_ligas l JOIN palpites_ligas_membros m ON m.liga_id=l.id WHERE m.utilizador_id=? ORDER BY l.criada_em DESC');$query->execute([$user['id']]);$leagues=$query->fetchAll();
    $races=$pdo->query("SELECT c.id,c.nome_gp,c.data_corrida FROM corridas c WHERE c.estado='pendente' AND NOT EXISTS (SELECT 1 FROM resultados r WHERE r.corrida_id=c.id) ORDER BY c.data_corrida")->fetchAll();
    $drivers=$pdo->query('SELECT id,nome,numero FROM pilotos ORDER BY numero')->fetchAll();
} catch (PDOException $exception) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    $available=false;$leagues=[];$races=[];$drivers=[];
}
require __DIR__ . '/includes/header.php';
?>
<section class="community-page"><div class="community-wrap">
    <header class="community-heading"><span class="eyebrow">Palpites entre amigos</span><h1>Ligas privadas<span>.</span></h1><p>Cria uma liga, partilha o código e compete pelo melhor lugar.</p></header>
    <?php if($message): ?><div class="community-alert success"><?= e($message) ?></div><?php endif; ?><?php if($error): ?><div class="community-alert"><?= e($error) ?></div><?php endif; ?>
    <?php if(!$available): ?><div class="empty-state">Importa database/feature_migration.sql para ativar as ligas privadas.</div><?php else: ?>
    <div class="league-actions"><form method="post"><input type="hidden" name="_csrf" value="<?= e(csrfToken()) ?>"><input type="hidden" name="acao" value="criar"><h2>Criar liga</h2><input name="nome" maxlength="100" placeholder="Nome da liga" required><button class="button button-primary">Criar liga</button></form><form method="post"><input type="hidden" name="_csrf" value="<?= e(csrfToken()) ?>"><input type="hidden" name="acao" value="entrar"><h2>Entrar numa liga</h2><input name="codigo" maxlength="12" placeholder="Código de acesso" required><button class="button button-quiet">Entrar</button></form></div>
    <?php if($leagues): ?><div class="league-list"><?php foreach($leagues as $league):
        $leaguePicks=$pdo->prepare("SELECT p.id,p.corrida_id,p.p1_piloto_id,p.p2_piloto_id,p.p3_piloto_id FROM palpites_ligas_resultados p JOIN corridas c ON c.id=p.corrida_id WHERE p.liga_id=? AND c.estado='concluido'");$leaguePicks->execute([(int)$league['id']]);
        $savePoints=$pdo->prepare('UPDATE palpites_ligas_resultados SET pontos=? WHERE id=?');
        foreach($leaguePicks->fetchAll() as $pick){$result=$pdo->prepare('SELECT piloto_id,posicao FROM resultados WHERE corrida_id=?');$result->execute([(int)$pick['corrida_id']]);$positions=[];foreach($result->fetchAll() as $position)$positions[(int)$position['piloto_id']]=(int)$position['posicao'];$score=0;foreach(['p1_piloto_id','p2_piloto_id','p3_piloto_id'] as $place=>$key){$position=$positions[(int)$pick[$key]]??null;if($position!==null&&$position<=3){$score+=2;if($position===$place+1)$score+=3;}}$savePoints->execute([$score,(int)$pick['id']]);}
        $rank=$pdo->prepare('SELECT u.nome,COALESCE(SUM(p.pontos),0) AS pontos FROM palpites_ligas_membros m JOIN utilizadores u ON u.id=m.utilizador_id LEFT JOIN palpites_ligas_resultados p ON p.liga_id=m.liga_id AND p.utilizador_id=m.utilizador_id WHERE m.liga_id=? GROUP BY u.id ORDER BY pontos DESC,u.nome');$rank->execute([(int)$league['id']]);$ranking=$rank->fetchAll(); ?>
        <article class="league-card"><header><div><small>LIGA PRIVADA</small><h2><?= e($league['nome']) ?></h2></div><span>CÓDIGO <b><?= e($league['codigo_acesso']) ?></b></span></header>
            <?php if($races): ?><form method="post" class="league-pick-form"><input type="hidden" name="_csrf" value="<?= e(csrfToken()) ?>"><input type="hidden" name="acao" value="palpite"><input type="hidden" name="liga_id" value="<?= (int)$league['id'] ?>"><select name="corrida_id" required><option value="">Grande Prémio</option><?php foreach($races as $race): ?><option value="<?= (int)$race['id'] ?>"><?= e($race['nome_gp']) ?></option><?php endforeach; ?></select><?php for($place=1;$place<=3;$place++): ?><select name="p<?= $place ?>" required><option value="">P<?= $place ?></option><?php foreach($drivers as $driver): ?><option value="<?= (int)$driver['id'] ?>">#<?= (int)$driver['numero'] ?> <?= e($driver['nome']) ?></option><?php endforeach; ?></select><?php endfor; ?><button class="button button-primary">Guardar palpite</button></form><?php endif; ?>
            <div class="league-ranking"><h3>Classificação</h3><?php foreach($ranking as $index=>$row): ?><div><span><b><?= $index+1 ?></b><?= e($row['nome']) ?></span><strong><?= (int)$row['pontos'] ?> pts</strong></div><?php endforeach; ?></div>
        </article><?php endforeach; ?></div><?php else: ?><div class="community-empty">Ainda não estás numa liga. Cria uma ou entra com um código de acesso.</div><?php endif; ?>
    <?php endif; ?>
</div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
