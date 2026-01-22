# Live-Polling Survey Tool - API-Dokumentation

## Übersicht

Das Live-Polling Survey Tool verwendet einen Single Entry Point (Front Controller) Pattern. Alle Requests werden über `public/index.php` geroutet und basierend auf dem `route`-Parameter verarbeitet.

## Basis-URL

```
http://ihre-domain.com/
```

## Authentifizierung

### Admin-Routen
Admin-Routen erfordern einen gültigen Admin-Key, der über folgende Methoden übermittelt werden kann:

1. **Query-Parameter**: `?key=ihr-admin-key`
2. **Cookie**: `admin_key=ihr-admin-key` (HttpOnly)
3. **Header**: `X-Admin-Key: ihr-admin-key`

### Public-Routen
Public-Routen (Antwortseiten, SSE) erfordern keine Authentifizierung.

## Admin-API

### Umfrage-Liste anzeigen

```http
GET /?route=surveys
```

**Authentifizierung**: Admin-Key erforderlich

**Response**: HTML-Seite mit Umfrage-Liste

**Parameter**: Keine

---

### Neue Umfrage erstellen (Formular)

```http
GET /?route=survey/create
```

**Authentifizierung**: Admin-Key erforderlich

**Response**: HTML-Formular für neue Umfrage

---

### Neue Umfrage speichern

```http
POST /?route=survey/save
```

**Authentifizierung**: Admin-Key erforderlich

**Content-Type**: `application/x-www-form-urlencoded`

**Parameter**:
```
question: string (erforderlich) - Die Umfragefrage
option_1: string (erforderlich) - Erste Antwortoption
option_2: string (erforderlich) - Zweite Antwortoption
option_3: string (optional) - Dritte Antwortoption
...
option_10: string (optional) - Zehnte Antwortoption
```

**Response**: 
- Bei Erfolg: Redirect zu `/?route=surveys&success=created`
- Bei Fehler: HTML-Formular mit Fehlermeldungen

**Validierung**:
- Frage darf nicht leer sein
- Mindestens 1, maximal 10 Antwortoptionen
- Leere Optionen werden automatisch entfernt

---

### Umfrage bearbeiten (Formular)

```http
GET /?route=survey/edit&id={survey_id}
```

**Authentifizierung**: Admin-Key erforderlich

**Parameter**:
- `id`: Survey-ID (erforderlich)

**Response**: HTML-Formular mit vorausgefüllten Daten

---

### Umfrage aktualisieren

```http
POST /?route=survey/edit&id={survey_id}
```

**Authentifizierung**: Admin-Key erforderlich

**Parameter**: Wie bei `survey/save`

**Response**:
- Bei Erfolg: Redirect zu `/?route=surveys&success=updated`
- Bei Fehler: HTML-Formular mit Fehlermeldungen

**Besonderheit**: Änderung der Antwortoptionen setzt alle Votes zurück

---

### Umfrage löschen (Bestätigung)

```http
GET /?route=survey/delete&id={survey_id}
```

**Authentifizierung**: Admin-Key erforderlich

**Parameter**:
- `id`: Survey-ID (erforderlich)

**Response**: HTML-Bestätigungsseite

---

### Umfrage löschen (Ausführung)

```http
POST /?route=survey/delete&id={survey_id}
```

**Authentifizierung**: Admin-Key erforderlich

**Parameter**:
- `id`: Survey-ID (erforderlich)
- `confirm_text`: "LÖSCHEN" (erforderlich für Bestätigung)

**Response**:
- Bei Erfolg: Redirect zu `/?route=surveys&success=deleted`
- Bei Fehler: HTML-Fehlerseite

---

### Umfrage-Ergebnisse anzeigen

```http
GET /?route=survey/results&id={survey_id}
```

**Authentifizierung**: Admin-Key erforderlich

**Parameter**:
- `id`: Survey-ID (erforderlich)

**Response**: HTML-Seite mit Ergebnistabelle und Statistiken

---

### Live View anzeigen

```http
GET /?route=survey/live&id={survey_id}
```

**Authentifizierung**: Admin-Key erforderlich

**Parameter**:
- `id`: Survey-ID (erforderlich)

**Response**: HTML-Seite mit QR-Code und Live-Chart

## Public-API

### Antwortseite anzeigen

```http
GET /?route=answer&token={public_token}
```

**Authentifizierung**: Keine (Public Token erforderlich)

**Parameter**:
- `token`: Public Token der Umfrage (erforderlich)

**Response**: 
- Bei gültigem Token: HTML-Antwortseite
- Bei bereits abgestimmt: "Already Voted"-Seite
- Bei ungültigem Token: Fehlerseite

---

### Vote abgeben

```http
POST /?route=vote&token={public_token}
```

**Authentifizierung**: Keine (Public Token erforderlich)

**Content-Type**: `application/x-www-form-urlencoded`

**Parameter**:
- `token`: Public Token der Umfrage (erforderlich)
- `option`: Option-Index (0-basiert, erforderlich)

**Response**:
- Bei Erfolg: Redirect zu `/?route=thanks`
- Bei bereits abgestimmt: "Already Voted"-Seite
- Bei Fehler: Fehlerseite

**Vote Protection**: Cookie-basiert mit `vote_token`

---

### Danke-Seite

```http
GET /?route=thanks
```

**Authentifizierung**: Keine

**Response**: HTML-Danke-Seite mit Konfetti-Animation

---

### Server-Sent Events (SSE)

```http
GET /?route=sse&survey={survey_id}&lastVersion={version}
```

**Authentifizierung**: Keine

**Content-Type**: `text/event-stream`

**Parameter**:
- `survey`: Survey-ID (erforderlich)
- `lastVersion`: Letzte bekannte Version (optional, default: 0)

**Response**: SSE-Stream mit Live-Updates

**Event-Typen**:
```javascript
// Daten-Update
{
  "type": "update",
  "version": 42,
  "optionCounts": [5, 3, 7, 2],
  "totalVotes": 17,
  "timestamp": 1640995200
}

// Heartbeat (Keep-Alive)
{
  "type": "heartbeat",
  "timestamp": 1640995200
}

// Fehler
{
  "type": "error",
  "message": "Server error occurred",
  "timestamp": 1640995200
}
```

## Datenformate

### Survey-Konfiguration (config.json)

```json
{
  "id": "survey_abc123",
  "question": "Welche Programmiersprache bevorzugen Sie?",
  "options": [
    "PHP",
    "JavaScript", 
    "Python",
    "Java"
  ],
  "publicToken": "a7b9c2d4e5f6g8h9",
  "createdAt": "2024-01-15T10:30:00+00:00",
  "updatedAt": "2024-01-15T10:30:00+00:00"
}
```

### Vote-Audit-File (vote_xyz.json)

```json
{
  "id": "vote_xyz789",
  "surveyId": "survey_abc123",
  "optionIndex": 1,
  "voteToken": "vote_token_def456",
  "timestamp": "2024-01-15T10:35:00+00:00",
  "ipHash": "sha256_hash_of_ip_address"
}
```

### Vote-Counts-Cache (counts.json)

```json
{
  "version": 42,
  "totalVotes": 15,
  "optionCounts": [5, 3, 4, 3],
  "lastUpdated": "2024-01-15T10:45:00+00:00"
}
```

### Vote-Protection (voters/survey_id.json)

```json
{
  "votedTokens": [
    "a665a45920422f9d417e4867efdc4fb8a04a1f3fff1fa07e998e86f7f7a27ae3",
    "b3a8e0e1f9ab1bfe3a36f231f676f78bb30a519d2b21e6c530c0eee8ebb4a5d0"
  ],
  "lastUpdated": "2024-01-15T10:45:00+00:00"
}
```

## Ordnerstruktur

```
data/
├── surveys/
│   └── survey_abc123/
│       ├── config.json          # Survey-Konfiguration
│       ├── counts.json          # Cached Vote-Counts
│       └── votes/
│           ├── vote_xyz789.json # Individual Vote Files
│           └── vote_def456.json
└── voters/
    └── survey_abc123.json      # Vote Protection Tokens
```

## Fehlerbehandlung

### HTTP-Status-Codes

- `200 OK`: Erfolgreiche Anfrage
- `400 Bad Request`: Ungültige Parameter oder Validierungsfehler
- `403 Forbidden`: Admin-Authentifizierung fehlgeschlagen
- `404 Not Found`: Umfrage oder Route nicht gefunden
- `500 Internal Server Error`: Server-Fehler

### Fehlermeldungen

Alle Fehlermeldungen sind auf Deutsch und werden in der `ERROR_MESSAGES`-Konstante definiert:

```php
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
```

## Rate Limiting

Aktuell ist kein Rate Limiting implementiert. Für Produktionsumgebungen wird empfohlen:

- Webserver-basiertes Rate Limiting (Nginx `limit_req`, Apache `mod_evasive`)
- IP-basierte Beschränkungen für Vote-Submission
- SSE-Verbindungslimits

## Sicherheitsmaßnahmen

### Implementiert

1. **XSS-Schutz**: Alle Ausgaben werden mit `htmlspecialchars()` escaped
2. **Admin-Authentifizierung**: Cookie-basiert mit HttpOnly-Flag
3. **Vote Protection**: SHA256-gehashte Tokens gegen Mehrfachvotes
4. **File Locking**: Atomare Schreiboperationen mit Retry-Mechanismus
5. **Input Validation**: Umfassende Validierung aller Eingaben

### Empfohlene Ergänzungen

1. **CSRF-Schutz**: Token-basierte CSRF-Protection für Admin-Forms
2. **HTTPS**: SSL/TLS-Verschlüsselung für Produktionsumgebung
3. **Content Security Policy**: CSP-Header für zusätzlichen XSS-Schutz
4. **Rate Limiting**: Schutz vor Spam und DoS-Attacken

## Performance-Optimierung

### Dateibasierte Optimierungen

1. **Cached Counts**: Vote-Ergebnisse werden gecacht (`counts.json`)
2. **Atomic Operations**: Minimale Lock-Zeiten durch atomare Schreibvorgänge
3. **No-Op Support**: Vermeidung unnötiger Schreibvorgänge

### SSE-Optimierungen

1. **Version-basierte Updates**: Nur bei Änderungen werden Daten gesendet
2. **Heartbeat**: Keep-Alive ohne Datenübertragung
3. **Connection Management**: Automatische Wiederverbindung bei Fehlern

### Webserver-Optimierungen

1. **Static Asset Caching**: Lange Cache-Zeiten für CSS/JS/Images
2. **Gzip-Kompression**: Reduzierte Übertragungsgrößen
3. **SSE-spezifische Konfiguration**: Keine Pufferung für Event-Streams

## Monitoring & Debugging

### Log-Dateien

- **PHP-Errors**: Standard PHP Error Log
- **Webserver-Logs**: Access/Error Logs von Apache/Nginx
- **Application-Logs**: Debug-Ausgaben bei aktiviertem `APP_DEBUG`

### Metriken

Empfohlene Monitoring-Punkte:

- Anzahl aktiver Umfragen
- Vote-Submission-Rate
- SSE-Verbindungen
- Dateisystem-Nutzung (`data/`-Verzeichnis)
- Response-Zeiten

### Debug-Modus

```php
// In config/config.php
define('APP_DEBUG', true);
```

**Wichtig**: Nur in Entwicklungsumgebung aktivieren!

## Erweiterungsmöglichkeiten

### API-Erweiterungen

1. **JSON-API**: RESTful API für externe Integrationen
2. **Webhooks**: Benachrichtigungen bei neuen Votes
3. **Export-Funktionen**: CSV/JSON-Export von Ergebnissen
4. **Bulk-Operations**: Mehrere Umfragen gleichzeitig verwalten

### Funktionale Erweiterungen

1. **Multi-User**: Benutzer-basierte Umfrage-Verwaltung
2. **Kategorien**: Umfragen in Kategorien organisieren
3. **Zeitsteuerung**: Automatisches Öffnen/Schließen von Umfragen
4. **Erweiterte Statistiken**: Zeitbasierte Auswertungen

## Beispiel-Integration

### JavaScript-Client für SSE

```javascript
const eventSource = new EventSource('/?route=sse&survey=survey_123');

eventSource.onmessage = function(event) {
    const data = JSON.parse(event.data);
    
    if (data.type === 'update') {
        updateChart(data.optionCounts, data.totalVotes);
    }
};

eventSource.onerror = function(event) {
    console.error('SSE connection error:', event);
    // Implement reconnection logic
};
```

### Vote-Submission mit Fetch

```javascript
async function submitVote(token, optionIndex) {
    const formData = new FormData();
    formData.append('option', optionIndex);
    
    try {
        const response = await fetch(`/?route=vote&token=${token}`, {
            method: 'POST',
            body: formData
        });
        
        if (response.redirected) {
            window.location.href = response.url;
        }
    } catch (error) {
        console.error('Vote submission failed:', error);
    }
}
```

## Versionierung

Das API folgt semantischer Versionierung:

- **Major**: Breaking Changes in der API
- **Minor**: Neue Features, rückwärtskompatibel
- **Patch**: Bugfixes, rückwärtskompatibel

Aktuelle Version: `1.0.0`

## Support

Bei API-Fragen oder -Problemen:

1. Prüfen Sie diese Dokumentation
2. Testen Sie mit Browser-Entwicklertools
3. Kontrollieren Sie Server-Logs
4. Erstellen Sie ein Issue im Repository