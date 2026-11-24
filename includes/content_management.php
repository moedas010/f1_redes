<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../config/database.php';

function requireContentManager(): array
{
    requireLogin();
    $user = currentUser();
    if (!$user || !in_array($user['perfil'], ['admin', 'editor'], true)) {
        http_response_code(403);
        exit('Acesso reservado à equipa editorial.');
    }
    return $user;
}

function saveContentImage(array $upload, string $kind, ?string &$error = null): ?string
{
    $folders = ['news' => 'noticias', 'driver' => 'pilotos', 'team' => 'equipas'];
    if (!isset($folders[$kind])) { $error = 'Tipo de imagem inválido.'; return null; }
    $code = (int)($upload['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($code === UPLOAD_ERR_NO_FILE) return null;
    if ($code !== UPLOAD_ERR_OK || empty($upload['tmp_name']) || !is_uploaded_file($upload['tmp_name'])) {
        $error = 'O envio da imagem falhou. Tenta novamente.';
        return null;
    }
    if ((int)($upload['size'] ?? 0) < 1 || (int)$upload['size'] > 8 * 1024 * 1024) {
        $error = 'A imagem deve ter menos de 8 MB.';
        return null;
    }
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($upload['tmp_name']);
    $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!isset($extensions[$mime]) || @getimagesize($upload['tmp_name']) === false) {
        $error = 'Usa uma imagem JPG, PNG ou WebP válida.';
        return null;
    }
    $relative = 'uploads/' . $folders[$kind];
    $directory = dirname(__DIR__) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
    if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
        $error = 'Não foi possível preparar a pasta de imagens.';
        return null;
    }
    $filename = $kind . '_' . bin2hex(random_bytes(12)) . '.' . $extensions[$mime];
    if (!move_uploaded_file($upload['tmp_name'], $directory . DIRECTORY_SEPARATOR . $filename)) {
        $error = 'Não foi possível guardar a imagem.';
        return null;
    }
    return $relative . '/' . $filename;
}

function deleteManagedImage(?string $path): void
{
    if (!$path || !preg_match('~^uploads/(noticias|pilotos|equipas)/[a-zA-Z0-9_-]+\.(jpg|png|webp)$~', $path)) return;
    $root = realpath(dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads');
    $file = realpath(dirname(__DIR__) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $path));
    if ($root && $file && str_starts_with($file, $root . DIRECTORY_SEPARATOR) && is_file($file)) @unlink($file);
}

function logContentChange(array $user, string $action, string $entity, int $id, array $details = []): void
{
    try {
        $q = db()->prepare('INSERT INTO auditoria_eventos (utilizador_id,acao,entidade,entidade_id,detalhes) VALUES (?,?,?,?,?)');
        $q->execute([$user['id'], $action, $entity, $id, $details ? json_encode($details, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) : null]);
    } catch (PDOException $ignored) {
        // Content management still works if an older database has no audit table.
    }
}
