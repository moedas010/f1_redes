<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
$pageTitle='Recuperar palavra-passe';$activePage='';$message='';$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
    if(!validCsrfToken($_POST['_csrf']??null))$error='A sessão expirou. Atualiza a página.';
    else{
        $email=filter_var(trim((string)($_POST['email']??'')),FILTER_VALIDATE_EMAIL);
        if(!$email)$error='Introduz um endereço de email válido.';
        else{
            try{$pdo=db();$query=$pdo->prepare('SELECT id,nome,email FROM utilizadores WHERE email=? LIMIT 1');$query->execute([$email]);$account=$query->fetch();
                if($account){$token=bin2hex(random_bytes(32));$hash=hash('sha256',$token);$pdo->prepare('UPDATE recuperacao_password_tokens SET utilizado_em=NOW() WHERE utilizador_id=? AND utilizado_em IS NULL')->execute([$account['id']]);$save=$pdo->prepare('INSERT INTO recuperacao_password_tokens (utilizador_id,token_hash,expira_em) VALUES (?,?,DATE_ADD(NOW(),INTERVAL 1 HOUR))');$save->execute([$account['id'],$hash]);$base=getenv('F1HUB_BASE_URL');if(!$base){$scheme=(!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off')?'https':'http';$host=preg_replace('/[^a-zA-Z0-9.:-]/','',(string)($_SERVER['HTTP_HOST']??'localhost'));$base=$scheme.'://'.$host.rtrim(dirname($_SERVER['SCRIPT_NAME']??'/'),'/\\');}$link=rtrim($base,'/').'/redefinir.php?token='.rawurlencode($token);$subject='Recuperação da palavra-passe F1 Hub';$body="Olá {$account['nome']},\n\nPara escolher uma nova palavra-passe, abre esta ligação válida durante uma hora:\n{$link}\n\nSe não pediste esta alteração, ignora esta mensagem.";$headers="From: F1 Hub <no-reply@localhost>\r\nContent-Type: text/plain; charset=UTF-8";@mail($account['email'],$subject,$body,$headers);}
            }catch(PDOException $exception){}
            $message='Se existir uma conta com esse email, será enviada uma ligação de recuperação válida durante uma hora.';
        }
    }
}
require __DIR__.'/includes/header.php';
?>
<section class="auth-shell"><div class="auth-card"><span class="eyebrow">Segurança da conta</span><h1>Recuperar acesso</h1><p>Indica o email da conta. Se estiver registado, receberás uma ligação segura.</p><?php if($error):?><div class="form-error" role="alert"><?=e($error)?></div><?php endif;?><?php if($message):?><div class="form-success" role="status"><?=e($message)?></div><?php endif;?><form method="post" class="auth-form"><input type="hidden" name="_csrf" value="<?=e(csrfToken())?>"><label class="form-label" for="email">Email</label><input class="form-control" id="email" name="email" type="email" autocomplete="email" required><button class="button button-primary auth-submit" type="submit">Enviar ligação</button></form><a class="auth-back" href="login.php">← Voltar ao login</a></div></section>
<?php require __DIR__.'/includes/footer.php'; ?>
