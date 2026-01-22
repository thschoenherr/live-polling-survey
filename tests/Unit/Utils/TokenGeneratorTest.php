<?php

namespace Tests\Unit\Utils;

use LivePollingSurvey\Utils\TokenGenerator;
use PHPUnit\Framework\TestCase;

/**
 * Unit Tests für TokenGenerator
 */
class TokenGeneratorTest extends TestCase
{
    private TokenGenerator $tokenGenerator;
    
    protected function setUp(): void
    {
        $this->tokenGenerator = new TokenGenerator();
    }
    
    public function testGenerateSecureTokenWithDefaultLength(): void
    {
        $token = $this->tokenGenerator->generateSecureToken();
        
        $this->assertEquals(32, strlen($token)); // 16 bytes = 32 hex chars
        $this->assertMatchesRegularExpression('/^[0-9a-f]{32}$/', $token);
    }
    
    public function testGenerateSecureTokenWithCustomLength(): void
    {
        $token = $this->tokenGenerator->generateSecureToken(8);
        
        $this->assertEquals(16, strlen($token)); // 8 bytes = 16 hex chars
        $this->assertMatchesRegularExpression('/^[0-9a-f]{16}$/', $token);
    }
    
    public function testGenerateSecureTokenThrowsExceptionForInvalidLength(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Bytes must be at least 1');
        
        $this->tokenGenerator->generateSecureToken(0);
    }
    
    public function testGeneratePublicToken(): void
    {
        $token = $this->tokenGenerator->generatePublicToken();
        
        $this->assertEquals(32, strlen($token)); // 16 bytes = 32 hex chars
        $this->assertMatchesRegularExpression('/^[0-9a-f]{32}$/', $token);
    }
    
    public function testGenerateVoteToken(): void
    {
        $token = $this->tokenGenerator->generateVoteToken();
        
        $this->assertEquals(32, strlen($token)); // 16 bytes = 32 hex chars
        $this->assertMatchesRegularExpression('/^[0-9a-f]{32}$/', $token);
    }
    
    public function testTokensAreUnique(): void
    {
        $tokens = [];
        for ($i = 0; $i < 100; $i++) {
            $tokens[] = $this->tokenGenerator->generatePublicToken();
        }
        
        $uniqueTokens = array_unique($tokens);
        $this->assertCount(100, $uniqueTokens, 'All tokens should be unique');
    }
}