<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
$pageTitle = 'Piloto do Dia';
$activePage = 'piloto-do-dia.php';
$user = currentUser();
$message = '';
$error = '';
$available = true;
try {
    $pdo = db();
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $raceId = filter_input(INPUT_POST, 'corrida_id', FILTER_VALIDATE_INT);
        $driverId = filter_input(INPUT_POST, 'piloto_id', FILTER_VALIDATE_INT);
        if ($user === null) {
            header('Location: login.php'); exit;
        } elseif (!validCsrfToken($_POST['_csrf'] ?? null)) {
            $error = 'A sessão expirou. Atualiza a página e tenta outra vez.';
        } elseif (!$raceId || !$driverId) {
            $error = 'Escolhe um piloto.';
        } else {
            $valid = $pdo->prepare("SELECT COUNT(*) FROM corridas c JOIN resultados r ON r.corrida_id=c.id WHERE c.id=? AND c.estado='concluido' AND r.piloto_id=?");
            $valid->execute([$raceId,$driverId]);
            if (!(int)$valid->fetchColumn()) $error = 'Esta corrida ou piloto não está disponível para votação.';
            else {
                try {
                    $save = $pdo->prepare('INSERT INTO piloto_do_dia_votos (corrida_id,piloto_id,utilizador_id) VALUES (?,?,?)');
                    $save->execute([$raceId,$driverId,$user['id']]);
                    $message = 'Voto registado. Obrigado por participares!';
                } catch (PDOException $exception) {
                    $error = (string)$exception->getCode() === '23000' ? 'Já votaste nesta corrida.' : 'Não foi possível registar o voto.';
                }
            }
        }
    }
    $races = $pdo->query("SELECT id,nome_gp,circuito,data_corrida FROM corridas WHERE estado='concluido' ORDER BY data_corrida DESC")->fetchAll();
    $vote = $pdo->prepare('SELECT p.id,p.nome,p.numero,e.nome AS equipa,COUNT(v.id) AS votos FROM resultados r JOIN pilotos p ON p.id=r.piloto_id LEFT JOIN equipas e ON e.id=p.equipa_id LEFT JOIN piloto_do_dia_votos v ON v.corrida_id=r.corrida_id AND v.piloto_id=p.id WHERE r.corrida_id=? GROUP BY p.id ORDER BY votos DESC,r.posicao ASC');
    $userVote = $pdo->prepare('SELECT piloto_id FROM piloto_do_dia_votos WHERE corrida_id=? AND utilizador_id=?');
} catch (PDOException $exception) {
    $available = false;
    $races = [];
}
require __DIR__ . '/includes/header.php';
?>
<section class="community-page"><div class="community-wrap">
    <header class="community-heading"><span class="eyebrow">A comunidade escolhe</span><h1>Piloto do Dia<span>.</span></h1><p>Vota no piloto que mais se destacou em cada Grande Prémio.</p></header>
    <?php if ($message): ?><div class="community-alert success"><?= e($message) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="community-alert"><?= e($error) ?></div><?php endif; ?>
    <?php if (!$available): ?><div class="empty-state">Importa database/feature_migration.sql para ativar a votação.</div>
    <?php elseif (!$races): ?><div class="community-empty">Ainda não há corridas concluídas para votação.</div>
    <?php else: ?><div class="community-grid">
        <?php foreach ($races as $race): $vote->execute([(int)$race['id']]); $candidates=$vote->fetchAll(); $total=array_sum(array_map(static fn($r)=>(int)$r['votos'],$candidates)); $myVote=null; if($user){$userVote->execute([(int)$race['id'],(int)$user['id']]);$myVote=$userVote->fetchColumn();} ?>
            <article class="community-card"><div class="community-card-top"><small><?= e(date('d.m.Y',strtotime($race['data_corrida']))) ?> · <?= e($race['circuito']) ?></small><span><?= $total ?> votos</span></div><h2><?= e($race['nome_gp']) ?></h2>
                <?php if($user && !$myVote): ?><form method="post" class="vote-form"><input type="hidden" name="_csrf" value="<?= e(csrfToken()) ?>"><input type="hidden" name="corrida_id" value="<?= (int)$race['id'] ?>"><select name="piloto_id" required><option value="">Escolhe o teu piloto</option><?php foreach($candidates as $candidate): ?><option value="<?= (int)$candidate['id'] ?>">#<?= (int)$candidate['numero'] ?> · <?= e($candidate['nome']) ?></option><?php endforeach; ?></select><button class="button button-primary" type="submit">Votar <span>→</span></button></form>
                <?php elseif(!$user): ?><a class="button button-primary" href="login.php">Entra para votar <span>→</span></a><?php else: ?><p class="vote-thanks">O teu voto foi registado.</p><?php endif; ?>
                <div class="vote-results"><?php foreach(array_slice($candidates,0,5) as $candidate): $percent=$total?(int)round((int)$candidate['votos']*100/$total):0; ?><div class="vote-result"><div><span><?= e($candidate['nome']) ?></span><b><?= $percent ?>%</b></div><i><b style="width:<?= $percent ?>%"></b></i></div><?php endforeach; ?></div>
            </article>
        <?php endforeach; ?>
    </div><?php endif; ?>
</div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
