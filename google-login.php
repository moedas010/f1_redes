<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/google_oauth.php';

$nextPage = postLoginDestination($_GET['next'] ?? 'palpites.php');
if (currentUser() !== null) {
    header('Location: ' . $nextPage);
    exit;
}

$client = googleOAuthClient();
if ($client === null) {
    $_SESSION['_auth_error'] = 'O login Google ainda não está configurado. Consulta as instruções no README.';
    header('Location: login.php?next=' . rawurlencode($nextPage));
    exit;
}

$state = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
$nonce = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
$codeVerifier = rtrim(strtr(base64_encode(random_bytes(64)), '+/', '-_'), '=');
$codeChallenge = rtrim(strtr(base64_encode(hash('sha256', $codeVerifier, true)), '+/', '-_'), '=');

$_SESSION['_google_oauth_state'] = $state;
$_SESSION['_google_oauth_nonce'] = $nonce;
$_SESSION['_google_oauth_verifier'] = $codeVerifier;
$_SESSION['_google_oauth_next'] = $nextPage;

$client->setState($state);
$authorizationUrl = $client->createAuthUrl();
$authorizationUrl .= '&' . http_build_query([
    'nonce' => $nonce,
    'code_challenge' => $codeChallenge,
    'code_challenge_method' => 'S256',
]);

header('Location: ' . $authorizationUrl);
exit;
