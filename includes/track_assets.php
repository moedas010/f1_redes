<?php
declare(strict_types=1);

/** Resolve circuit artwork, preferring assets/tracks before the existing image folders. */
function trackImagePath(string $slug): ?string
{
    if ($slug === 'imola') {
        $imolaFiles = glob(__DIR__ . '/../assets/images/tracks/mini/Emila Romagna*.png');
        return $imolaFiles ? 'assets/images/tracks/mini/' . rawurlencode(basename($imolaFiles[0])) : null;
    }
    $files = [
        'abu-dhabi' => 'abu dhabi.png',
        'australia' => 'australia.png',
        'malaysia' => 'sepang.png',
        'australian' => 'australia.png',
        'austria' => 'austrian.png',
        'austrian' => 'austrian.png',
        'bahrain' => 'bahrain.png',
        'baku' => 'baku.png',
        'azerbaijan' => 'baku.png',
        'brazil' => 'brazil.png',
        'sao-paulo' => 'brazil.png',
        'canada' => 'canada.png',
        'china' => 'china.png',
        'hungary' => 'hungarian.png',
        'hungarian' => 'hungarian.png',
        'japan' => 'japan.png',
        'madrid' => 'madrid.png',
        'mexico' => 'mexico.png',
        'miami' => 'miami.png',
        'monaco' => 'monaco.png',
        'monza' => 'monza.png',
        'netherlands' => 'netherlands.png',
        'dutch' => 'netherlands.png',
        'qatar' => 'qatar.png',
        'saudi' => 'saudi.png',
        'jeddah' => 'saudi.png',
        'silverstone' => 'silverstone.png',
        'great-britain' => 'silverstone.png',
        'singapore' => 'singapore.png',
        'spa' => 'spa.png',
        'belgium' => 'spa.png',
        'spain' => 'spain.png',
        'barcelona' => 'spain.png',
        'usa' => 'usa.png',
        'united-states' => 'usa.png',
        'las-vegas' => 'vegas.png',
        'vegas' => 'vegas.png',
    ];

    $filename = $files[$slug] ?? null;
    if ($filename === null) {
        return null;
    }

    $preferredFile = __DIR__ . '/../assets/tracks/' . $filename;
    $transparentFile = __DIR__ . '/../assets/images/tracks/transparent/' . $filename;
    $imageFile = __DIR__ . '/../assets/images/tracks/' . $filename;
    if (is_file($preferredFile)) {
        return 'assets/tracks/' . rawurlencode($filename);
    }
    if (is_file($transparentFile)) {
        return 'assets/images/tracks/transparent/' . rawurlencode($filename);
    }
    return is_file($imageFile) ? 'assets/images/tracks/' . rawurlencode($filename) : null;
}

/** Curated catalog for every circuit image delivered with the project. */
function trackCatalog(): array
{
    return [
        'imola' => ['file' => 'imola.png', 'name' => 'Autodromo Enzo e Dino Ferrari', 'city' => 'Imola', 'country' => 'Itália', 'gp' => 'Grande Prémio da Emilia-Romagna', 'region' => 'Europa', 'current' => false, 'length' => 4.909, 'turns' => 19, 'laps' => 63, 'first' => 1980, 'official' => 'emilia-romagna'],
        'australia' => ['file' => 'australia.png', 'name' => 'Albert Park Circuit', 'city' => 'Melbourne', 'country' => 'Austrália', 'gp' => 'Grande Prémio da Austrália', 'region' => 'Oceânia', 'current' => true, 'length' => 5.278, 'turns' => 14, 'laps' => 58, 'first' => 1996, 'official' => 'australia'],
        'mexico' => ['file' => 'mexico.png', 'name' => 'Autódromo Hermanos Rodríguez', 'city' => 'Cidade do México', 'country' => 'México', 'gp' => 'Grande Prémio da Cidade do México', 'region' => 'Américas', 'current' => true, 'length' => 4.304, 'turns' => 17, 'laps' => 71, 'first' => 1963, 'official' => 'mexico'],
        'azerbaijan' => ['file' => 'baku.png', 'name' => 'Baku City Circuit', 'city' => 'Baku', 'country' => 'Azerbaijão', 'gp' => 'Grande Prémio do Azerbaijão', 'region' => 'Ásia', 'current' => true, 'length' => 6.003, 'turns' => 20, 'laps' => 51, 'first' => 2016, 'official' => 'azerbaijan'],
        'spain' => ['file' => 'spain.png', 'name' => 'Circuit de Barcelona-Catalunya', 'city' => 'Barcelona', 'country' => 'Espanha', 'gp' => 'Grande Prémio de Espanha', 'region' => 'Europa', 'current' => true, 'length' => 4.657, 'turns' => 14, 'laps' => 66, 'first' => 1991, 'official' => 'spain'],
        'monaco' => ['file' => 'monaco.png', 'name' => 'Circuit de Monaco', 'city' => 'Monte Carlo', 'country' => 'Mónaco', 'gp' => 'Grande Prémio do Mónaco', 'region' => 'Europa', 'current' => true, 'length' => 3.337, 'turns' => 19, 'laps' => 78, 'first' => 1950, 'official' => 'monaco'],
        'spa' => ['file' => 'spa.png', 'name' => 'Circuit de Spa-Francorchamps', 'city' => 'Stavelot', 'country' => 'Bélgica', 'gp' => 'Grande Prémio da Bélgica', 'region' => 'Europa', 'current' => true, 'length' => 7.004, 'turns' => 19, 'laps' => 44, 'first' => 1950, 'official' => 'belgium'],
        'canada' => ['file' => 'canada.png', 'name' => 'Circuit Gilles-Villeneuve', 'city' => 'Montreal', 'country' => 'Canadá', 'gp' => 'Grande Prémio do Canadá', 'region' => 'Américas', 'current' => true, 'length' => 4.361, 'turns' => 14, 'laps' => 70, 'first' => 1978, 'official' => 'canada'],
        'usa' => ['file' => 'usa.png', 'name' => 'Circuit of the Americas', 'city' => 'Austin', 'country' => 'Estados Unidos', 'gp' => 'Grande Prémio dos Estados Unidos', 'region' => 'Américas', 'current' => true, 'length' => 5.513, 'turns' => 20, 'laps' => 56, 'first' => 2012, 'official' => 'united-states'],
        'netherlands' => ['file' => 'netherlands.png', 'name' => 'Circuit Zandvoort', 'city' => 'Zandvoort', 'country' => 'Países Baixos', 'gp' => 'Grande Prémio dos Países Baixos', 'region' => 'Europa', 'current' => true, 'length' => 4.259, 'turns' => 14, 'laps' => 72, 'first' => 1952, 'official' => 'netherlands'],
        'hungary' => ['file' => 'hungarian.png', 'name' => 'Hungaroring', 'city' => 'Mogyoród', 'country' => 'Hungria', 'gp' => 'Grande Prémio da Hungria', 'region' => 'Europa', 'current' => true, 'length' => 4.381, 'turns' => 14, 'laps' => 70, 'first' => 1986, 'official' => 'hungary'],
        'brazil' => ['file' => 'brazil.png', 'name' => 'Interlagos Circuit', 'city' => 'São Paulo', 'country' => 'Brasil', 'gp' => 'Grande Prémio de São Paulo', 'region' => 'Américas', 'current' => true, 'length' => 4.309, 'turns' => 15, 'laps' => 71, 'first' => 1973, 'official' => 'brazil'],
        'vegas' => ['file' => 'vegas.png', 'name' => 'Las Vegas Strip Circuit', 'city' => 'Las Vegas', 'country' => 'Estados Unidos', 'gp' => 'Grande Prémio de Las Vegas', 'region' => 'Américas', 'current' => true, 'length' => 6.201, 'turns' => 17, 'laps' => 50, 'first' => 2023, 'official' => 'las-vegas'],
        'qatar' => ['file' => 'qatar.png', 'name' => 'Lusail International Circuit', 'city' => 'Lusail', 'country' => 'Catar', 'gp' => 'Grande Prémio do Qatar', 'region' => 'Médio Oriente', 'current' => true, 'length' => 5.419, 'turns' => 16, 'laps' => 57, 'first' => 2021, 'official' => 'qatar'],
        'madrid' => ['file' => 'madrid.png', 'name' => 'Madring', 'city' => 'Madrid', 'country' => 'Espanha', 'gp' => 'Grande Prémio de Espanha', 'region' => 'Europa', 'current' => true, 'length' => 5.414, 'turns' => 22, 'laps' => 57, 'first' => 2026, 'official' => 'spain'],
        'singapore' => ['file' => 'singapore.png', 'name' => 'Marina Bay Street Circuit', 'city' => 'Singapura', 'country' => 'Singapura', 'gp' => 'Grande Prémio de Singapura', 'region' => 'Ásia', 'current' => true, 'length' => 4.940, 'turns' => 19, 'laps' => 62, 'first' => 2008, 'official' => 'singapore'],
        'miami' => ['file' => 'miami.png', 'name' => 'Miami International Autodrome', 'city' => 'Miami', 'country' => 'Estados Unidos', 'gp' => 'Grande Prémio de Miami', 'region' => 'Américas', 'current' => true, 'length' => 5.412, 'turns' => 19, 'laps' => 57, 'first' => 2022, 'official' => 'miami'],
        'monza' => ['file' => 'monza.png', 'name' => 'Monza Circuit', 'city' => 'Monza', 'country' => 'Itália', 'gp' => 'Grande Prémio de Itália', 'region' => 'Europa', 'current' => true, 'length' => 5.793, 'turns' => 11, 'laps' => 53, 'first' => 1950, 'official' => 'italy'],
        'austria' => ['file' => 'austrian.png', 'name' => 'Red Bull Ring', 'city' => 'Spielberg', 'country' => 'Áustria', 'gp' => 'Grande Prémio da Áustria', 'region' => 'Europa', 'current' => true, 'length' => 4.318, 'turns' => 10, 'laps' => 71, 'first' => 1970, 'official' => 'austria'],
        'china' => ['file' => 'china.png', 'name' => 'Shanghai International Circuit', 'city' => 'Xangai', 'country' => 'China', 'gp' => 'Grande Prémio da China', 'region' => 'Ásia', 'current' => true, 'length' => 5.451, 'turns' => 16, 'laps' => 56, 'first' => 2004, 'official' => 'china'],
        'silverstone' => ['file' => 'silverstone.png', 'name' => 'Silverstone Circuit', 'city' => 'Silverstone', 'country' => 'Reino Unido', 'gp' => 'Grande Prémio da Grã-Bretanha', 'region' => 'Europa', 'current' => true, 'length' => 5.891, 'turns' => 18, 'laps' => 52, 'first' => 1950, 'official' => 'great-britain'],
        'japan' => ['file' => 'japan.png', 'name' => 'Suzuka International Racing Course', 'city' => 'Suzuka', 'country' => 'Japão', 'gp' => 'Grande Prémio do Japão', 'region' => 'Ásia', 'current' => true, 'length' => 5.807, 'turns' => 18, 'laps' => 53, 'first' => 1987, 'official' => 'japan'],
        'abu-dhabi' => ['file' => 'abu dhabi.png', 'name' => 'Yas Marina Circuit', 'city' => 'Abu Dhabi', 'country' => 'Emirados Árabes Unidos', 'gp' => 'Grande Prémio de Abu Dhabi', 'region' => 'Médio Oriente', 'current' => true, 'length' => 5.281, 'turns' => 16, 'laps' => 58, 'first' => 2009, 'official' => 'abu-dhabi'],
        'malaysia' => ['file' => 'sepang.png', 'name' => 'Sepang International Circuit', 'city' => 'Kuala Lumpur', 'country' => 'Malásia', 'gp' => 'Grande Prémio do Bahrein na Malásia', 'region' => 'Ásia', 'current' => true, 'length' => 5.543, 'turns' => 15, 'laps' => 56, 'first' => 1999, 'official' => 'bahrain'],
        'bahrain' => ['file' => 'bahrain.png', 'name' => 'Bahrain International Circuit', 'city' => 'Sakhir', 'country' => 'Bahrein', 'gp' => 'Grande Prémio do Bahrein', 'region' => 'Médio Oriente', 'current' => false, 'length' => 5.412, 'turns' => 15, 'laps' => 57, 'first' => 2004, 'official' => 'bahrain'],
        'saudi' => ['file' => 'saudi.png', 'name' => 'Jeddah Corniche Circuit', 'city' => 'Jeddah', 'country' => 'Arábia Saudita', 'gp' => 'Grande Prémio da Arábia Saudita', 'region' => 'Médio Oriente', 'current' => false, 'length' => 6.174, 'turns' => 27, 'laps' => 50, 'first' => 2021, 'official' => 'saudi-arabia'],
    ];
}
