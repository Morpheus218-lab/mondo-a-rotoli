<?php
// parete/api/invia.php — riceve una frase dal form della parete.
//   POST {"text": "..."}  →  202 {"ok": true, "id": 12}

require __DIR__ . '/db.php';

header('Content-Type: application/json');

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    rispondi_errore(405, 'Usa POST');
}

$config = get_config();
$max_caratteri = (int) ($config['max_caratteri'] ?? 200);

$corpo_raw = file_get_contents('php://input', false, null, 0, 16 * 1024 + 1);
if (strlen($corpo_raw) > 16 * 1024) {
    rispondi_errore(413, 'Frase troppo lunga');
}

$corpo = json_decode($corpo_raw, true);
if (!is_array($corpo) || !isset($corpo['text']) || !is_string($corpo['text'])) {
    rispondi_errore(400, 'Scrivi una frase');
}

// spazi multipli e righe vuote ridotti: sulla parete conta il testo
$testo = trim(preg_replace("/[ \t]+/u", ' ', preg_replace("/\R{2,}/u", "\n", $corpo['text'])));

if ($testo === '') {
    rispondi_errore(400, 'Scrivi una frase');
}
if (mb_strlen($testo) > $max_caratteri) {
    rispondi_errore(400, "La frase supera i $max_caratteri caratteri");
}

$db = get_db();
$ip = $_SERVER['REMOTE_ADDR'] ?? '';
$da = gmdate('Y-m-d H:i:s', time() - (int) $config['rate_limit_finestra_minuti'] * 60);

$conta = $db->prepare('SELECT COUNT(*) FROM parete_frasi WHERE ip = :ip AND created_at >= :da');
$conta->execute(['ip' => $ip, 'da' => $da]);
if ((int) $conta->fetchColumn() >= (int) $config['rate_limit_max_frasi']) {
    rispondi_errore(429, 'Hai già scritto tanto: riprova tra un paio di minuti');
}

$inserisci = $db->prepare('INSERT INTO parete_frasi (text, created_at, ip) VALUES (:text, :created_at, :ip)');
$inserisci->execute(['text' => $testo, 'created_at' => utc_now_mysql(), 'ip' => $ip]);

http_response_code(202);
echo json_encode(['ok' => true, 'id' => (int) $db->lastInsertId()]);
