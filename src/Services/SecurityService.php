<?php

namespace LivePollingSurvey\Services;

/**
 * Security Service für Admin-Auth und Vote Protection
 */
class SecurityService
{
    /**
     * Validiert Admin-Zugriff basierend auf Admin-Key
     * Requirements: 10.1, 10.2, 10.4
     */
    public function validateAdminAccess(string $key): bool
    {
        if (empty($key)) {
            return false;
        }
        
        // Admin-Key aus Konfiguration laden
        $adminKey = defined('ADMIN_KEY') ? ADMIN_KEY : getenv('ADMIN_KEY');
        
        if (empty($adminKey) || $adminKey === 'change_me') {
            return false;
        }
        
        // Timing-safe Vergleich um Timing-Attacken zu verhindern
        return hash_equals($adminKey, $key);
    }
    
    /**
     * Setzt HttpOnly Cookie für Admin-Key
     * Requirements: 10.2, 10.3
     */
    public function setAdminCookie(string $adminKey): bool
    {
        if (!$this->validateAdminAccess($adminKey)) {
            return false;
        }
        
        // Skip cookie setting if headers already sent (e.g., in tests)
        if (headers_sent()) {
            return true;
        }
        
        $secure = defined('COOKIE_SECURE') ? COOKIE_SECURE : false;
        $httpOnly = defined('COOKIE_HTTPONLY') ? COOKIE_HTTPONLY : true;
        $sameSite = defined('COOKIE_SAMESITE') ? COOKIE_SAMESITE : 'Lax';
        
        // Cookie für 1 Stunde setzen
        $expires = time() + 3600;
        
        return setcookie(
            'admin_key',
            $adminKey,
            [
                'expires' => $expires,
                'path' => '/',
                'domain' => '',
                'secure' => $secure,
                'httponly' => $httpOnly,
                'samesite' => $sameSite
            ]
        );
    }
    
    /**
     * Prüft Admin-Zugriff aus verschiedenen Quellen (Cookie, GET, Header)
     * Requirements: 10.3
     */
    public function checkAdminAccess(): bool
    {
        // 1. Prüfe Cookie
        $adminKey = $_COOKIE['admin_key'] ?? null;
        if ($adminKey && $this->validateAdminAccess($adminKey)) {
            return true;
        }
        
        // 2. Prüfe GET-Parameter (für initiale Anmeldung)
        $adminKey = $_GET['key'] ?? null;
        if ($adminKey && $this->validateAdminAccess($adminKey)) {
            // Setze Cookie für zukünftige Requests
            $this->setAdminCookie($adminKey);
            return true;
        }
        
        // 3. Prüfe Authorization Header
        $authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
        if (preg_match('/Bearer\s+(.+)/', $authHeader, $matches)) {
            $adminKey = $matches[1];
            if ($this->validateAdminAccess($adminKey)) {
                return true;
            }
        }
        
        return false;
    }
    
    /**
     * Entfernt Admin-Cookie (Logout)
     */
    public function clearAdminCookie(): bool
    {
        // Skip cookie setting if headers already sent (e.g., in tests)
        if (headers_sent()) {
            return true;
        }
        
        return setcookie(
            'admin_key',
            '',
            [
                'expires' => time() - 3600,
                'path' => '/',
                'domain' => '',
                'secure' => defined('COOKIE_SECURE') ? COOKIE_SECURE : false,
                'httponly' => defined('COOKIE_HTTPONLY') ? COOKIE_HTTPONLY : true,
                'samesite' => defined('COOKIE_SAMESITE') ? COOKIE_SAMESITE : 'Lax'
            ]
        );
    }
    
    /**
     * Generiert unguessable Public Token mit hoher Entropie (128+ Bit)
     * 
     * Verwendet cryptographically secure random_bytes() für maximale Sicherheit.
     * 16 Bytes = 128 Bit Entropie, als 32-Zeichen Hex-String ausgegeben.
     * 
     * Requirements: 6.1
     * 
     * @return string 32-Zeichen Hex-String mit 128 Bit Entropie
     */
    public function generatePublicToken(): string
    {
        // 16 Bytes = 128 Bit Entropie (erfüllt Requirement 6.1: 128+ Bit)
        // random_bytes() ist cryptographically secure (CSPRNG)
        // bin2hex() konvertiert zu URL-sicherem Hex-String (32 Zeichen)
        return bin2hex(random_bytes(16));
    }
    
    /**
     * Erstellt oder lädt Cookie-basierten Vote Token
     * Requirements: 7.2
     */
    public function getOrCreateVoteToken(): string
    {
        $token = $_COOKIE['vote_token'] ?? null;
        if (!$token) {
            // 32 Zeichen hex = 128 Bit Entropie
            $token = bin2hex(random_bytes(16));
            
            // Skip cookie setting if headers already sent (e.g., in tests)
            if (!headers_sent()) {
                $secure = defined('COOKIE_SECURE') ? COOKIE_SECURE : false;
                $httpOnly = defined('COOKIE_HTTPONLY') ? COOKIE_HTTPONLY : true;
                $sameSite = defined('COOKIE_SAMESITE') ? COOKIE_SAMESITE : 'Lax';
                
                // Cookie für 30 Tage setzen
                setcookie(
                    'vote_token',
                    $token,
                    [
                        'expires' => time() + 86400 * 30,
                        'path' => '/',
                        'domain' => '',
                        'secure' => $secure,
                        'httponly' => $httpOnly,
                        'samesite' => $sameSite
                    ]
                );
            }
        }
        return $token;
    }
    
    /**
     * Atomare Check-and-Set Operation für Vote Protection
     * Speichert SHA256(voteToken) für Privacy und Sicherheit
     * Verhindert TOCTOU Race Conditions
     * Requirements: 7.1, 7.2, 7.3, 7.5
     */
    public function tryMarkAsVoted(string $surveyId, string $voteToken): bool
    {
        $votersPath = "data/voters/{$surveyId}.json";
        $tokenHash = hash('sha256', $voteToken);
        
        $fileService = new FileService();
        $success = false;
        
        $fileService->writeWithLock($votersPath, function($currentData) use ($tokenHash, &$success) {
            // JSON decode failure handling mit sauberer Initialisierung
            $voters = json_decode($currentData ?: '{}', true);
            
            if (!is_array($voters) || !isset($voters['votedTokens']) || !is_array($voters['votedTokens'])) {
                $voters = ['votedTokens' => []];
            }
            
            // Atomare Check-and-Set Operation (verhindert TOCTOU Race Conditions)
            if (in_array($tokenHash, $voters['votedTokens'], true)) {
                $success = false;
                return null; // No-op: Bei Duplicate keine Write-Operation
            }
            
            // Mark as voted
            $voters['votedTokens'][] = $tokenHash;
            $voters['lastUpdated'] = date('c');
            $success = true;
            
            return json_encode($voters, JSON_UNESCAPED_UNICODE);
        });
        
        return $success;
    }
    
    /**
     * Read-only Duplicate Check ohne Write-Operation
     * Prüft ob voteToken bereits für Survey abgestimmt hat
     * Requirements: 7.1, 7.3
     */
    public function hasVotedReadOnly(string $surveyId, string $voteToken): bool
    {
        $votersPath = "data/voters/{$surveyId}.json";
        $tokenHash = hash('sha256', $voteToken);
        
        if (!file_exists($votersPath)) {
            return false;
        }
        
        $fileService = new FileService();
        $content = $fileService->readWithRetry($votersPath);
        if ($content === null) {
            return false; // File read failed, assume not voted
        }
        
        $voters = json_decode($content, true);
        
        // JSON decode failure handling mit sauberer Initialisierung
        if (!is_array($voters) || !isset($voters['votedTokens']) || !is_array($voters['votedTokens'])) {
            return false; // Corrupted file, assume not voted
        }
        
        return in_array($tokenHash, $voters['votedTokens'], true);
    }
    
    public function hashIP(string $ip): string
    {
        // IP-Hashing für Vote Protection
        // Requirements: 7.1
        return hash('sha256', $ip . (defined('ADMIN_KEY') ? ADMIN_KEY : 'salt'));
    }
}