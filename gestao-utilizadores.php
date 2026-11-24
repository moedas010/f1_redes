<?php
declare(strict_types=1);
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/content_management.php';

requireLogin();
$user = currentUser();
if (!$user || $user['perfil'] !== 'admin') {
    http_response_code(403);
    exit('A gestão de contas está reservada a administradores.');
}
$pdo = db();
$managementUrl = !empty($insideAdminPanel) ? 'admin.php?area=utilizadores' : 'gestao-utilizadores.php';
$managementQuery = !empty($insideAdminPanel) ? '&' : '?';
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validCsrfToken($_POST['_csrf'] ?? null)) {
        $error = 'A sessão expirou. Atualiza a página e tenta novamente.';
    } else {
        $targetId = filter_var($_POST['utilizador_id'] ?? null, FILTER_VALIDATE_INT);
        $action = (string)($_POST['acao'] ?? '');
        $find = $pdo->prepare('SELECT id,nome,email,perfil FROM utilizadores WHERE id=?');
        $find->execute([$targetId]);
        $target = $find->fetch() ?: null;
        if (!$targetId || !$target) {
            $error = 'A conta selecionada já não existe.';
        } elseif ($action === 'guardar_favoritos') {
            $driverRaw = trim((string)($_POST['piloto_favorito_id'] ?? ''));
            $teamRaw = trim((string)($_POST['equipa_favorita_id'] ?? ''));
            $driverId = $driverRaw === '' ? null : filter_var($driverRaw, FILTER_VALIDATE_INT);
            $teamId = $teamRaw === '' ? null : filter_var($teamRaw, FILTER_VALIDATE_INT);
            if ($driverRaw !== '' && !$driverId) $error = 'O piloto escolhido não é válido.';
            elseif ($teamRaw !== '' && !$teamId) $error = 'A equipa escolhida não é válida.';
            else {
                if ($driverId) { $check=$pdo->prepare('SELECT COUNT(*) FROM pilotos WHERE id=?'); $check->execute([$driverId]); if (!(int)$check->fetchColumn()) $error='O piloto escolhido já não existe.'; }
                if (!$error && $teamId) { $check=$pdo->prepare('SELECT COUNT(*) FROM equipas WHERE id=?'); $check->execute([$teamId]); if (!(int)$check->fetchColumn()) $error='A equipa escolhida já não existe.'; }
                if (!$error) {
                    $update=$pdo->prepare('UPDATE utilizadores SET piloto_favorito_id=?,equipa_favorita_id=? WHERE id=?');
                    $update->execute([$driverId,$teamId,$targetId]);
                    logContentChange($user,'update_favorites','utilizadores',(int)$targetId,['piloto_id'=>$driverId,'equipa_id'=>$teamId]);
                    header('Location: '.$managementUrl.$managementQuery.'guardado=1'); exit;
                }
            }
        } elseif ($action === 'apagar_conta') {
            if ((int)$targetId === (int)$user['id']) {
                $error = 'Não podes apagar a conta que está a usar para gerir o painel.';
            } elseif ($target['perfil'] === 'admin' && (int)$pdo->query("SELECT COUNT(*) FROM utilizadores WHERE perfil='admin'")->fetchColumn() <= 1) {
                $error = 'Não podes apagar o último administrador do site.';
            } else {
                try {
                    $pdo->beginTransaction();
                    $delete=$pdo->prepare('DELETE FROM utilizadores WHERE id=?');
                    $delete->execute([$targetId]);
                    logContentChange($user,'delete_account','utilizadores',(int)$targetId,['nome'=>$target['nome'],'email'=>$target['email']]);
                    $pdo->commit();
                    header('Location: '.$managementUrl.$managementQuery.'apagado=1'); exit;
                } catch (Throwable $exception) {
                    if ($pdo->inTransaction()) $pdo->rollBack();
                    $error = 'Não foi possível remover esta conta.';
                }
            }
        } else {
            $error = 'Ação de administração desconhecida.';
        }
    }
}

if (isset($_GET['guardado'])) $message = 'Preferências guardadas.';
if (isset($_GET['apagado'])) $message = 'A conta foi removida.';
$drivers=$pdo->query('SELECT id,nome,numero FROM pilotos ORDER BY nome')->fetchAll();
$teams=$pdo->query('SELECT id,nome FROM equipas ORDER BY nome')->fetchAll();
$accounts=$pdo->query('SELECT u.id,u.nome,u.email,u.perfil,u.data_registo,u.piloto_favorito_id,u.equipa_favorita_id,p.nome AS piloto_favorito,e.nome AS equipa_favorita FROM utilizadores u LEFT JOIN pilotos p ON p.id=u.piloto_favorito_id LEFT JOIN equipas e ON e.id=u.equipa_favorita_id ORDER BY CASE u.perfil WHEN \'admin\' THEN 0 WHEN \'editor\' THEN 1 ELSE 2 END,u.nome')->fetchAll();
$pageTitle='Gestão de utilizadores'; $activePage='admin.php';
if (empty($insideAdminPanel)) require __DIR__ . '/includes/header.php';
?>
<section class="users-manager"><header class="users-manager-heading"><div><span class="eyebrow">Administração · Contas</span><h1>Utilizadores</h1><p>Altera o piloto ou equipa favoritos e remove contas do portal.</p></div><span class="users-manager-count"><?=count($accounts)?> contas</span></header>
<?php if($message):?><div class="content-notice success"><?=e($message)?></div><?php endif;?><?php if($error):?><div class="content-notice error" role="alert"><?=e($error)?></div><?php endif;?>
<div class="users-manager-warning"><strong>Antes de remover uma conta</strong><span>A remoção é permanente e apaga também os dados associados à conta, incluindo encomendas, palpites, comentários e notícias.</span></div>
<div class="users-table-wrap"><table class="users-table"><thead><tr><th>Conta</th><th>Perfil</th><th>Piloto favorito</th><th>Equipa favorita</th><th>Ações</th></tr></thead><tbody>
<?php foreach($accounts as $account): ?><tr><td><strong><?=e($account['nome'])?></strong><small><?=e($account['email'])?></small><small>Registo: <?=e(date('d.m.Y',strtotime($account['data_registo'])))?></small></td><td><span class="user-role-pill <?=e($account['perfil'])?>"><?=e(ucfirst($account['perfil']))?></span><?php if((int)$account['id']===(int)$user['id']):?><small class="user-self-note">A tua sessão</small><?php endif;?></td>
<td colspan="2"><form class="user-favorites-form" method="post"><input type="hidden" name="_csrf" value="<?=e(csrfToken())?>"><input type="hidden" name="utilizador_id" value="<?=(int)$account['id']?>"><input type="hidden" name="acao" value="guardar_favoritos"><label><span>Piloto</span><select name="piloto_favorito_id"><option value="">Sem preferência</option><?php foreach($drivers as $driver):?><option value="<?=(int)$driver['id']?>" <?=(int)($account['piloto_favorito_id']??0)===(int)$driver['id']?'selected':''?>>#<?=(int)$driver['numero']?> · <?=e(trim($driver['nome']))?></option><?php endforeach;?></select></label><label><span>Equipa</span><select name="equipa_favorita_id"><option value="">Sem preferência</option><?php foreach($teams as $team):?><option value="<?=(int)$team['id']?>" <?=(int)($account['equipa_favorita_id']??0)===(int)$team['id']?'selected':''?>><?=e($team['nome'])?></option><?php endforeach;?></select></label><button class="button button-primary" type="submit">Guardar</button></form></td>
<td><form method="post" onsubmit="return confirm('Remover permanentemente a conta de <?=e($account['nome'])?>? Os dados associados indicados acima também serão apagados.');"><input type="hidden" name="_csrf" value="<?=e(csrfToken())?>"><input type="hidden" name="utilizador_id" value="<?=(int)$account['id']?>"><input type="hidden" name="acao" value="apagar_conta"><button class="user-delete-button" type="submit" <?=(int)$account['id']===(int)$user['id']?'disabled title="Não podes remover a tua própria conta"':''?>>Remover conta</button></form></td></tr><?php endforeach; ?>
</tbody></table></div></section>
<?php if(empty($insideAdminPanel))require __DIR__.'/includes/footer.php'; ?>
