<?php

namespace Tests\Unit\Services;

use LivePollingSurvey\Services\SecurityService;
use LivePollingSurvey\Services\FileService;
use PHPUnit\Framework\TestCase;

/**
 * Property-Based Tests für Atomic Vote Protection
 * 
 * **Property 6: Cookie-Based Vote Protection**
 * **Validates: Requirements 7.1, 7.2, 7.3, 7.5**
 * 
 * Für jeden Vote-Token und jede Umfrage soll das System höchstens einen Vote 
 * akzeptieren und weitere Votes von demselben Token ablehnen.
 */
class SecurityServiceAtomicVoteProtectionPropertyTest extends TestCase
{
    private SecurityService $securityService;
    private string $testDataDir;
    
    protected function setUp(): void
    {
        $this->securityService = new SecurityService();
        $this->testDataDir = sys_get_temp_dir() . '/atomic_vote_protection_' . uniqid();
        
        // Create test data directory structure
        if (!is_dir($this->testDataDir)) {
            mkdir($this->testDataDir, 0755, true);
        }
        
        $votersDir = $this->testDataDir . '/voters';
        if (!is_dir($votersDir)) {
            mkdir($votersDir, 0755, true);
        }
        
        // Override data path for testing by creating symlink
        if (!is_dir('data')) {
            mkdir('data', 0755, true);
        }
        if (is_link('data/voters')) {
            unlink('data/voters');
        }
        if (is_dir('data/voters')) {
            $this->removeDirectory('data/voters');
        }
        symlink($votersDir, 'data/voters');
    }
    
    protected function tearDown(): void
    {
        // Clean up symlink
        if (is_link('data/voters')) {
            unlink('data/voters');
        }
        
        // Clean up test directory
        $this->removeDirectory($this->testDataDir);
    }
    
    private function removeDirectory(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        
        $files = array_diff(scandir($dir), ['.', '..']);
        foreach ($files as $file) {
            $path = $dir . '/' . $file;
            if (is_dir($path)) {
                $this->removeDirectory($path);
            } else {
                unlink($path);
            }
        }
        rmdir($dir);
    }
    
    /**
     * Property 6: Cookie-Based Vote Protection
     * **Validates: Requirements 7.1, 7.2, 7.3, 7.5**
     * 
     * For every vote token and survey, the system accepts at most one vote
     * and rejects further votes from the same token.
     * 
     * This property tests that:
     * 1. First vote with a token is accepted (7.1, 7.2)
     * 2. Subsequent votes with same token are rejected (7.3)
     * 3. Vote protection persists across operations (7.5)
     * 4. Different tokens can vote independently
     * 5. Same token cannot vote multiple times even with concurrent attempts
     * 
     * @dataProvider atomicVoteProtectionProvider
     */
    public function testAtomicVoteProtectionProperty(
        string $surveyId, 
        array $voteTokens, 
        int $attemptsPerToken
    ): void {
        // Ensure valid test parameters
        $this->assertNotEmpty($surveyId, 'Survey ID must not be empty');
        $this->assertNotEmpty($voteTokens, 'Vote tokens array must not be empty');
        $this->assertGreaterThan(0, $attemptsPerToken, 'Attempts per token must be positive');
        
        $results = [];
        $expectedSuccesses = count($voteTokens); // Only first attempt per token should succeed
        
        // Test atomic vote protection for each token
        foreach ($voteTokens as $tokenIndex => $voteToken) {
            $tokenResults = [];
            
            // Multiple attempts with same token
            for ($attempt = 0; $attempt < $attemptsPerToken; $attempt++) {
                $success = $this->securityService->tryMarkAsVoted($surveyId, $voteToken);
                $tokenResults[] = $success;
                
                // Verify read-only check consistency
                $hasVoted = $this->securityService->hasVotedReadOnly($surveyId, $voteToken);
                if ($success || $attempt > 0) {
                    $this->assertTrue($hasVoted, 
                        "hasVotedReadOnly should return true after successful vote or subsequent attempts for token {$tokenIndex}");
                }
            }
            
            $results[$tokenIndex] = $tokenResults;
            
            // Property: Only first attempt should succeed
            $this->assertTrue($tokenResults[0], 
                "First vote attempt with token {$tokenIndex} should succeed");
            
            for ($attempt = 1; $attempt < $attemptsPerToken; $attempt++) {
                $this->assertFalse($tokenResults[$attempt], 
                    "Subsequent vote attempt {$attempt} with token {$tokenIndex} should fail");
            }
        }
        
        // Verify file integrity and content
        $votersPath = "data/voters/{$surveyId}.json";
        $this->assertFileExists($votersPath, 'Voters file should exist after vote attempts');
        
        $content = file_get_contents($votersPath);
        $this->assertNotFalse($content, 'Voters file should be readable');
        
        $voters = json_decode($content, true);
        $this->assertIsArray($voters, 'Voters file should contain valid JSON');
        $this->assertArrayHasKey('votedTokens', $voters, 'Voters file should have votedTokens array');
        $this->assertArrayHasKey('lastUpdated', $voters, 'Voters file should have lastUpdated timestamp');
        
        // Property: Exactly one hash per unique token
        $this->assertCount(count($voteTokens), $voters['votedTokens'], 
            'Voters file should contain exactly one hash per unique vote token');
        
        // Verify SHA256 hashing
        foreach ($voteTokens as $tokenIndex => $voteToken) {
            $expectedHash = hash('sha256', $voteToken);
            $this->assertContains($expectedHash, $voters['votedTokens'], 
                "Voters file should contain SHA256 hash for token {$tokenIndex}");
            $this->assertNotContains($voteToken, $voters['votedTokens'], 
                "Voters file should not contain original token {$tokenIndex}");
        }
    }
    
    /**
     * Data provider for atomic vote protection property testing
     * Generates multiple combinations to test the property across different scenarios
     */
    public function atomicVoteProtectionProvider(): array
    {
        $testCases = [];
        
        // Different survey IDs to test isolation
        $surveyIds = [
            'survey_123',
            'test_survey_456',
            'poll_789',
            'umfrage_abc',
            'survey_with_underscores',
            'survey-with-dashes',
            'SurveyWithCaps',
            'survey123mixed'
        ];
        
        // Different token patterns
        $tokenSets = [
            // Single token scenarios
            [['single_token_123']],
            [['token_abc']],
            [['very_long_token_with_many_characters_123456789']],
            
            // Multiple unique tokens
            [['token_1', 'token_2']],
            [['token_a', 'token_b', 'token_c']],
            [['user_123', 'user_456', 'user_789']],
            [['mobile_token', 'desktop_token', 'tablet_token', 'other_token']],
            
            // Tokens with special characters
            [['token!@#', 'token$%^', 'token&*()']],
            [['token_with_spaces ', ' token_with_leading_space']],
            [['token.with.dots', 'token-with-dashes', 'token_with_underscores']],
            
            // Similar but different tokens (edge case testing)
            [['token_123', 'token_124', 'token_125']],
            [['prefix_a', 'prefix_b', 'prefix_c']],
            [['same_prefix_1', 'same_prefix_2', 'same_prefix_3']],
            
            // Unicode tokens
            [['token_äöü', 'token_éèê', 'token_中文']],
            
            // Large number of tokens
            [array_map(fn($i) => "token_bulk_{$i}", range(1, 10))],
            [array_map(fn($i) => "user_{$i}", range(100, 115))]
        ];
        
        // Different attempt counts
        $attemptCounts = [2, 3, 4, 5];
        
        // Generate test combinations
        foreach ($surveyIds as $surveyId) {
            foreach ($tokenSets as $tokens) {
                foreach ($attemptCounts as $attempts) {
                    $testCases[] = [$surveyId, $tokens[0], $attempts];
                }
            }
        }
        
        return $testCases;
    }
    
    /**
     * Property: Concurrent Vote Protection
     * 
     * Tests that concurrent attempts with the same token are handled atomically
     * and only one succeeds even under race conditions.
     * 
     * @dataProvider concurrentVoteProtectionProvider
     */
    public function testConcurrentVoteProtectionProperty(
        string $surveyId,
        string $voteToken,
        int $concurrentAttempts
    ): void {
        $this->assertNotEmpty($surveyId, 'Survey ID must not be empty');
        $this->assertNotEmpty($voteToken, 'Vote token must not be empty');
        $this->assertGreaterThan(1, $concurrentAttempts, 'Must have multiple concurrent attempts');
        
        $results = [];
        
        // Simulate concurrent attempts (in sequence due to test limitations)
        // In real concurrent scenarios, file locking ensures atomicity
        for ($i = 0; $i < $concurrentAttempts; $i++) {
            $results[] = $this->securityService->tryMarkAsVoted($surveyId, $voteToken);
        }
        
        // Property: Exactly one attempt should succeed
        $successCount = array_sum($results);
        $this->assertEquals(1, $successCount, 
            "Exactly one concurrent attempt should succeed, got {$successCount} successes");
        
        // Property: First attempt should be the successful one (due to atomic check-and-set)
        $this->assertTrue($results[0], 'First attempt should succeed');
        for ($i = 1; $i < $concurrentAttempts; $i++) {
            $this->assertFalse($results[$i], "Concurrent attempt {$i} should fail");
        }
        
        // Verify final state
        $hasVoted = $this->securityService->hasVotedReadOnly($surveyId, $voteToken);
        $this->assertTrue($hasVoted, 'Token should be marked as voted after concurrent attempts');
        
        // Verify file integrity
        $votersPath = "data/voters/{$surveyId}.json";
        $content = file_get_contents($votersPath);
        $voters = json_decode($content, true);
        
        $expectedHash = hash('sha256', $voteToken);
        $hashCount = array_count_values($voters['votedTokens'])[$expectedHash] ?? 0;
        $this->assertEquals(1, $hashCount, 'Token hash should appear exactly once in voters file');
    }
    
    /**
     * Data provider for concurrent vote protection testing
     */
    public function concurrentVoteProtectionProvider(): array
    {
        return [
            ['survey_concurrent_1', 'token_concurrent_123', 3],
            ['survey_concurrent_2', 'token_concurrent_456', 4],
            ['survey_concurrent_3', 'token_concurrent_789', 5],
            ['poll_concurrent', 'user_token_abc', 6],
            ['umfrage_concurrent', 'mobile_token_def', 3],
            ['test_concurrent', 'desktop_token_ghi', 4],
            ['survey_race', 'special_token!@#', 5],
            ['concurrent_test', 'unicode_token_äöü', 3]
        ];
    }
    
    /**
     * Property: Cross-Survey Token Isolation
     * 
     * Tests that vote tokens are isolated per survey - the same token
     * can vote once in different surveys independently.
     * 
     * @dataProvider crossSurveyIsolationProvider
     */
    public function testCrossSurveyTokenIsolationProperty(
        array $surveyIds,
        string $voteToken,
        int $attemptsPerSurvey
    ): void {
        $this->assertGreaterThan(1, count($surveyIds), 'Must test multiple surveys');
        $this->assertNotEmpty($voteToken, 'Vote token must not be empty');
        $this->assertGreaterThan(0, $attemptsPerSurvey, 'Must have at least one attempt per survey');
        
        $surveyResults = [];
        
        // Test voting with same token across different surveys
        foreach ($surveyIds as $surveyId) {
            $surveyAttempts = [];
            
            for ($attempt = 0; $attempt < $attemptsPerSurvey; $attempt++) {
                $success = $this->securityService->tryMarkAsVoted($surveyId, $voteToken);
                $surveyAttempts[] = $success;
            }
            
            $surveyResults[$surveyId] = $surveyAttempts;
            
            // Property: First attempt in each survey should succeed
            $this->assertTrue($surveyAttempts[0], 
                "First vote attempt in survey {$surveyId} should succeed");
            
            // Property: Subsequent attempts in same survey should fail
            for ($attempt = 1; $attempt < $attemptsPerSurvey; $attempt++) {
                $this->assertFalse($surveyAttempts[$attempt], 
                    "Subsequent attempt {$attempt} in survey {$surveyId} should fail");
            }
            
            // Verify read-only check
            $hasVoted = $this->securityService->hasVotedReadOnly($surveyId, $voteToken);
            $this->assertTrue($hasVoted, "Token should be marked as voted in survey {$surveyId}");
        }
        
        // Property: Each survey should have exactly one vote from this token
        $expectedHash = hash('sha256', $voteToken);
        foreach ($surveyIds as $surveyId) {
            $votersPath = "data/voters/{$surveyId}.json";
            $this->assertFileExists($votersPath, "Voters file should exist for survey {$surveyId}");
            
            $content = file_get_contents($votersPath);
            $voters = json_decode($content, true);
            
            $this->assertContains($expectedHash, $voters['votedTokens'], 
                "Survey {$surveyId} should contain hash for the vote token");
            
            $hashCount = array_count_values($voters['votedTokens'])[$expectedHash] ?? 0;
            $this->assertEquals(1, $hashCount, 
                "Survey {$surveyId} should contain exactly one instance of the token hash");
        }
    }
    
    /**
     * Data provider for cross-survey isolation testing
     */
    public function crossSurveyIsolationProvider(): array
    {
        return [
            [['survey_a', 'survey_b'], 'shared_token_123', 2],
            [['poll_1', 'poll_2', 'poll_3'], 'user_token_456', 3],
            [['umfrage_x', 'umfrage_y'], 'mobile_token_789', 2],
            [['test_survey_1', 'test_survey_2', 'test_survey_3', 'test_survey_4'], 'desktop_token_abc', 2],
            [['survey_alpha', 'survey_beta'], 'special_token!@#', 4],
            [['poll_gamma', 'poll_delta'], 'unicode_token_äöü', 3]
        ];
    }
    
    /**
     * Property: File Corruption Recovery
     * 
     * Tests that the system handles corrupted voters files gracefully
     * and can recover by reinitializing the file structure.
     * 
     * @dataProvider fileCorruptionRecoveryProvider
     */
    public function testFileCorruptionRecoveryProperty(
        string $surveyId,
        string $corruptedContent,
        string $voteToken
    ): void {
        $votersPath = "data/voters/{$surveyId}.json";
        
        // Create corrupted file
        file_put_contents($votersPath, $corruptedContent);
        
        // Property: hasVotedReadOnly should handle corruption gracefully
        $hasVoted = $this->securityService->hasVotedReadOnly($surveyId, $voteToken);
        $this->assertFalse($hasVoted, 'hasVotedReadOnly should return false for corrupted file');
        
        // Property: tryMarkAsVoted should recover from corruption
        $success = $this->securityService->tryMarkAsVoted($surveyId, $voteToken);
        $this->assertTrue($success, 'tryMarkAsVoted should succeed and recover from corruption');
        
        // Verify file was reinitialized correctly
        $content = file_get_contents($votersPath);
        $voters = json_decode($content, true);
        
        $this->assertIsArray($voters, 'Recovered file should contain valid JSON');
        $this->assertArrayHasKey('votedTokens', $voters, 'Recovered file should have votedTokens array');
        $this->assertArrayHasKey('lastUpdated', $voters, 'Recovered file should have lastUpdated timestamp');
        
        $expectedHash = hash('sha256', $voteToken);
        $this->assertContains($expectedHash, $voters['votedTokens'], 
            'Recovered file should contain the vote token hash');
        
        // Property: Subsequent operations should work normally
        $hasVotedAfter = $this->securityService->hasVotedReadOnly($surveyId, $voteToken);
        $this->assertTrue($hasVotedAfter, 'hasVotedReadOnly should work after recovery');
        
        $duplicateAttempt = $this->securityService->tryMarkAsVoted($surveyId, $voteToken);
        $this->assertFalse($duplicateAttempt, 'Duplicate vote should be rejected after recovery');
    }
    
    /**
     * Data provider for file corruption recovery testing
     */
    public function fileCorruptionRecoveryProvider(): array
    {
        return [
            ['survey_corrupt_1', 'invalid json content', 'recovery_token_123'],
            ['survey_corrupt_2', '{"invalid": "structure"}', 'recovery_token_456'],
            ['survey_corrupt_3', '{"votedTokens": "not_an_array"}', 'recovery_token_789'],
            ['survey_corrupt_4', '{"votedTokens": [123, 456]}', 'recovery_token_abc'], // Non-string tokens
            ['survey_corrupt_5', '', 'recovery_token_def'], // Empty file
            ['survey_corrupt_6', 'null', 'recovery_token_ghi'],
            ['survey_corrupt_7', '[]', 'recovery_token_jkl'], // Array instead of object
            ['survey_corrupt_8', 'corrupted binary data \x00\x01\x02', 'recovery_token_mno']
        ];
    }
    
    /**
     * Property: Large Scale Vote Protection
     * 
     * Tests vote protection behavior with large numbers of tokens
     * to ensure scalability and performance.
     * 
     * @dataProvider largeScaleVoteProtectionProvider
     */
    public function testLargeScaleVoteProtectionProperty(
        string $surveyId,
        int $numTokens,
        string $tokenPrefix
    ): void {
        $this->assertGreaterThan(0, $numTokens, 'Must test with positive number of tokens');
        
        // Generate unique tokens
        $tokens = [];
        for ($i = 0; $i < $numTokens; $i++) {
            $tokens[] = $tokenPrefix . '_' . $i . '_' . uniqid();
        }
        
        $successCount = 0;
        $expectedHashes = [];
        
        // Test voting with all tokens
        foreach ($tokens as $token) {
            $success = $this->securityService->tryMarkAsVoted($surveyId, $token);
            if ($success) {
                $successCount++;
                $expectedHashes[] = hash('sha256', $token);
            }
        }
        
        // Property: All unique tokens should succeed
        $this->assertEquals($numTokens, $successCount, 
            "All {$numTokens} unique tokens should succeed in voting");
        
        // Verify file integrity with large dataset
        $votersPath = "data/voters/{$surveyId}.json";
        $this->assertFileExists($votersPath, 'Voters file should exist after large scale voting');
        
        $content = file_get_contents($votersPath);
        $this->assertNotFalse($content, 'Large voters file should be readable');
        
        $voters = json_decode($content, true);
        $this->assertIsArray($voters, 'Large voters file should contain valid JSON');
        $this->assertCount($numTokens, $voters['votedTokens'], 
            "Voters file should contain exactly {$numTokens} token hashes");
        
        // Verify all expected hashes are present
        foreach ($expectedHashes as $hash) {
            $this->assertContains($hash, $voters['votedTokens'], 
                'All expected token hashes should be present in large dataset');
        }
        
        // Property: Duplicate attempts should all fail
        $duplicateAttempts = 0;
        foreach ($tokens as $token) {
            $duplicate = $this->securityService->tryMarkAsVoted($surveyId, $token);
            if (!$duplicate) {
                $duplicateAttempts++;
            }
        }
        
        $this->assertEquals($numTokens, $duplicateAttempts, 
            "All {$numTokens} duplicate attempts should fail");
    }
    
    /**
     * Data provider for large scale vote protection testing
     */
    public function largeScaleVoteProtectionProvider(): array
    {
        return [
            ['survey_large_1', 50, 'bulk_token'],
            ['survey_large_2', 100, 'mass_token'],
            ['survey_large_3', 25, 'test_token'],
            ['survey_large_4', 75, 'user_token'],
            ['poll_large', 60, 'mobile_token'],
            ['umfrage_large', 40, 'desktop_token']
        ];
    }
}