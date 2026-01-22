# Erweiterungs-Dokumentation

## Multi-User Vorbereitung

Die aktuelle Architektur ist bereits für Multi-User-Erweiterungen vorbereitet:

### Geplante Ordnerstruktur
```
data/
├── users/
│   └── {userId}/
│       └── surveys/
│           └── {survey-id}/
│               ├── config.json
│               ├── counts.json
│               └── votes/
└── shared/
    └── surveys/
        └── {survey-id}/  # Geteilte Umfragen
```

### Erweiterungsschritte
1. **User Management Service** hinzufügen
2. **Rollen-System** implementieren (Admin, Moderator, Viewer)
3. **SSO-Integration** über bestehende SecurityService
4. **Shared Surveys** zwischen Benutzern
5. **User-spezifische Admin-Bereiche**

## Vote Protection Skalierung

### Aktuelle Implementation
- SHA256-Token-Hashes in `voters/{survey-id}.json`
- Atomic Check-and-Set Operations
- Cookie-basierte Vote-Tokens

### Skalierungs-Optimierungen

#### 1. Marker Files (für sehr große Umfragen)
```
data/voters/{survey-id}/
├── tokens/
│   ├── a665a45920422f9d417e4867efdc4fb8.marker
│   ├── b3a8e0e1f9ab1bfe3a36f231f676f78b.marker
│   └── ...
└── metadata.json
```

**Vorteile:**
- Bessere Performance bei vielen Teilnehmern
- Parallele Token-Checks ohne Lock-Contention
- Einfaches Pruning alter Tokens

#### 2. Bloom Filter (probabilistische Duplicate-Detection)
```php
class BloomFilterVoteProtection {
    public function hasVotedProbably(string $surveyId, string $voteToken): bool;
    public function markAsVoted(string $surveyId, string $voteToken): void;
}
```

**Vorteile:**
- Konstante O(1) Performance
- Minimaler Speicherverbrauch
- Skaliert zu Millionen von Votes

**Nachteile:**
- Falsch-positive möglich (sehr selten)
- Keine exakte Duplicate-Detection

#### 3. Token Pruning
```php
class TokenPruner {
    public function pruneOldTokens(string $surveyId, int $maxAge = 86400): int;
    public function scheduleAutoPruning(): void;
}
```

**Konfiguration:**
```php
// In config.php
define('VOTE_TOKEN_MAX_AGE', 86400 * 7); // 7 Tage
define('AUTO_PRUNING_ENABLED', true);
```

## Performance-Optimierungen

### 1. Cached Counts Optimierung
```php
// Batch-Updates für hohe Vote-Frequenz
class BatchVoteProcessor {
    public function processBatch(array $votes): bool;
    public function flushPendingVotes(): void;
}
```

### 2. SSE Connection Pooling
```php
// Reduzierte Server-Last bei vielen Live-Viewern
class SSEConnectionPool {
    public function addClient(string $surveyId, $connection): void;
    public function broadcastUpdate(string $surveyId, array $data): void;
}
```

### 3. File-System Optimierungen
```php
// Für sehr große Deployments
class OptimizedFileService extends FileService {
    public function useMemoryMappedFiles(): void;
    public function enableAsyncWrites(): void;
    public function configureFileSystemCache(): void;
}
```

## Sicherheits-Erweiterungen

### 1. Rate Limiting
```php
class RateLimiter {
    public function checkVoteRate(string $ip, string $surveyId): bool;
    public function checkSSEConnections(string $ip): bool;
}
```

### 2. CAPTCHA Integration
```php
class CaptchaService {
    public function generateChallenge(): array;
    public function validateResponse(string $token, string $response): bool;
}
```

### 3. IP-basierte Geo-Blocking
```php
class GeoBlockingService {
    public function isAllowedCountry(string $ip): bool;
    public function configureAllowedRegions(array $countries): void;
}
```

## Monitoring und Analytics

### 1. Vote Analytics
```php
class VoteAnalytics {
    public function getVoteTimeline(string $surveyId): array;
    public function getGeographicDistribution(string $surveyId): array;
    public function getDeviceStatistics(string $surveyId): array;
}
```

### 2. Performance Monitoring
```php
class PerformanceMonitor {
    public function trackSSEConnections(): array;
    public function trackFileOperationLatency(): array;
    public function trackVoteSubmissionRate(): array;
}
```

### 3. Health Checks
```php
class HealthChecker {
    public function checkFileSystemHealth(): bool;
    public function checkSSEEndpointHealth(): bool;
    public function checkVoteProtectionIntegrity(): bool;
}
```

## API-Erweiterungen

### 1. REST API
```php
// Für externe Integrationen
class APIController {
    public function getSurveyResults(string $id): JsonResponse;
    public function createSurveyViaAPI(array $data): JsonResponse;
    public function getVoteStatistics(string $id): JsonResponse;
}
```

### 2. WebSocket Support
```php
// Alternative zu SSE für bessere Browser-Kompatibilität
class WebSocketHandler {
    public function handleConnection($connection): void;
    public function broadcastVoteUpdate(string $surveyId, array $data): void;
}
```

### 3. Export/Import
```php
class DataExporter {
    public function exportSurveyData(string $id, string $format): string;
    public function importSurveyData(string $data, string $format): bool;
}
```

## Deployment-Erweiterungen

### 1. Docker Support
```dockerfile
FROM php:8.1-apache
COPY . /var/www/html/
RUN chown -R www-data:www-data /var/www/html/data/
EXPOSE 80
```

### 2. Load Balancer Konfiguration
```nginx
upstream live_polling_backend {
    server app1:80;
    server app2:80;
    # Sticky Sessions für SSE
    ip_hash;
}
```

### 3. Database Migration Path
```php
// Für sehr große Deployments
class DatabaseMigrator {
    public function migrateFromFiles(): bool;
    public function setupDatabaseSchema(): bool;
    public function migrateVoteData(): bool;
}
```

## Testing-Erweiterungen

### 1. Load Testing
```php
class LoadTester {
    public function simulateVoteLoad(int $concurrentVotes): array;
    public function testSSEPerformance(int $connections): array;
    public function benchmarkFileOperations(): array;
}
```

### 2. Integration Tests
```php
class IntegrationTestSuite {
    public function testEndToEndVoteFlow(): void;
    public function testSSERealtimeUpdates(): void;
    public function testConcurrentVoteSubmission(): void;
}
```

Wird bei Bedarf erweitert.