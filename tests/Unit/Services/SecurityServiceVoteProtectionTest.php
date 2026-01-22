<?php

namespace Tests\Unit\Services;

use LivePollingSurvey\Services\SecurityService;
use LivePollingSurvey\Services\FileService;
use PHPUnit\Framework\TestCase;

/**
 * Tests für Vote Protection mit SHA256-Token-Hashing
 * Requirements: 7.1, 7.2, 7.3, 7.5
 */
class SecurityServiceVoteProtectionTest extends TestCase
{
    private SecurityService $securityService;
    private string $testDataDir;
    
    protected function setUp(): void
    {
        $this->securityService = new SecurityService();
        $this->testDataDir = sys_get_temp_dir() . '/test_vote_protection_' . uniqid();
        
        // Create test data directory
        if (!is_dir($this->testDataDir)) {
            mkdir($this->testDataDir, 0755, true);
        }
        
        // Create voters subdirectory
        $votersDir = $this->testDataDir . '/voters';
        if (!is_dir($votersDir)) {
            mkdir($votersDir, 0755, true);
        }
        
        // Override data path for testing
        $this->overrideDataPath();
    }
    
    protected function tearDown(): void
    {
        // Clean up test directory
        $this->removeDirectory($this->testDataDir);
    }
    
    private function overrideDataPath(): void
    {
        // We need to modify the paths in SecurityService methods
        // For now, we'll work with the actual data directory structure
        if (!is_dir('data/voters')) {
            mkdir('data/voters', 0755, true);
        }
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
    
    public function testGetOrCreateVoteTokenCreatesNewToken(): void
    {
        // Clear any existing cookie
        unset($_COOKIE['vote_token']);
        
        $token = $this->securityService->getOrCreateVoteToken();
        
        $this->assertNotEmpty($token);
        $this->assertEquals(32, strlen($token)); // 16 bytes = 32 hex chars
        $this->assertMatchesRegularExpression('/^[a-f0-9]{32}$/', $token);
    }
    
    public function testGetOrCreateVoteTokenReturnsExistingToken(): void
    {
        $existingToken = 'abcdef1234567890abcdef1234567890';
        $_COOKIE['vote_token'] = $existingToken;
        
        $token = $this->securityService->getOrCreateVoteToken();
        
        $this->assertEquals($existingToken, $token);
    }
    
    public function testHasVotedReadOnlyReturnsFalseForNonExistentFile(): void
    {
        $surveyId = 'test_survey_' . uniqid();
        $voteToken = 'test_token_123';
        
        $hasVoted = $this->securityService->hasVotedReadOnly($surveyId, $voteToken);
        
        $this->assertFalse($hasVoted);
    }
    
    public function testHasVotedReadOnlyReturnsFalseForEmptyFile(): void
    {
        $surveyId = 'test_survey_' . uniqid();
        $voteToken = 'test_token_123';
        $votersPath = "data/voters/{$surveyId}.json";
        
        // Create empty voters file
        file_put_contents($votersPath, '{"votedTokens":[]}');
        
        $hasVoted = $this->securityService->hasVotedReadOnly($surveyId, $voteToken);
        
        $this->assertFalse($hasVoted);
        
        // Cleanup
        unlink($votersPath);
    }
    
    public function testHasVotedReadOnlyReturnsTrueForExistingToken(): void
    {
        $surveyId = 'test_survey_' . uniqid();
        $voteToken = 'test_token_123';
        $tokenHash = hash('sha256', $voteToken);
        $votersPath = "data/voters/{$surveyId}.json";
        
        // Create voters file with existing token hash
        $voters = [
            'votedTokens' => [$tokenHash],
            'lastUpdated' => date('c')
        ];
        file_put_contents($votersPath, json_encode($voters));
        
        $hasVoted = $this->securityService->hasVotedReadOnly($surveyId, $voteToken);
        
        $this->assertTrue($hasVoted);
        
        // Cleanup
        unlink($votersPath);
    }
    
    public function testHasVotedReadOnlyHandlesCorruptedFile(): void
    {
        $surveyId = 'test_survey_' . uniqid();
        $voteToken = 'test_token_123';
        $votersPath = "data/voters/{$surveyId}.json";
        
        // Create corrupted JSON file
        file_put_contents($votersPath, 'invalid json content');
        
        $hasVoted = $this->securityService->hasVotedReadOnly($surveyId, $voteToken);
        
        $this->assertFalse($hasVoted); // Should handle gracefully
        
        // Cleanup
        unlink($votersPath);
    }
    
    public function testTryMarkAsVotedSucceedsForNewToken(): void
    {
        $surveyId = 'test_survey_' . uniqid();
        $voteToken = 'test_token_123';
        $tokenHash = hash('sha256', $voteToken);
        $votersPath = "data/voters/{$surveyId}.json";
        
        $success = $this->securityService->tryMarkAsVoted($surveyId, $voteToken);
        
        $this->assertTrue($success);
        
        // Verify file was created and contains the token hash
        $this->assertFileExists($votersPath);
        $content = file_get_contents($votersPath);
        $voters = json_decode($content, true);
        
        $this->assertIsArray($voters);
        $this->assertArrayHasKey('votedTokens', $voters);
        $this->assertContains($tokenHash, $voters['votedTokens']);
        $this->assertArrayHasKey('lastUpdated', $voters);
        
        // Cleanup
        unlink($votersPath);
    }
    
    public function testTryMarkAsVotedFailsForDuplicateToken(): void
    {
        $surveyId = 'test_survey_' . uniqid();
        $voteToken = 'test_token_123';
        $tokenHash = hash('sha256', $voteToken);
        $votersPath = "data/voters/{$surveyId}.json";
        
        // Pre-populate with existing token
        $voters = [
            'votedTokens' => [$tokenHash],
            'lastUpdated' => date('c')
        ];
        file_put_contents($votersPath, json_encode($voters));
        
        $success = $this->securityService->tryMarkAsVoted($surveyId, $voteToken);
        
        $this->assertFalse($success);
        
        // Verify file wasn't modified (no duplicate entry)
        $content = file_get_contents($votersPath);
        $updatedVoters = json_decode($content, true);
        $this->assertCount(1, $updatedVoters['votedTokens']);
        $this->assertEquals($tokenHash, $updatedVoters['votedTokens'][0]);
        
        // Cleanup
        unlink($votersPath);
    }
    
    public function testTryMarkAsVotedHandlesCorruptedFile(): void
    {
        $surveyId = 'test_survey_' . uniqid();
        $voteToken = 'test_token_123';
        $tokenHash = hash('sha256', $voteToken);
        $votersPath = "data/voters/{$surveyId}.json";
        
        // Create corrupted JSON file
        file_put_contents($votersPath, 'invalid json content');
        
        $success = $this->securityService->tryMarkAsVoted($surveyId, $voteToken);
        
        $this->assertTrue($success); // Should handle gracefully and reinitialize
        
        // Verify file was reinitialized correctly
        $content = file_get_contents($votersPath);
        $voters = json_decode($content, true);
        
        $this->assertIsArray($voters);
        $this->assertArrayHasKey('votedTokens', $voters);
        $this->assertContains($tokenHash, $voters['votedTokens']);
        
        // Cleanup
        unlink($votersPath);
    }
    
    public function testAtomicCheckAndSetOperation(): void
    {
        $surveyId = 'test_survey_' . uniqid();
        $voteToken = 'test_token_123';
        $votersPath = "data/voters/{$surveyId}.json";
        
        // First attempt should succeed
        $success1 = $this->securityService->tryMarkAsVoted($surveyId, $voteToken);
        $this->assertTrue($success1);
        
        // Second attempt with same token should fail (atomic check-and-set)
        $success2 = $this->securityService->tryMarkAsVoted($surveyId, $voteToken);
        $this->assertFalse($success2);
        
        // Verify only one entry exists
        $content = file_get_contents($votersPath);
        $voters = json_decode($content, true);
        $this->assertCount(1, $voters['votedTokens']);
        
        // Cleanup
        unlink($votersPath);
    }
    
    public function testSHA256TokenHashing(): void
    {
        $surveyId = 'test_survey_' . uniqid();
        $voteToken = 'test_token_123';
        $expectedHash = hash('sha256', $voteToken);
        $votersPath = "data/voters/{$surveyId}.json";
        
        $this->securityService->tryMarkAsVoted($surveyId, $voteToken);
        
        // Verify that SHA256 hash is stored, not the original token
        $content = file_get_contents($votersPath);
        $voters = json_decode($content, true);
        
        $this->assertContains($expectedHash, $voters['votedTokens']);
        $this->assertNotContains($voteToken, $voters['votedTokens']); // Original token should not be stored
        
        // Cleanup
        unlink($votersPath);
    }
    
    public function testIntegrationReadOnlyAndMarkAsVoted(): void
    {
        $surveyId = 'test_survey_' . uniqid();
        $voteToken = 'test_token_123';
        $votersPath = "data/voters/{$surveyId}.json";
        
        // Initially should not have voted
        $this->assertFalse($this->securityService->hasVotedReadOnly($surveyId, $voteToken));
        
        // Mark as voted
        $success = $this->securityService->tryMarkAsVoted($surveyId, $voteToken);
        $this->assertTrue($success);
        
        // Now should show as voted
        $this->assertTrue($this->securityService->hasVotedReadOnly($surveyId, $voteToken));
        
        // Trying to mark again should fail
        $success2 = $this->securityService->tryMarkAsVoted($surveyId, $voteToken);
        $this->assertFalse($success2);
        
        // Should still show as voted
        $this->assertTrue($this->securityService->hasVotedReadOnly($surveyId, $voteToken));
        
        // Cleanup
        unlink($votersPath);
    }
}