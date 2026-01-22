<?php

/**
 * Live-Polling Survey Tool - Konfiguration
 */

// Debug-Modus (für Entwicklung)
define('APP_DEBUG', true);

// Admin-Key aus Umgebungsvariable oder .env Datei
$adminKey = $_ENV['ADMIN_KEY'] ?? null;

// Fallback: .env Datei laden
if (!$adminKey && file_exists(__DIR__ . '/.env')) {
    $envContent = file_get_contents(__DIR__ . '/.env');
    if (preg_match('/ADMIN_KEY=(.+)/', $envContent, $matches)) {
        $adminKey = trim($matches[1]);
    }
}

// Standard Admin-Key für Entwicklung (NICHT für Produktion verwenden!)
if (!$adminKey) {
    $adminKey = 'demo-admin-key-123';
}

define('ADMIN_KEY', $adminKey);

// Datenverzeichnis
define('DATA_DIR', __DIR__ . '/../data');

// Sicherstellen, dass Datenverzeichnisse existieren
if (!is_dir(DATA_DIR)) {
    mkdir(DATA_DIR, 0755, true);
}
if (!is_dir(DATA_DIR . '/surveys')) {
    mkdir(DATA_DIR . '/surveys', 0755, true);
}
if (!is_dir(DATA_DIR . '/voters')) {
    mkdir(DATA_DIR . '/voters', 0755, true);
}

// Zeitzone setzen
date_default_timezone_set('Europe/Berlin');

// Deutsche Fehlermeldungen
const ERROR_MESSAGES = [
    'survey_not_found' => 'Umfrage nicht gefunden.',
    'invalid_option' => 'Ungültige Antwortoption.',
    'already_voted' => 'Sie haben bereits an dieser Umfrage teilgenommen.',
    'vote_failed' => 'Fehler beim Speichern der Stimme.',
    'admin_access_denied' => 'Admin-Zugriff verweigert.',
    'invalid_token' => 'Ungültiger Token.',
    'file_error' => 'Dateisystem-Fehler.',
    'validation_error' => 'Validierungsfehler.',
];