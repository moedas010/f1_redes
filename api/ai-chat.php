<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/ai.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function aiJson(int $status, array $payload): never
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Allow: POST');
    aiJson(405, ['error' => 'Este endereço aceita apenas perguntas do chat.']);
}
$raw = file_get_contents('php://input');
if (!is_string($raw) || strlen($raw) > 24000) aiJson(413, ['error' => 'A mensagem é demasiado longa.']);
$request = json_decode($raw, true);
if (!is_array($request) || !validCsrfToken(is_string($request['csrf'] ?? null) ? $request['csrf'] : null)) {
    aiJson(403, ['error' => 'A sessão expirou. Atualiza a página e volta a tentar.']);
}
$messages = $request['messages'] ?? null;
if (!is_array($messages) || count($messages) < 1 || count($messages) > 10) {
    aiJson(400, ['error' => 'A conversa já é longa. Fecha e abre uma nova conversa para continuar.']);
}
$input = [];
foreach ($messages as $message) {
    if (!is_array($message) || !in_array($message['role'] ?? null, ['user', 'assistant'], true) || !is_string($message['content'] ?? null)) {
        aiJson(400, ['error' => 'Não consegui ler as mensagens. Tenta novamente.']);
    }
    $content = trim($message['content']);
    if ($content === '' || mb_strlen($content, 'UTF-8') > 1200 || !mb_check_encoding($content, 'UTF-8')) {
        aiJson(400, ['error' => 'Cada mensagem deve ter entre 1 e 1200 caracteres.']);
    }
    $input[] = ['role' => $message['role'], 'content' => $content];
}
if (end($input)['role'] !== 'user') aiJson(400, ['error' => 'Envia uma pergunta para começar.']);

$settings = f1AiSettings();
if ($settings['api_key'] === '' || $settings['api_key'] === 'COLOCA_A_TUA_CHAVE_GEMINI_AQUI') {
    aiJson(503, ['error' => 'O chat ainda não está ligado. Adiciona a tua chave Gemini em config/ai.local.php para ativar as respostas.']);
}
$now = time();
$recent = array_values(array_filter($_SESSION['f1_ai_requests'] ?? [], static fn($at) => is_int($at) && $at > $now - 60));
if (count($recent) >= 8) aiJson(429, ['error' => 'Já respondemos a muitas perguntas neste minuto. Espera um pouco e tenta novamente.']);
$recent[] = $now;
$_SESSION['f1_ai_requests'] = $recent;

$contents = array_map(static fn(array $message): array => [
    'role' => $message['role'] === 'assistant' ? 'model' : 'user',
    'parts' => [['text' => $message['content']]],
], $input);
$payload = [
    'systemInstruction' => ['parts' => [['text' => 'És o Mestre da F1, um assistente simpático e conhecedor de Fórmula 1 e automobilismo. Responde em português europeu, de forma clara e direta, adequando o detalhe à pergunta. Podes explicar regras, estratégias, pilotos, equipas, circuitos, temporadas e história. Se não souberes ou se a informação puder estar desatualizada, diz isso claramente e não inventes estatísticas ou notícias recentes. Não afirmes que tens acesso a resultados em direto. Mantém o foco no automobilismo e trata com respeito todos os utilizadores.']]],
    'contents' => $contents,
    'generationConfig' => ['maxOutputTokens' => 450],
];
$payloadJson = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
$responseBody = false;
$httpStatus = 0;
if (!function_exists('curl_init') && !filter_var(ini_get('allow_url_fopen'), FILTER_VALIDATE_BOOLEAN)) {
    aiJson(500, ['error' => 'PHP cURL or allow_url_fopen with OpenSSL is required for the AI chat.']);
}
$modelsToTry = array_values(array_unique([$settings['model'], 'gemini-3.5-flash-lite']));
$lastTransportError = '';
foreach ($modelsToTry as $modelIndex => $model) {
    $endpoint = 'https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode($model) . ':generateContent';
    $maxAttempts = $modelIndex === 0 ? 2 : 1;
    for ($attempt = 0; $attempt < $maxAttempts; $attempt++) {
        $httpStatus = 0;
        $responseBody = false;
        if (function_exists('curl_init')) {
            $curl = curl_init($endpoint);
            curl_setopt_array($curl, [
                CURLOPT_POST => true,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => 10,
                CURLOPT_TIMEOUT => 25,
                CURLOPT_HTTPHEADER => [
                    'Content-Type: application/json',
                    'x-goog-api-key: ' . $settings['api_key'],
                ],
                CURLOPT_POSTFIELDS => $payloadJson,
            ]);
            $responseBody = curl_exec($curl);
            $curlError = curl_errno($curl);
            $curlErrorMessage = curl_error($curl);
            $httpStatus = (int)curl_getinfo($curl, CURLINFO_HTTP_CODE);
            curl_close($curl);
            if ($curlError !== 0) {
                $lastTransportError = 'cURL ' . $curlError . ': ' . $curlErrorMessage;
                $responseBody = false;
            }
        } else {
            $context = stream_context_create([
                'http' => [
                    'method' => 'POST',
                    'header' => "Content-Type: application/json\r\nx-goog-api-key: {$settings['api_key']}\r\n",
                    'content' => $payloadJson,
                    'timeout' => 25,
                    'ignore_errors' => true,
                ],
                'ssl' => ['verify_peer' => true, 'verify_peer_name' => true],
            ]);
            $responseBody = @file_get_contents($endpoint, false, $context);
            if ($responseBody === false) $lastTransportError = (string)(error_get_last()['message'] ?? 'HTTPS connection failed.');
            foreach ($http_response_header ?? [] as $header) {
                if (preg_match('~^HTTP/\S+\s+(\d{3})~', $header, $statusMatch)) $httpStatus = (int)$statusMatch[1];
            }
        }

        if ($responseBody === false) break;
        if ($responseBody !== false) {
            $attemptResponse = json_decode($responseBody, true);
            $attemptError = is_array($attemptResponse['error'] ?? null) ? (string)($attemptResponse['error']['status'] ?? '') : '';
            $isTemporarilyUnavailable = $httpStatus === 503 || $attemptError === 'UNAVAILABLE';
            if (!$isTemporarilyUnavailable) break 2;
        }
        if ($attempt + 1 < $maxAttempts) usleep(500000);
    }
}
if ($responseBody === false) {
    error_log('Gemini API transport failed: ' . substr(preg_replace('/[\r\n\x00-\x1F]+/', ' ', $lastTransportError), 0, 240));
    aiJson(502, ['error' => 'Não foi possível ligar ao serviço de IA. Verifica a ligação à internet do XAMPP e tenta novamente.']);
}
$response = json_decode($responseBody, true);
if ($httpStatus < 200 || $httpStatus >= 300 || !is_array($response)) {
    $apiErrorStatus = is_array($response['error'] ?? null) ? (string)($response['error']['status'] ?? '') : '';
    error_log('Gemini API returned HTTP ' . $httpStatus . ' (' . preg_replace('/[^a-zA-Z0-9_-]/', '', $apiErrorStatus) . ')');
    if ($httpStatus === 503 || $apiErrorStatus === 'UNAVAILABLE') aiJson(503, ['error' => 'O Gemini está com elevada procura neste momento. Espera alguns segundos e tenta novamente.']);
    if ($httpStatus === 429 || $apiErrorStatus === 'RESOURCE_EXHAUSTED') aiJson(502, ['error' => 'A Gemini API atingiu o limite de utilização ou quota. Confirma os limites e a faturação da tua chave Gemini.']);
    if (in_array($apiErrorStatus, ['UNAUTHENTICATED', 'PERMISSION_DENIED'], true)) aiJson(502, ['error' => 'A chave Gemini não foi aceite. Confirma que criaste uma chave da Gemini API no Google AI Studio e atualiza config/ai.local.php.']);
    aiJson(502, ['error' => 'O Gemini não conseguiu responder. Confirma a chave, o modelo configurado e tenta novamente.']);
}
$reply = '';
foreach (($response['candidates'][0]['content']['parts'] ?? []) as $part) {
    if (is_string($part['text'] ?? null)) $reply .= $part['text'];
}
if (trim($reply) === '') aiJson(502, ['error' => 'Recebi uma resposta vazia. Tenta fazer a pergunta de outra forma.']);
aiJson(200, ['reply' => trim($reply)]);
