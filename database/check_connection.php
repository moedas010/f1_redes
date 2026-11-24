<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../config/database.php';

try {
    $pdo = db();
    echo "Ligação PDO com MySQL: OK\n";
    foreach (['utilizadores', 'noticias', 'equipas', 'pilotos', 'corridas', 'palpites', 'bilhetes'] as $table) {
        $count = $pdo->query("SELECT COUNT(*) FROM `{$table}`")->fetchColumn();
        echo "{$table}: {$count} registo(s)\n";
    }
} catch (PDOException $exception) {
    fwrite(STDERR, "Falha na ligação ou nas tabelas: {$exception->getMessage()}\n");
    exit(1);
}
