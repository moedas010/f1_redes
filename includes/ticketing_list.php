<?php if ($loadError): ?>
    <div class="notice">Não foi possível carregar a bilheteira.</div>
<?php elseif ($tickets): ?>
    <div class="ticketing-notice"><span aria-hidden="true">ⓘ</span><div><strong>Preços e disponibilidade</strong><br>O GP do Qatar apresenta as categorias e preços publicados na bilheteira oficial para 2026. Os restantes valores e o stock são dados demonstrativos do F1 Hub. A compra abaixo é uma simulação e não cobra dinheiro.</div></div>
    <header class="ticketing-heading"><div><span class="eyebrow">Escolhe a experiência</span><h2>Bilhetes disponíveis</h2><p>Seleciona uma categoria para comparar os lugares por Grande Prémio.</p></div></header>
    <nav class="ticketing-categories" aria-label="Filtrar categorias de bilhete">
        <button type="button" data-ticket-filter="todos" aria-pressed="true">Todos os bilhetes</button>
        <button type="button" data-ticket-filter="geral" aria-pressed="false">Admissão geral</button>
        <button type="button" data-ticket-filter="bancada" aria-pressed="false">Bancadas</button>
        <button type="button" data-ticket-filter="hospitalidade" aria-pressed="false">Hospitalidade</button>
    </nav>
    <?php foreach ($ticketGroups as $group): $event=$group['evento']; ?>
    <section class="race-ticket-block">
        <header class="race-ticket-header">
            <div><span class="eyebrow">Grande Prémio · <?= e(date('Y',strtotime($event['data_corrida']))) ?></span><h3><?= e($event['nome_gp']) ?></h3><p><?= e($event['circuito']) ?></p></div>
            <time datetime="<?= e(date('Y-m-d',strtotime($event['data_corrida']))) ?>"><strong><?= e(date('d',strtotime($event['data_corrida']))) ?></strong><span><?= e(strtoupper(date('M',strtotime($event['data_corrida'])))) ?></span></time>
            <span class="race-option-count"><?= count($group['opcoes']) ?> opções</span>
        </header>
        <div class="ticket-grid">
        <?php foreach ($group['opcoes'] as $ticket): ?>
            <article class="ticket-card" data-ticket-type="<?= e($ticket['categoria_tipo']) ?>">
                <div class="ticket-card-top"><span><?= e($ticket['categoria_tipo']==='geral'?'SEM LUGAR MARCADO':($ticket['categoria_tipo']==='hospitalidade'?'HOSPITALIDADE':'LUGAR NUMERADO')) ?></span><span class="ticket-stock"><?= (int)$ticket['stock'] ?> disponíveis</span></div>
                <div class="ticket-event"><span class="eyebrow"><?= e($ticket['categoria_tipo']==='geral'?'Acesso geral':($ticket['categoria_tipo']==='hospitalidade'?'Experiência premium':'Bancada')) ?></span><h2><?= e($ticket['nome_bancada']) ?></h2><p><?= e($ticket['categoria_tipo']==='geral'?'Acesso às zonas públicas do circuito':($ticket['categoria_tipo']==='hospitalidade'?'Vista privilegiada e experiência de hospitalidade':'Lugar reservado para acompanhar a corrida')) ?></p></div>
                <div class="ticket-seat"><span>Data do Grande Prémio</span><strong><?= e(date('d.m.Y',strtotime($event['data_corrida']))) ?></strong></div>
                <div class="ticket-buy-row">
                    <strong class="price">€<?= e(number_format((float)$ticket['preco'],2,',','.')) ?><small> / pessoa</small></strong>
                    <?php if ($user): ?>
                    <form method="post" action="bilheteira.php" class="ticket-order-form ticket-config-form" data-ticket-name="<?= e($event['nome_gp']) ?>">
                        <input type="hidden" name="bilhete_id" value="<?= (int)$ticket['id'] ?>">
                        <label class="sr-only" for="quantity-<?= (int)$ticket['id'] ?>">Quantidade</label>
                        <select id="quantity-<?= (int)$ticket['id'] ?>" name="quantidade" data-ticket-price="<?= e((string)$ticket['preco']) ?>"><?php for ($n=1; $n<=min(6,(int)$ticket['stock']); $n++): ?><option value="<?= $n ?>"><?= $n ?> <?= $n===1?'bilhete':'bilhetes' ?></option><?php endfor; ?></select>
                        <?php if($vipExtras): ?><label class="sr-only" for="vip-<?= (int)$ticket['id'] ?>">Extra de hospitalidade</label><select id="vip-<?= (int)$ticket['id'] ?>" name="extra_vip_id"><option value="" data-price="0">Sem extra</option><?php foreach($vipExtras as $extra): ?><option value="<?= (int)$extra['id'] ?>" data-price="<?= e((string)$extra['preco']) ?>"><?= e($extra['nome']) ?> + €<?= e(number_format((float)$extra['preco'],2,',','.')) ?></option><?php endforeach; ?></select><?php endif; ?>
                        <label class="sr-only" for="promo-<?= (int)$ticket['id'] ?>">Código promocional</label><input id="promo-<?= (int)$ticket['id'] ?>" name="codigo_promocional" maxlength="40" placeholder="Código promocional">
                        <button class="button button-primary open-demo-payment" type="button" data-payment-title="Pagamento · <?= e($event['nome_gp']) ?>">Continuar para pagamento</button>
                    </form>
                    <?php else: ?><a class="button button-primary" href="login.php?next=bilheteira.php">Entrar para reservar</a><?php endif; ?>
                    <?php if (stripos($event['nome_gp'],'Qatar')!==false): ?><a class="ticket-source" href="https://tickets.formula1.com/en/f1-56257-qatar" target="_blank" rel="noopener noreferrer">Consultar bilheteira oficial do Qatar ↗</a><?php endif; ?>
                </div>
            </article>
        <?php endforeach; ?>
        </div>
    </section>
    <?php endforeach; ?>
    <?php if ($user): ?>
    <dialog class="demo-payment-dialog" id="demo-payment-dialog" aria-labelledby="demo-payment-title">
        <form action="bilheteira.php" method="post" class="demo-payment-form" data-demo-payment-form>
            <input type="hidden" name="_csrf" value="<?= e(csrfToken()) ?>"><input type="hidden" name="bilhete_id"><input type="hidden" name="quantidade"><input type="hidden" name="extra_vip_id"><input type="hidden" name="codigo_promocional">
            <button class="demo-payment-close" type="button" aria-label="Fechar" data-close-payment>×</button>
            <span class="eyebrow">Checkout · modo de demonstração</span><h2 id="demo-payment-title">Pagamento</h2>
            <p class="demo-payment-total">Total estimado <strong id="demo-payment-amount">Calculado no checkout</strong></p>
            <div class="demo-card-preview"><span>F1 HUB · DEMO</span><strong>•••• &nbsp;•••• &nbsp;•••• &nbsp;4242</strong><small>O teu lugar está quase na grelha</small></div>
            <p class="demo-payment-notice"><strong>Pagamento simulado.</strong> Não introduzas dados reais. Só aceitamos os cartões de teste abaixo e nenhum dado de cartão é guardado.</p>
            <label>Nome no cartão<input name="pagamento_nome" type="text" maxlength="80" value="Alex Martins" autocomplete="off" required></label>
            <label>Número do cartão de teste<input name="pagamento_cartao" type="text" inputmode="numeric" value="4242 4242 4242 4242" autocomplete="off" required></label>
            <div class="demo-payment-row"><label>Validade<input name="pagamento_validade" type="text" inputmode="numeric" value="12/30" placeholder="MM/AA" autocomplete="off" required></label><label>CVV de teste<input name="pagamento_cvv" type="text" inputmode="numeric" value="123" maxlength="4" autocomplete="off" required></label></div>
            <small class="demo-payment-test-cards">Cartões aceites: 4242 4242 4242 4242 ou 5555 5555 5555 4444</small>
            <button class="button button-primary demo-pay-button" type="submit">Autorizar pagamento de demonstração</button>
        </form>
    </dialog>
    <?php endif; ?>
<?php else: ?><div class="empty-state">Não há bilhetes disponíveis para corridas futuras.</div><?php endif; ?>
