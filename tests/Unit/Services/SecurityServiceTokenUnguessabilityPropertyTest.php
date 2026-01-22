<?php

namespace Tests\Unit\Services;

use LivePollingSurvey\Services\SecurityService;
use LivePollingSurvey\Utils\TokenGenerator;
use PHPUnit\Framework\TestCase;

/**
 * Property-Based Tests für Token Unguessability
 * 
 * @Feature: live-polling-survey, Property 9: Public Token Unguessability
 * **Validates: Requirements 6.1**
 */
class SecurityServiceTokenUnguessabilityPropertyTest extends TestCase
{
    private SecurityService $securityService;
    private TokenGenerator $tokenGenerator;
    
    protected function setUp(): void
    {
        $this->securityService = new SecurityService();
        $this->tokenGenerator = new TokenGenerator();
    }
    
    /**
     * Property: Alle generierten Public-Tokens haben mindestens 128 Bit Entropie
     * 
     * @Feature: live-polling-survey, Property 9: Public Token Unguessability
     * **Validates: Requirements 6.1**
     */
    public function testPublicTokensHaveMinimum128BitEntropy(): void
    {
        // Generiere viele Tokens und prüfe Entropie-Eigenschaften
        $tokens = [];
        $iterations = 1000;
        
        for ($i = 0; $i < $iterations; $i++) {
            $token = $this->securityService->generatePublicToken();
            
            // Jeder Token muss 32 Zeichen haben (16 Bytes * 2 = 32 Hex-Zeichen)
            $this->assertEquals(32, strlen($token), "Token length must be 32 characters for 128-bit entropy");
            
            // Token muss nur Hex-Zeichen enthalten
            $this->assertMatchesRegularExpression('/^[0-9a-f]{32}$/', $token, "Token must be valid hex string");
            
            $tokens[] = $token;
        }
        
        // Alle Tokens müssen eindeutig sein (keine Kollisionen)
        $uniqueTokens = array_unique($tokens);
        $this->assertCount($iterations, $uniqueTokens, "All tokens must be unique (no collisions)");
    }
    
    /**
     * Property: Token-Generierung ist nicht vorhersagbar
     * 
     * @Feature: live-polling-survey, Property 9: Public Token Unguessability
     * **Validates: Requirements 6.1**
     */
    public function testTokenGenerationIsUnpredictable(): void
    {
        $tokens = [];
        $iterations = 100;
        
        // Generiere Tokens und sammle sie
        for ($i = 0; $i < $iterations; $i++) {
            $tokens[] = $this->securityService->generatePublicToken();
        }
        
        // Prüfe, dass keine offensichtlichen Muster existieren
        for ($i = 1; $i < count($tokens); $i++) {
            // Aufeinanderfolgende Tokens dürfen nicht ähnlich sein
            $similarity = $this->calculateHammingDistance($tokens[$i-1], $tokens[$i]);
            
            // Bei 32 Hex-Zeichen erwarten wir ~16 unterschiedliche Zeichen (50% Unterschied)
            // Weniger als 8 unterschiedliche Zeichen wäre verdächtig
            $this->assertGreaterThan(8, $similarity, "Consecutive tokens must have sufficient differences");
        }
    }
    
    /**
     * Property: TokenGenerator und SecurityService erzeugen äquivalente Tokens
     * 
     * @Feature: live-polling-survey, Property 9: Public Token Unguessability
     * **Validates: Requirements 6.1**
     */
    public function testTokenGeneratorAndSecurityServiceEquivalence(): void
    {
        $iterations = 100;
        
        for ($i = 0; $i < $iterations; $i++) {
            $securityToken = $this->securityService->generatePublicToken();
            $generatorToken = $this->tokenGenerator->generatePublicToken();
            
            // Beide müssen gleiche Länge haben
            $this->assertEquals(strlen($securityToken), strlen($generatorToken));
            
            // Beide müssen gültige Hex-Strings sein
            $this->assertMatchesRegularExpression('/^[0-9a-f]{32}$/', $securityToken);
            $this->assertMatchesRegularExpression('/^[0-9a-f]{32}$/', $generatorToken);
            
            // Sie dürfen nicht identisch sein (verschiedene Zufallswerte)
            $this->assertNotEquals($securityToken, $generatorToken);
        }
    }
    
    /**
     * Property: Tokens haben ausreichende Entropie-Verteilung
     * 
     * @Feature: live-polling-survey, Property 9: Public Token Unguessability
     * **Validates: Requirements 6.1**
     */
    public function testTokenEntropyDistribution(): void
    {
        $tokens = [];
        $iterations = 1000;
        
        // Generiere viele Tokens
        for ($i = 0; $i < $iterations; $i++) {
            $tokens[] = $this->securityService->generatePublicToken();
        }
        
        // Analysiere Zeichen-Verteilung
        $charCounts = array_fill_keys(str_split('0123456789abcdef'), 0);
        
        foreach ($tokens as $token) {
            foreach (str_split($token) as $char) {
                $charCounts[$char]++;
            }
        }
        
        $totalChars = $iterations * 32; // 1000 tokens * 32 chars each
        $expectedPerChar = $totalChars / 16; // 16 hex characters
        
        // Jedes Hex-Zeichen sollte etwa gleich oft vorkommen (±20% Toleranz)
        foreach ($charCounts as $char => $count) {
            $deviation = abs($count - $expectedPerChar) / $expectedPerChar;
            $this->assertLessThan(0.2, $deviation, 
                "Character '$char' appears $count times, expected ~$expectedPerChar (deviation: " . 
                round($deviation * 100, 1) . "%)");
        }
    }
    
    /**
     * Property: Secure Token Generator mit verschiedenen Byte-Längen
     * 
     * @Feature: live-polling-survey, Property 9: Public Token Unguessability
     * **Validates: Requirements 6.1**
     */
    public function testSecureTokenGeneratorWithVariousLengths(): void
    {
        $testCases = [1, 8, 16, 32, 64];
        
        foreach ($testCases as $bytes) {
            $token = $this->tokenGenerator->generateSecureToken($bytes);
            
            // Länge muss korrekt sein (bytes * 2 für Hex)
            $this->assertEquals($bytes * 2, strlen($token), 
                "Token with $bytes bytes must have " . ($bytes * 2) . " hex characters");
            
            // Muss gültiger Hex-String sein
            $this->assertMatchesRegularExpression('/^[0-9a-f]+$/', $token, 
                "Token must be valid hex string");
        }
        
        // Test ungültige Eingabe
        $this->expectException(\InvalidArgumentException::class);
        $this->tokenGenerator->generateSecureToken(0);
    }
    
    /**
     * Property: Vote Tokens haben gleiche Sicherheitseigenschaften wie Public Tokens
     * 
     * @Feature: live-polling-survey, Property 9: Public Token Unguessability
     * **Validates: Requirements 6.1, 7.2**
     */
    public function testVoteTokenSecurity(): void
    {
        $iterations = 100;
        $voteTokens = [];
        
        for ($i = 0; $i < $iterations; $i++) {
            $voteToken = $this->tokenGenerator->generateVoteToken();
            
            // Gleiche Sicherheitseigenschaften wie Public Tokens
            $this->assertEquals(32, strlen($voteToken), "Vote token must have 32 characters");
            $this->assertMatchesRegularExpression('/^[0-9a-f]{32}$/', $voteToken, 
                "Vote token must be valid hex string");
            
            $voteTokens[] = $voteToken;
        }
        
        // Alle Vote Tokens müssen eindeutig sein
        $uniqueVoteTokens = array_unique($voteTokens);
        $this->assertCount($iterations, $uniqueVoteTokens, "All vote tokens must be unique");
    }
    
    /**
     * Berechnet Hamming-Distanz zwischen zwei Hex-Strings
     * 
     * @param string $str1 Erster Hex-String
     * @param string $str2 Zweiter Hex-String
     * @return int Anzahl unterschiedlicher Zeichen
     */
    private function calculateHammingDistance(string $str1, string $str2): int
    {
        if (strlen($str1) !== strlen($str2)) {
            throw new \InvalidArgumentException('Strings must have equal length');
        }
        
        $distance = 0;
        for ($i = 0; $i < strlen($str1); $i++) {
            if ($str1[$i] !== $str2[$i]) {
                $distance++;
            }
        }
        
        return $distance;
    }
}