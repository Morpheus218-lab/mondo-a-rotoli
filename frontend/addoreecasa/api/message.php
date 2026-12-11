<?php
// public_html/addoreecasa/api/message.php
// Come mondoarotoli/api/message.php, ma segna il messaggio come scritto dal
// form Addòre 'e casa. Arriva comunque alle stesse stampanti e, in più,
// viene inoltrato al form "consulta" dell'Accademia, che lo passa alla sua
// stampante.

require __DIR__ . '/../../mondoarotoli/api/db.php';

// Indirizzo pubblico per l'invio dei messaggi di consulta (stesso sistema di
// questo). Non serve la API key: quella la usa solo la stampante per
// ritirare i messaggi. Per disattivare l'inoltro, lascia vuoto: ''.
const INOLTRO_URL = 'https://www.nuovetecnologiedellarte.it/consulta/api/message.php';

// Invia il testo a consulta. Non blocca mai il visitatore: se consulta non
// risponde o rifiuta il messaggio (ad esempio per il suo limite di 5
// messaggi ogni 2 minuti dallo stesso indirizzo, che qui è quello del nostro
// server), il messaggio resta comunque salvato e stampato qui; l'errore
// finisce solo nel log del server.
function inoltra_messaggio(string $testo): void
{
    if (INOLTRO_URL === '') {
        return;
    }

    $corpo = json_encode(['text' => $testo]);
    $codice = 0;
    $errore = '';

    if (function_exists('curl_init')) {
        $ch = curl_init(INOLTRO_URL);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $corpo,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'User-Agent: AddoreECasa-inoltro/1.0',
            ],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT => 6,
        ]);
        $risposta = curl_exec($ch);
        $codice = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        if ($risposta === false) {
            $errore = curl_error($ch);
        }
        curl_close($ch);
    } else {
        $contesto = stream_context_create(['http' => [
            'method' => 'POST',
            'header' => "Content-Type: application/json\r\nUser-Agent: AddoreECasa-inoltro/1.0\r\n",
            'content' => $corpo,
            'timeout' => 6,
            'ignore_errors' => true,
        ]]);
        $risposta = @file_get_contents(INOLTRO_URL, false, $contesto);
        $prima_riga = $http_response_header[0] ?? '';
        if (preg_match('/\s(\d{3})\b/', $prima_riga, $m)) {
            $codice = (int) $m[1];
        }
        if ($risposta === false) {
            $errore = 'richiesta fallita';
        }
    }

    if ($codice !== 202) {
        error_log('Inoltro a consulta non riuscito: HTTP ' . $codice . ' ' . $errore);
    }
}

header('Content-Type: application/json');

$config = get_config();
$db = get_db();

$LIMITE_BODY_BYTE = 64 * 1024;
$corpo_raw = file_get_contents('php://input');

if (strlen($corpo_raw) > $LIMITE_BODY_BYTE) {
    http_response_code(413);
    echo json_encode(['error' => 'Corpo della richiesta troppo grande']);
    exit;
}

$corpo = json_decode($corpo_raw, true);

if (!is_array($corpo) || !isset($corpo['text']) || !is_string($corpo['text'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Il campo "text" è obbligatorio']);
    exit;
}

$testo = trim($corpo['text']);

if ($testo === '') {
    http_response_code(400);
    echo json_encode(['error' => 'Il campo "text" è obbligatorio']);
    exit;
}

if (mb_strlen($testo) > 1000) {
    http_response_code(400);
    echo json_encode(['error' => 'Il campo "text" supera il limite di 1000 caratteri']);
    exit;
}

$ip = $_SERVER['REMOTE_ADDR'] ?? '';
$finestra_da = gmdate(
    'Y-m-d H:i:s',
    time() - $config['rate_limit_finestra_minuti'] * 60
);

$conteggio_stmt = $db->prepare(
    'SELECT COUNT(*) FROM messaggi WHERE ip = :ip AND created_at >= :da'
);
$conteggio_stmt->execute(['ip' => $ip, 'da' => $finestra_da]);
$conteggio = (int) $conteggio_stmt->fetchColumn();

if ($conteggio >= $config['rate_limit_max_messaggi']) {
    http_response_code(429);
    echo json_encode(['error' => 'Troppi messaggi inviati, riprova tra qualche minuto']);
    exit;
}

$created_at_db = utc_now_mysql();

$insert_stmt = $db->prepare(
    'INSERT INTO messaggi (text, created_at, status, ip, origine) VALUES (:text, :created_at, "delivered", :ip, "addoreecasa")'
);
$insert_stmt->execute(['text' => $testo, 'created_at' => $created_at_db, 'ip' => $ip]);

$id = (int) $db->lastInsertId();

http_response_code(202);
echo json_encode([
    'ok' => true,
    'id' => $id,
    'createdAt' => to_iso8601_utc($created_at_db),
]);

// Prima chiudiamo la risposta al visitatore, poi inoltriamo: così l'invio
// resta veloce anche se consulta è lento o non risponde.
if (function_exists('fastcgi_finish_request')) {
    fastcgi_finish_request();
}
inoltra_messaggio($testo);
