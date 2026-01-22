# Live-Polling Survey-Webtool

Ein kleines Survey-Webtool für Live-Polling in Präsentationen, das es ermöglicht, Umfragen zu erstellen, zu verwalten und in Echtzeit die Ergebnisse zu verfolgen.

## Features

- 📊 **Umfrage-Verwaltung**: Erstellen, bearbeiten und löschen von Umfragen
- 📱 **Mobile-optimiert**: Responsive Antwortseiten für Smartphones
- ⚡ **Echtzeit-Updates**: Live View mit Server-Sent Events
- 🔒 **Vote Protection**: Cookie-basierter Schutz vor Mehrfachvotes
- 📁 **Dateibasiert**: Keine Datenbank erforderlich
- 🇩🇪 **Deutsche UI**: Vollständig deutsche Benutzeroberfläche
- 🎯 **QR-Codes**: Einfacher Zugang für Teilnehmer

## Schnellstart

### Voraussetzungen
- PHP 8.0 oder höher
- Composer

### Installation

1. **Repository klonen**
   ```bash
   git clone <repository-url> live-polling-survey
   cd live-polling-survey
   ```

2. **Dependencies installieren**
   ```bash
   composer install
   ```

3. **Admin-Key konfigurieren**
   ```bash
   # In config/.env den ADMIN_KEY anpassen
   nano config/.env
   ```

4. **Server starten**
   ```bash
   composer run serve
   # oder: php -S localhost:8000 -t public/
   ```

5. **Admin-Bereich öffnen**
   ```
   http://localhost:8000/?key=demo_admin_key_123
   ```

## Projektstruktur

```
live-polling-survey/
├── public/                     # Web-Root (Single Entry Point)
│   ├── index.php              # Front Controller
│   └── assets/                # CSS/JS Assets
├── src/                       # Application Logic
│   ├── Controllers/           # MVC Controllers
│   ├── Services/              # Business Logic
│   ├── Models/                # Data Models
│   └── Utils/                 # Utilities
├── data/                      # File-based Storage
│   ├── surveys/               # Survey Data
│   └── voters/                # Vote Protection
├── config/                    # Configuration
│   ├── config.php            # App Config
│   └── .env                  # Environment Variables
└── docs/                     # Documentation
```

## Architektur

- **Front Controller Pattern**: Alle Routen über `public/index.php`
- **Dateibasierte Persistierung**: JSON-Dateien statt Datenbank
- **Atomic File Operations**: Robustes File-Locking für Concurrency
- **Server-Sent Events**: Echtzeit-Updates ohne WebSockets
- **Cookie-basierte Vote Protection**: Schutz vor Mehrfachvotes

## Routen

### Admin-Bereich (Auth erforderlich)
- `/?route=surveys` - Umfrage-Liste
- `/?route=survey/create` - Neue Umfrage
- `/?route=survey/{id}/edit` - Umfrage bearbeiten
- `/?route=survey/{id}/results` - Ergebnisse
- `/?route=survey/{id}/live` - Live View

### Public-Bereich
- `/?route=answer&token={publicToken}` - Antwortseite
- `/?route=vote&token={publicToken}` - Vote absenden
- `/?route=sse&survey={surveyId}` - Server-Sent Events

## Entwicklungsstatus

✅ **Task 1**: Projektstruktur und Grundkonfiguration eingerichtet
- Ordnerstruktur gemäß Design erstellt
- Single Entry Point implementiert (`public/index.php`)
- Composer für Autoloading konfiguriert
- Grundlegende Konfigurationsdateien erstellt
- Deutsche Fehlermeldungen definiert

🔄 **Nächste Tasks**: Core Models und Services implementieren

## Dokumentation

- [Setup-Anleitung](docs/setup.md)
- [API-Dokumentation](docs/api.md)
- [Erweiterungs-Guide](docs/extension.md)

## Technologie-Stack

- **Backend**: PHP 8.0+ (Plain PHP, kein Framework)
- **Frontend**: HTML/CSS/Vanilla JavaScript
- **Persistierung**: JSON-Dateien
- **Echtzeit**: Server-Sent Events
- **Charts**: Chart.js (geplant)
- **QR-Codes**: JavaScript Library (geplant)

## Sicherheit

- Admin-Bereich durch Cookie-basierte Authentifizierung geschützt
- Vote Protection durch SHA256-Token-Hashing
- XSS-Schutz durch Output-Escaping
- File-Locking für Concurrency-Safety

## Lizenz

MIT License

---

**Status**: ✅ Grundstruktur implementiert - Ready for Development