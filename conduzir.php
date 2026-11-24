<?php
declare(strict_types=1);
$pageTitle = 'F1 3D';
$activePage = 'conduzir.php';
require __DIR__ . '/includes/header.php';
?>
<section class="drive-page">
    <header class="drive-intro">
        <div>
            <span class="drive-kicker"><i></i> F1 HUB / EXPERIÊNCIA 3D</span>
            <h1>F1 <span>3D</span></h1>
            <p>Conduz o McLaren MP4/5 de Ayrton Senna.</p>
        </div>
        <a class="drive-back" href="index.php">Voltar ao F1 Hub <b aria-hidden="true">↗</b></a>
    </header>

    <div class="drive-stage" id="drive-stage" tabindex="0" aria-label="Pista de condução 3D">
        <canvas id="drive-canvas" aria-label="Vista 3D da pista e do carro"></canvas>
        <div class="drive-loading" id="drive-loading" role="status">
            <span class="drive-loading-mark">F1</span>
            <strong>A preparar o carro</strong>
            <span id="drive-loading-detail">A carregar modelo 3D…</span>
            <div class="drive-loading-track"><i id="drive-loading-progress"></i></div>
        </div>

        <div class="drive-hud" aria-live="polite">
            <div class="drive-speed"><strong id="drive-speed">0</strong><span>KM/H</span></div>
            <div class="drive-drift" id="drive-drift" hidden>DRIFT</div>
        </div>

        <div class="drive-timing" aria-label="Tempos da corrida">
            <div><span>VOLTA</span><strong id="drive-lap-number">01</strong></div>
            <div><span>TEMPO</span><strong id="drive-lap-time">--:--.---</strong></div>
            <div><span>ÚLTIMA</span><strong id="drive-last-lap">--:--.---</strong></div>
        </div>

        <div class="drive-stage-topline"><span>AYRTON SENNA <i>·</i> 1989</span><button id="drive-reset" type="button" aria-label="Repor o carro na pista">Repor carro <b aria-hidden="true">↺</b></button></div>

        <div class="drive-touch-controls" aria-label="Controlos táteis">
            <div class="drive-touch-steer">
                <button type="button" data-drive-key="a" aria-label="Virar à esquerda">←</button>
                <button type="button" data-drive-key="d" aria-label="Virar à direita">→</button>
            </div>
            <div class="drive-touch-pedals">
                <button type="button" data-drive-key="s" class="drive-brake">RÉ</button>
                <button type="button" data-drive-key="space" class="drive-drift-button">DRIFT</button>
                <button type="button" data-drive-key="w" class="drive-gas">ACELERAR</button>
            </div>
        </div>

        <div class="drive-error" id="drive-error" hidden></div>
    </div>

    <footer class="drive-controls-note">
        <span class="drive-control-desktop"><kbd>W</kbd> acelerar <b>·</b> <kbd>S</kbd> marcha-atrás <b>·</b> <kbd>A</kbd>/<kbd>D</kbd> virar <b>·</b> <kbd>ESPAÇO</kbd> drift</span>
        <span class="drive-control-mobile">Usa os botões no ecrã para acelerar, virar, fazer marcha-atrás e drift.</span>
        <span class="drive-hint">Mantém <b>W</b> para acelerar. Combina direção e drift nas curvas.</span>
    </footer>
</section>
<script type="module" src="assets/js/drive.js?v=<?= (int)filemtime(__DIR__ . '/assets/js/drive.js') ?>"></script>
<?php require __DIR__ . '/includes/footer.php'; ?>
