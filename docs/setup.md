# Live-Polling Survey Tool - Setup & Installation

## Übersicht

Das Live-Polling Survey Tool ist eine dateibasierte PHP-Anwendung für interaktive Umfragen während Präsentationen. Es bietet Echtzeit-Updates über Server-Sent Events und eine mobile-optimierte Benutzeroberfläche.

## Systemanforderungen

### Minimum
- **PHP**: 8.1 oder höher
- **Webserver**: Apache, Nginx oder PHP Built-in Server
- **Speicher**: 128 MB RAM
- **Festplatte**: 50 MB freier Speicherplatz

### Empfohlen
- **PHP**: 8.2 oder höher mit OPcache
- **Webserver**: Nginx mit PHP-FPM
- **Speicher**: 256 MB RAM
- **Festplatte**: 500 MB freier Speicherplatz (für viele Umfragen)

### PHP-Erweiterungen
- `json` (normalerweise standardmäßig aktiviert)
- `fileinfo` (für MIME-Type-Erkennung)
- `mbstring` (für Unicode-Unterstützung)

## Installation

### 1. Dateien herunterladen

```bash
# Repository klonen oder ZIP-Datei entpacken
git clone <repository-url> live-polling-survey
cd live-polling-survey
```

### 2. Composer-Abhängigkeiten installieren

```bash
# Composer installieren (falls nicht vorhanden)
curl -sS https://getcomposer.org/installer | php
php composer.phar install

# Oder mit global installiertem Composer
composer install
```

### 3. Verzeichnisberechtigungen setzen

```bash
# Datenverzeichnis beschreibbar machen
chmod 755 data/
chmod 755 data/surveys/
chmod 755 data/voters/

# Für Apache/Nginx: Webserver-Benutzer als Eigentümer setzen
chown -R www-data:www-data data/
```

### 4. Admin-Key konfigurieren

#### Option A: Umgebungsvariable (empfohlen)
```bash
export ADMIN_KEY="ihr-sicherer-admin-key-hier"
```

#### Option B: .env-Datei
```bash
# .env-Datei im config/ Verzeichnis erstellen
cp config/.env.example config/.env
nano config/.env
```

Inhalt der `.env`-Datei:
```
ADMIN_KEY=ihr-sicherer-admin-key-hier
```

**Wichtig**: Verwenden Sie einen starken, zufälligen Admin-Key für Produktionsumgebungen!

## Deployment-Optionen

### Option 1: PHP Built-in Server (Entwicklung/Demo)

```bash
# Server starten
php -S localhost:8000 -t public/

# Zugriff über Browser
http://localhost:8000/?key=ihr-admin-key
```

**Vorteile**: Einfach, keine Webserver-Konfiguration nötig
**Nachteile**: Nur für Entwicklung/Demo, nicht für Produktion

### Option 2: Apache

#### Virtual Host Konfiguration
```apache
<VirtualHost *:80>
    ServerName survey.example.com
    DocumentRoot /path/to/live-polling-survey/public
    
    <Directory /path/to/live-polling-survey/public>
        AllowOverride All
        Require all granted
    </Directory>
    
    # SSE-Unterstützung
    <Location "/">
        Header always set X-Accel-Buffering "no"
        Header always set Cache-Control "no-cache"
    </Location>
    
    ErrorLog ${APACHE_LOG_DIR}/survey_error.log
    CustomLog ${APACHE_LOG_DIR}/survey_access.log combined
</VirtualHost>
```

#### .htaccess (bereits enthalten)
```apache
RewriteEngine On
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule ^(.*)$ index.php [QSA,L]

# SSE Headers
<FilesMatch "\.php$">
    Header always set X-Accel-Buffering "no"
    Header always set Cache-Control "no-cache"
</FilesMatch>
```

### Option 3: Nginx (empfohlen für Produktion)

```nginx
server {
    listen 80;
    server_name survey.example.com;
    root /path/to/live-polling-survey/public;
    index index.php;
    
    # Gzip-Kompression
    gzip on;
    gzip_types text/css application/javascript application/json;
    
    # Static Assets Caching
    location ~* \.(css|js|png|jpg|jpeg|gif|ico|svg)$ {
        expires 1y;
        add_header Cache-Control "public, immutable";
    }
    
    # SSE-Route (keine Pufferung)
    location ~ ^/\?route=sse {
        try_files $uri /index.php?$query_string;
        
        # SSE-spezifische Headers
        add_header X-Accel-Buffering no;
        add_header Cache-Control no-cache;
        proxy_buffering off;
        
        # PHP-FPM
        fastcgi_pass unix:/var/run/php/php8.2-fpm.sock;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
        
        # SSE-spezifische FastCGI-Parameter
        fastcgi_buffering off;
        fastcgi_cache off;
    }
    
    # Alle anderen PHP-Requests
    location ~ \.php$ {
        try_files $uri =404;
        fastcgi_pass unix:/var/run/php/php8.2-fpm.sock;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
    }
    
    # Front Controller
    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }
    
    # Sicherheit: Zugriff auf sensible Dateien verhindern
    location ~ /\.(env|git) {
        deny all;
    }
    
    location ~ /(config|data|docs|tests|vendor) {
        deny all;
    }
}
```

## Konfiguration

### PHP-Konfiguration (php.ini)

```ini
# Für bessere Performance
opcache.enable=1
opcache.memory_consumption=128
opcache.max_accelerated_files=4000

# Für SSE-Unterstützung
output_buffering=Off
zlib.output_compression=Off

# Sicherheit
expose_php=Off
display_errors=Off
log_errors=On

# Datei-Uploads (falls später benötigt)
upload_max_filesize=10M
post_max_size=10M

# Session-Konfiguration
session.cookie_httponly=1
session.cookie_secure=1  # Nur bei HTTPS
session.use_strict_mode=1
```

### Webserver-spezifische Optimierungen

#### Apache
```apache
# mod_deflate für Kompression
LoadModule deflate_module modules/mod_deflate.so
<Location />
    SetOutputFilter DEFLATE
    SetEnvIfNoCase Request_URI \
        \.(?:gif|jpe?g|png)$ no-gzip dont-vary
    SetEnvIfNoCase Request_URI \
        \.(?:exe|t?gz|zip|bz2|sit|rar)$ no-gzip dont-vary
</Location>
```

#### Nginx
```nginx
# Worker-Prozesse optimieren
worker_processes auto;
worker_connections 1024;

# Keepalive für bessere Performance
keepalive_timeout 65;
keepalive_requests 100;
```

## Erste Schritte

### 1. Admin-Zugang testen

```bash
# Browser öffnen und Admin-Key anhängen
http://ihre-domain.com/?key=ihr-admin-key
```

### 2. Erste Umfrage erstellen

1. Klicken Sie auf "Neue Umfrage erstellen"
2. Geben Sie eine Frage ein
3. Fügen Sie 2-10 Antwortoptionen hinzu
4. Klicken Sie auf "Umfrage erstellen"

### 3. Live-Polling testen

1. Klicken Sie auf "Live View" bei Ihrer Umfrage
2. Scannen Sie den QR-Code mit einem Mobilgerät
3. Geben Sie eine Stimme ab
4. Beobachten Sie die Echtzeit-Updates

## Fehlerbehebung

### Häufige Probleme

#### "Admin-Zugriff verweigert"
- **Ursache**: Falscher oder fehlender Admin-Key
- **Lösung**: Prüfen Sie die .env-Datei oder Umgebungsvariable

#### "Datei kann nicht geschrieben werden"
- **Ursache**: Fehlende Schreibberechtigungen
- **Lösung**: `chmod 755 data/` und Eigentümer prüfen

#### "SSE-Verbindung bricht ab"
- **Ursache**: Webserver puffert SSE-Responses
- **Lösung**: Nginx/Apache-Konfiguration für SSE anpassen

#### "Votes werden nicht gespeichert"
- **Ursache**: PHP-Fehler oder Dateisystem-Problem
- **Lösung**: PHP-Error-Log prüfen, Verzeichnisberechtigungen kontrollieren

### Debug-Modus aktivieren

```php
// In config/config.php
define('APP_DEBUG', true);
```

**Wichtig**: Debug-Modus nur in Entwicklungsumgebung aktivieren!

### Log-Dateien

```bash
# PHP-Error-Log (Speicherort variiert)
tail -f /var/log/php_errors.log

# Apache-Error-Log
tail -f /var/log/apache2/error.log

# Nginx-Error-Log
tail -f /var/log/nginx/error.log
```

## Performance-Optimierung

### Für viele gleichzeitige Benutzer

1. **PHP-FPM konfigurieren**:
```ini
pm = dynamic
pm.max_children = 50
pm.start_servers = 5
pm.min_spare_servers = 5
pm.max_spare_servers = 35
```

2. **Nginx Worker erhöhen**:
```nginx
worker_processes 4;
worker_connections 2048;
```

3. **OPcache optimieren**:
```ini
opcache.memory_consumption=256
opcache.max_accelerated_files=8000
opcache.validate_timestamps=0  # Nur in Produktion
```

### Für große Umfragen (>1000 Votes)

- Regelmäßige Bereinigung alter Umfragen
- Monitoring der `data/`-Verzeichnisgröße
- Backup-Strategie für wichtige Umfragen

## Sicherheit

### Produktions-Checkliste

- [ ] Starken Admin-Key verwenden (min. 32 Zeichen)
- [ ] HTTPS aktivieren
- [ ] PHP-Debug-Modus deaktivieren
- [ ] Webserver-Zugriff auf `/config`, `/data`, `/vendor` blockieren
- [ ] Regelmäßige Updates von PHP und Webserver
- [ ] Firewall-Regeln konfigurieren
- [ ] Backup-Strategie implementieren

### Admin-Key Sicherheit

```bash
# Starken Admin-Key generieren
openssl rand -base64 32

# Oder mit PHP
php -r "echo bin2hex(random_bytes(32));"
```

## Backup & Wartung

### Backup erstellen

```bash
# Komplettes Backup
tar -czf survey-backup-$(date +%Y%m%d).tar.gz \
    data/ config/.env public/assets/

# Nur Umfrage-Daten
tar -czf survey-data-$(date +%Y%m%d).tar.gz data/
```

### Automatisches Backup (Cron)

```bash
# Crontab bearbeiten
crontab -e

# Tägliches Backup um 2:00 Uhr
0 2 * * * /path/to/backup-script.sh
```

### Alte Umfragen bereinigen

```bash
# Umfragen älter als 30 Tage löschen (Beispiel-Script)
find data/surveys/ -type d -mtime +30 -exec rm -rf {} \;
```

## Support

Bei Problemen oder Fragen:

1. Prüfen Sie diese Dokumentation
2. Kontrollieren Sie die Log-Dateien
3. Testen Sie mit dem PHP Built-in Server
4. Erstellen Sie ein Issue im Repository

## Nächste Schritte

- [API-Dokumentation](api.md) für Entwickler
- [Erweiterungs-Guide](extension.md) für Anpassungen
- [Demo-Storyline](../demo-storyline.md) für Präsentationen