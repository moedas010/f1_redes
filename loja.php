<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/demo_payment.php';

$pageTitle = 'Loja';
$activePage = 'loja.php';
$user = currentUser();
$_SESSION['shop_cart'] ??= [];
$error = '';
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string)($_POST['action'] ?? '');
    if (!validCsrfToken($_POST['_csrf'] ?? null)) {
        $error = 'A sessão expirou. Atualiza a página e tenta novamente.';
    } elseif ($action === 'add') {
        $productId = filter_input(INPUT_POST, 'produto_id', FILTER_VALIDATE_INT);
        $quantity = filter_input(INPUT_POST, 'quantidade', FILTER_VALIDATE_INT);
        if (!$productId || !$quantity || $quantity < 1 || $quantity > 5) {
            $error = 'Escolhe uma quantidade válida.';
        } else {
            try {
                $statement = db()->prepare('SELECT stock FROM loja_produtos WHERE id=? AND ativo=1');
                $statement->execute([$productId]);
                $stock = (int)$statement->fetchColumn();
                $inCart = (int)($_SESSION['shop_cart'][$productId] ?? 0);
                if ($stock < 1 || $inCart + $quantity > $stock) {
                    $error = 'A quantidade pedida ultrapassa o stock disponível.';
                } else {
                    $_SESSION['shop_cart'][$productId] = $inCart + $quantity;
                    $message = 'Produto adicionado ao carrinho.';
                }
            } catch (PDOException $exception) { $error = 'Não foi possível atualizar o carrinho.'; }
        }
    } elseif ($action === 'remove') {
        $productId = filter_input(INPUT_POST, 'produto_id', FILTER_VALIDATE_INT);
        if ($productId) { unset($_SESSION['shop_cart'][$productId]); $message = 'Produto removido do carrinho.'; }
    } elseif ($action === 'checkout') {
        if ($user === null) {
            header('Location: login.php?next=loja.php');
            exit;
        }
        $paymentError = validateDemoPayment($_POST);
        $cart = $_SESSION['shop_cart'];
        if ($paymentError !== null) {
            $error = $paymentError;
        } elseif (!$cart) {
            $error = 'O carrinho está vazio.';
        } else {
            $pdo = null;
            try {
                $pdo = db();
                $pdo->beginTransaction();
                $lockedProducts = [];
                $productQuery = $pdo->prepare('SELECT id,nome,preco,stock FROM loja_produtos WHERE id=? AND ativo=1 FOR UPDATE');
                foreach ($cart as $productId => $quantity) {
                    $productQuery->execute([(int)$productId]);
                    $product = $productQuery->fetch();
                    if (!$product || (int)$product['stock'] < (int)$quantity) {
                        throw new RuntimeException('Um produto ficou sem stock suficiente. Revê o carrinho.');
                    }
                    $lockedProducts[] = [$product, (int)$quantity];
                }
                $insert = $pdo->prepare('INSERT INTO loja_encomendas (utilizador_id,produto_id,quantidade,preco_unitario,total) VALUES (?,?,?,?,?)');
                $update = $pdo->prepare('UPDATE loja_produtos SET stock=stock-? WHERE id=?');
                foreach ($lockedProducts as [$product, $quantity]) {
                    $unitPrice = (float)$product['preco'];
                    $insert->execute([$user['id'], $product['id'], $quantity, $unitPrice, $unitPrice * $quantity]);
                    $update->execute([$quantity, $product['id']]);
                }
                $pdo->commit();
                $_SESSION['shop_cart'] = [];
                $message = 'Compra de demonstração aprovada. Obrigado pela tua encomenda! Nenhum pagamento real foi efetuado.';
            } catch (RuntimeException $exception) {
                if ($pdo instanceof PDO && $pdo->inTransaction()) { $pdo->rollBack(); }
                $error = $exception->getMessage();
            } catch (PDOException $exception) {
                if ($pdo instanceof PDO && $pdo->inTransaction()) { $pdo->rollBack(); }
                $error = 'Não foi possível concluir a compra. Tenta novamente.';
            }
        }
    }
}

$category = isset($_GET['categoria']) && is_string($_GET['categoria']) ? trim($_GET['categoria']) : '';
$products = $categories = $cartItems = $orders = [];
$cartTotal = 0.0;
$loadError = false;
$productSources = [
    'assets/images/products/mclaren-model.jpg' => ['https://triplecrownmodelstore.com/id/products/mclaren-f1-mcl-38-n-81-2024-1-43-o-piastri-signature-bburago', 'Fonte da imagem'],
    'assets/images/products/ferrari-cap.png' => ['https://f1store.formula1.com/en/scuderia-ferrari/scuderia-ferrari-2026-team-baseball-cap/t-32196447%2Bp-249992035863354%2Bz-9-1357021412', 'Loja oficial F1'],
    'assets/images/products/redbull-cap.jpg' => ['https://f1store.formula1.com/en/red-bull-racing/oracle-red-bull-racing-new-era-9forty-cap-blue-unisex/t-21421905%2Bp-575581157789722%2Bz-9-3221231340', 'Loja oficial F1'],
    'assets/images/products/mercedes-cap.png' => ['https://f1store.formula1.com/en/mercedes-amg-petronas-f1-team/mercedes-amg-petronas-adidas-f1-2026-george-russell-cap-black/t-32647513%2Bp-025503929206290%2Bz-9-3855007234', 'Loja oficial F1'],
    'assets/images/products/aston-martin-model.jpg' => ['https://selectionrs.com/en/autres-miniatures-formule-1-f1/28181-fernando-alonso-aston-martin-amr23-n-14-2023-f1-1-43-bburago-b18-38091a.html', 'Fonte da imagem'],
    'assets/images/products/williams-cap.jpg' => ['https://f1store.formula1.com/en/williams-martini-racing/williams-racing-new-era-carlos-sainz-special-9forty-cap/t-8968669971%2Bp-9100477683778%2Bz-8-2529213738', 'Loja oficial F1'],
];
try {
    $pdo = db();
    $categories = $pdo->query('SELECT DISTINCT categoria FROM loja_produtos WHERE ativo=1 ORDER BY categoria')->fetchAll(PDO::FETCH_COLUMN);
    $sql = 'SELECT id,nome,descricao,categoria,preco,stock,imagem FROM loja_produtos WHERE ativo=1 AND stock>0';
    $params = [];
    if ($category !== '') { $sql .= ' AND categoria=?'; $params[] = $category; }
    $sql .= ' ORDER BY categoria,nome';
    $statement = $pdo->prepare($sql);
    $statement->execute($params);
    $products = $statement->fetchAll();

    if ($_SESSION['shop_cart']) {
        $productQuery = $pdo->prepare('SELECT id,nome,preco,stock,imagem FROM loja_produtos WHERE id=? AND ativo=1');
        foreach ($_SESSION['shop_cart'] as $productId => $quantity) {
            $productQuery->execute([(int)$productId]);
            $product = $productQuery->fetch();
            if ($product) {
                $product['quantidade'] = (int)$quantity;
                $product['subtotal'] = (float)$product['preco'] * (int)$quantity;
                $cartItems[] = $product;
                $cartTotal += $product['subtotal'];
            }
        }
    }
    if ($user !== null) {
        $statement = $pdo->prepare('SELECT le.id,le.quantidade,le.preco_unitario,le.total,le.data_encomenda,lp.nome AS produto FROM loja_encomendas le JOIN loja_produtos lp ON lp.id=le.produto_id WHERE le.utilizador_id=? ORDER BY le.data_encomenda DESC LIMIT 10');
        $statement->execute([$user['id']]);
        $orders = $statement->fetchAll();
    }
} catch (PDOException $exception) { $loadError = true; }

require __DIR__ . '/includes/header.php';
?>
<section class="storefront-hero"><div class="container"><span class="eyebrow">F1 HUB · SHOP THE GRID</span><h1>Leva a paixão<br>para casa.</h1><p>Miniaturas de coleção e artigos de equipa para continuares o fim de semana de corrida fora do circuito.</p><div class="storefront-meta"><span><?= count($products) ?> artigos selecionados</span><span>Checkout de demonstração</span><span>Stock atualizado</span></div></div></section>
<section class="container page-content store-page">
    <?php if ($error): ?><div class="form-error" role="alert"><?= e($error) ?></div><?php endif; ?>
    <?php if ($message): ?><div class="form-success" role="status"><?= e($message) ?></div><?php endif; ?>
    <?php if ($loadError): ?><div class="notice">Não foi possível carregar a loja. Aplica o script de migração SQL da loja.</div><?php else: ?>
        <div class="store-layout">
            <div class="store-catalog">
                <div class="store-toolbar"><div class="store-filters"><a class="<?= $category === '' ? 'selected' : '' ?>" href="loja.php">Todos</a><?php foreach ($categories as $itemCategory): ?><a class="<?= $category === $itemCategory ? 'selected' : '' ?>" href="loja.php?categoria=<?= rawurlencode($itemCategory) ?>"><?= e($itemCategory) ?></a><?php endforeach; ?></div><span><?= count($products) ?> artigos</span></div>
                <?php if ($products): ?><div class="product-grid"><?php foreach ($products as $product): ?><article class="product-card"><div class="product-image"><?php if ($product['imagem']): ?><img src="<?= e($product['imagem']) ?>" alt="<?= e($product['nome']) ?>" loading="lazy"><?php else: ?><span>F1</span><?php endif; ?><?php if (isset($productSources[$product['imagem']])): ?><a class="product-image-source" href="<?= e($productSources[$product['imagem']][0]) ?>" target="_blank" rel="noopener noreferrer"><?= e($productSources[$product['imagem']][1]) ?> ↗</a><?php endif; ?><small><?= e($product['categoria']) ?></small></div><div class="product-copy"><h2><?= e($product['nome']) ?></h2><p><?= e($product['descricao']) ?></p><div class="product-card-bottom"><strong>€<?= e(number_format((float)$product['preco'],2,',','.')) ?></strong><span><?= (int)$product['stock'] ?> em stock</span></div><form action="loja.php" method="post" class="product-add-form"><input type="hidden" name="_csrf" value="<?= e(csrfToken()) ?>"><input type="hidden" name="action" value="add"><input type="hidden" name="produto_id" value="<?= (int)$product['id'] ?>"><label class="sr-only" for="product-qty-<?= (int)$product['id'] ?>">Quantidade</label><select id="product-qty-<?= (int)$product['id'] ?>" name="quantidade"><?php for ($n=1; $n<=min(5,(int)$product['stock']); $n++): ?><option value="<?= $n ?>"><?= $n ?></option><?php endfor; ?></select><button type="submit" class="button button-primary">Adicionar ao carrinho</button></form></div></article><?php endforeach; ?></div><?php else: ?><div class="empty-state">Não há produtos nesta categoria.</div><?php endif; ?>
            </div>
            <aside class="store-cart"><div class="cart-title"><div><span class="eyebrow">A tua seleção</span><h2>Carrinho <span><?= count($cartItems) ?></span></h2></div></div><?php if ($cartItems): ?><div class="cart-items"><?php foreach ($cartItems as $item): ?><div class="cart-item"><?php if ($item['imagem']): ?><img src="<?= e($item['imagem']) ?>" alt=""><?php endif; ?><div><strong><?= e($item['nome']) ?></strong><small><?= (int)$item['quantidade'] ?> × €<?= e(number_format((float)$item['preco'],2,',','.')) ?></small></div><b>€<?= e(number_format((float)$item['subtotal'],2,',','.')) ?></b><form action="loja.php" method="post"><input type="hidden" name="_csrf" value="<?= e(csrfToken()) ?>"><input type="hidden" name="action" value="remove"><input type="hidden" name="produto_id" value="<?= (int)$item['id'] ?>"><button type="submit" aria-label="Remover <?= e($item['nome']) ?>">×</button></form></div><?php endforeach; ?></div><div class="cart-total"><span>Total</span><strong>€<?= e(number_format($cartTotal,2,',','.')) ?></strong></div><?php if ($user): ?><button type="button" class="button button-primary cart-checkout open-demo-payment" data-payment-title="Pagamento da loja">Finalizar encomenda ↗</button><?php else: ?><a class="button button-primary cart-checkout" href="login.php?next=loja.php">Entrar para finalizar ↗</a><small class="cart-login-note">O carrinho fica guardado nesta sessão.</small><?php endif; ?><?php else: ?><div class="cart-empty"><span>▢</span><p>O teu carrinho está vazio.</p><small>Escolhe um artigo para começar.</small></div><?php endif; ?></aside>
        </div>
    <?php endif; ?>
    <?php if ($user): ?><div class="section-heading order-heading"><div><span class="eyebrow">A tua conta</span><h2>Encomendas recentes</h2></div></div><?php if ($orders): ?><div class="table-wrap"><table class="data-table"><thead><tr><th>Artigo</th><th>Quantidade</th><th>Preço unitário</th><th>Total</th><th>Data</th></tr></thead><tbody><?php foreach ($orders as $order): ?><tr><td><?= e($order['produto']) ?></td><td><?= (int)$order['quantidade'] ?></td><td>€<?= e(number_format((float)$order['preco_unitario'],2,',','.')) ?></td><td>€<?= e(number_format((float)$order['total'],2,',','.')) ?></td><td><?= e(date('d.m.Y H:i',strtotime($order['data_encomenda']))) ?></td></tr><?php endforeach; ?></tbody></table></div><?php else: ?><div class="empty-state">Ainda não tens encomendas da loja.</div><?php endif; ?><?php endif; ?>
</section>
<?php if ($user && $cartItems): ?>
<dialog class="demo-payment-dialog" id="demo-payment-dialog" aria-labelledby="demo-payment-title">
    <form action="loja.php" method="post" class="demo-payment-form" data-demo-payment-form>
        <input type="hidden" name="_csrf" value="<?= e(csrfToken()) ?>"><input type="hidden" name="action" value="checkout">
        <button class="demo-payment-close" type="button" aria-label="Fechar" data-close-payment>×</button>
        <span class="eyebrow">Checkout · modo de demonstração</span><h2 id="demo-payment-title">Pagamento</h2><p class="demo-payment-total">Total da encomenda <strong>€<?= e(number_format($cartTotal,2,',','.')) ?></strong></p>
        <div class="demo-card-preview"><span>F1 HUB · DEMO</span><strong>•••• &nbsp;•••• &nbsp;•••• &nbsp;4242</strong><small>A tua próxima ultrapassagem começa aqui</small></div>
        <p class="demo-payment-notice"><strong>Pagamento simulado.</strong> Não introduzas dados reais. Só aceitamos os cartões de teste abaixo e nenhum dado de cartão é guardado.</p>
        <label>Nome no cartão<input name="pagamento_nome" type="text" maxlength="80" value="Alex Martins" autocomplete="off" required></label>
        <label>Número do cartão de teste<input name="pagamento_cartao" type="text" inputmode="numeric" value="4242 4242 4242 4242" autocomplete="off" required></label>
        <div class="demo-payment-row"><label>Validade<input name="pagamento_validade" type="text" inputmode="numeric" value="12/30" placeholder="MM/AA" autocomplete="off" required></label><label>CVV de teste<input name="pagamento_cvv" type="text" inputmode="numeric" value="123" maxlength="4" autocomplete="off" required></label></div>
        <small class="demo-payment-test-cards">Cartões aceites: 4242 4242 4242 4242 ou 5555 5555 5555 4444</small>
        <button class="button button-primary demo-pay-button" type="submit">Autorizar pagamento de demonstração</button>
    </form>
</dialog>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
