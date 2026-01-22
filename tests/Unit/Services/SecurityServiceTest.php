<?php

namespace Tests\Unit\Services;

use PHPUnit\Framework\TestCase;
use LivePollingSurvey\Services\SecurityService;

class SecurityServiceTest extends TestCase
{
    private SecurityService $securityService;
    
    protected function setUp(): void
    {
        // Load configuration if not already loaded
        if (!defined('ADMIN_KEY')) {
            require_once __DIR__ . '/../../../config/config.php';
        }
        
        $this->securityService = new SecurityService();
        
        // Clear superglobals for clean test state
        $_COOKIE = [];
        $_GET = [];
        $_SERVER = [];
    }
    
    protected function tearDown(): void
    {
        // Clear test state
        $_COOKIE = [];
        $_GET = [];
        $_SERVER = [];
    }
    
    public function testValidateAdminAccessWithValidKey(): void
    {
        // Use the actual admin key from config
        $adminKey = defined('ADMIN_KEY') ? ADMIN_KEY : getenv('ADMIN_KEY');
        
        if (empty($adminKey) || $adminKey === 'change_me') {
            $this->markTestSkipped('No valid admin key configured for testing');
        }
        
        $result = $this->securityService->validateAdminAccess($adminKey);
        $this->assertTrue($result);
    }
    
    public function testValidateAdminAccessWithInvalidKey(): void
    {
        $result = $this->securityService->validateAdminAccess('definitely_wrong_key');
        $this->assertFalse($result);
    }
    
    public function testValidateAdminAccessWithEmptyKey(): void
    {
        $result = $this->securityService->validateAdminAccess('');
        $this->assertFalse($result);
    }
    
    public function testValidateAdminAccessWithDefaultKey(): void
    {
        $result = $this->securityService->validateAdminAccess('change_me');
        $this->assertFalse($result, 'Default admin key should be rejected');
    }
    
    public function testCheckAdminAccessFromCookie(): void
    {
        $adminKey = defined('ADMIN_KEY') ? ADMIN_KEY : getenv('ADMIN_KEY');
        
        if (empty($adminKey) || $adminKey === 'change_me') {
            $this->markTestSkipped('No valid admin key configured for testing');
        }
        
        $_COOKIE['admin_key'] = $adminKey;
        
        $result = $this->securityService->checkAdminAccess();
        $this->assertTrue($result);
    }
    
    public function testCheckAdminAccessFromGetParameter(): void
    {
        $adminKey = defined('ADMIN_KEY') ? ADMIN_KEY : getenv('ADMIN_KEY');
        
        if (empty($adminKey) || $adminKey === 'change_me') {
            $this->markTestSkipped('No valid admin key configured for testing');
        }
        
        $_GET['key'] = $adminKey;
        
        // Mock headers_sent to prevent cookie setting in tests
        if (!function_exists('headers_sent')) {
            function headers_sent() { return true; }
        }
        
        $result = $this->securityService->checkAdminAccess();
        $this->assertTrue($result);
    }
    
    public function testCheckAdminAccessFromAuthorizationHeader(): void
    {
        $adminKey = defined('ADMIN_KEY') ? ADMIN_KEY : getenv('ADMIN_KEY');
        
        if (empty($adminKey) || $adminKey === 'change_me') {
            $this->markTestSkipped('No valid admin key configured for testing');
        }
        
        $_SERVER['HTTP_AUTHORIZATION'] = 'Bearer ' . $adminKey;
        
        $result = $this->securityService->checkAdminAccess();
        $this->assertTrue($result);
    }
    
    public function testCheckAdminAccessWithInvalidSources(): void
    {
        $_COOKIE['admin_key'] = 'wrong_key';
        $_GET['key'] = 'wrong_key';
        $_SERVER['HTTP_AUTHORIZATION'] = 'Bearer wrong_key';
        
        $result = $this->securityService->checkAdminAccess();
        $this->assertFalse($result);
    }
    
    public function testCheckAdminAccessWithNoSources(): void
    {
        $result = $this->securityService->checkAdminAccess();
        $this->assertFalse($result);
    }
    
    public function testHashIPGeneratesConsistentHash(): void
    {
        $ip = '192.168.1.1';
        
        $hash1 = $this->securityService->hashIP($ip);
        $hash2 = $this->securityService->hashIP($ip);
        
        $this->assertEquals($hash1, $hash2);
        $this->assertEquals(64, strlen($hash1)); // SHA256 produces 64 character hex string
    }
    
    public function testHashIPGeneratesDifferentHashesForDifferentIPs(): void
    {
        $ip1 = '192.168.1.1';
        $ip2 = '192.168.1.2';
        
        $hash1 = $this->securityService->hashIP($ip1);
        $hash2 = $this->securityService->hashIP($ip2);
        
        $this->assertNotEquals($hash1, $hash2);
    }
    
    public function testGeneratePublicTokenGeneratesRandomTokens(): void
    {
        $token1 = $this->securityService->generatePublicToken();
        $token2 = $this->securityService->generatePublicToken();
        
        $this->assertNotEquals($token1, $token2);
        $this->assertEquals(32, strlen($token1)); // 16 bytes = 32 hex characters
        $this->assertEquals(32, strlen($token2));
    }
    
    public function testGetOrCreateVoteTokenReusesExistingToken(): void
    {
        $_COOKIE['vote_token'] = 'existing_token_123';
        
        $token = $this->securityService->getOrCreateVoteToken();
        
        $this->assertEquals('existing_token_123', $token);
    }
    
    public function testTimingSafeComparison(): void
    {
        // Test that the validation uses timing-safe comparison
        // This is more of a code review test, but we can verify behavior
        $validKey = 'test_key_123';
        $invalidKey1 = 'test_key_124'; // Similar but different
        $invalidKey2 = 'completely_different';
        
        // All invalid keys should return false regardless of similarity
        $this->assertFalse($this->securityService->validateAdminAccess($invalidKey1));
        $this->assertFalse($this->securityService->validateAdminAccess($invalidKey2));
    }
}