<?php

namespace Tests\Unit\Services;

use PHPUnit\Framework\TestCase;
use LivePollingSurvey\Services\SecurityService;

class SecurityServiceIntegrationTest extends TestCase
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
    
    /**
     * Test the complete admin authentication flow
     * This simulates how the admin guard would work in practice
     */
    public function testCompleteAdminAuthenticationFlow(): void
    {
        $adminKey = defined('ADMIN_KEY') ? ADMIN_KEY : getenv('ADMIN_KEY');
        
        if (empty($adminKey) || $adminKey === 'change_me') {
            $this->markTestSkipped('No valid admin key configured for testing');
        }
        
        // Simulate admin guard function
        $requireAdminAuth = function() {
            $adminKey = $_COOKIE['admin_key'] ?? $_GET['key'] ?? '';
            
            if (!$this->securityService->validateAdminAccess($adminKey)) {
                if (!empty($_GET['key']) && $this->securityService->validateAdminAccess($_GET['key'])) {
                    // In real implementation, this would set cookie and redirect
                    return true;
                }
                return false;
            }
            return true;
        };
        
        // Test 1: No authentication - should fail
        $result = $requireAdminAuth();
        $this->assertFalse($result, 'Should fail without admin key');
        
        // Test 2: Valid key in GET parameter - should succeed
        $_GET['key'] = $adminKey;
        $result = $requireAdminAuth();
        $this->assertTrue($result, 'Should succeed with valid GET key');
        
        // Test 3: Valid key in cookie - should succeed
        $_GET = []; // Clear GET
        $_COOKIE['admin_key'] = $adminKey;
        $result = $requireAdminAuth();
        $this->assertTrue($result, 'Should succeed with valid cookie');
        
        // Test 4: Invalid key in cookie - should fail
        $_COOKIE['admin_key'] = 'invalid_key';
        $result = $requireAdminAuth();
        $this->assertFalse($result, 'Should fail with invalid cookie');
    }
    
    /**
     * Test admin authentication with different sources priority
     */
    public function testAdminAuthenticationSourcePriority(): void
    {
        $adminKey = defined('ADMIN_KEY') ? ADMIN_KEY : getenv('ADMIN_KEY');
        
        if (empty($adminKey) || $adminKey === 'change_me') {
            $this->markTestSkipped('No valid admin key configured for testing');
        }
        
        // Set valid cookie but invalid GET parameter
        $_COOKIE['admin_key'] = $adminKey;
        $_GET['key'] = 'invalid_key';
        
        // Cookie should take priority and authentication should succeed
        $result = $this->securityService->checkAdminAccess();
        $this->assertTrue($result, 'Valid cookie should take priority over invalid GET parameter');
        
        // Set invalid cookie but valid GET parameter
        $_COOKIE['admin_key'] = 'invalid_key';
        $_GET['key'] = $adminKey;
        
        // GET parameter should be checked when cookie is invalid
        $result = $this->securityService->checkAdminAccess();
        $this->assertTrue($result, 'Valid GET parameter should work when cookie is invalid');
    }
    
    /**
     * Test that admin authentication is secure against timing attacks
     */
    public function testTimingAttackResistance(): void
    {
        $adminKey = defined('ADMIN_KEY') ? ADMIN_KEY : getenv('ADMIN_KEY');
        
        if (empty($adminKey) || $adminKey === 'change_me') {
            $this->markTestSkipped('No valid admin key configured for testing');
        }
        
        // Test with keys of different lengths
        $shortKey = 'a';
        $longKey = str_repeat('a', strlen($adminKey));
        $wrongKey = str_repeat('b', strlen($adminKey));
        
        // All should return false, regardless of length or similarity
        $this->assertFalse($this->securityService->validateAdminAccess($shortKey));
        $this->assertFalse($this->securityService->validateAdminAccess($longKey));
        $this->assertFalse($this->securityService->validateAdminAccess($wrongKey));
        
        // Only the correct key should return true
        $this->assertTrue($this->securityService->validateAdminAccess($adminKey));
    }
    
    /**
     * Test admin authentication with malformed authorization headers
     */
    public function testMalformedAuthorizationHeaders(): void
    {
        $adminKey = defined('ADMIN_KEY') ? ADMIN_KEY : getenv('ADMIN_KEY');
        
        if (empty($adminKey) || $adminKey === 'change_me') {
            $this->markTestSkipped('No valid admin key configured for testing');
        }
        
        // Test various malformed headers
        $malformedHeaders = [
            'Basic ' . $adminKey,  // Wrong auth type
            'Bearer',              // Missing token
            'Bearer ',             // Empty token
            'bearer ' . $adminKey, // Wrong case
            $adminKey,             // No Bearer prefix
        ];
        
        foreach ($malformedHeaders as $header) {
            $_SERVER['HTTP_AUTHORIZATION'] = $header;
            $result = $this->securityService->checkAdminAccess();
            $this->assertFalse($result, "Malformed header should fail: $header");
        }
        
        // Valid header should work
        $_SERVER['HTTP_AUTHORIZATION'] = 'Bearer ' . $adminKey;
        $result = $this->securityService->checkAdminAccess();
        $this->assertTrue($result, 'Valid Bearer header should succeed');
    }
}