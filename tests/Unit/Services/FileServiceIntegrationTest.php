<?php

namespace Tests\Unit\Services;

use PHPUnit\Framework\TestCase;
use LivePollingSurvey\Services\FileService;

class FileServiceIntegrationTest extends TestCase
{
    private FileService $fileService;
    private string $testDir;
    
    protected function setUp(): void
    {
        $this->fileService = new FileService();
        $this->testDir = sys_get_temp_dir() . '/fileservice_integration_test_' . uniqid();
        mkdir($this->testDir, 0755, true);
    }
    
    protected function tearDown(): void
    {
        // Cleanup test directory
        $this->removeDirectory($this->testDir);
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
    
    public function testJsonConfigurationManagement(): void
    {
        $configPath = $this->testDir . '/survey/config.json';
        
        // Initial survey configuration
        $initialConfig = [
            'id' => 'survey_123',
            'question' => 'What is your favorite programming language?',
            'options' => ['PHP', 'JavaScript', 'Python'],
            'publicToken' => 'abc123def456',
            'createdAt' => '2024-01-15T10:30:00Z'
        ];
        
        // Create initial configuration
        $result = $this->fileService->writeWithLock($configPath, function($currentData) use ($initialConfig) {
            $this->assertEquals('', $currentData); // New file
            return json_encode($initialConfig, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        });
        
        $this->assertTrue($result);
        $this->assertFileExists($configPath);
        
        // Verify configuration was saved correctly
        $savedConfig = json_decode(file_get_contents($configPath), true);
        $this->assertEquals($initialConfig, $savedConfig);
        
        // Update configuration (add option)
        $result = $this->fileService->writeWithLock($configPath, function($currentData) use ($initialConfig) {
            $config = json_decode($currentData, true);
            $this->assertEquals($initialConfig, $config);
            
            // Add new option
            $config['options'][] = 'Java';
            $config['updatedAt'] = '2024-01-15T11:00:00Z';
            
            return json_encode($config, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        });
        
        $this->assertTrue($result);
        
        // Verify update
        $updatedConfig = json_decode(file_get_contents($configPath), true);
        $this->assertCount(4, $updatedConfig['options']);
        $this->assertContains('Java', $updatedConfig['options']);
        $this->assertEquals('2024-01-15T11:00:00Z', $updatedConfig['updatedAt']);
    }
    
    public function testVoteCountsManagement(): void
    {
        $countsPath = $this->testDir . '/survey/counts.json';
        
        // Initialize vote counts
        $result = $this->fileService->writeWithLock($countsPath, function($currentData) {
            $this->assertEquals('', $currentData);
            
            $counts = [
                'version' => 1,
                'totalVotes' => 0,
                'optionCounts' => [0, 0, 0], // 3 options
                'lastUpdated' => date('c')
            ];
            
            return json_encode($counts, JSON_UNESCAPED_UNICODE);
        });
        
        $this->assertTrue($result);
        
        // Simulate multiple votes
        for ($i = 0; $i < 5; $i++) {
            $optionIndex = $i % 3; // Distribute votes across options
            
            $result = $this->fileService->writeWithLock($countsPath, function($currentData) use ($optionIndex) {
                $counts = json_decode($currentData, true);
                
                $counts['version']++;
                $counts['totalVotes']++;
                $counts['optionCounts'][$optionIndex]++;
                $counts['lastUpdated'] = date('c');
                
                return json_encode($counts, JSON_UNESCAPED_UNICODE);
            });
            
            $this->assertTrue($result);
        }
        
        // Verify final counts
        $finalCounts = json_decode(file_get_contents($countsPath), true);
        $this->assertEquals(6, $finalCounts['version']); // Initial + 5 votes
        $this->assertEquals(5, $finalCounts['totalVotes']);
        $this->assertEquals([2, 2, 1], $finalCounts['optionCounts']); // Distribution: 0,1,2,0,1
    }
    
    public function testVoterTrackingWithHashes(): void
    {
        $votersPath = $this->testDir . '/voters/survey_123.json';
        
        $voteTokens = ['token1', 'token2', 'token3'];
        
        foreach ($voteTokens as $token) {
            $tokenHash = hash('sha256', $token);
            
            $result = $this->fileService->writeWithLock($votersPath, function($currentData) use ($tokenHash) {
                $voters = json_decode($currentData ?: '{"votedTokens":[]}', true);
                
                // Check if already voted (atomic check-and-set)
                if (in_array($tokenHash, $voters['votedTokens'], true)) {
                    return null; // No-Op: already voted
                }
                
                // Mark as voted
                $voters['votedTokens'][] = $tokenHash;
                $voters['lastUpdated'] = date('c');
                
                return json_encode($voters, JSON_UNESCAPED_UNICODE);
            });
            
            $this->assertTrue($result);
        }
        
        // Verify all tokens are tracked
        $voters = json_decode(file_get_contents($votersPath), true);
        $this->assertCount(3, $voters['votedTokens']);
        
        // Test duplicate vote prevention
        $duplicateResult = $this->fileService->writeWithLock($votersPath, function($currentData) use ($voteTokens) {
            $tokenHash = hash('sha256', $voteTokens[0]); // Try first token again
            $voters = json_decode($currentData, true);
            
            if (in_array($tokenHash, $voters['votedTokens'], true)) {
                return null; // No-Op: already voted
            }
            
            $voters['votedTokens'][] = $tokenHash;
            return json_encode($voters, JSON_UNESCAPED_UNICODE);
        });
        
        $this->assertTrue($duplicateResult); // Mutator executed (No-Op)
        
        // Verify count didn't change
        $votersAfterDuplicate = json_decode(file_get_contents($votersPath), true);
        $this->assertCount(3, $votersAfterDuplicate['votedTokens']); // Still 3, not 4
    }
    
    public function testComplexSurveyWorkflow(): void
    {
        $surveyDir = $this->testDir . '/surveys/survey_456';
        $configPath = $surveyDir . '/config.json';
        $countsPath = $surveyDir . '/counts.json';
        $votersPath = $this->testDir . '/voters/survey_456.json';
        
        // 1. Create survey
        $survey = [
            'id' => 'survey_456',
            'question' => 'Which framework do you prefer?',
            'options' => ['Laravel', 'Symfony', 'CodeIgniter'],
            'publicToken' => 'xyz789abc123',
            'createdAt' => date('c')
        ];
        
        $result = $this->fileService->writeWithLock($configPath, function($currentData) use ($survey) {
            return json_encode($survey, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        });
        $this->assertTrue($result);
        
        // 2. Initialize counts
        $result = $this->fileService->writeWithLock($countsPath, function($currentData) {
            return json_encode([
                'version' => 0,
                'totalVotes' => 0,
                'optionCounts' => [0, 0, 0],
                'lastUpdated' => date('c')
            ], JSON_UNESCAPED_UNICODE);
        });
        $this->assertTrue($result);
        
        // 3. Simulate voting workflow
        $votes = [
            ['token' => 'user1', 'option' => 0], // Laravel
            ['token' => 'user2', 'option' => 1], // Symfony
            ['token' => 'user3', 'option' => 0], // Laravel
            ['token' => 'user1', 'option' => 2], // Duplicate attempt (should be no-op)
        ];
        
        foreach ($votes as $vote) {
            $tokenHash = hash('sha256', $vote['token']);
            
            // Check if already voted
            $alreadyVoted = false;
            if (file_exists($votersPath)) {
                $voters = json_decode(file_get_contents($votersPath), true);
                $alreadyVoted = in_array($tokenHash, $voters['votedTokens'] ?? [], true);
            }
            
            if (!$alreadyVoted) {
                // Mark as voted
                $result = $this->fileService->writeWithLock($votersPath, function($currentData) use ($tokenHash) {
                    $voters = json_decode($currentData ?: '{"votedTokens":[]}', true);
                    $voters['votedTokens'][] = $tokenHash;
                    $voters['lastUpdated'] = date('c');
                    return json_encode($voters, JSON_UNESCAPED_UNICODE);
                });
                $this->assertTrue($result);
                
                // Update counts
                $result = $this->fileService->writeWithLock($countsPath, function($currentData) use ($vote) {
                    $counts = json_decode($currentData, true);
                    $counts['version']++;
                    $counts['totalVotes']++;
                    $counts['optionCounts'][$vote['option']]++;
                    $counts['lastUpdated'] = date('c');
                    return json_encode($counts, JSON_UNESCAPED_UNICODE);
                });
                $this->assertTrue($result);
            }
        }
        
        // 4. Verify final state
        $finalCounts = json_decode(file_get_contents($countsPath), true);
        $this->assertEquals(3, $finalCounts['totalVotes']); // 3 unique voters
        $this->assertEquals([2, 1, 0], $finalCounts['optionCounts']); // Laravel: 2, Symfony: 1, CodeIgniter: 0
        
        $finalVoters = json_decode(file_get_contents($votersPath), true);
        $this->assertCount(3, $finalVoters['votedTokens']); // 3 unique tokens
    }
}