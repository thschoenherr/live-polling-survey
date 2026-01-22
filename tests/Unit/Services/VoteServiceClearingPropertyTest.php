<?php

namespace Tests\Unit\Services;

use PHPUnit\Framework\TestCase;
use LivePollingSurvey\Services\VoteService;
use LivePollingSurvey\Services\SurveyService;
use LivePollingSurvey\Services\SecurityService;
use LivePollingSurvey\Models\Survey;
use LivePollingSurvey\Models\Vote;

/**
 * Property Test für Vote Data Clearing Completeness
 * 
 * @Feature: live-polling-survey, Property 13: Vote Data Clearing Completeness
 * **Validates: Requirements 12.3, 12.4, 12.5, 12.6**
 * 
 * Für jede Umfrage mit Vote-Daten soll das Löschen der Vote-Daten alle votes/*.json Dateien, 
 * counts.json Cache und voters/{surveyId}.json Protection-Datei entfernen, 
 * während die Survey-Konfiguration erhalten bleibt
 */
class VoteServiceClearingPropertyTest extends TestCase
{
    private VoteService $voteService;
    private SurveyService $surveyService;
    private SecurityService $securityService;
    private array $testSurveyIds = [];
    
    protected function setUp(): void
    {
        parent::setUp();
        $this->voteService = new VoteService();
        $this->surveyService = new SurveyService();
        $this->securityService = new SecurityService();
        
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
        // Clean up test surveys
        foreach ($this->testSurveyIds as $surveyId) {
            $this->surveyService->deleteSurvey($surveyId);
        }
        $this->testSurveyIds = [];
        parent::tearDown();
    }
    
    /**
     * Property: Vote data clearing removes all vote files completely
     * **Validates: Requirements 12.3**
     */
    public function testVoteDataClearingRemovesAllVoteFilesCompletely(): void
    {
        // Create test survey with multiple options
        $survey = $this->createTestSurvey(['Option A', 'Option B', 'Option C', 'Option D']);
        
        // Submit multiple votes to create vote files
        $numVotes = rand(5, 15);
        $voteTokens = [];
        
        for ($i = 0; $i < $numVotes; $i++) {
            $voteToken = 'test_token_' . $i . '_' . bin2hex(random_bytes(8));
            $voteTokens[] = $voteToken;
            
            $vote = new Vote();
            $vote->surveyId = $survey->id;
            $vote->optionIndex = rand(0, 3);
            $vote->voteToken = $voteToken;
            $vote->ipHash = hash('sha256', '192.168.1.' . ($i + 1));
            
            $result = $this->voteService->submitVote($vote);
            $this->assertTrue($result, "Vote $i should be submitted successfully");
        }
        
        // Verify vote files exist before clearing
        $votesDir = "data/surveys/{$survey->id}/votes/";
        $voteFilesBefore = glob($votesDir . "*.json");
        $this->assertCount($numVotes, $voteFilesBefore, "Should have $numVotes vote files before clearing");
        
        // Clear vote data
        $clearResult = $this->voteService->clearAllVoteData($survey->id);
        $this->assertTrue($clearResult, "Vote data clearing should succeed");
        
        // Property: All vote files must be removed
        $voteFilesAfter = glob($votesDir . "*.json");
        $this->assertCount(0, $voteFilesAfter, "All vote files should be removed after clearing");
        
        // Verify votes directory still exists but is empty
        $this->assertTrue(is_dir($votesDir), "Votes directory should still exist");
    }
    
    /**
     * Property: Vote data clearing resets counts.json to zero values
     * **Validates: Requirements 12.4**
     */
    public function testVoteDataClearingResetsCountsToZeroValues(): void
    {
        // Create test survey with random number of options (2-6)
        $numOptions = rand(2, 6);
        $options = [];
        for ($i = 0; $i < $numOptions; $i++) {
            $options[] = "Option " . chr(65 + $i); // A, B, C, etc.
        }
        
        $survey = $this->createTestSurvey($options);
        
        // Submit votes to create non-zero counts
        $numVotes = rand(3, 12);
        for ($i = 0; $i < $numVotes; $i++) {
            $vote = new Vote();
            $vote->surveyId = $survey->id;
            $vote->optionIndex = rand(0, $numOptions - 1);
            $vote->voteToken = 'test_token_' . $i . '_' . bin2hex(random_bytes(6));
            $vote->ipHash = hash('sha256', '10.0.0.' . ($i + 1));
            
            $this->voteService->submitVote($vote);
        }
        
        // Verify non-zero counts before clearing
        $countsBefore = $this->voteService->getCachedCounts($survey->id);
        $this->assertGreaterThan(0, $countsBefore['totalVotes'], "Should have votes before clearing");
        
        // Clear vote data
        $clearResult = $this->voteService->clearAllVoteData($survey->id);
        $this->assertTrue($clearResult, "Vote data clearing should succeed");
        
        // Property: counts.json must be reset to zero values
        $countsAfter = $this->voteService->getCachedCounts($survey->id);
        $this->assertEquals(0, $countsAfter['totalVotes'], "Total votes should be reset to 0");
        $this->assertEquals(0, $countsAfter['version'], "Version should be reset to 0");
        $this->assertCount($numOptions, $countsAfter['optionCounts'], "Should have correct number of option counts");
        
        // All option counts should be zero
        foreach ($countsAfter['optionCounts'] as $count) {
            $this->assertEquals(0, $count, "All option counts should be reset to 0");
        }
        
        // Verify counts.json file exists and is properly formatted
        $countsPath = "data/surveys/{$survey->id}/counts.json";
        $this->assertTrue(file_exists($countsPath), "counts.json should exist after clearing");
        
        $countsFileContent = json_decode(file_get_contents($countsPath), true);
        $this->assertIsArray($countsFileContent, "counts.json should contain valid JSON");
        $this->assertEquals(0, $countsFileContent['totalVotes'], "File should contain zero total votes");
    }
    
    /**
     * Property: Vote data clearing removes voters protection file
     * **Validates: Requirements 12.5**
     */
    public function testVoteDataClearingRemovesVotersProtectionFile(): void
    {
        // Create test survey
        $survey = $this->createTestSurvey(['Yes', 'No', 'Maybe']);
        
        // Submit votes to create voters protection file
        $numVotes = rand(2, 8);
        for ($i = 0; $i < $numVotes; $i++) {
            $vote = new Vote();
            $vote->surveyId = $survey->id;
            $vote->optionIndex = rand(0, 2);
            $vote->voteToken = 'protection_token_' . $i . '_' . bin2hex(random_bytes(8));
            $vote->ipHash = hash('sha256', '172.16.0.' . ($i + 1));
            
            $this->voteService->submitVote($vote);
        }
        
        // Verify voters protection file exists before clearing
        $votersPath = "data/voters/{$survey->id}.json";
        $this->assertTrue(file_exists($votersPath), "Voters protection file should exist before clearing");
        
        $votersData = json_decode(file_get_contents($votersPath), true);
        $this->assertIsArray($votersData, "Voters file should contain valid JSON");
        $this->assertArrayHasKey('votedTokens', $votersData, "Voters file should have votedTokens array");
        $this->assertCount($numVotes, $votersData['votedTokens'], "Should have $numVotes voted tokens");
        
        // Clear vote data
        $clearResult = $this->voteService->clearAllVoteData($survey->id);
        $this->assertTrue($clearResult, "Vote data clearing should succeed");
        
        // Property: Voters protection file must be removed
        $this->assertFalse(file_exists($votersPath), "Voters protection file should be removed after clearing");
    }
    
    /**
     * Property: Vote data clearing preserves survey configuration
     * **Validates: Requirements 12.6**
     */
    public function testVoteDataClearingPreservesSurveyConfiguration(): void
    {
        // Create test survey with specific configuration
        $originalQuestion = "What is your favorite programming language for " . bin2hex(random_bytes(4)) . "?";
        $originalOptions = ['PHP', 'JavaScript', 'Python', 'Java', 'Go'];
        $survey = $this->createTestSurvey($originalOptions, $originalQuestion);
        
        // Store original survey data for comparison
        $originalSurvey = $this->surveyService->getSurvey($survey->id);
        $this->assertNotNull($originalSurvey, "Original survey should exist");
        
        // Submit some votes
        $numVotes = rand(3, 10);
        for ($i = 0; $i < $numVotes; $i++) {
            $vote = new Vote();
            $vote->surveyId = $survey->id;
            $vote->optionIndex = rand(0, 4);
            $vote->voteToken = 'preserve_token_' . $i . '_' . bin2hex(random_bytes(6));
            $vote->ipHash = hash('sha256', '203.0.113.' . ($i + 1));
            
            $this->voteService->submitVote($vote);
        }
        
        // Clear vote data
        $clearResult = $this->voteService->clearAllVoteData($survey->id);
        $this->assertTrue($clearResult, "Vote data clearing should succeed");
        
        // Property: Survey configuration must be preserved
        $surveyAfterClear = $this->surveyService->getSurvey($survey->id);
        $this->assertNotNull($surveyAfterClear, "Survey should still exist after clearing vote data");
        
        // Verify all survey properties are preserved
        $this->assertEquals($originalSurvey->id, $surveyAfterClear->id, "Survey ID should be preserved");
        $this->assertEquals($originalSurvey->question, $surveyAfterClear->question, "Survey question should be preserved");
        $this->assertEquals($originalSurvey->options, $surveyAfterClear->options, "Survey options should be preserved");
        $this->assertEquals($originalSurvey->publicToken, $surveyAfterClear->publicToken, "Public token should be preserved");
        $this->assertEquals($originalSurvey->createdAt, $surveyAfterClear->createdAt, "Creation date should be preserved");
        $this->assertEquals($originalSurvey->updatedAt, $surveyAfterClear->updatedAt, "Update date should be preserved");
        
        // Verify config.json file still exists and is intact
        $configPath = "data/surveys/{$survey->id}/config.json";
        $this->assertTrue(file_exists($configPath), "Survey config.json should still exist");
        
        $configData = json_decode(file_get_contents($configPath), true);
        $this->assertIsArray($configData, "Config file should contain valid JSON");
        $this->assertEquals($originalQuestion, $configData['question'], "Question in config file should be preserved");
        $this->assertEquals($originalOptions, $configData['options'], "Options in config file should be preserved");
    }
    
    /**
     * Property: Vote data clearing works correctly on surveys with no votes
     * **Validates: Requirements 12.3, 12.4, 12.5**
     */
    public function testVoteDataClearingWorksOnSurveysWithNoVotes(): void
    {
        // Create test survey without any votes
        $survey = $this->createTestSurvey(['Option 1', 'Option 2']);
        
        // Verify no votes exist initially
        $this->assertEquals(0, $this->voteService->getVoteCount($survey->id), "Should have no votes initially");
        
        $votesDir = "data/surveys/{$survey->id}/votes/";
        $voteFiles = glob($votesDir . "*.json");
        $this->assertCount(0, $voteFiles, "Should have no vote files initially");
        
        $votersPath = "data/voters/{$survey->id}.json";
        $this->assertFalse(file_exists($votersPath), "Voters file should not exist initially");
        
        // Clear vote data on empty survey
        $clearResult = $this->voteService->clearAllVoteData($survey->id);
        $this->assertTrue($clearResult, "Vote data clearing should succeed on empty survey");
        
        // Property: Clearing empty survey should work without errors
        $this->assertEquals(0, $this->voteService->getVoteCount($survey->id), "Should still have no votes after clearing");
        
        // Verify counts.json is properly initialized
        $counts = $this->voteService->getCachedCounts($survey->id);
        $this->assertEquals(0, $counts['totalVotes'], "Total votes should be 0");
        $this->assertEquals(0, $counts['version'], "Version should be 0");
        $this->assertCount(2, $counts['optionCounts'], "Should have 2 option counts");
        $this->assertEquals([0, 0], $counts['optionCounts'], "All option counts should be 0");
        
        // Survey should still exist
        $surveyAfterClear = $this->surveyService->getSurvey($survey->id);
        $this->assertNotNull($surveyAfterClear, "Survey should still exist after clearing empty vote data");
    }
    
    /**
     * Property: Vote data clearing fails gracefully on non-existent surveys
     * **Validates: Requirements 12.3**
     */
    public function testVoteDataClearingFailsGracefullyOnNonExistentSurveys(): void
    {
        // Try to clear vote data on non-existent survey
        $nonExistentId = 'survey_' . bin2hex(random_bytes(8));
        
        $clearResult = $this->voteService->clearAllVoteData($nonExistentId);
        $this->assertFalse($clearResult, "Vote data clearing should fail on non-existent survey");
        
        // Verify no files are created or modified
        $surveyPath = "data/surveys/{$nonExistentId}";
        $this->assertFalse(is_dir($surveyPath), "Survey directory should not be created");
        
        $votersPath = "data/voters/{$nonExistentId}.json";
        $this->assertFalse(file_exists($votersPath), "Voters file should not be created");
    }
    
    /**
     * Property: After vote data clearing, new votes can be submitted successfully
     * **Validates: Requirements 12.3, 12.4, 12.5**
     */
    public function testNewVotesCanBeSubmittedAfterVoteDataClearing(): void
    {
        // Create test survey and submit initial votes
        $survey = $this->createTestSurvey(['Red', 'Green', 'Blue']);
        
        // Submit initial votes
        $initialVotes = rand(2, 6);
        for ($i = 0; $i < $initialVotes; $i++) {
            $vote = new Vote();
            $vote->surveyId = $survey->id;
            $vote->optionIndex = rand(0, 2);
            $vote->voteToken = 'initial_token_' . $i . '_' . bin2hex(random_bytes(6));
            $vote->ipHash = hash('sha256', '198.51.100.' . ($i + 1));
            
            $this->voteService->submitVote($vote);
        }
        
        // Verify initial votes exist
        $this->assertEquals($initialVotes, $this->voteService->getVoteCount($survey->id), "Should have initial votes");
        
        // Clear vote data
        $clearResult = $this->voteService->clearAllVoteData($survey->id);
        $this->assertTrue($clearResult, "Vote data clearing should succeed");
        
        // Verify votes are cleared
        $this->assertEquals(0, $this->voteService->getVoteCount($survey->id), "Should have no votes after clearing");
        
        // Property: New votes should be submittable after clearing
        $newVotes = rand(1, 5);
        for ($i = 0; $i < $newVotes; $i++) {
            $vote = new Vote();
            $vote->surveyId = $survey->id;
            $vote->optionIndex = rand(0, 2);
            $vote->voteToken = 'new_token_' . $i . '_' . bin2hex(random_bytes(6));
            $vote->ipHash = hash('sha256', '203.0.113.' . ($i + 100));
            
            $result = $this->voteService->submitVote($vote);
            $this->assertTrue($result, "New vote $i should be submitted successfully after clearing");
        }
        
        // Verify new votes are counted correctly
        $this->assertEquals($newVotes, $this->voteService->getVoteCount($survey->id), "Should have $newVotes new votes");
        
        // Verify vote protection works for new votes
        $duplicateVote = new Vote();
        $duplicateVote->surveyId = $survey->id;
        $duplicateVote->optionIndex = 0;
        $duplicateVote->voteToken = 'new_token_0_' . bin2hex(random_bytes(6)); // Same as first new vote token pattern
        $duplicateVote->ipHash = hash('sha256', '203.0.113.100');
        
        // This should be accepted since it's a different token
        $duplicateResult = $this->voteService->submitVote($duplicateVote);
        $this->assertTrue($duplicateResult, "Vote with different token should be accepted");
    }
    
    /**
     * Helper method to create a test survey
     */
    private function createTestSurvey(array $options, ?string $question = null): Survey
    {
        $survey = new Survey();
        $survey->question = $question ?? "Test Question " . bin2hex(random_bytes(4));
        $survey->options = $options;
        
        $surveyId = $this->surveyService->createSurvey($survey);
        $this->testSurveyIds[] = $surveyId;
        
        return $this->surveyService->getSurvey($surveyId);
    }
}