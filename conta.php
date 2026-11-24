<?php
require_once __DIR__ . '/config/database.php'; require_once __DIR__ . '/includes/auth.php'; require_once __DIR__ . '/includes/media.php';
requireLogin(); $user=currentUser(); $pdo=db(); $message=''; $error='';
$drivers=$pdo->query('SELECT id,nome,numero,foto,equipa_id FROM pilotos ORDER BY nome')->fetchAll();
$teams=$pdo->query('SELECT id,nome,logo FROM equipas ORDER BY nome')->fetchAll();
if($_SERVER['REQUEST_METHOD']==='POST'){
    $driverId=filter_var($_POST['piloto_favorito_id']??null,FILTER_VALIDATE_INT); $teamId=filter_var($_POST['equipa_favorita_id']??null,FILTER_VALIDATE_INT);
    if(!validCsrfToken($_POST['_csrf']??null)) $error='A sessão expirou. Atualiza a página e tenta novamente.';
    elseif(!$driverId||!$teamId) $error='Seleciona um piloto e uma equipa.';
    else { $stmt=$pdo->prepare('UPDATE utilizadores SET piloto_favorito_id=?,equipa_favorita_id=? WHERE id=?'); $stmt->execute([$driverId,$teamId,$user['id']]); $message='As tuas preferências foram guardadas.'; }
}
$stmt=$pdo->prepare('SELECT piloto_favorito_id,equipa_favorita_id FROM utilizadores WHERE id=?'); $stmt->execute([$user['id']]); $prefs=$stmt->fetch()?:[];
$pageTitle='A minha conta'; $activePage='conta.php'; require __DIR__.'/includes/header.php';
?>
<section class="page-hero"><span class="eyebrow">O teu espaço F1</span><h1>A minha conta</h1><p>Olá, <?= e($user['nome']) ?>. Ajusta as tuas escolhas favoritas.</p></section>
<section class="container page-content"><div class="auth-card auth-card-wide account-preferences">
    <?php if(isset($_GET['registado'])): ?><div class="community-alert success">Conta criada. Bem-vindo ao F1 Hub!</div><?php endif; ?>
    <?php if($message): ?><div class="community-alert success"><?=e($message)?></div><?php endif; ?><?php if($error): ?><div class="form-error" role="alert"><?=e($error)?></div><?php endif; ?>
    <h2>As minhas preferências</h2><form method="post" class="auth-form"><input type="hidden" name="_csrf" value="<?=e(csrfToken())?>">
        <label class="form-label" for="fav-driver">Piloto favorito</label><select class="form-control" id="fav-driver" name="piloto_favorito_id" required><?php foreach($drivers as $driver): ?><option value="<?=(int)$driver['id']?>" <?= (int)($prefs['piloto_favorito_id']??0)===(int)$driver['id']?'selected':'' ?>>#<?=(int)$driver['numero']?> · <?=e(trim($driver['nome']))?></option><?php endforeach;?></select>
        <label class="form-label" for="fav-team">Equipa favorita</label><select class="form-control" id="fav-team" name="equipa_favorita_id" required><?php foreach($teams as $team): ?><option value="<?=(int)$team['id']?>" <?= (int)($prefs['equipa_favorita_id']??0)===(int)$team['id']?'selected':'' ?>><?=e($team['nome'])?></option><?php endforeach;?></select>
        <button class="button button-primary auth-submit" type="submit">Guardar preferências <span>→</span></button>
    </form>
</div></section>
<?php require __DIR__.'/includes/footer.php'; ?>
