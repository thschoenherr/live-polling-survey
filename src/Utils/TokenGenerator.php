<?php

namespace LivePollingSurvey\Utils;

/**
 * Token Generator Utility für sichere Token-Generierung
 * 
 * Bietet verschiedene Token-Typen mit kryptographisch sicherer Entropie.
 * Alle Methoden verwenden random_bytes() für maximale Sicherheit.
 */
class TokenGenerator
{
    /**
     * Generiert sicheren Token mit konfigurierbarer Byte-Länge
     * 
     * @param int $bytes Anzahl der Bytes (Standard: 16 = 128 Bit)
     * @return string Hex-String mit 2*$bytes Zeichen
     */
    public function generateSecureToken(int $bytes = 16): string
    {
        if ($bytes < 1) {
            throw new \InvalidArgumentException('Bytes must be at least 1');
        }
        
        // Cryptographically secure random bytes
        return bin2hex(random_bytes($bytes));
    }
    
    /**
     * Generiert Public Token für unguessable URLs
     * 
     * 128 Bit Entropie für maximale Sicherheit gegen Brute-Force-Angriffe.
     * 
     * Requirements: 6.1
     * 
     * @return string 32-Zeichen Hex-String mit 128 Bit Entropie
     */
    public function generatePublicToken(): string
    {
        // 16 Bytes = 128 Bit Entropie (erfüllt Requirement 6.1: 128+ Bit)
        return $this->generateSecureToken(16);
    }
    
    /**
     * Generiert Vote Token für Cookie-basierte Protection
     * 
     * 128 Bit Entropie für sichere Vote-Protection ohne Kollisionen.
     * 
     * Requirements: 7.2
     * 
     * @return string 32-Zeichen Hex-String mit 128 Bit Entropie
     */
    public function generateVoteToken(): string
    {
        // 16 Bytes = 128 Bit Entropie für Vote Protection
        return $this->generateSecureToken(16);
    }
}