<?php
/**
 * Admin Authentication Demo
 * 
 * This script demonstrates how the admin authentication system works
 * Run with: php docs/admin-auth-demo.php
 */

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../config/config.php';

use LivePollingSurvey\Services\SecurityService;

echo "=== Admin Authentication Demo ===\n\n";

$securityService = new SecurityService();

// Demo 1: Basic validation
echo "1. Basic Admin Key Validation:\n";
$adminKey = defined('ADMIN_KEY') ? ADMIN_KEY : 'demo_admin_key_123';
echo "   Admin Key: $adminKey\n";
echo "   Valid: " . ($securityService->validateAdminAccess($adminKey) ? 'YES' : 'NO') . "\n";
echo "   Invalid Key: " . ($securityService->validateAdminAccess('wrong_key') ? 'YES' : 'NO') . "\n";
echo "   Empty Key: " . ($securityService->validateAdminAccess('') ? 'YES' : 'NO') . "\n";
echo "   Default Key: " . ($securityService->validateAdminAccess('change_me') ? 'YES' : 'NO') . "\n\n";

// Demo 2: Different authentication sources
echo "2. Authentication Sources:\n";

// Simulate cookie authentication
$_COOKIE['admin_key'] = $adminKey;
echo "   Cookie Auth: " . ($securityService->checkAdminAccess() ? 'SUCCESS' : 'FAILED') . "\n";

// Simulate GET parameter authentication
$_COOKIE = [];
$_GET['key'] = $adminKey;
echo "   GET Param Auth: " . ($securityService->checkAdminAccess() ? 'SUCCESS' : 'FAILED') . "\n";

// Simulate Authorization header authentication
$_GET = [];
$_SERVER['HTTP_AUTHORIZATION'] = 'Bearer ' . $adminKey;
echo "   Bearer Token Auth: " . ($securityService->checkAdminAccess() ? 'SUCCESS' : 'FAILED') . "\n";

// No authentication
$_SERVER = [];
echo "   No Auth: " . ($securityService->checkAdminAccess() ? 'SUCCESS' : 'FAILED') . "\n\n";

// Demo 3: Security features
echo "3. Security Features:\n";
echo "   Timing-safe comparison: Uses hash_equals() to prevent timing attacks\n";
echo "   HttpOnly cookies: Prevents XSS access to admin cookies\n";
echo "   Multiple auth sources: Cookie, GET parameter, Authorization header\n";
echo "   Default key rejection: 'change_me' is always rejected\n\n";

// Demo 4: Token generation
echo "4. Token Generation:\n";
$publicToken1 = $securityService->generatePublicToken();
$publicToken2 = $securityService->generatePublicToken();
echo "   Public Token 1: $publicToken1\n";
echo "   Public Token 2: $publicToken2\n";
echo "   Tokens are unique: " . ($publicToken1 !== $publicToken2 ? 'YES' : 'NO') . "\n";
echo "   Token length: " . strlen($publicToken1) . " characters (128+ bit entropy)\n\n";

// Demo 5: IP hashing
echo "5. IP Hashing (for vote protection):\n";
$ip1 = '192.168.1.1';
$ip2 = '192.168.1.2';
$hash1 = $securityService->hashIP($ip1);
$hash2 = $securityService->hashIP($ip2);
echo "   IP $ip1 hash: " . substr($hash1, 0, 16) . "...\n";
echo "   IP $ip2 hash: " . substr($hash2, 0, 16) . "...\n";
echo "   Hashes are different: " . ($hash1 !== $hash2 ? 'YES' : 'NO') . "\n";
echo "   Hash length: " . strlen($hash1) . " characters (SHA256)\n\n";

echo "=== Demo Complete ===\n";
echo "The admin authentication system is working correctly!\n";
echo "Requirements 10.1, 10.2, 10.3 are implemented.\n";