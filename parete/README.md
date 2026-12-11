# Parete: le frasi proiettate live

Installazione **indipendente** da mondo a rotoli. Il pubblico inquadra un QR,
scrive una frase e questa compare proiettata sulla parete, una alla volta,
con un'animazione tra una frase e l'altra. Le frasi nuove passano davanti a
tutto (con la scritta "NUOVA" in rosso); quando non arriva niente, la parete
fa girare quelle già ricevute.

**Niente stampanti, niente form di mondo a rotoli.** La parete ha form, API e
tabella sue: le stampanti (che leggono la tabella `messaggi`) non vedono mai
queste frasi, e la parete non vede mai i messaggi di mondo a rotoli o di
Addòre 'e casa. Si possono usare in contemporanea in posti diversi.

```
telefono → index.html → api/invia.php → tabella parete_frasi
                                              ↓
proiettore ← Raspberry (Chromium a schermo intero) ← proiezione.html ← api/frasi.php
```

## Cosa c'è nella cartella

| File | A cosa serve |
|---|---|
| `index.html` | il form dove il pubblico scrive (max 200 caratteri) |
| `proiezione.html` | la pagina da proiettare |
| `api/invia.php` | salva una frase (con limite di 3 frasi ogni 2 minuti per persona) |
| `api/frasi.php` | dà le frasi alla proiezione, senza quelle con parole vietate |
| `api/db.php` | connessione al database |
| `api/config.php.example` | modello della configurazione |
| `schema.sql` | la tabella `parete_frasi` |

## 1. Sul sito (una volta sola)

1. Carica **tutta la cartella `parete/`** sull'hosting, per esempio come
   `tuodominio/parete/` oppure su un sottodominio tutto suo
   (`parete.tuodominio`). Non va dentro la cartella di mondo a rotoli.
2. Crea un database MySQL nuovo (consigliato, così è separato davvero) e
   importa `schema.sql` con phpMyAdmin.
3. Copia `api/config.php.example` in `api/config.php` e compila:
   - credenziali del database;
   - `parole_vietate`: le frasi che contengono una di queste parole non
     vengono proiettate. Il filtro ignora maiuscole, accenti e numeri al
     posto delle lettere, e una parola trova anche le varianti che iniziano
     così ("stronz" → stronzo, stronzate…). Si può cambiare anche durante la
     mostra: entro 5 minuti spariscono dalla parete anche le frasi già
     arrivate.
4. Prova da computer:
   - apri `tuodominio/parete/api/frasi.php`: deve comparire un testo che
     inizia con `{"frasi":`;
   - apri `tuodominio/parete/proiezione.html` in una finestra e
     `tuodominio/parete/` in un'altra (o dal telefono), scrivi una frase:
     entro 3 secondi compare.

Per provare l'animazione senza server: `proiezione.html?demo=1`.

## 2. Il Raspberry

Serve un Raspberry Pi 4 o 5 con Raspberry Pi OS **con desktop** (non la
versione Lite) e Chromium già installato (lo è di serie). Un Pi Zero è
troppo lento per le animazioni. Non è il Pi delle stampanti: non serve
nessun programma Python, solo il browser.

1. Collega il Pi al proiettore con l'HDMI e connettilo al wifi del posto.
2. Disattiva lo spegnimento dello schermo:
   `sudo raspi-config` → *Display Options* → *Screen Blanking* → **No**.
3. Crea il file di avvio automatico:

   ```bash
   mkdir -p ~/.config/autostart
   nano ~/.config/autostart/parete.desktop
   ```

   e incolla (cambia l'indirizzo con il tuo):

   ```ini
   [Desktop Entry]
   Type=Application
   Name=Parete
   Exec=sh -c 'sleep 8; chromium-browser --kiosk --noerrdialogs --disable-infobars --disable-session-crashed-bubble --incognito --check-for-update-interval=31536000 "https://TUODOMINIO/parete/proiezione.html"'
   ```

   (Su Raspberry Pi OS recenti il comando può chiamarsi `chromium` invece di
   `chromium-browser`: prova `which chromium chromium-browser`.)
4. Riavvia con `sudo reboot`: dopo pochi secondi la parete parte da sola a
   schermo intero.

Per uscire dalla modalità kiosk: `Alt+F4`. Con una tastiera collegata:
`N` passa alla frase successiva, `F` attiva/disattiva lo schermo intero.

## 3. Sul posto

- Il QR code deve puntare al **form** (`https://TUODOMINIO/parete/`), non
  alla pagina di proiezione.
- Il pallino rosso in basso pulsa quando il Pi è collegato al sito; se
  diventa grigio la rete è caduta. La parete continua comunque a far girare
  le frasi già ricevute e riprende da sola quando torna la rete.
- La riga in basso si cambia dall'indirizzo:
  `proiezione.html?scrivi=inquadra%20il%20QR%20e%20scrivi`.
- Se la lunghezza massima va cambiata, cambiala in due posti:
  `max_caratteri` in `api/config.php` e `MAX` (più `maxlength`) in
  `index.html`.
- Il nero proiettato non è mai nero davvero: abbassa le luci in sala e prova
  la leggibilità dalla distanza reale.
