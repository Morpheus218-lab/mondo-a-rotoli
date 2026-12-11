<?php
// parete/api/db.php — connessione al database della parete.
// Non usa nulla di hosting/api: la parete vive da sola.

ini_set('display_errors', '0');
set_exception_handler(function (Throwable $e) {
    http_response_code(500);
    header('Content-Type: application/json');
    error_log('Parete, errore non gestito: ' . $e->getMessage());
    echo json_encode(['error' => 'Errore interno']);
});

function rispondi_errore(int $codice, string $messaggio): void
{
    http_response_code($codice);
    header('Content-Type: application/json');
    echo json_encode(['error' => $messaggio]);
    exit;
}

function get_config(): array
{
    $percorso = __DIR__ . '/config.php';
    if (!file_exists($percorso)) {
        error_log('Parete: config.php mancante, copiare config.php.example e compilarlo');
        rispondi_errore(500, 'Errore di configurazione del server');
    }
    return require $percorso;
}

function get_db(): PDO
{
    $config = get_config();
    $dsn = sprintf('mysql:host=%s;dbname=%s;charset=utf8mb4', $config['db_host'], $config['db_name']);
    try {
        return new PDO($dsn, $config['db_user'], $config['db_pass'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    } catch (PDOException $e) {
        error_log('Parete: connessione al DB fallita: ' . $e->getMessage());
        rispondi_errore(500, 'Errore di connessione al database');
    }
}

function utc_now_mysql(): string
{
    return (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d H:i:s');
}
