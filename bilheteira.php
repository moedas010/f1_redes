<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/demo_payment.php';

$pageTitle = 'Bilheteira';
$activePage = 'bilheteira.php';
$user = currentUser();
$error = '';
$message = '';
$raceFilter = isset($_GET['corrida']) && ctype_digit((string)$_GET['corrida']) ? (int)$_GET['corrida'] : null;

function ticketCategoryKey(string $name): string
{
    $normalized = mb_strtolower($name);
    if (str_contains($normalized, 'geral') || str_contains($normalized, 'admissão')) return 'geral';
    if (str_contains($normalized, 'club') || str_contains($normalized, 'vip') || str_contains($normalized, 'hospitalidade') || str_contains($normalized, 'lusail hill')) return 'hospitalidade';
    return 'bancada';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($user === null) {
        header('Location: login.php?next=bilheteira.php');
        exit;
    }
    $ticketId = filter_input(INPUT_POST, 'bilhete_id', FILTER_VALIDATE_INT);
    $quantity = filter_input(INPUT_POST, 'quantidade', FILTER_VALIDATE_INT);
    $extraId = filter_input(INPUT_POST, 'extra_vip_id', FILTER_VALIDATE_INT) ?: null;
    $promoCode = strtoupper(trim((string)($_POST['codigo_promocional'] ?? '')));

    if (!validCsrfToken($_POST['_csrf'] ?? null)) {
        $error = 'A sessão expirou. Atualiza a página e tenta novamente.';
    } elseif (!$ticketId || !$quantity || $quantity < 1 || $quantity > 6) {
        $error = 'Escolhe uma quantidade entre 1 e 6 bilhetes.';
    } elseif (($paymentError = validateDemoPayment($_POST)) !== null) {
        $error = $paymentError;
    } else {
        $pdo = null;
        try {
            $pdo = db();
            $pdo->beginTransaction();
            $ticketQuery = $pdo->prepare("SELECT b.id,b.corrida_id,b.nome_bancada,b.preco,b.stock,c.nome_gp FROM bilhetes b JOIN corridas c ON c.id=b.corrida_id WHERE b.id=? AND c.estado='pendente' AND c.data_corrida>=NOW() FOR UPDATE");
            $ticketQuery->execute([$ticketId]);
            $ticket = $ticketQuery->fetch();

            if (!$ticket || (int)$ticket['stock'] < $quantity) {
                $pdo->rollBack();
                $error = 'Já não há stock suficiente para essa quantidade.';
            } else {
                $subtotal = (float)$ticket['preco'] * $quantity;
                $extra = null;
                if ($extraId) {
                    $extraQuery = $pdo->prepare('SELECT id,nome,preco FROM bilhetes_extras_vip WHERE id=? AND ativo=1 FOR UPDATE');
                    $extraQuery->execute([$extraId]);
                    $extra = $extraQuery->fetch();
                    if (!$extra) throw new RuntimeException('O extra VIP escolhido já não está disponível.');
                    $subtotal += (float)$extra['preco'] * $quantity;
                }
                $promotion = null;
                $discount = 0.0;
                if ($promoCode !== '') {
                    $promoQuery=$pdo->prepare('SELECT id,tipo,valor FROM codigos_promocionais WHERE codigo=? AND ativo=1 AND (valido_de IS NULL OR valido_de<=NOW()) AND (valido_ate IS NULL OR valido_ate>=NOW()) AND (limite_utilizacoes IS NULL OR utilizacoes<limite_utilizacoes) FOR UPDATE');
                    $promoQuery->execute([$promoCode]);
                    $promotion=$promoQuery->fetch();
                    if (!$promotion) throw new RuntimeException('O código promocional não existe, expirou ou atingiu o limite de utilizações.');
                    $discount=$promotion['tipo']==='percentagem'?$subtotal*min(100,(float)$promotion['valor'])/100:min($subtotal,(float)$promotion['valor']);
                }
                $total = max(0,$subtotal-$discount);
                $pdo->prepare('UPDATE bilhetes SET stock=stock-? WHERE id=?')->execute([$quantity, $ticketId]);
                $order = $pdo->prepare('INSERT INTO encomendas (utilizador_id,bilhete_id,quantidade,total) VALUES (?,?,?,?)');
                $order->execute([$user['id'], $ticketId, $quantity, $total]);
                $orderId=(int)$pdo->lastInsertId();
                if($extra){$saveExtra=$pdo->prepare('INSERT INTO encomendas_extras_vip (encomenda_id,extra_id,quantidade,preco_unitario,total) VALUES (?,?,?,?,?)');$saveExtra->execute([$orderId,$extra['id'],$quantity,$extra['preco'],(float)$extra['preco']*$quantity]);}
                if($promotion){$savePromo=$pdo->prepare('INSERT INTO encomendas_promocoes (encomenda_id,codigo_promocional_id,subtotal,desconto) VALUES (?,?,?,?)');$savePromo->execute([$orderId,$promotion['id'],$subtotal,$discount]);$pdo->prepare('UPDATE codigos_promocionais SET utilizacoes=utilizacoes+1 WHERE id=?')->execute([$promotion['id']]);}
                $pdo->commit();
                $message = 'Pagamento de demonstração aprovado. Reserva criada: ' . $quantity . ' bilhete(s) para ' . $ticket['nome_gp'] . ($extra ? ' + ' . $extra['nome'] : '') . ($discount > 0 ? '. Desconto: €' . number_format($discount,2,',','.') : '') . '. Total: €' . number_format($total, 2, ',', '.') . '. Nenhum pagamento real foi efetuado.';
            }
        } catch (RuntimeException $exception) {
            if ($pdo instanceof PDO && $pdo->inTransaction()) { $pdo->rollBack(); }
            $error = $exception->getMessage();
        } catch (PDOException $exception) {
            if ($pdo instanceof PDO && $pdo->inTransaction()) { $pdo->rollBack(); }
            $error = 'Não foi possível concluir a reserva. Tenta novamente.';
        }
    }
}

$tickets = $orders = $vipExtras = [];
$loadError = false;
try {
    $pdo = db();
$sql = "SELECT b.id,b.nome_bancada,b.preco,b.stock,c.id AS corrida_id,c.nome_gp,c.circuito,c.data_corrida FROM bilhetes b JOIN corridas c ON c.id=b.corrida_id WHERE b.stock>0 AND c.estado='pendente' AND c.data_corrida>=NOW()";
    $params = [];
    if ($raceFilter) { $sql .= ' AND c.id=?'; $params[] = $raceFilter; }
    $sql .= ' ORDER BY c.data_corrida,b.preco';
    $statement = $pdo->prepare($sql);
    $statement->execute($params);
    $tickets = $statement->fetchAll();
    $ticketGroups = [];
    foreach ($tickets as $ticket) {
        $raceId = (int)$ticket['corrida_id'];
        $ticketGroups[$raceId] ??= ['evento'=>$ticket, 'opcoes'=>[]];
        $ticket['categoria_tipo'] = ticketCategoryKey($ticket['nome_bancada']);
        $ticketGroups[$raceId]['opcoes'][] = $ticket;
    }
    try { $vipExtras = $pdo->query('SELECT id,nome,descricao,preco FROM bilhetes_extras_vip WHERE ativo=1 ORDER BY preco')->fetchAll(); } catch (PDOException $ignored) { $vipExtras=[]; }

    if ($user !== null) {
        $statement = $pdo->prepare('SELECT en.id,en.quantidade,en.total,en.data_encomenda,b.nome_bancada,c.nome_gp,c.data_corrida FROM encomendas en JOIN bilhetes b ON b.id=en.bilhete_id JOIN corridas c ON c.id=b.corrida_id WHERE en.utilizador_id=? ORDER BY en.data_encomenda DESC LIMIT 10');
        $statement->execute([$user['id']]);
        $orders = $statement->fetchAll();
    }
} catch (PDOException $exception) { $loadError = true; }

require __DIR__ . '/includes/header.php';
?>
<section class="ticketing-hero"><div class="container"><span class="eyebrow">F1 HUB · EXPERIÊNCIA DE CORRIDA</span><h1>O teu lugar<br>na grelha.</h1><p>Explora cada Grande Prémio, compara zonas e níveis de hospitalidade e escolhe como queres viver o fim de semana.</p><div class="ticketing-meta"><span>Admissão geral</span><span>Bancadas numeradas</span><span>Experiências VIP</span></div></div></section>
<section class="container page-content ticket-page">
    <?php if ($error): ?><div class="form-error" role="alert"><?= e($error) ?></div><?php endif; ?>
    <?php if ($message): ?><div class="form-success" role="status"><?= e($message) ?></div><?php endif; ?>
    <?php require __DIR__ . '/includes/ticketing_list.php'; ?>
    <?php if ($user): ?><div class="section-heading order-heading"><div><span class="eyebrow">A tua conta</span><h2>As minhas reservas</h2></div></div><?php if ($orders): ?><div class="table-wrap"><table class="data-table"><thead><tr><th>Grande Prémio</th><th>Bancada</th><th>Quantidade</th><th>Total</th><th>Data da reserva</th></tr></thead><tbody><?php foreach ($orders as $order): ?><tr><td><?= e($order['nome_gp']) ?></td><td><?= e($order['nome_bancada']) ?></td><td><?= (int)$order['quantidade'] ?></td><td>€<?= e(number_format((float)$order['total'],2,',','.')) ?></td><td><?= e(date('d.m.Y H:i',strtotime($order['data_encomenda']))) ?></td></tr><?php endforeach; ?></tbody></table></div><?php else: ?><div class="empty-state">Ainda não fizeste reservas.</div><?php endif; ?><?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
