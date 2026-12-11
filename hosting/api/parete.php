<?php
// hosting/api/parete.php
//
// Frasi per la proiezione sulla parete (frontend/proiezione.html).
// A differenza di history.php restituisce tutte le frasi arrivate, anche
// quelle non ancora stampate: la parete funziona anche senza stampante.
//
//   GET parete.php?limit=40          ultime 40 frasi (avvio della pagina)
//   GET parete.php?dopo_id=123       solo le frasi con id > 123 (polling)
//   &origine=mondoarotoli            facoltativo: solo un'origine
//
// Le frasi che contengono una parola della lista "parete_parole_vietate"
// in config.php non vengono mai restituite.

require __DIR__ . '/db.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Cache-Control: no-store');

$config = get_config();
$db = get_db();

$limit = isset($_GET['limit']) ? (int) $_GET['limit'] : 40;
$limit = max(1, min($limit, 100));
$dopo_id = isset($_GET['dopo_id']) ? max(0, (int) $_GET['dopo_id']) : 0;
$origine = isset($_GET['origine']) ? substr((string) $_GET['origine'], 0, 32) : '';

$where = ['id > :dopo_id'];
$params = [':dopo_id' => $dopo_id];
if ($origine !== '') {
    $where[] = 'origine = :origine';
    $params[':origine'] = $origine;
}

// Al primo caricamento (dopo_id = 0) servono le PIÙ RECENTI; nel polling
// le nuove in ordine di arrivo. In entrambi i casi la risposta è in ordine
// crescente di id.
$ordine = $dopo_id > 0 ? 'ASC' : 'DESC';

$stmt = $db->prepare(
    'SELECT id, text FROM messaggi WHERE ' . implode(' AND ', $where) .
    " ORDER BY id $ordine LIMIT :limit"
);
foreach ($params as $chiave => $valore) {
    $stmt->bindValue($chiave, $valore, is_int($valore) ? PDO::PARAM_INT : PDO::PARAM_STR);
}
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->execute();
$righe = $stmt->fetchAll();
if ($ordine === 'DESC') {
    $righe = array_reverse($righe);
}

$vietate = array_filter(array_map(
    fn($p) => mb_strtolower(trim($p)),
    $config['parete_parole_vietate'] ?? []
));

function normalizza(string $s): string
{
    // minuscole, senza accenti, "c4zz0" → "cazzo", solo lettere e spazi
    $s = mb_strtolower($s);
    $s = strtr($s, ['à' => 'a', 'á' => 'a', 'è' => 'e', 'é' => 'e', 'ì' => 'i',
        'í' => 'i', 'ò' => 'o', 'ó' => 'o', 'ù' => 'u', 'ú' => 'u',
        '0' => 'o', '1' => 'i', '3' => 'e', '4' => 'a', '5' => 's', '7' => 't',
        '@' => 'a', '$' => 's']);
    return preg_replace('/[^\p{L}]+/u', ' ', $s);
}

function contiene_vietata(string $testo, array $vietate): bool
{
    if (!$vietate) {
        return false;
    }
    $normale = ' ' . normalizza($testo) . ' ';
    $compatto = str_replace(' ', '', $normale); // "c a z z o"
    foreach ($vietate as $parola) {
        $parola = trim(normalizza($parola));
        if ($parola === '') {
            continue;
        }
        if (str_contains($normale, " $parola")) {
            return true;
        }
        // Il controllo "senza spazi" solo per parole lunghe, altrimenti una
        // parola corta si ritrova dentro troppe frasi innocue.
        $unita = str_replace(' ', '', $parola);
        if (mb_strlen($unita) >= 5 && str_contains($compatto, $unita)) {
            return true;
        }
    }
    return false;
}

$ultimo_id = $dopo_id;
$frasi = [];
foreach ($righe as $riga) {
    $ultimo_id = max($ultimo_id, (int) $riga['id']);
    if (contiene_vietata($riga['text'], $vietate)) {
        continue;
    }
    $frasi[] = ['id' => (int) $riga['id'], 'text' => $riga['text']];
}

// ultimo_id avanza anche oltre le frasi scartate, così il polling non le
// richiede di nuovo.
echo json_encode(['frasi' => $frasi, 'ultimo_id' => $ultimo_id]);
