<?php
declare(strict_types=1);

function f1AiSettings(): array
{
    $settings = [
        'api_key' => trim((string)(getenv('GEMINI_API_KEY') ?: '')),
        'model' => trim((string)(getenv('GEMINI_MODEL') ?: 'gemini-3.8-flash')),
    ];
    $localFile = __DIR__ . '/ai.local.php';
    if (is_file($localFile)) {
        $local = require $localFile;
        if (is_array($local)) {
            foreach (['api_key', 'model'] as $key) {
                if (isset($local[$key]) && is_string($local[$key]) && trim($local[$key]) !== '') {
                    $settings[$key] = trim($local[$key]);
                }
            }
        }
    }
    return $settings;
}
