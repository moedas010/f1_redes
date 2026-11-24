<?php
declare(strict_types=1);

/** Fetch and cache a public Jolpica F1 endpoint. Returns null when unavailable. */
function f1ApiJson(string $path, int $ttl = 3600): ?array
{
    if (!preg_match('~^/[a-zA-Z0-9/?=&._-]+$~', $path)) return null;
    $cacheFile = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'f1hub_' . hash('sha256', $path) . '.json';
    if (is_file($cacheFile) && filemtime($cacheFile) >= time() - $ttl) {
        $cached = json_decode((string)file_get_contents($cacheFile), true);
        if (is_array($cached)) return $cached;
    }
    $url = 'https://api.jolpi.ca/ergast/f1' . $path;
    $body = false;
    if (function_exists('curl_init')) {
        $curl = curl_init($url);
        curl_setopt_array($curl, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true, CURLOPT_CONNECTTIMEOUT => 3, CURLOPT_TIMEOUT => 6, CURLOPT_USERAGENT => 'F1HubAcademicProject/1.0']);
        $response = curl_exec($curl);
        $status = (int)curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        curl_close($curl);
        if ($status >= 200 && $status < 300 && is_string($response)) $body = $response;
    } elseif (ini_get('allow_url_fopen')) {
        $context = stream_context_create(['http' => ['timeout' => 6, 'ignore_errors' => true, 'header' => "User-Agent: F1HubAcademicProject/1.0\r\n"]]);
        $response = @file_get_contents($url, false, $context);
        if (is_string($response)) $body = $response;
    }
    if (!is_string($body)) return null;
    $decoded = json_decode($body, true);
    if (!is_array($decoded)) return null;
    @file_put_contents($cacheFile, $body, LOCK_EX);
    return $decoded;
}

/** Fetch each result page because Jolpica caps a response at 100 driver rows. */
function f1ApiPagedRaces(string $path, string $itemsKey): array
{
    $races = [];
    $offset = 0;
    $total = 1;
    while ($offset < $total) {
        $page = f1ApiJson($path . (str_contains($path, '?') ? '&' : '?') . 'limit=100&offset=' . $offset);
        if (!$page) return [];
        $total = (int)($page['MRData']['total'] ?? 0);
        foreach (($page['MRData']['RaceTable']['Races'] ?? []) as $race) {
            foreach (($race[$itemsKey] ?? []) as $result) {
                $races[] = ['race' => $race, 'result' => $result];
            }
        }
        $offset += 100;
    }
    return $races;
}

/** Return season totals keyed by surname, using official standings and paged classifications. */
function f1SeasonDriverStats(int $season): array
{
    $stats = [];
    $standings = f1ApiJson('/' . $season . '/driverStandings.json?limit=100');
    $standingRows = $standings['MRData']['StandingsTable']['StandingsLists'][0]['DriverStandings'] ?? [];
    foreach ($standingRows as $standing) {
        $family = mb_strtolower((string)($standing['Driver']['familyName'] ?? ''), 'UTF-8');
        if ($family === '') continue;
        $stats[$family] = [
            'points' => (float)($standing['points'] ?? 0),
            'wins' => (int)($standing['wins'] ?? 0),
            'podiums' => 0,
            'poles' => 0,
        ];
    }

    foreach (f1ApiPagedRaces('/' . $season . '/results.json', 'Results') as $entry) {
        $family = mb_strtolower((string)($entry['result']['Driver']['familyName'] ?? ''), 'UTF-8');
        $position = (int)($entry['result']['position'] ?? 0);
        if ($family !== '' && $position >= 1 && $position <= 3) {
            $stats[$family] ??= ['points' => 0.0, 'wins' => 0, 'podiums' => 0, 'poles' => 0];
            $stats[$family]['podiums']++;
        }
    }

    foreach (f1ApiPagedRaces('/' . $season . '/qualifying.json', 'QualifyingResults') as $entry) {
        if ((int)($entry['result']['position'] ?? 0) !== 1) continue;
        $family = mb_strtolower((string)($entry['result']['Driver']['familyName'] ?? ''), 'UTF-8');
        if ($family === '') continue;
        $stats[$family] ??= ['points' => 0.0, 'wins' => 0, 'podiums' => 0, 'poles' => 0];
        $stats[$family]['poles']++;
    }
    return $stats;
}
