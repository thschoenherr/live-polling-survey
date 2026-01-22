<?php

namespace LivePollingSurvey\Services;

/**
 * File Service mit Atomic Write Pattern und robustem No-Op Support
 * 
 * Implementiert atomare Schreiboperationen mit File-Locking, Retry-Mechanismus
 * und No-Op Support für robuste Concurrent-Access-Behandlung.
 */
class FileService
{
    private const MAX_RETRIES = 3;
    private const BASE_RETRY_DELAY_MS = 100; // 100ms base delay
    
    /**
     * Atomares Schreiben mit File-Locking und No-Op Support
     * 
     * @param string $path Zieldatei-Pfad
     * @param callable $mutator Funktion die aktuellen Inhalt erhält und neuen zurückgibt
     * @return bool true = Mutator ausgeführt (Write oder No-Op), false = Lock/Failure
     * 
     * Return-Semantik:
     * - true: Mutator wurde erfolgreich ausgeführt (entweder Write oder No-Op)
     * - false: Lock konnte nicht erhalten werden oder andere Fehler
     * 
     * No-Op Support:
     * - Mutator kann null zurückgeben für keine Änderung
     * - Mutator kann identischen Inhalt zurückgeben für No-Op
     * 
     * Requirements: 3.5, 3.6, 3.7, 8.1, 8.5
     */
    public function writeWithLock(string $path, callable $mutator): bool
    {
        // Eindeutige Temp-Datei Namen um Kollisionen zu vermeiden
        $tempPath = $path . '.tmp.' . getmypid() . '.' . bin2hex(random_bytes(4));
        $lockPath = $path . '.lock';
        
        // Verzeichnis-Erstellung (mkdir -p) vor Write-Operationen
        $dir = dirname($path);
        if (!is_dir($dir)) {
            if (!mkdir($dir, 0755, true)) {
                return false; // Directory creation failed
            }
        }
        
        // Retry-Mechanismus mit exponential backoff
        $retries = self::MAX_RETRIES;
        while ($retries > 0) {
            $lockHandle = null;
            
            try {
                // File Locking mit flock()
                $lockHandle = fopen($lockPath, 'c'); // Create or open, don't truncate
                if ($lockHandle === false) {
                    $retries--;
                    if ($retries > 0) {
                        $this->exponentialBackoffDelay(self::MAX_RETRIES - $retries);
                        continue;
                    }
                    return false; // Lock file creation failed
                }
                
                // Non-blocking lock attempt
                if (flock($lockHandle, LOCK_EX | LOCK_NB)) {
                    try {
                        // Read current data
                        $currentData = file_exists($path) ? file_get_contents($path) : '';
                        if ($currentData === false) {
                            $currentData = ''; // Treat read failure as empty file
                        }
                        
                        // Apply mutator function
                        $newData = $mutator($currentData);
                        
                        // No-Op Support: null oder unchanged data = no write
                        if ($newData !== null && $newData !== $currentData) {
                            // Atomic write: temp file -> rename
                            if (file_put_contents($tempPath, $newData) === false) {
                                return false; // Write to temp file failed
                            }
                            
                            if (!rename($tempPath, $path)) {
                                // Cleanup temp file on rename failure
                                if (file_exists($tempPath)) {
                                    unlink($tempPath);
                                }
                                return false; // Atomic rename failed
                            }
                        }
                        
                        return true; // Mutator executed successfully (write or no-op)
                        
                    } finally {
                        // Sauberer Unlock-Logik
                        flock($lockHandle, LOCK_UN);
                    }
                } else {
                    // Lock acquisition failed, retry with backoff
                    $retries--;
                    if ($retries > 0) {
                        $this->exponentialBackoffDelay(self::MAX_RETRIES - $retries);
                    }
                }
                
            } finally {
                // Try-finally cleanup für robuste Resource-Verwaltung
                if ($lockHandle !== null) {
                    fclose($lockHandle);
                    // Clean up lock file after closing handle
                    if (file_exists($lockPath)) {
                        unlink($lockPath);
                    }
                }
                
                // Cleanup temp file if exists
                if (file_exists($tempPath)) {
                    unlink($tempPath);
                }
            }
        }
        
        return false; // All retries exhausted
    }
    
    /**
     * Lesen mit Retry-Mechanismus
     * 
     * @param string $path Datei-Pfad
     * @return string|null Dateiinhalt oder null bei Fehler
     * 
     * Requirements: 3.6, 8.1
     */
    public function readWithRetry(string $path): ?string
    {
        if (!file_exists($path)) {
            return null;
        }
        
        $retries = self::MAX_RETRIES;
        while ($retries > 0) {
            $content = file_get_contents($path);
            if ($content !== false) {
                return $content;
            }
            
            $retries--;
            if ($retries > 0) {
                $this->exponentialBackoffDelay(self::MAX_RETRIES - $retries);
            }
        }
        
        return null; // All retries failed
    }
    
    /**
     * File Locking (Legacy-Methode für Kompatibilität)
     * 
     * @param string $path Lock-Datei Pfad
     * @return resource|false Lock-Handle oder false bei Fehler
     * 
     * Requirements: 3.5, 8.1
     */
    public function lockFile(string $path)
    {
        $handle = fopen($path, 'c');
        if ($handle === false) {
            return false;
        }
        
        if (flock($handle, LOCK_EX)) {
            return $handle;
        }
        
        fclose($handle);
        return false;
    }
    
    /**
     * Unlock (Legacy-Methode für Kompatibilität)
     * 
     * @param resource $handle Lock-Handle
     * @return bool true bei Erfolg
     * 
     * Requirements: 3.5, 8.1
     */
    public function unlockFile($handle): bool
    {
        if (!is_resource($handle)) {
            return false;
        }
        
        $unlocked = flock($handle, LOCK_UN);
        fclose($handle);
        
        return $unlocked;
    }
    
    /**
     * Exponential backoff delay für Retry-Mechanismus
     * 
     * @param int $attempt Aktueller Versuch (1-basiert)
     */
    private function exponentialBackoffDelay(int $attempt): void
    {
        $delayMs = self::BASE_RETRY_DELAY_MS * (2 ** ($attempt - 1));
        $maxDelayMs = 1000; // Maximum 1 second delay
        $delayMs = min($delayMs, $maxDelayMs);
        
        usleep($delayMs * 1000); // Convert to microseconds
    }
}