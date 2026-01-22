<?php

namespace Tests\Integration;

use PHPUnit\Framework\TestCase;
use LivePollingSurvey\Services\SurveyService;
use LivePollingSurvey\Services\VoteService;
use LivePollingSurvey\Models\Survey;
use LivePollingSurvey\Models\Vote;

/**
 * Integration test for vote clearing functionality
 * Tests the complete end-to-end flow of clearing vote data
 */
class VoteClearingIntegrationTest extends TestCase
{
    private SurveyService $surveyService;
    private VoteService $voteService;
    private string $testSurveyId;
    
    protected function setUp(): void
    {
        parent::setUp();
        
        $this->surveyService = new SurveyService();
        $this->voteService = new VoteService();
        
        // Create a test survey
        $survey = new Survey();
        $survey->question = "Test Question for Vote Clearing";
        $survey->options = ["Option A", "Option B", "Option C"];
        
        $this->testSurveyId = $this->surveyService->createSurvey($survey);
    }
    
    protected function tearDown(): void
    {
        // Clean up test data
        if ($this->testSurveyId) {
            $this->surveyService->deleteSurvey($this->testSurveyId);
        }
        
        parent::tearDown();
    }
    
    public function testVoteClearingRemovesAllVoteData(): void
    {
        // Submit some test votes
        $vote1 = new Vote();
        $vote1->surveyId = $this->testSurveyId;
        $vote1->optionIndex = 0;
        $vote1->voteToken = 'test_token_1';
        $vote1->ipHash = hash('sha256', '192.168.1.1');
        
        $vote2 = new Vote();
        $vote2->surveyId = $this->testSurveyId;
        $vote2->optionIndex = 1;
        $vote2->voteToken = 'test_token_2';
        $vote2->ipHash = hash('sha256', '192.168.1.2');
        
        $vote3 = new Vote();
        $vote3->surveyId = $this->testSurveyId;
        $vote3->optionIndex = 2;
        $vote3->voteToken = 'test_token_3';
        $vote3->ipHash = hash('sha256', '192.168.1.3');
        
        // Submit votes
        $this->assertTrue($this->voteService->submitVote($vote1));
        $this->assertTrue($this->voteService->submitVote($vote2));
        $this->assertTrue($this->voteService->submitVote($vote3));
        
        // Verify votes were recorded
        $this->assertEquals(3, $this->voteService->getVoteCount($this->testSurveyId));
        
        $results = $this->voteService->getVoteResults($this->testSurveyId);
        $this->assertEquals(3, $results['totalVotes']);
        $this->assertEquals(1, $results['results'][0]['count']); // Option A
        $this->assertEquals(1, $results['results'][1]['count']); // Option B
        $this->assertEquals(1, $results['results'][2]['count']); // Option C
        
        // Verify vote files exist
        $votesDir = "data/surveys/{$this->testSurveyId}/votes/";
        $this->assertTrue(is_dir($votesDir));
        $voteFiles = glob($votesDir . "*.json");
        $this->assertCount(3, $voteFiles);
        
        // Verify counts.json exists and has correct data
        $countsPath = "data/surveys/{$this->testSurveyId}/counts.json";
        $this->assertTrue(file_exists($countsPath));
        $counts = json_decode(file_get_contents($countsPath), true);
        $this->assertEquals(3, $counts['totalVotes']);
        $this->assertEquals([1, 1, 1], $counts['optionCounts']);
        
        // Verify voters file exists
        $votersPath = "data/voters/{$this->testSurveyId}.json";
        $this->assertTrue(file_exists($votersPath));
        $voters = json_decode(file_get_contents($votersPath), true);
        $this->assertCount(3, $voters['votedTokens']);
        
        // Clear vote data
        $result = $this->surveyService->clearVoteData($this->testSurveyId);
        $this->assertTrue($result);
        
        // Verify all vote data is cleared
        $this->assertEquals(0, $this->voteService->getVoteCount($this->testSurveyId));
        
        $resultsAfterClear = $this->voteService->getVoteResults($this->testSurveyId);
        $this->assertEquals(0, $resultsAfterClear['totalVotes']);
        $this->assertEquals(0, $resultsAfterClear['results'][0]['count']); // Option A
        $this->assertEquals(0, $resultsAfterClear['results'][1]['count']); // Option B
        $this->assertEquals(0, $resultsAfterClear['results'][2]['count']); // Option C
        
        // Verify vote files are removed
        $voteFilesAfterClear = glob($votesDir . "*.json");
        $this->assertCount(0, $voteFilesAfterClear);
        
        // Verify counts.json is reset
        $this->assertTrue(file_exists($countsPath));
        $countsAfterClear = json_decode(file_get_contents($countsPath), true);
        $this->assertEquals(0, $countsAfterClear['totalVotes']);
        $this->assertEquals([0, 0, 0], $countsAfterClear['optionCounts']);
        $this->assertEquals(0, $countsAfterClear['version']);
        
        // Verify voters file is removed
        $this->assertFalse(file_exists($votersPath));
        
        // Verify survey configuration is preserved
        $survey = $this->surveyService->getSurvey($this->testSurveyId);
        $this->assertNotNull($survey);
        $this->assertEquals("Test Question for Vote Clearing", $survey->question);
        $this->assertEquals(["Option A", "Option B", "Option C"], $survey->options);
    }
    
    public function testVoteClearingOnNonExistentSurvey(): void
    {
        $result = $this->surveyService->clearVoteData('non_existent_survey');
        $this->assertFalse($result);
    }
    
    public function testVoteClearingOnSurveyWithNoVotes(): void
    {
        // Create a survey with no votes
        $survey = new Survey();
        $survey->question = "Empty Survey";
        $survey->options = ["Option 1", "Option 2"];
        
        $emptySurveyId = $this->surveyService->createSurvey($survey);
        
        try {
            // Clear vote data on empty survey
            $result = $this->surveyService->clearVoteData($emptySurveyId);
            $this->assertTrue($result);
            
            // Verify survey still exists
            $surveyAfterClear = $this->surveyService->getSurvey($emptySurveyId);
            $this->assertNotNull($surveyAfterClear);
            $this->assertEquals("Empty Survey", $surveyAfterClear->question);
            
            // Verify counts are still zero
            $this->assertEquals(0, $this->voteService->getVoteCount($emptySurveyId));
        } finally {
            $this->surveyService->deleteSurvey($emptySurveyId);
        }
    }
}