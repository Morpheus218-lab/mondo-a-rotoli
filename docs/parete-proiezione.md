# Parete: le frasi proiettate live

Il pubblico scrive dal form del sito (lo stesso della stampante) e la frase
compare sulla parete, una alla volta, con un'animazione tra una frase e
l'altra. Le frasi nuove passano davanti a tutto (con la scritta "NUOVA" in
rosso); quando non arriva niente, la parete fa girare quelle già ricevute.

```
telefono → form (index.html) → message.php → database
                                               ↓
proiettore ← Raspberry (Chromium a schermo intero) ← proiezione.html ← parete.php
```

La stampante può restare accesa o no: la parete legge tutte le frasi
arrivate, anche quelle non stampate.

## 1. Sul sito (una volta sola)

1. Carica `hosting/api/parete.php` nella stessa cartella `api/` delle altre
   pagine PHP.
2. Carica `frontend/proiezione.html` accanto a `index.html`.
3. In `config.php` sul server aggiungi la lista delle parole da non
   proiettare (vedi `config.php.example`):

   ```php
   'parete_parole_vietate' => ['parola1', 'parola2'],
   ```

   Una frase che ne contiene una non viene mai proiettata. Il filtro ignora
   maiuscole, accenti e numeri al posto delle lettere, e una parola trova
   anche le varianti che iniziano così ("stronz" → stronzo, stronzate…).
4. Prova da computer: apri `https://TUO-DOMINIO/proiezione.html`, poi scrivi
   una frase dal form. Entro 3 secondi deve comparire.

Per provare l'animazione senza server: `proiezione.html?demo=1`.

## 2. Il Raspberry

Serve un Raspberry Pi 4 o 5 con Raspberry Pi OS **con desktop** (non la
versione Lite) e Chromium già installato (lo è di serie). Un Pi Zero è
troppo lento per le animazioni.

1. Collega il Pi al proiettore con l'HDMI e connettilo al wifi del posto.
2. Disattiva lo spegnimento dello schermo:
   `sudo raspi-config` → *Display Options* → *Screen Blanking* → **No**.
3. Crea il file di avvio automatico (cambia l'indirizzo con il tuo dominio):

   ```bash
   mkdir -p ~/.config/autostart
   nano ~/.config/autostart/parete.desktop
   ```

   e incolla:

   ```ini
   [Desktop Entry]
   Type=Application
   Name=Parete
   Exec=sh -c 'sleep 8; chromium-browser --kiosk --noerrdialogs --disable-infobars --disable-session-crashed-bubble --incognito --check-for-update-interval=31536000 "https://TUO-DOMINIO/proiezione.html"'
   ```

   (Su Raspberry Pi OS recenti il comando può chiamarsi `chromium` invece di
   `chromium-browser`: prova `which chromium chromium-browser`.)
4. Riavvia con `sudo reboot`: dopo pochi secondi la parete parte da sola a
   schermo intero.

Per uscire dalla modalità kiosk: `Alt+F4`. Con una tastiera collegata:
`N` passa alla frase successiva, `F` attiva/disattiva lo schermo intero.

## 3. Sul posto

- Stampa un QR code che punti al **form** (`https://TUO-DOMINIO/`), non alla
  pagina di proiezione.
- Il pallino rosso in basso pulsa quando il Pi è collegato al sito; se
  diventa grigio la rete è caduta. La parete continua comunque a far girare
  le frasi già ricevute e riprende da sola quando torna la rete.
- Il testo in basso si cambia dall'indirizzo:
  `proiezione.html?scrivi=inquadra%20il%20QR%20e%20scrivi`.
- Solo le frasi di un'origine: `proiezione.html?origine=mondoarotoli`.
- Il nero proiettato non è mai nero davvero: abbassa le luci in sala e prova
  la leggibilità dalla distanza reale.
