<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/google_oauth.php';

$nextPage = postLoginDestination($_SESSION['_google_oauth_next'] ?? 'palpites.php');
$expectedState = $_SESSION['_google_oauth_state'] ?? null;
$expectedNonce = $_SESSION['_google_oauth_nonce'] ?? null;
$codeVerifier = $_SESSION['_google_oauth_verifier'] ?? null;
unset(
    $_SESSION['_google_oauth_state'],
    $_SESSION['_google_oauth_nonce'],
    $_SESSION['_google_oauth_verifier'],
    $_SESSION['_google_oauth_next']
);

$fail = static function (string $message) use ($nextPage): void {
    $_SESSION['_auth_error'] = $message;
    header('Location: login.php?next=' . rawurlencode($nextPage));
    exit;
};

if (isset($_GET['error'])) {
    $fail('O início de sessão com Google foi cancelado.');
}

$returnedState = $_GET['state'] ?? null;
$authorizationCode = $_GET['code'] ?? null;
if (!is_string($expectedState) || !is_string($returnedState) || !hash_equals($expectedState, $returnedState)) {
    $fail('A validação da sessão Google falhou. Tenta novamente.');
}
if (!is_string($expectedNonce) || !is_string($codeVerifier) || !is_string($authorizationCode) || $authorizationCode === '') {
    $fail('Não foi possível validar a resposta do Google. Tenta novamente.');
}

$client = googleOAuthClient();
if ($client === null) {
    $fail('O login Google ainda não está configurado. Consulta as instruções no README.');
}

try {
    $token = $client->fetchAccessTokenWithAuthCode($authorizationCode, $codeVerifier);
    if (isset($token['error']) || !isset($token['id_token']) || !is_string($token['id_token'])) {
        throw new RuntimeException('Google did not return a valid identity token.');
    }

    $identity = $client->verifyIdToken($token['id_token']);
    if (!is_array($identity)
        || !isset($identity['sub'], $identity['email'])
        || !is_string($identity['sub'])
        || !is_string($identity['email'])
        || !filter_var($identity['email'], FILTER_VALIDATE_EMAIL)
        || ($identity['email_verified'] ?? false) !== true
        || !isset($identity['nonce'])
        || !is_string($identity['nonce'])
        || !hash_equals($expectedNonce, $identity['nonce'])) {
        throw new RuntimeException('Google returned an invalid or unverified identity.');
    }
} catch (Exception $exception) {
    error_log('Google sign-in verification failed: ' . $exception->getMessage());
    $fail('Não foi possível validar a tua conta Google. Tenta novamente.');
}

$email = strtolower($identity['email']);
if (strlen($email) > 150) {
    $fail('O endereço da conta Google excede o limite aceite pelo F1 Hub.');
}

$name = trim((string) ($identity['name'] ?? ''));
if ($name === '') {
    $name = strstr($email, '@', true) ?: $email;
}
if (function_exists('mb_substr')) {
    $name = mb_substr($name, 0, 100, 'UTF-8');
} else {
    $name = substr($name, 0, 100);
}

try {
    $connection = db();
    $connection->beginTransaction();

    $statement = $connection->prepare('SELECT id,nome,email,perfil FROM utilizadores WHERE google_sub=? LIMIT 1');
    $statement->execute([$identity['sub']]);
    $user = $statement->fetch();

    if (!$user) {
        $statement = $connection->prepare('SELECT id,nome,email,perfil,google_sub FROM utilizadores WHERE email=? LIMIT 1');
        $statement->execute([$email]);
        $user = $statement->fetch();

        if ($user) {
            if (!empty($user['google_sub']) && !hash_equals((string) $user['google_sub'], $identity['sub'])) {
                $connection->rollBack();
                $fail('Esta conta F1 Hub já está associada a outra conta Google.');
            }
            $statement = $connection->prepare('UPDATE utilizadores SET google_sub=? WHERE id=?');
            $statement->execute([$identity['sub'], $user['id']]);
        } else {
            $randomPassword = password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT);
            if (!is_string($randomPassword)) {
                throw new RuntimeException('Could not create an account password hash.');
            }
            $statement = $connection->prepare(
                'INSERT INTO utilizadores (nome,email,password,perfil,pontos_fantasy,google_sub) VALUES (?,?,?,\'cliente\',0,?)'
            );
            $statement->execute([$name, $email, $randomPassword, $identity['sub']]);
            $user = [
                'id' => (int) $connection->lastInsertId(),
                'nome' => $name,
                'email' => $email,
                'perfil' => 'cliente',
            ];
        }
    }

    $connection->commit();
} catch (PDOException $exception) {
    if (isset($connection) && $connection->inTransaction()) {
        $connection->rollBack();
    }
    error_log('Google sign-in database error: ' . $exception->getMessage());
    $fail('Não foi possível concluir o início de sessão. Confirma a migração da base de dados e tenta novamente.');
} catch (RuntimeException $exception) {
    if (isset($connection) && $connection->inTransaction()) {
        $connection->rollBack();
    }
    error_log('Google sign-in account setup failed: ' . $exception->getMessage());
    $fail('Não foi possível criar ou associar a conta F1 Hub.');
}

signInUser($user);
header('Location: ' . $nextPage);
exit;
