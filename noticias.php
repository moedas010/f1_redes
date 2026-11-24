<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/media.php';

$pageTitle = 'Notícias';
$activePage = 'noticias.php';
$items = [];
$article = null;
$failed = false;
$communityEnabled = false;
$comments = [];
$reactionCount = 0;
$liked = false;
$pendingComments = [];
$message = '';
$newsCategories = [];
$selectedCategory = trim((string)($_GET['categoria'] ?? ''));
$user = currentUser();
try {
    $pdo = db();
    $newsCategories = $pdo->query("SELECT DISTINCT c.nome FROM categorias c JOIN noticias n ON n.categoria_id=c.id WHERE n.estado='publicado' ORDER BY c.nome")->fetchAll(PDO::FETCH_COLUMN);
    if (isset($_GET['id']) && ctype_digit((string)$_GET['id'])) {
        $query = $pdo->prepare("SELECT n.*,c.nome AS categoria FROM noticias n LEFT JOIN categorias c ON c.id=n.categoria_id WHERE n.id=? AND n.estado='publicado'");
        $query->execute([(int)$_GET['id']]);
        $article = $query->fetch() ?: null;
    } else {
        if ($selectedCategory !== '' && in_array($selectedCategory, $newsCategories, true)) {
            $statement = $pdo->prepare("SELECT n.*,c.nome AS categoria FROM noticias n LEFT JOIN categorias c ON c.id=n.categoria_id WHERE n.estado='publicado' AND c.nome=? ORDER BY n.data_publicacao DESC");
            $statement->execute([$selectedCategory]); $items = $statement->fetchAll();
        } else {
            $selectedCategory = '';
            $items = $pdo->query("SELECT n.*,c.nome AS categoria FROM noticias n LEFT JOIN categorias c ON c.id=n.categoria_id WHERE n.estado='publicado' ORDER BY n.data_publicacao DESC")->fetchAll();
        }
    }
    if ($article) {
        $communityEnabled = true;
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if ($user === null) {
                header('Location: login.php'); exit;
            }
            if (!validCsrfToken($_POST['_csrf'] ?? null)) {
                $message = 'A sessão expirou. Atualiza a página e tenta novamente.';
            } elseif (($_POST['acao'] ?? '') === 'like') {
                $existing = $pdo->prepare("SELECT id FROM noticias_reacoes WHERE noticia_id=? AND utilizador_id=? AND reacao='gosto' LIMIT 1");
                $existing->execute([(int)$article['id'],$user['id']]);
                if ($existing->fetchColumn()) {
                    $delete = $pdo->prepare("DELETE FROM noticias_reacoes WHERE noticia_id=? AND utilizador_id=? AND reacao='gosto'");
                    $delete->execute([(int)$article['id'],$user['id']]);
                } else {
                    $insert = $pdo->prepare("INSERT INTO noticias_reacoes (noticia_id,utilizador_id,reacao) VALUES (?,?,'gosto')");
                    $insert->execute([(int)$article['id'],$user['id']]);
                }
                header('Location: noticias.php?id='.(int)$article['id'].'#news-community'); exit;
            } elseif (($_POST['acao'] ?? '') === 'comment') {
                $comment = trim((string)($_POST['comentario'] ?? ''));
                if (mb_strlen($comment,'UTF-8') < 2 || mb_strlen($comment,'UTF-8') > 2000) {
                    $message = 'O comentário deve ter entre 2 e 2000 caracteres.';
                } else {
                    $insert = $pdo->prepare("INSERT INTO noticias_comentarios (noticia_id,utilizador_id,comentario,estado) VALUES (?,?,?,'pendente')");
                    $insert->execute([(int)$article['id'],$user['id'],$comment]);
                    header('Location: noticias.php?id='.(int)$article['id'].'&comentario=pendente#news-community'); exit;
                }
            } elseif (($_POST['acao'] ?? '') === 'moderate' && in_array($user['perfil'],['admin','editor'],true)) {
                $commentId = filter_input(INPUT_POST,'comentario_id',FILTER_VALIDATE_INT);
                $status = in_array($_POST['estado'] ?? '',['aprovado','rejeitado'],true) ? $_POST['estado'] : '';
                if ($commentId && $status) {
                    $update = $pdo->prepare('UPDATE noticias_comentarios SET estado=?,moderado_por=?,moderado_em=NOW() WHERE id=? AND noticia_id=?');
                    $update->execute([$status,$user['id'],$commentId,(int)$article['id']]);
                    try {
                        $audit=$pdo->prepare('INSERT INTO auditoria_eventos (utilizador_id,acao,entidade,entidade_id,detalhes) VALUES (?,?,?,?,?)');
                        $audit->execute([$user['id'],'moderate_comment','noticias_comentarios',$commentId,json_encode(['estado'=>$status],JSON_UNESCAPED_UNICODE)]);
                    } catch (PDOException $ignored) {}
                    header('Location: noticias.php?id='.(int)$article['id'].'#news-community'); exit;
                }
            }
        }
        $reaction = $pdo->prepare("SELECT COUNT(*) FROM noticias_reacoes WHERE noticia_id=? AND reacao='gosto'");
        $reaction->execute([(int)$article['id']]);
        $reactionCount = (int)$reaction->fetchColumn();
        if ($user) {
            $reaction = $pdo->prepare("SELECT COUNT(*) FROM noticias_reacoes WHERE noticia_id=? AND utilizador_id=? AND reacao='gosto'");
            $reaction->execute([(int)$article['id'],$user['id']]);
            $liked = (bool)$reaction->fetchColumn();
        }
        $query = $pdo->prepare("SELECT c.comentario,c.criado_em,u.nome FROM noticias_comentarios c JOIN utilizadores u ON u.id=c.utilizador_id WHERE c.noticia_id=? AND c.estado='aprovado' ORDER BY c.criado_em DESC");
        $query->execute([(int)$article['id']]);
        $comments = $query->fetchAll();
        if ($user && in_array($user['perfil'],['admin','editor'],true)) {
            $query=$pdo->prepare("SELECT c.id,c.comentario,c.criado_em,u.nome FROM noticias_comentarios c JOIN utilizadores u ON u.id=c.utilizador_id WHERE c.noticia_id=? AND c.estado='pendente' ORDER BY c.criado_em ASC");
            $query->execute([(int)$article['id']]); $pendingComments=$query->fetchAll();
        }
    }
} catch (PDOException $exception) {
    if ($article) $communityEnabled = false;
    else $failed = true;
}
if (isset($_GET['comentario']) && $_GET['comentario']==='pendente') $message='Comentário enviado para moderação.';
require __DIR__ . '/includes/header.php';
?>
<section class="page-hero"><span class="eyebrow">Dentro do paddock</span><h1><?= $article ? 'Notícia' : 'Últimas notícias' ?></h1><p>As histórias, novidades e análises que movem o mundo da Fórmula 1.</p></section>
<section class="container page-content">
<?php if ($failed): ?><div class="notice">Não foi possível ligar à base de dados. Confirma a configuração local.</div>
<?php elseif ($article): ?>
    <a class="text-link" href="noticias.php">← Voltar às notícias</a>
    <article class="article-card" style="margin-top:20px"><small><?= e($article['categoria'] ?? 'F1') ?> · <?= e(date('d.m.Y',strtotime($article['data_publicacao']))) ?></small><h2><?= e($article['titulo']) ?></h2><?php if($user&&in_array($user['perfil'],['admin','editor'],true)):?><a class="text-link" href="gestao-noticias.php?id=<?=(int)$article['id']?>">Editar esta notícia ↗</a><?php endif;?><img src="<?= e(newsPhoto((int)$article['id'],$article['imagem']??null)) ?>" alt="<?= e($article['titulo']) ?>" style="width:100%;max-height:430px;object-fit:cover;margin:15px 0"><div class="detail-copy"><?= nl2br(e($article['conteudo'])) ?></div><?php if(!empty($article['fonte_url'])): ?><p><a class="text-link" href="<?=e($article['fonte_url'])?>" target="_blank" rel="noopener noreferrer">Consultar fonte original ↗</a></p><?php endif; ?></article>
    <section class="news-community" id="news-community"><div class="news-community-heading"><div><span class="eyebrow">Comunidade</span><h2>O que achas?</h2></div>
        <?php if ($communityEnabled): ?><form method="post"><input type="hidden" name="_csrf" value="<?= e(csrfToken()) ?>"><input type="hidden" name="acao" value="like"><button class="news-like<?= $liked?' is-liked':'' ?>" type="submit" aria-label="Gostar da notícia">♥ <span><?= $reactionCount ?></span></button></form><?php else: ?><span class="news-like-count">♥ <?= $reactionCount ?></span><?php endif; ?>
    </div>
    <?php if ($message): ?><p class="community-alert success"><?= e($message) ?></p><?php endif; ?>
    <?php if ($communityEnabled): ?>
        <?php if ($user): ?><form class="news-comment-form" method="post"><input type="hidden" name="_csrf" value="<?= e(csrfToken()) ?>"><input type="hidden" name="acao" value="comment"><label for="news-comment">Deixa um comentário</label><textarea id="news-comment" name="comentario" maxlength="2000" required placeholder="Partilha a tua opinião com a comunidade..."></textarea><button class="button button-primary" type="submit">Enviar para moderação <span>→</span></button></form><?php else: ?><p class="news-login-note"><a href="login.php">Inicia sessão</a> para reagir e comentar.</p><?php endif; ?>
        <?php if ($pendingComments): ?><div class="news-pending"><h3>Comentários por moderar</h3><?php foreach($pendingComments as $pending): ?><article><p><b><?= e($pending['nome']) ?>:</b> <?= nl2br(e($pending['comentario'])) ?></p><div class="news-moderation-actions"><?php foreach(['aprovado'=>'Publicar','rejeitado'=>'Rejeitar'] as $status=>$label): ?><form method="post"><input type="hidden" name="_csrf" value="<?= e(csrfToken()) ?>"><input type="hidden" name="acao" value="moderate"><input type="hidden" name="comentario_id" value="<?= (int)$pending['id'] ?>"><input type="hidden" name="estado" value="<?= e($status) ?>"><button type="submit"><?= e($label) ?></button></form><?php endforeach; ?></div></article><?php endforeach; ?></div><?php endif; ?>
        <div class="news-comments"><?php if ($comments): ?><h3>Comentários (<?= count($comments) ?>)</h3><?php foreach($comments as $comment): ?><article><strong><?= e($comment['nome']) ?></strong><time><?= e(date('d.m.Y H:i',strtotime($comment['criado_em']))) ?></time><p><?= nl2br(e($comment['comentario'])) ?></p></article><?php endforeach; ?><?php else: ?><p class="news-login-note">Ainda não há comentários publicados.</p><?php endif; ?></div>
    <?php else: ?><p class="news-login-note">Importa <code>database/feature_migration.sql</code> para ativar comentários e reações.</p><?php endif; ?>
    </section>
<?php elseif ($items): ?><nav class="news-category-tabs" aria-label="Categorias de notícias"><a class="<?= $selectedCategory===''?'is-active':'' ?>" href="noticias.php">Todas</a><?php foreach($newsCategories as $category): ?><a class="<?= $selectedCategory===$category?'is-active':'' ?>" href="noticias.php?categoria=<?= rawurlencode($category) ?>"><?= e($category) ?></a><?php endforeach; ?></nav><?php foreach($items as $item): ?><article class="article-card article-news-row"><a href="noticias.php?id=<?= (int)$item['id'] ?>" class="article-news-image"><img src="<?= e(newsPhoto((int)$item['id'],$item['imagem']??null)) ?>" alt=""></a><div><small><?= e($item['categoria'] ?? 'F1') ?> · <?= e(date('d.m.Y',strtotime($item['data_publicacao']))) ?></small><h2><a href="noticias.php?id=<?= (int)$item['id'] ?>"><?= e($item['titulo']) ?></a></h2><p><?= e(mb_strimwidth(strip_tags($item['conteudo']),0,220,'…')) ?></p><a class="text-link" href="noticias.php?id=<?= (int)$item['id'] ?>">Ler notícia ↗</a><?php if(!empty($item['fonte_url'])): ?><a class="text-link news-source-link" href="<?=e($item['fonte_url'])?>" target="_blank" rel="noopener noreferrer">Fonte original ↗</a><?php endif; ?></div></article><?php endforeach; else: ?><div class="empty-state">Ainda não há notícias publicadas.</div><?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
