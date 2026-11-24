<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

$nextPage = postLoginDestination($_POST['next'] ?? $_GET['next'] ?? 'palpites.php');

if (currentUser() !== null) {
    header('Location: ' . $nextPage);
    exit;
}

$error = isset($_SESSION['_auth_error']) && is_string($_SESSION['_auth_error'])
    ? $_SESSION['_auth_error']
    : '';
unset($_SESSION['_auth_error']);
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    if (!validCsrfToken($_POST['_csrf'] ?? null)) {
        $error = 'A sessão expirou. Atualiza a página e tenta novamente.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
        $error = 'Introduz um email e uma palavra-passe válidos.';
    } else {
        try {
            $statement = db()->prepare('SELECT id,nome,email,password,perfil FROM utilizadores WHERE email=? LIMIT 1');
            $statement->execute([$email]);
            $user = $statement->fetch();
            if ($user && password_verify($password, $user['password'])) {
                signInUser($user);
                header('Location: ' . $nextPage);
                exit;
            }
            $error = 'Email ou palavra-passe incorretos.';
        } catch (PDOException $exception) {
            $error = 'Não foi possível ligar à base de dados.';
        }
    }
}

$pageTitle = 'Entrar';
$activePage = '';
require __DIR__ . '/includes/header.php';
?>
<section class="auth-shell">
    <div class="auth-card">
        <span class="eyebrow">Bem-vindo ao F1 Hub</span>
        <h1>Iniciar sessão</h1>
        <p>Entra na tua conta para guardar palpites e acompanhar os teus pontos.</p>
        <?php if ($error): ?><div class="form-error" role="alert"><?= e($error) ?></div><?php endif; ?>
        <a class="google-login-button" href="google-login.php?next=<?= rawurlencode($nextPage) ?>"><span aria-hidden="true">G</span> Continuar com Google</a>
        <div class="auth-divider"><span>ou usa o teu email</span></div>
        <form method="post" action="login.php" class="auth-form">
            <input type="hidden" name="_csrf" value="<?= e(csrfToken()) ?>">
            <input type="hidden" name="next" value="<?= e($nextPage) ?>">
            <label class="form-label" for="email">Email</label>
            <input class="form-control" id="email" name="email" type="email" autocomplete="username" required value="<?= e($email) ?>">
            <label class="form-label" for="password">Palavra-passe</label>
            <input class="form-control" id="password" name="password" type="password" autocomplete="current-password" required>
            <a class="password-recovery-link" href="recuperar.php">Esqueceste-te da palavra-passe?</a>
            <button class="button button-primary auth-submit" type="submit">Entrar na conta <span>↗</span></button>
        </form>
        <p class="auth-login-note">Ainda não tens conta? <a href="registo.php">Criar conta e escolher favoritos</a></p>
        <div class="demo-accounts"><strong>Contas de demonstração</strong><span>admin@f1hub.pt</span><span>rodrigo@f1hub.pt</span><small>Palavra-passe: 1234</small></div>
        <a class="auth-back" href="index.php">← Voltar ao início</a>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
