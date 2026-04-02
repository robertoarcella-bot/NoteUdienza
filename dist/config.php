<?php
/**
 * Configurazione Note di Udienza
 * ================================
 * Compila i campi qui sotto con i dati del tuo hosting.
 * Consulta INSTALLAZIONE.md per le istruzioni dettagliate.
 */

// --- CONFIGURAZIONE DATABASE ---
// Inserisci i dati del database MySQL/MariaDB creato sul tuo hosting
define('DB_HOST', 'localhost');       // Host del database (di solito 'localhost')
define('DB_NAME', '');               // Nome del database
define('DB_USER', '');               // Nome utente del database
define('DB_PASS', '');               // Password del database
define('DB_CHARSET', 'utf8mb4');     // Non modificare

// --- CHIAVE DI CRITTOGRAFIA ---
// IMPORTANTE: inserisci una stringa casuale di almeno 32 caratteri.
// NON modificarla dopo che l'applicazione e' in uso!
// Esempio: 'xK9mP2vL5wQ8jF3hT6nR4bY7cU0eA1d'
define('ENCRYPTION_KEY', '');

// --- IMPOSTAZIONI ---
date_default_timezone_set('Europe/Rome');

// Durata note in ore (default: 24)
define('NOTE_EXPIRY_HOURS', 24);

// Durata estesa con comando #set in giorni (default: 8)
define('NOTE_EXTENDED_DAYS', 8);

// Non mostrare errori in produzione (cambia a 1 per il debug)
ini_set('display_errors', 0);
error_reporting(0);
