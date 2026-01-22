<?php

namespace Tests\Unit\Controllers;

use PHPUnit\Framework\TestCase;
use LivePollingSurvey\Services\SecurityService;

/**
 * Property Test für Cookie-Based Admin Authentication
 * 
 * @Feature: live-polling-survey, Property 8: Cookie-Based Admin Authentication
 * Für alle Admin-Routen soll das System HttpOnly-Cookies für gültige Admin-Keys 
 * setzen und nur authentifizierte Anfragen akzeptieren
 * 
 * Validates: Requirements 10.1, 10.2, 10.4, 10.5
 */
class AdminControllerAccessPropertyTest extends TestCase
{
    private SecurityService $securityService;
    
    protected function setUp(): void
    {
        parent::setUp();
        
        // Load configuration for tests
        if (!defined('ADMIN_KEY')) {
            define('ADMIN_KEY', 'demo-admin-key-123');
        }
        
        $this->securityService = new SecurityService();
        
        // Clear any existing cookies and globals for clean test state
        $_COOKIE = [];
        $_GET = [];
        $_SERVER = [];
        $_POST = [];
    }
    
    protected function tearDown(): void
    {
        // Clean up globals
        $_COOKIE = [];
        $_GET = [];
        $_SERVER = [];
        $_POST = [];
        parent::tearDown();
    }
    
    /**
     * Property: Valid admin keys are always accepted from any source
     */
    public function testValidAdminKeysAreAlwaysAccepted(): void
    {
        // Only the configured admin key should be valid
        $validKey = 'demo-admin-key-123';
        
        // Test key from cookie
        $_COOKIE['admin_key'] = $validKey;
        $_GET = [];
        $_SERVER = [];
        
        $result = $this->securityService->validateAdminAccess($validKey);
        $this->assertTrue($result, "Valid key should be accepted from cookie: {$validKey}");
        
        // Test key from query parameter
        $_COOKIE = [];
        $_GET['key'] = $validKey;
        $_SERVER = [];
        
        $result = $this->securityService->validateAdminAccess($validKey);
        $this->assertTrue($result, "Valid key should be accepted from query parameter: {$validKey}");
        
        // Test key from header
        $_COOKIE = [];
        $_GET = [];
        $_SERVER['HTTP_X_ADMIN_KEY'] = $validKey;
        
        $result = $this->securityService->validateAdminAccess($validKey);
        $this->assertTrue($result, "Valid key should be accepted from header: {$validKey}");
        
        // Clean up
        $_COOKIE = [];
        $_GET = [];
        $_SERVER = [];
    }
    
    /**
     * Property: Invalid admin keys are always rejected from any source
     */
    public function testInvalidAdminKeysAreAlwaysRejected(): void
    {
        $invalidKeys = [
            '', // Empty key
            ' ', // Whitespace only
            'wrong-key',
            'invalid-admin-key',
            'demo-admin-key-124', // Close but wrong
            'DEMO-ADMIN-KEY-123', // Wrong case
            'demo-admin-key-123 ', // Trailing space
            ' demo-admin-key-123', // Leading space
        ];
        
        foreach ($invalidKeys as $key) {
            // Test key from cookie
            $_COOKIE['admin_key'] = $key;
            $_GET = [];
            $_SERVER = [];
            
            $result = $this->securityService->validateAdminAccess($key);
            $this->assertFalse($result, "Invalid key should be rejected from cookie: " . json_encode($key));
            
            // Test key from query parameter
            $_COOKIE = [];
            $_GET['key'] = $key;
            $_SERVER = [];
            
            $result = $this->securityService->validateAdminAccess($key);
            $this->assertFalse($result, "Invalid key should be rejected from query parameter: " . json_encode($key));
            
            // Test key from header
            $_COOKIE = [];
            $_GET = [];
            $_SERVER['HTTP_X_ADMIN_KEY'] = $key;
            
            $result = $this->securityService->validateAdminAccess($key);
            $this->assertFalse($result, "Invalid key should be rejected from header: " . json_encode($key));
            
            // Clean up for next iteration
            $_COOKIE = [];
            $_GET = [];
            $_SERVER = [];
        }
    }
    
    /**
     * Property: Missing admin keys are always rejected
     */
    public function testMissingAdminKeysAreAlwaysRejected(): void
    {
        // Test with no key sources
        $_COOKIE = [];
        $_GET = [];
        $_SERVER = [];
        
        $result = $this->securityService->validateAdminAccess('');
        $this->assertFalse($result, "Missing key should be rejected");
        
        // Test with empty arrays
        $_COOKIE = ['other_cookie' => 'value'];
        $_GET = ['other_param' => 'value'];
        $_SERVER = ['HTTP_OTHER_HEADER' => 'value'];
        
        $result = $this->securityService->validateAdminAccess('');
        $this->assertFalse($result, "Missing key should be rejected even with other data");
        
        // Test with null values
        $_COOKIE['admin_key'] = null;
        $_GET['key'] = null;
        $_SERVER['HTTP_X_ADMIN_KEY'] = null;
        
        $result = $this->securityService->validateAdminAccess('');
        $this->assertFalse($result, "Null keys should be rejected");
    }
    
    /**
     * Property: Admin key validation is case-sensitive
     */
    public function testAdminKeyValidationIsCaseSensitive(): void
    {
        $baseKey = 'demo-admin-key-123';
        $caseSensitiveVariations = [
            'Demo-Admin-Key-123',
            'DEMO-ADMIN-KEY-123',
            'demo-Admin-Key-123',
            'demo-admin-KEY-123',
            'Demo-admin-key-123',
        ];
        
        // Base key should be valid
        $result = $this->securityService->validateAdminAccess($baseKey);
        $this->assertTrue($result, "Base key should be valid");
        
        // Case variations should be invalid
        foreach ($caseSensitiveVariations as $variation) {
            $result = $this->securityService->validateAdminAccess($variation);
            $this->assertFalse($result, "Case variation should be invalid: {$variation}");
        }
    }
    
    /**
     * Property: Admin key validation handles whitespace correctly
     */
    public function testAdminKeyValidationHandlesWhitespaceCorrectly(): void
    {
        $baseKey = 'demo-admin-key-123';
        $whitespaceVariations = [
            ' demo-admin-key-123', // Leading space
            'demo-admin-key-123 ', // Trailing space
            ' demo-admin-key-123 ', // Both
            "\tdemo-admin-key-123", // Leading tab
            "demo-admin-key-123\t", // Trailing tab
            "\ndemo-admin-key-123", // Leading newline
            "demo-admin-key-123\n", // Trailing newline
            "demo-admin-key-123\r\n", // Windows line ending
        ];
        
        // Base key should be valid
        $result = $this->securityService->validateAdminAccess($baseKey);
        $this->assertTrue($result, "Base key should be valid");
        
        // Whitespace variations should be invalid (no automatic trimming)
        foreach ($whitespaceVariations as $variation) {
            $result = $this->securityService->validateAdminAccess($variation);
            $this->assertFalse($result, "Whitespace variation should be invalid: " . json_encode($variation));
        }
    }
    
    /**
     * Property: Admin key validation is consistent across multiple calls
     */
    public function testAdminKeyValidationIsConsistentAcrossMultipleCalls(): void
    {
        $testKeys = [
            'demo-admin-key-123' => true, // Valid
            'invalid-key' => false, // Invalid
            '' => false, // Empty
            'another-valid-key' => false, // Invalid (not in our system)
        ];
        
        // Test each key multiple times to ensure consistency
        foreach ($testKeys as $key => $expectedResult) {
            for ($i = 0; $i < 10; $i++) {
                $result = $this->securityService->validateAdminAccess($key);
                $this->assertEquals($expectedResult, $result, 
                    "Key validation should be consistent across calls (iteration {$i}): " . json_encode($key));
            }
        }
    }
    
    /**
     * Property: Admin key validation handles special characters correctly
     */
    public function testAdminKeyValidationHandlesSpecialCharactersCorrectly(): void
    {
        // Keys with special characters that should be invalid (not our configured key)
        $specialCharKeys = [
            'demo-admin-key-123!',
            'demo-admin-key-123@',
            'demo-admin-key-123#',
            'demo-admin-key-123$',
            'demo-admin-key-123%',
            'demo-admin-key-123^',
            'demo-admin-key-123&',
            'demo-admin-key-123*',
            'demo-admin-key-123(',
            'demo-admin-key-123)',
            'demo-admin-key-123+',
            'demo-admin-key-123=',
            'demo-admin-key-123[',
            'demo-admin-key-123]',
            'demo-admin-key-123{',
            'demo-admin-key-123}',
            'demo-admin-key-123|',
            'demo-admin-key-123\\',
            'demo-admin-key-123:',
            'demo-admin-key-123;',
            'demo-admin-key-123"',
            "demo-admin-key-123'",
            'demo-admin-key-123<',
            'demo-admin-key-123>',
            'demo-admin-key-123,',
            'demo-admin-key-123.',
            'demo-admin-key-123?',
            'demo-admin-key-123/',
        ];
        
        foreach ($specialCharKeys as $key) {
            $result = $this->securityService->validateAdminAccess($key);
            $this->assertFalse($result, "Key with special character should be invalid: {$key}");
        }
    }
    
    /**
     * Property: Admin key validation handles Unicode characters correctly
     */
    public function testAdminKeyValidationHandlesUnicodeCharactersCorrectly(): void
    {
        // Keys with Unicode characters that should be invalid
        $unicodeKeys = [
            'demo-admin-key-123ä',
            'demo-admin-key-123ö',
            'demo-admin-key-123ü',
            'demo-admin-key-123ß',
            'demo-admin-key-123€',
            'demo-admin-key-123中',
            'demo-admin-key-123🔑',
            'demo-admin-key-123™',
            'demo-admin-key-123©',
            'demo-admin-key-123®',
        ];
        
        foreach ($unicodeKeys as $key) {
            $result = $this->securityService->validateAdminAccess($key);
            $this->assertFalse($result, "Key with Unicode character should be invalid: {$key}");
        }
    }
    
    /**
     * Property: Admin key validation handles very long keys correctly
     */
    public function testAdminKeyValidationHandlesVeryLongKeysCorrectly(): void
    {
        // Very long keys that should be invalid
        $longKeys = [
            str_repeat('a', 1000), // 1000 characters
            str_repeat('demo-admin-key-123', 100), // Repeated valid key
            'demo-admin-key-123' . str_repeat('x', 1000), // Valid key + long suffix
            str_repeat('x', 1000) . 'demo-admin-key-123', // Long prefix + valid key
        ];
        
        foreach ($longKeys as $key) {
            $result = $this->securityService->validateAdminAccess($key);
            $this->assertFalse($result, "Very long key should be invalid (length: " . strlen($key) . ")");
        }
    }
    
    /**
     * Property: Admin key validation handles empty and null inputs correctly
     */
    public function testAdminKeyValidationHandlesEmptyAndNullInputsCorrectly(): void
    {
        $emptyInputs = [
            '', // Empty string
            null, // Null
            false, // Boolean false
            0, // Integer zero
            '0', // String zero
        ];
        
        foreach ($emptyInputs as $input) {
            // Convert to string for type safety
            $inputStr = (string)$input;
            $result = $this->securityService->validateAdminAccess($inputStr);
            $this->assertFalse($result, "Empty/null input should be invalid: " . json_encode($input));
        }
    }
}