# Note di Udienza - Guida all'installazione

## Descrizione

Note di Udienza è un'applicazione web per la redazione delle deduzioni difensive degli avvocati. Le note sono crittografate (AES-256-GCM), non richiedono registrazione e si cancellano automaticamente dopo 24 ore.

---

## Prerequisiti

- **Hosting web** con supporto PHP (hosting condiviso, VPS, dedicato)
- **PHP 8.0 o superiore** (testato con PHP 8.4)
- **MariaDB 10.x / MySQL 5.7+**
- **Estensioni PHP richieste:**
  - `mysqli` o `pdo_mysql` (connessione al database)
  - `openssl` (crittografia AES-256-GCM)
  - `mbstring` (gestione stringhe multibyte)
  - `json` (gestione JSON)
- **Accesso a phpMyAdmin** o altro strumento per gestire il database
- **File Manager o client FTP** per caricare i file sul server

> Queste estensioni sono normalmente già attive su tutti gli hosting condivisi.

---

## Procedura di installazione

### 1. Crea il database

Dal pannello di controllo del tuo hosting (cPanel, Plesk, etc.):

1. Vai alla sezione **Database MySQL**
2. Crea un nuovo database (es. `noteudienza`)
3. Crea un nuovo utente MySQL con una password sicura
4. Assegna l'utente al database con **tutti i privilegi**

Annota questi tre dati:
- Nome database
- Nome utente
- Password

### 2. Configura l'applicazione

Apri il file `config.php` con un editor di testo e inserisci i dati del tuo database:

```php
define('DB_HOST', 'localhost');          // Di solito 'localhost'
define('DB_NAME', 'il_tuo_database');    // Nome del database creato
define('DB_USER', 'il_tuo_utente');      // Nome utente creato
define('DB_PASS', 'la_tua_password');    // Password dell'utente
```

Modifica anche la chiave di crittografia con una stringa casuale di almeno 32 caratteri:

```php
define('ENCRYPTION_KEY', 'INSERISCI_QUI_UNA_STRINGA_CASUALE_LUNGA');
```

> **Importante:** una volta che l'applicazione è in uso, NON modificare più la ENCRYPTION_KEY, altrimenti tutte le note esistenti diventeranno illeggibili.

### 3. Carica i file sul server

Carica **tutto il contenuto** dello ZIP nella cartella pubblica del tuo sito o sottodominio.

**Metodo A - Upload ZIP (consigliato):**
1. Carica il file `.zip` tramite il File Manager
2. Seleziona il file ZIP
3. Clicca su "Estrai" (Extract)
4. Verifica che i file siano nella cartella corretta

**Metodo B - Upload file singoli:**
1. Crea le cartelle `api`, `includes`, `css`, `js` sul server
2. Carica i file PHP nella cartella principale
3. Carica i file nelle rispettive sottocartelle

La struttura finale deve essere:

```
/
├── .htaccess
├── config.php
├── index.php
├── nota.php
├── formule.php
├── install.php
├── api/
│   ├── notes.php
│   ├── chat.php
│   └── formulas.php
├── includes/
│   ├── db.php
│   ├── crypto.php
│   ├── helpers.php
│   └── qrcode.php
├── css/
│   └── style.css
└── js/
    └── app.js
```

### 4. Esegui l'installazione

Apri nel browser:

```
https://tuosito.it/install.php
```

Lo script creerà automaticamente:
- Le tabelle del database (`notes`, `note_history`, `chat_messages`, `formulas`)
- Le formule ricorrenti di default (8 formule per udienze civili)
- Un evento MySQL per la pulizia automatica delle note scadute

Verifica che tutti i messaggi siano verdi ("success").

### 5. Elimina il file di installazione

**Fondamentale per la sicurezza:** cancella `install.php` dal server dopo l'installazione.

### 6. Verifica il funzionamento

Apri `https://tuosito.it/` e:
1. Lascia vuoto il campo codice e clicca "Visualizza / Crea"
2. Scrivi qualcosa nell'editor e clicca "Salva modifiche"
3. Verifica che il QR Code funzioni
4. Verifica che la chat funzioni

---

## Struttura del database

| Tabella | Descrizione |
|---|---|
| `notes` | Note crittografate con hash del codice, scadenza, stato |
| `note_history` | Cronologia delle versioni di ogni nota |
| `chat_messages` | Messaggi chat crittografati associati alle note |
| `formulas` | Formule ricorrenti (non crittografate, condivise) |

---

## Funzionalità principali

- **Crittografia AES-256-GCM**: le note sono crittografate usando il codice nota come chiave
- **Auto-cancellazione**: dopo 24 ore dall'ultimo salvataggio
- **Estensione a 8 giorni**: inserendo `#set` nel testo della nota
- **Fusione note**: inserendo più codici separati da virgola nel campo di accesso
- **Incorporamento**: sintassi `#+codicenota#` per inserire il testo di un'altra nota
- **Chat riservata**: chat crittografata per ogni nota
- **Cronologia**: storico delle modifiche con possibilità di ripristino
- **QR Code**: generato lato server per condivisione rapida
- **Editor base e avanzato**: editor di testo semplice o con formattazione (Quill.js)
- **Formule ricorrenti**: testi predefiniti inseribili durante la redazione

---

## Personalizzazione

### Modificare il nome dell'applicazione

Cerca e sostituisci "Note di Udienza" e "Studio Legale Arcella" nei file `index.php`, `nota.php` e `formule.php`.

### Modificare i colori

Il colore principale è `#1e3a5f` (blu scuro). Cercalo nei tag `<style>` dei file PHP per modificarlo.

### Aggiungere formule ricorrenti

Dalla pagina "Formule" dell'applicazione oppure direttamente nel file `install.php` prima dell'installazione.

---

## Risoluzione problemi

| Problema | Soluzione |
|---|---|
| Errore connessione database | Verifica i dati in `config.php` (host, nome DB, utente, password) |
| Pagina bianca | Abilita temporaneamente gli errori: in `config.php` cambia `display_errors` a `1` e `error_reporting` a `E_ALL` |
| QR Code non funziona | Il server deve poter effettuare richieste HTTP esterne (`allow_url_fopen = On` in php.ini) |
| Note non si cancellano automaticamente | Verifica che gli eventi MySQL siano abilitati (`event_scheduler = ON` in my.cnf). In alternativa, la pulizia avviene comunque ad ogni richiesta API |
| CSS non si applica | Gli stili sono inline nei file PHP, non dipendono dal file CSS esterno |

---

## Sicurezza

- Il file `config.php` è protetto dall'accesso diretto tramite `.htaccess`
- La cartella `includes/` è protetta dall'accesso diretto
- Le note sono crittografate AES-256-GCM: senza il codice non sono leggibili
- Il sistema non registra il codice in chiaro, solo il suo hash SHA-256
- Nessun dato personale viene raccolto (privacy by design)
- Si consiglia di usare HTTPS (certificato SSL)

---

## Requisiti minimi hosting

| Risorsa | Minimo |
|---|---|
| PHP | 8.0+ |
| MySQL/MariaDB | 5.7+ / 10.x+ |
| Spazio disco | 10 MB (applicazione) + spazio per i dati |
| RAM | 128 MB PHP memory_limit |
