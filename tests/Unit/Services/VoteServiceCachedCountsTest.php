<?php

namespace Tests\Unit\Services;

use PHPUnit\Framework\TestCase;
use LivePollingSurvey\Services\VoteService;
use LivePollingSurvey\Services\SurveyService;
use LivePollingSurvey\Models\Survey;
use LivePollingSurvey\Models\Vote;

/**
 * Unit Test für VoteService Cached Counts mit Deadlock-freiem Rebuild
 * 
 * Tests für counts.json Cache, ensureCountsHealthy und rebuildCountsFromVotes
 * Requirements: 3.4, 4.1, 4.2, 4.3
 */
class VoteServiceCachedCountsTest extends TestCase
{
    private VoteService $voteService;
    private SurveyService $surveyService;
    private array $createdSurveys = [];
    
    protected function setUp(): void
    {
        parent::setUp();
        $this->voteService = new VoteService();
        $this->surveyService = new SurveyService();
        
        // Ensure data directories exist
        if (!is_dir('data/surveys')) {
            mkdir('data/surveys', 0755, true);
        }
        if (!is_dir('data/voters')) {
            mkdir('data/voters', 0755, true);
        }
    }
    
    protected function tearDown(): void
    {
        // Clean up created surveys
        foreach ($this->createdSurveys as $surveyId) {
            $this->surveyService->deleteSurvey($surveyId);
        }
        $this->createdSurveys = [];
        parent::tearDown();
    }
    
    /**
     * Test: getCachedCounts returns default values for non-existent survey
     */
    public function testGetCachedCountsReturnsDefaultForNonExistentSurvey(): void
    {
        $counts = $this->voteService->getCachedCounts('non-existent-survey');
        
        $this->assertEquals(0, $counts['version']);
        $this->assertEquals(0, $counts['totalVotes']);
        $this->assertEquals([], $counts['optionCounts']);
        $this->assertNotEmpty($counts['lastUpdated']);
    }
    
    /**
     * Test: ensureCountsHealthy initializes counts.json for new survey
     */
    public function testEnsureCountsHealthyInitializesCountsForNewSurvey(): void
    {
        // Create survey
        $survey = new Survey();
        $survey->question = 'Test Question';
        $survey->options = ['Option A', 'Option B', 'Option C'];
        
        $surveyId = $this->surveyService->createSurvey($survey);
        $this->createdSurveys[] = $surveyId;
        
        $countsPath = "data/surveys/{$surveyId}/counts.json";
        
        // Remove counts.json if it exists
        if (file_exists($countsPath)) {
            unlink($countsPath);
        }
        
        // Call ensureCountsHealthy
        $this->voteService->ensureCountsHealthy($surveyId, 3);
        
        // Verify counts.json is created with correct structure
        $this->assertFileExists($countsPath);
        
        $counts = json_decode(file_get_contents($countsPath), true);
        $this->assertEquals(0, $counts['version']);
        $this->assertEquals(0, $counts['totalVotes']);
        $this->assertEquals([0, 0, 0], $counts['optionCounts']);
        $this->assertNotEmpty($counts['lastUpdated']);
    }
    
    /**
     * Test: ensureCountsHealthy rebuilds from votes when counts.json is corrupted
     */
    public function testEnsureCountsHealthyRebuildsFromVotesWhenCorrupted(): void
    {
        // Create survey
        $survey = new Survey();
        $survey->question = 'Test Question';
        $survey->options = ['Option A', 'Option B'];
        
        $surveyId = $this->surveyService->createSurvey($survey);
        $this->createdSurveys[] = $surveyId;
        
        $votesDir = "data/surveys/{$surveyId}/votes";
        $countsPath = "data/surveys/{$surveyId}/counts.json";
        
        // Create vote files manually
        file_put_contents("{$votesDir}/vote1.json", json_encode([
            'id' => 'vote1',
            'surveyId' => $surveyId,
            'optionIndex' => 0,
            'voteToken' => 'token1',
            'timestamp' => date('c'),
            'ipHash' => 'hash1'
        ]));
        
        file_put_contents("{$votesDir}/vote2.json", json_encode([
            'id' => 'vote2',
            'surveyId' => $surveyId,
            'optionIndex' => 1,
            'voteToken' => 'token2',
            'timestamp' => date('c'),
            'ipHash' => 'hash2'
        ]));
        
        file_put_contents("{$votesDir}/vote3.json", json_encode([
            'id' => 'vote3',
            'surveyId' => $surveyId,
            'optionIndex' => 0,
            'voteToken' => 'token3',
            'timestamp' => date('c'),
            'ipHash' => 'hash3'
        ]));
        
        // Create corrupted counts.json
        file_put_contents($countsPath, '{"corrupted": true}');
        
        // Call ensureCountsHealthy
        $this->voteService->ensureCountsHealthy($surveyId, 2);
        
        // Verify counts.json is rebuilt correctly from vote files
        $counts = json_decode(file_get_contents($countsPath), true);
        $this->assertEquals(3, $counts['totalVotes']);
        $this->assertEquals([2, 1], $counts['optionCounts']); // 2 votes for option 0, 1 vote for option 1
        $this->assertGreaterThan(0, $counts['version']);
    }
    
    /**
     * Test: rebuildCountsFromVotes correctly counts votes from audit files
     */
    public function testRebuildCountsFromVotesCorrectlyCountsVotes(): void
    {
        // Create survey
        $survey = new Survey();
        $survey->question = 'Test Question';
        $survey->options = ['A', 'B', 'C', 'D'];
        
        $surveyId = $this->surveyService->createSurvey($survey);
        $this->createdSurveys[] = $surveyId;
        
        $votesDir = "data/surveys/{$surveyId}/votes";
        
        // Create vote files with various distributions
        $voteDistribution = [
            0 => 5, // 5 votes for option A
            1 => 3, // 3 votes for option B
            2 => 7, // 7 votes for option C
            3 => 2  // 2 votes for option D
        ];
        
        $voteId = 1;
        foreach ($voteDistribution as $optionIndex => $count) {
            for ($i = 0; $i < $count; $i++) {
                file_put_contents("{$votesDir}/vote{$voteId}.json", json_encode([
                    'id' => "vote{$voteId}",
                    'surveyId' => $surveyId,
                    'optionIndex' => $optionIndex,
                    'voteToken' => "token{$voteId}",
                    'timestamp' => date('c'),
                    'ipHash' => "hash{$voteId}"
                ]));
                $voteId++;
            }
        }
        
        // Rebuild counts
        $result = $this->voteService->rebuildCountsFromVotes($surveyId);
        $this->assertTrue($result);
        
        // Verify counts
        $counts = $this->voteService->getCachedCounts($surveyId);
        $this->assertEquals(17, $counts['totalVotes']); // 5+3+7+2
        $this->assertEquals([5, 3, 7, 2], $counts['optionCounts']);
        $this->assertGreaterThan(0, $counts['version']);
    }
    
    /**
     * Test: rebuildCountsFromVotes handles invalid vote files gracefully
     */
    public function testRebuildCountsFromVotesHandlesInvalidVoteFiles(): void
    {
        // Create survey
        $survey = new Survey();
        $survey->question = 'Test Question';
        $survey->options = ['Option A', 'Option B'];
        
        $surveyId = $this->surveyService->createSurvey($survey);
        $this->createdSurveys[] = $surveyId;
        
        $votesDir = "data/surveys/{$surveyId}/votes";
        
        // Create mix of valid and invalid vote files
        file_put_contents("{$votesDir}/valid1.json", json_encode([
            'id' => 'valid1',
            'surveyId' => $surveyId,
            'optionIndex' => 0,
            'voteToken' => 'token1',
            'timestamp' => date('c'),
            'ipHash' => 'hash1'
        ]));
        
        file_put_contents("{$votesDir}/invalid1.json", '{"corrupted": json}'); // Invalid JSON
        file_put_contents("{$votesDir}/invalid2.json", '{}'); // Missing optionIndex
        file_put_contents("{$votesDir}/invalid3.json", json_encode(['optionIndex' => 999])); // Out of bounds
        file_put_contents("{$votesDir}/invalid4.json", json_encode(['optionIndex' => -1])); // Negative index
        
        file_put_contents("{$votesDir}/valid2.json", json_encode([
            'id' => 'valid2',
            'surveyId' => $surveyId,
            'optionIndex' => 1,
            'voteToken' => 'token2',
            'timestamp' => date('c'),
            'ipHash' => 'hash2'
        ]));
        
        // Rebuild counts
        $result = $this->voteService->rebuildCountsFromVotes($surveyId);
        $this->assertTrue($result);
        
        // Verify only valid votes are counted
        $counts = $this->voteService->getCachedCounts($surveyId);
        $this->assertEquals(2, $counts['totalVotes']); // Only 2 valid votes
        $this->assertEquals([1, 1], $counts['optionCounts']); // 1 vote each for options 0 and 1
    }
    
    /**
     * Test: getVoteResults calculates percentages correctly
     */
    public function testGetVoteResultsCalculatesPercentagesCorrectly(): void
    {
        // Create survey
        $survey = new Survey();
        $survey->question = 'Test Question';
        $survey->options = ['Option A', 'Option B', 'Option C'];
        
        $surveyId = $this->surveyService->createSurvey($survey);
        $this->createdSurveys[] = $surveyId;
        
        // Manually create counts.json with known values
        $countsPath = "data/surveys/{$surveyId}/counts.json";
        file_put_contents($countsPath, json_encode([
            'version' => 1,
            'totalVotes' => 10,
            'optionCounts' => [6, 3, 1], // 60%, 30%, 10%
            'lastUpdated' => date('c')
        ]));
        
        // Get results
        $results = $this->voteService->getVoteResults($surveyId);
        
        $this->assertEquals(10, $results['totalVotes']);
        $this->assertEquals(100.0, $results['totalPercentage']);
        
        $this->assertCount(3, $results['results']);
        
        // Check Option A (60%)
        $this->assertEquals('Option A', $results['results'][0]['option']);
        $this->assertEquals(6, $results['results'][0]['count']);
        $this->assertEquals(60.0, $results['results'][0]['percentage']);
        
        // Check Option B (30%)
        $this->assertEquals('Option B', $results['results'][1]['option']);
        $this->assertEquals(3, $results['results'][1]['count']);
        $this->assertEquals(30.0, $results['results'][1]['percentage']);
        
        // Check Option C (10%)
        $this->assertEquals('Option C', $results['results'][2]['option']);
        $this->assertEquals(1, $results['results'][2]['count']);
        $this->assertEquals(10.0, $results['results'][2]['percentage']);
    }
    
    /**
     * Test: getVoteResults handles zero votes correctly
     */
    public function testGetVoteResultsHandlesZeroVotesCorrectly(): void
    {
        // Create survey
        $survey = new Survey();
        $survey->question = 'Test Question';
        $survey->options = ['Option A', 'Option B'];
        
        $surveyId = $this->surveyService->createSurvey($survey);
        $this->createdSurveys[] = $surveyId;
        
        // Get results for survey with no votes
        $results = $this->voteService->getVoteResults($surveyId);
        
        $this->assertEquals(0, $results['totalVotes']);
        $this->assertEquals(0.0, $results['totalPercentage']);
        
        $this->assertCount(2, $results['results']);
        
        // All options should have 0 votes and 0%
        foreach ($results['results'] as $result) {
            $this->assertEquals(0, $result['count']);
            $this->assertEquals(0, $result['percentage']);
        }
    }
    
    /**
     * Test: getCurrentVersion returns correct version from counts
     */
    public function testGetCurrentVersionReturnsCorrectVersion(): void
    {
        // Create survey
        $survey = new Survey();
        $survey->question = 'Test Question';
        $survey->options = ['Option A', 'Option B'];
        
        $surveyId = $this->surveyService->createSurvey($survey);
        $this->createdSurveys[] = $surveyId;
        
        // Initially should be 0
        $version = $this->voteService->getCurrentVersion($surveyId);
        $this->assertEquals(0, $version);
        
        // Create counts with specific version
        $countsPath = "data/surveys/{$surveyId}/counts.json";
        file_put_contents($countsPath, json_encode([
            'version' => 42,
            'totalVotes' => 5,
            'optionCounts' => [3, 2],
            'lastUpdated' => date('c')
        ]));
        
        $version = $this->voteService->getCurrentVersion($surveyId);
        $this->assertEquals(42, $version);
    }
    
    /**
     * Test: getVoteCount returns correct total from cached counts
     */
    public function testGetVoteCountReturnsCorrectTotal(): void
    {
        // Create survey
        $survey = new Survey();
        $survey->question = 'Test Question';
        $survey->options = ['Option A', 'Option B', 'Option C'];
        
        $surveyId = $this->surveyService->createSurvey($survey);
        $this->createdSurveys[] = $surveyId;
        
        // Initially should be 0
        $count = $this->voteService->getVoteCount($surveyId);
        $this->assertEquals(0, $count);
        
        // Create counts with specific total
        $countsPath = "data/surveys/{$surveyId}/counts.json";
        file_put_contents($countsPath, json_encode([
            'version' => 1,
            'totalVotes' => 15,
            'optionCounts' => [7, 5, 3],
            'lastUpdated' => date('c')
        ]));
        
        $count = $this->voteService->getVoteCount($surveyId);
        $this->assertEquals(15, $count);
    }
}