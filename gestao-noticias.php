<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/content_management.php';
require_once __DIR__ . '/includes/media.php';
$user = requireContentManager();
$pdo = db();
$managementUrl = !empty($insideAdminPanel) ? 'admin.php?area=noticias' : 'gestao-noticias.php';
$managementQuery = !empty($insideAdminPanel) ? '&' : '?';
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
$record = null;
$message = '';
$error = '';
$categories = $pdo->query('SELECT id,nome FROM categorias ORDER BY nome')->fetchAll();
if ($id) {
    $q = $pdo->prepare('SELECT * FROM noticias WHERE id=?'); $q->execute([$id]); $record = $q->fetch() ?: null;
    if (!$record) { http_response_code(404); $error = 'Notícia não encontrada.'; $id = 0; }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validCsrfToken($_POST['_csrf'] ?? null)) $error = 'A sessão expirou. Atualiza a página e tenta novamente.';
    elseif (($_POST['acao'] ?? '') === 'apagar') {
        $deleteId = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        $q = $pdo->prepare('SELECT imagem FROM noticias WHERE id=?'); $q->execute([$deleteId]); $old = $q->fetch();
        if (!$old) $error = 'Notícia não encontrada.';
        else {
            $pdo->beginTransaction();
            try { $pdo->prepare('DELETE FROM noticias WHERE id=?')->execute([$deleteId]); logContentChange($user,'delete','noticias',(int)$deleteId); $pdo->commit(); deleteManagedImage($old['imagem']); header('Location: '.$managementUrl.$managementQuery.'apagada=1'); exit; }
            catch (Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); $error = 'Não foi possível apagar a notícia.'; }
        }
    } else {
        $saveId = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT) ?: 0;
        $title = trim((string)($_POST['titulo'] ?? '')); $content = trim((string)($_POST['conteudo'] ?? ''));
        $state = in_array($_POST['estado'] ?? '', ['rascunho','publicado'], true) ? $_POST['estado'] : 'rascunho';
        $category = filter_var($_POST['categoria_id'] ?? '', FILTER_VALIDATE_INT); $category = $category ?: null;
        $source = trim((string)($_POST['fonte_url'] ?? ''));
        if (mb_strlen($title) < 3 || mb_strlen($title) > 200) $error = 'O título deve ter entre 3 e 200 caracteres.';
        elseif ($content === '') $error = 'O conteúdo é obrigatório.';
        elseif ($source !== '' && !filter_var($source, FILTER_VALIDATE_URL)) $error = 'Indica um URL válido para a fonte.';
        elseif ($category && !in_array((int)$category, array_map(static fn($c)=>(int)$c['id'],$categories), true)) $error = 'A categoria selecionada não existe.';
        $uploadError = null; $newImage = null;
        if (!$error && isset($_FILES['imagem'])) { $newImage = saveContentImage($_FILES['imagem'], 'news', $uploadError); if ($uploadError) $error = $uploadError; }
        if (!$error) {
            $q = $pdo->prepare('SELECT imagem FROM noticias WHERE id=?'); if ($saveId) $q->execute([$saveId]); $previous = $saveId ? ($q->fetch() ?: null) : null;
            if ($saveId && !$previous) $error = 'A notícia que estás a editar já não existe.';
            else {
                $image = $newImage ?: ($previous['imagem'] ?? null);
                if (!$newImage && isset($_POST['remover_imagem'])) $image = null;
                try {
                    if ($saveId) $pdo->prepare('UPDATE noticias SET titulo=?,conteudo=?,imagem=?,estado=?,categoria_id=?,fonte_url=? WHERE id=?')->execute([$title,$content,$image,$state,$category,$source ?: null,$saveId]);
                    else { $pdo->prepare('INSERT INTO noticias (titulo,conteudo,imagem,estado,categoria_id,utilizador_id,fonte_url) VALUES (?,?,?,?,?,?,?)')->execute([$title,$content,$image,$state,$category,$user['id'],$source ?: null]); $saveId=(int)$pdo->lastInsertId(); }
                    logContentChange($user,$previous?'update':'create','noticias',$saveId,['titulo'=>$title,'estado'=>$state]);
                    if (($newImage || isset($_POST['remover_imagem'])) && !empty($previous['imagem'])) deleteManagedImage($previous['imagem']);
                    header('Location: '.$managementUrl.$managementQuery.'id='.$saveId.'&guardada=1'); exit;
                } catch (Throwable $e) { if ($newImage) deleteManagedImage($newImage); $error = 'Não foi possível guardar. Verifica os dados e tenta novamente.'; }
            }
        }
        if ($error && $newImage) deleteManagedImage($newImage);
        $record = ['id'=>$saveId,'titulo'=>$title,'conteudo'=>$content,'imagem'=>$previous['imagem']??null,'estado'=>$state,'categoria_id'=>$category,'fonte_url'=>$source]; $id=$saveId;
    }
}
if (isset($_GET['guardada'])) $message = 'Notícia guardada com sucesso.';
if (isset($_GET['apagada'])) $message = 'Notícia apagada.';
$items = $pdo->query('SELECT id,titulo,estado,data_publicacao FROM noticias ORDER BY data_publicacao DESC LIMIT 100')->fetchAll();
$pageTitle = 'Gestão de notícias'; $activePage = 'gestao-noticias.php';
if (empty($insideAdminPanel)) require __DIR__ . '/includes/header.php';
?>
<section class="container content-manager"><header class="content-manager-head"><div><span class="eyebrow">ADMINISTRAÇÃO · CONTEÚDO</span><h1>Notícias</h1><p>Cria, atualiza, publica ou arquiva notícias do portal.</p></div><?php if(empty($insideAdminPanel)):?><a class="button button-secondary" href="admin.php">← Painel</a><?php endif;?></header>
<?php if($message):?><div class="content-notice success"><?=e($message)?></div><?php endif;?><?php if($error):?><div class="content-notice error"><?=e($error)?></div><?php endif;?>
<div class="content-manager-grid"><section class="content-editor"><h2><?=$id?'Editar notícia':'Nova notícia'?></h2><form method="post" enctype="multipart/form-data" class="content-form"><input type="hidden" name="_csrf" value="<?=e(csrfToken())?>"><input type="hidden" name="id" value="<?=$id?>">
<label>Título<input name="titulo" maxlength="200" required value="<?=e($record['titulo']??'')?>"></label><label>Conteúdo<textarea name="conteudo" rows="12" required><?=e($record['conteudo']??'')?></textarea></label>
<div class="content-form-row"><label>Categoria<select name="categoria_id"><option value="">Sem categoria</option><?php foreach($categories as $category):?><option value="<?=(int)$category['id']?>" <?=((int)($record['categoria_id']??0)===(int)$category['id'])?'selected':''?>><?=e($category['nome'])?></option><?php endforeach;?></select></label><label>Estado<select name="estado"><option value="rascunho" <?=($record['estado']??'rascunho')==='rascunho'?'selected':''?>>Rascunho</option><option value="publicado" <?=($record['estado']??'')==='publicado'?'selected':''?>>Publicado</option></select></label></div>
<label>URL da fonte<input type="url" name="fonte_url" maxlength="500" value="<?=e($record['fonte_url']??'')?>" placeholder="https://..."></label><label>Imagem da notícia<input type="file" name="imagem" accept="image/jpeg,image/png,image/webp"><small>JPG, PNG ou WebP, até 8 MB.</small></label>
<?php if(!empty($record['imagem'])):?><div class="content-current-image"><img src="<?=e(newsPhoto((int)($record['id']??0),$record['imagem']))?>" alt="Imagem atual"><label><input type="checkbox" name="remover_imagem" value="1"> Remover imagem atual</label></div><?php endif;?>
<div class="content-actions"><button class="button button-primary" type="submit">Guardar notícia</button><a class="button button-secondary" href="<?=$managementUrl?>">Nova notícia</a><?php if($id):?><button class="text-danger" type="submit" name="acao" value="apagar" onclick="return confirm('Apagar esta notícia? Os comentários e reações ligados a ela também serão removidos.');">Apagar notícia</button><?php endif;?><?php if($id && ($record['estado']??'')==='publicado'):?><a class="text-link" target="_blank" href="noticias.php?id=<?=$id?>">Ver notícia ↗</a><?php endif;?></div></form><?php if($id):?><p class="content-help">Apagar a notícia remove também comentários e reações associados.</p><?php endif;?></section>
<section class="content-list"><h2>Publicadas e rascunhos</h2><div class="content-record-list"><?php foreach($items as $item):?><article><div><strong><?=e($item['titulo'])?></strong><small><?=e(ucfirst($item['estado']))?> · <?=e(date('d.m.Y',strtotime($item['data_publicacao'])))?></small></div><a href="<?=$managementUrl.$managementQuery?>id=<?=(int)$item['id']?>">Editar</a></article><?php endforeach;?><?php if(!$items):?><p>Ainda não há notícias.</p><?php endif;?></div></section></div></section>
<?php if (empty($insideAdminPanel)) require __DIR__ . '/includes/footer.php'; ?>
