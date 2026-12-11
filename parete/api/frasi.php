<?php
// parete/api/frasi.php — frasi per la pagina di proiezione.
//
//   GET frasi.php?limit=40       ultime 40 frasi (avvio della pagina)
//   GET frasi.php?dopo_id=123    solo le frasi con id > 123 (polling)
//
// Legge solo la tabella "parete_frasi": niente stampanti, niente form di
// mondo a rotoli. Le frasi con una parola di "parole_vietate" (config.php)
// non vengono mai restituite.

require __DIR__ . '/db.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Cache-Control: no-store');

$config = get_config();
$db = get_db();

$limit = isset($_GET['limit']) ? (int) $_GET['limit'] : 40;
$limit = max(1, min($limit, 100));
$dopo_id = isset($_GET['dopo_id']) ? max(0, (int) $_GET['dopo_id']) : 0;

// Al primo caricamento (dopo_id = 0) servono le PIÙ RECENTI; nel polling
// le nuove in ordine di arrivo. In entrambi i casi la risposta è in ordine
// crescente di id.
$ordine = $dopo_id > 0 ? 'ASC' : 'DESC';

$stmt = $db->prepare("SELECT id, text FROM parete_frasi WHERE id > :dopo_id ORDER BY id $ordine LIMIT :limit");
$stmt->bindValue(':dopo_id', $dopo_id, PDO::PARAM_INT);
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->execute();
$righe = $stmt->fetchAll();
if ($ordine === 'DESC') {
    $righe = array_reverse($righe);
}

$vietate = array_filter(array_map(
    fn($p) => mb_strtolower(trim($p)),
    $config['parole_vietate'] ?? []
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
