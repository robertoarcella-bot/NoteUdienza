<?php
/**
 * Configurazione Note di Udienza
 * Modifica i parametri qui sotto con i dati del tuo hosting Netsons.
 */

define('DB_HOST', 'localhost');
define('DB_NAME', 'xmbjmtmv_noteudienza');
define('DB_USER', 'xmbjmtmv_robertoarcella1');
define('DB_PASS', 'Tvlgal,ccllz1!');
define('DB_CHARSET', 'utf8mb4');

// Chiave segreta per la crittografia
define('ENCRYPTION_KEY', 'N0t3Ud13nz4_X9kP2mR7vL5wQ8jF3hT6');

// Fuso orario
date_default_timezone_set('Europe/Rome');

// Durata note in ore
define('NOTE_EXPIRY_HOURS', 24);
define('NOTE_EXTENDED_DAYS', 8);

// Non mostrare errori in produzione
ini_set('display_errors', 0);
error_reporting(0);
