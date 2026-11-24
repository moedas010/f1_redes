<?php
function managedMediaPath(?string $path, string $folder): ?string
{
    if (!$path || !preg_match('~^uploads/' . preg_quote($folder, '~') . '/[a-zA-Z0-9_-]+\.(jpg|png|webp)$~', $path)) return null;
    return is_file(__DIR__ . '/../' . $path) ? $path : null;
}

function driverPhoto(?string $storedName, ?string $driverName = null): ?string
{
    $uploaded = managedMediaPath($storedName, 'pilotos');
    if ($uploaded) return $uploaded;
    $map = [
        'hamilton.png' => 'HAM', 'leclerc.png' => 'LEC', 'verstappen.png' => 'VER', 'perez.png' => 'PER',
        'tsunoda.png' => 'TSU',
        'norris.png' => 'NOR', 'piastri.png' => 'PIA', 'russell.png' => 'RUS',
        'antonelli.png' => 'ANT', 'alonso.png' => 'ALO', 'stroll.png' => 'STR',
        'hulkenberg.png' => 'HUL', 'bortoleto.png' => 'BOR', 'gasly.png' => 'GAS',
        'colapinto.png' => 'COL', 'albon.png' => 'ALB', 'sainz.png' => 'SAI',
        'lawson.png' => 'LAW', 'hadjar.png' => 'HAD', 'ocon.png' => 'OCO',
        'bearman.png' => 'BEA',
        'hirakawa.png' => 'Hirakawa', 'bottas.png' => 'BOT', 'lindblad.png' => 'LIN',
    ];
    $nameMap = ['valtteri bottas'=>'BOT', 'arvid lindblad'=>'LIN', 'ryo hirakawa'=>'Hirakawa'];
    $code = $map[strtolower(basename($storedName ?? ''))] ?? $nameMap[strtolower(trim($driverName ?? ''))] ?? null;
    return $code ? "assets/images/drivers/{$code}.png" : null;
}

function teamAssetKey(int $teamId): ?string
{
    return [1=>'ferrari', 2=>'redbull', 3=>'mclaren', 4=>'mercedes', 5=>'astonmartin',
        6=>'audi', 7=>'alpine', 8=>'williams', 9=>'racingbulls', 10=>'haas', 11=>'cadillac'][$teamId] ?? null;
}

function teamLogo(?int $teamId, ?string $storedLogo = null): ?string
{
    $uploaded = managedMediaPath($storedLogo, 'equipas');
    if ($uploaded) return $uploaded;
    $key = teamAssetKey((int)$teamId);
    return $key ? "assets/images/teams/{$key}.png" : null;
}

function teamCar(?int $teamId): ?string
{
    $key = teamAssetKey((int)$teamId);
    if (!$key) return null;
    $path = "assets/images/cars/{$key}.png";
    $file = __DIR__ . '/../' . $path;
    return is_file($file) ? $path . '?v=' . (int)filemtime($file) : $path;
}

function newsPhoto(int $id, ?string $storedImage = null): string
{
    $uploaded = managedMediaPath($storedImage, 'noticias');
    if ($uploaded) return $uploaded;
    return 'assets/images/news/generic' . ((($id - 1) % 4) + 1) . '.jpg';
}

function teamColor(?int $teamId): string
{
    return [1=>'#e1292c', 2=>'#273f91', 3=>'#ee6a28', 4=>'#28b9a8', 5=>'#1e6957',
        6=>'#d5d5d5', 7=>'#2582d6', 8=>'#2473ce', 9=>'#3a6fc0', 10=>'#df332c', 11=>'#18191b'][$teamId ?? 0] ?? '#d8d8dc';
}
