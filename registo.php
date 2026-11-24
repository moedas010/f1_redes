<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
if (currentUser()) { header('Location: conta.php'); exit; }
$error = '';
$drivers = $teams = [];
try {
    $pdo = db();
    $drivers = $pdo->query('SELECT id,nome,numero FROM pilotos ORDER BY nome')->fetchAll();
    $teams = $pdo->query('SELECT id,nome FROM equipas ORDER BY nome')->fetchAll();
} catch (PDOException $e) { $error = 'Não foi possível carregar as opções. Confirma a ligação à base de dados.'; }
$name = $email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim((string)($_POST['nome'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $driverId = filter_var($_POST['piloto_favorito_id'] ?? null, FILTER_VALIDATE_INT);
    $teamId = filter_var($_POST['equipa_favorita_id'] ?? null, FILTER_VALIDATE_INT);
    if (!validCsrfToken($_POST['_csrf'] ?? null)) $error = 'A sessão expirou. Atualiza a página e tenta novamente.';
    elseif (mb_strlen($name, 'UTF-8') < 2 || mb_strlen($name, 'UTF-8') > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL)) $error = 'Confirma o nome e o endereço de email.';
    elseif (strlen($password) < 8) $error = 'A palavra-passe deve ter pelo menos 8 caracteres.';
    elseif (!$driverId || !$teamId) $error = 'Escolhe um piloto e uma equipa favoritos.';
    else {
        try {
            $stmt = $pdo->prepare('INSERT INTO utilizadores (nome,email,password,perfil,piloto_favorito_id,equipa_favorita_id) VALUES (?,?,?,\'cliente\',?,?)');
            $stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), $driverId, $teamId]);
            signInUser(['id' => (int)$pdo->lastInsertId(), 'nome' => $name, 'email' => $email, 'perfil' => 'cliente']);
            header('Location: conta.php?registado=1'); exit;
        } catch (PDOException $e) {
            $error = $e->getCode() === '23000' ? 'Este email já está associado a uma conta, inicia sessão.' : 'Não foi possível criar a conta. Confirma se a migração de favoritos foi aplicada.';
        }
    }
}
$pageTitle = 'Criar conta'; $activePage = '';
require __DIR__ . '/includes/header.php';
?>
<section class="auth-shell"><div class="auth-card auth-card-wide">
    <span class="eyebrow">Entra para o paddock</span><h1>Criar conta</h1>
    <p>Personaliza o teu F1 Hub com o teu piloto e equipa favoritos. Podes alterar as escolhas mais tarde.</p>
    <?php if ($error): ?><div class="form-error" role="alert"><?= e($error) ?></div><?php endif; ?>
    <form method="post" class="auth-form"><input type="hidden" name="_csrf" value="<?= e(csrfToken()) ?>">
        <label class="form-label" for="nome">Nome</label><input class="form-control" id="nome" name="nome" autocomplete="name" maxlength="100" required value="<?= e($name) ?>">
        <label class="form-label" for="email">Email</label><input class="form-control" id="email" name="email" type="email" autocomplete="email" required value="<?= e($email) ?>">
        <label class="form-label" for="password">Palavra-passe</label><input class="form-control" id="password" name="password" type="password" minlength="8" autocomplete="new-password" required>
        <label class="form-label" for="piloto_favorito_id">Piloto favorito</label><select class="form-control" id="piloto_favorito_id" name="piloto_favorito_id" required><option value="">Escolhe um piloto</option><?php foreach ($drivers as $driver): ?><option value="<?= (int)$driver['id'] ?>" <?= (string)($_POST['piloto_favorito_id'] ?? '') === (string)$driver['id'] ? 'selected' : '' ?>>#<?= (int)$driver['numero'] ?> · <?= e(trim($driver['nome'])) ?></option><?php endforeach; ?></select>
        <label class="form-label" for="equipa_favorita_id">Equipa favorita</label><select class="form-control" id="equipa_favorita_id" name="equipa_favorita_id" required><option value="">Escolhe uma equipa</option><?php foreach ($teams as $team): ?><option value="<?= (int)$team['id'] ?>" <?= (string)($_POST['equipa_favorita_id'] ?? '') === (string)$team['id'] ? 'selected' : '' ?>><?= e($team['nome']) ?></option><?php endforeach; ?></select>
        <button class="button button-primary auth-submit" type="submit">Criar conta <span>→</span></button>
    </form><p class="auth-login-note">Já tens conta? <a href="login.php">Inicia sessão</a></p>
</div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
