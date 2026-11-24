</main>
<footer class="site-footer">
    <div class="footer-main">
        <a class="brand" href="index.php" aria-label="F1 Hub"><img class="brand-logo" src="assets/images/logo/logo_f1PT-white.png" alt="F1 Portugal"></a>
        <div class="footer-promo"><span>F1 HUB / TEMPORADA</span><strong>Segue cada volta.</strong><a href="corridas.php">Explorar calendário <b>&#8594;</b></a></div>
        <nav class="footer-links" aria-label="Links do rodapé"><a href="corridas.php">Calendário</a><a href="pilotos.php">Pilotos</a><a href="noticias.php">Notícias</a><a href="recordes.php">Recordes</a><a href="iceberg.php">Iceberg</a><a href="equipas.php">Equipas</a><a href="palpites.php">Fantasy</a><a href="loja.php">Loja</a><a href="bilheteira.php">Bilheteira</a></nav>
    </div>
    <div class="footer-bottom"><span>F1 HUB / Projeto académico</span><span>&copy; <?=date('Y')?> F1 Hub</span><a href="index.php">Voltar ao topo &#8593;</a></div>
</footer>
<aside class="f1-ai" aria-label="Assistente Mestre da F1">
    <section class="f1-ai-panel" id="f1-ai-panel" aria-label="Chat Mestre da F1" aria-hidden="true">
        <header class="f1-ai-heading"><div class="f1-ai-avatar" aria-hidden="true">F1</div><div><strong>Mestre da F1</strong><span>Especialista do paddock · IA</span></div><button class="f1-ai-close" type="button" aria-label="Fechar chat">×</button></header>
        <div class="f1-ai-messages" id="f1-ai-messages" aria-live="polite"><div class="f1-ai-message assistant">Olá! Sou o Mestre da F1 e estou aqui para responder às tuas perguntas sobre corridas, pilotos, equipas e história da Fórmula 1. O que gostarias de saber?</div><div class="f1-ai-suggestions"><button type="button">Como funciona o DRS?</button><button type="button">Quem tem mais vitórias?</button></div></div>
        <form class="f1-ai-form" id="f1-ai-form"><input type="hidden" id="f1-ai-csrf" value="<?=e(csrfToken())?>"><label class="sr-only" for="f1-ai-input">Escreve a tua pergunta de F1</label><textarea id="f1-ai-input" rows="1" maxlength="1200" placeholder="Faz uma pergunta sobre F1…" required></textarea><button type="submit" aria-label="Enviar pergunta">↑</button></form>
        <p class="f1-ai-disclaimer">As respostas são geradas por IA e podem conter erros.</p>
    </section>
    <button class="f1-ai-launcher" id="f1-ai-launcher" type="button" aria-expanded="false" aria-controls="f1-ai-panel"><span class="f1-ai-launch-icon" aria-hidden="true">✦</span><span>Perguntas de F1</span></button>
</aside>
<script src="assets/js/site.js" defer></script>
<script src="assets/js/ai-chat.js?v=1" defer></script>
<?php if (in_array($activePage, ['loja.php','bilheteira.php'], true)): ?><script src="assets/js/demo-payment.js?v=1" defer></script><?php endif; ?>
</body>
</html>
