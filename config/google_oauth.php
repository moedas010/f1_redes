<?php
declare(strict_types=1);

$googleAutoload = __DIR__ . '/../vendor/autoload.php';
if (is_file($googleAutoload)) {
    require_once $googleAutoload;
}

function googleOAuthSettings(): array
{
    $settings = [
        'client_id' => trim((string) (getenv('GOOGLE_CLIENT_ID') ?: '')),
        'client_secret' => trim((string) (getenv('GOOGLE_CLIENT_SECRET') ?: '')),
        'redirect_uri' => trim((string) (getenv('GOOGLE_REDIRECT_URI') ?: 'http://localhost/f1_redes/google-callback.php')),
    ];

    $localSettingsFile = __DIR__ . '/google_oauth.local.php';
    if (is_file($localSettingsFile)) {
        $localSettings = require $localSettingsFile;
        if (is_array($localSettings)) {
            foreach (['client_id', 'client_secret', 'redirect_uri'] as $key) {
                if (isset($localSettings[$key]) && is_string($localSettings[$key])) {
                    $settings[$key] = trim($localSettings[$key]);
                }
            }
        }
    }

    return $settings;
}

function googleOAuthReady(): bool
{
    $settings = googleOAuthSettings();
    return class_exists(\Google\Client::class)
        && $settings['client_id'] !== ''
        && $settings['client_secret'] !== '';
}

function googleOAuthClient(): ?\Google\Client
{
    if (!googleOAuthReady()) {
        return null;
    }

    $settings = googleOAuthSettings();
    $client = new \Google\Client([
        'client_id' => $settings['client_id'],
        'client_secret' => $settings['client_secret'],
        'redirect_uri' => $settings['redirect_uri'],
        'prompt' => 'select_account',
    ]);
    $client->setScopes(['openid', 'email', 'profile']);

    return $client;
}
