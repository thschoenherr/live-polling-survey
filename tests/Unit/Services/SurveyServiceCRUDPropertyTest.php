<?php

namespace Tests\Unit\Services;

use PHPUnit\Framework\TestCase;
use LivePollingSurvey\Services\SurveyService;
use LivePollingSurvey\Models\Survey;

/**
 * Property Test für Survey CRUD File Operations
 * 
 * @Feature: live-polling-survey, Property 2: Survey CRUD File Operations
 * Für jede Umfrage soll das Erstellen eine neue Ordnerstruktur erzeugen, 
 * das Bearbeiten die Konfigurationsdatei aktualisieren, und das Löschen 
 * alle zugehörigen Dateien entfernen
 * 
 * Validates: Requirements 2.4, 3.1, 3.2, 1.5
 */
class SurveyServiceCRUDPropertyTest extends TestCase
{
    private SurveyService $surveyService;
    private array $createdSurveys = [];
    
    protected function setUp(): void
    {
        parent::setUp();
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
     * Property: Survey creation creates proper folder structure
     */
    public function testSurveyCreationCreatesProperFolderStructure(): void
    {
        // Generate test surveys with different configurations
        $testCases = [
            ['question' => 'Test Question 1', 'options' => ['Option A', 'Option B']],
            ['question' => 'Test Question 2', 'options' => ['A', 'B', 'C', 'D', 'E']],
            ['question' => 'Test Question 3', 'options' => array_fill(0, 10, 'Option')], // Max options
        ];
        
        foreach ($testCases as $testCase) {
            $survey = new Survey();
            $survey->question = $testCase['question'];
            $survey->options = $testCase['options'];
            
            // Create survey
            $surveyId = $this->surveyService->createSurvey($survey);
            $this->createdSurveys[] = $surveyId;
            
            // Verify folder structure exists
            $this->assertDirectoryExists("data/surveys/{$surveyId}");
            $this->assertDirectoryExists("data/surveys/{$surveyId}/votes");
            $this->assertFileExists("data/surveys/{$surveyId}/config.json");
            
            // Verify config file content
            $configData = json_decode(file_get_contents("data/surveys/{$surveyId}/config.json"), true);
            $this->assertEquals($survey->question, $configData['question']);
            $this->assertEquals($survey->options, $configData['options']);
            $this->assertNotEmpty($configData['publicToken']);
            $this->assertNotEmpty($configData['createdAt']);
            $this->assertNotEmpty($configData['updatedAt']);
        }
    }
    
    /**
     * Property: Survey update modifies configuration file correctly
     */
    public function testSurveyUpdateModifiesConfigurationCorrectly(): void
    {
        // Create initial survey
        $survey = new Survey();
        $survey->question = 'Original Question';
        $survey->options = ['Option 1', 'Option 2'];
        
        $surveyId = $this->surveyService->createSurvey($survey);
        $this->createdSurveys[] = $surveyId;
        
        // Load and modify survey
        $loadedSurvey = $this->surveyService->getSurvey($surveyId);
        $this->assertNotNull($loadedSurvey);
        
        $originalToken = $loadedSurvey->publicToken;
        $originalCreatedAt = $loadedSurvey->createdAt;
        
        // Update survey (add small delay to ensure different timestamp)
        usleep(1000); // 1ms delay
        $loadedSurvey->question = 'Updated Question';
        $loadedSurvey->options = ['New Option A', 'New Option B', 'New Option C'];
        
        $updateResult = $this->surveyService->updateSurvey($loadedSurvey);
        $this->assertTrue($updateResult);
        
        // Verify update
        $updatedSurvey = $this->surveyService->getSurvey($surveyId);
        $this->assertNotNull($updatedSurvey);
        $this->assertEquals('Updated Question', $updatedSurvey->question);
        $this->assertEquals(['New Option A', 'New Option B', 'New Option C'], $updatedSurvey->options);
        $this->assertEquals($originalToken, $updatedSurvey->publicToken); // Token should remain same
        $this->assertEquals($originalCreatedAt, $updatedSurvey->createdAt); // Created date should remain same
        $this->assertGreaterThanOrEqual($originalCreatedAt, $updatedSurvey->updatedAt); // Updated date should be >= created date
    }
    
    /**
     * Property: Survey deletion removes all associated files
     */
    public function testSurveyDeletionRemovesAllAssociatedFiles(): void
    {
        // Create survey
        $survey = new Survey();
        $survey->question = 'Test Question for Deletion';
        $survey->options = ['Option 1', 'Option 2', 'Option 3'];
        
        $surveyId = $this->surveyService->createSurvey($survey);
        
        // Create some additional files that should be cleaned up
        $votesDir = "data/surveys/{$surveyId}/votes";
        $countsFile = "data/surveys/{$surveyId}/counts.json";
        $votersFile = "data/voters/{$surveyId}.json";
        
        // Create dummy vote files
        file_put_contents("{$votesDir}/vote1.json", '{"test": "vote1"}');
        file_put_contents("{$votesDir}/vote2.json", '{"test": "vote2"}');
        
        // Create counts file
        file_put_contents($countsFile, '{"totalVotes": 2}');
        
        // Create voters file
        file_put_contents($votersFile, '{"votedTokens": ["token1", "token2"]}');
        
        // Verify files exist before deletion
        $this->assertDirectoryExists("data/surveys/{$surveyId}");
        $this->assertFileExists("{$votesDir}/vote1.json");
        $this->assertFileExists("{$votesDir}/vote2.json");
        $this->assertFileExists($countsFile);
        $this->assertFileExists($votersFile);
        
        // Delete survey
        $deleteResult = $this->surveyService->deleteSurvey($surveyId);
        $this->assertTrue($deleteResult);
        
        // Verify all files and directories are removed
        $this->assertDirectoryDoesNotExist("data/surveys/{$surveyId}");
        $this->assertFileDoesNotExist($votersFile);
        
        // Don't add to cleanup array since it's already deleted
    }
    
    /**
     * Property: Survey round-trip (create -> load -> update -> load) preserves data integrity
     */
    public function testSurveyRoundTripPreservesDataIntegrity(): void
    {
        $testCases = [
            [
                'question' => 'Simple Question?',
                'options' => ['Yes', 'No']
            ],
            [
                'question' => 'Multiple Choice Question with Special Characters: äöü ß €',
                'options' => ['Äpfel', 'Öl', 'Über', 'Weiß', '€uro']
            ],
            [
                'question' => 'Question with maximum options',
                'options' => ['1', '2', '3', '4', '5', '6', '7', '8', '9', '10']
            ]
        ];
        
        foreach ($testCases as $testCase) {
            // Create survey
            $originalSurvey = new Survey();
            $originalSurvey->question = $testCase['question'];
            $originalSurvey->options = $testCase['options'];
            
            $surveyId = $this->surveyService->createSurvey($originalSurvey);
            $this->createdSurveys[] = $surveyId;
            
            // Load survey
            $loadedSurvey = $this->surveyService->getSurvey($surveyId);
            $this->assertNotNull($loadedSurvey);
            
            // Verify loaded data matches original
            $this->assertEquals($originalSurvey->question, $loadedSurvey->question);
            $this->assertEquals($originalSurvey->options, $loadedSurvey->options);
            $this->assertNotEmpty($loadedSurvey->publicToken);
            $this->assertInstanceOf(\DateTime::class, $loadedSurvey->createdAt);
            $this->assertInstanceOf(\DateTime::class, $loadedSurvey->updatedAt);
            
            // Update survey
            $loadedSurvey->question = $testCase['question'] . ' (Updated)';
            $loadedSurvey->options = array_map(fn($opt) => $opt . ' (Modified)', $testCase['options']);
            
            $updateResult = $this->surveyService->updateSurvey($loadedSurvey);
            $this->assertTrue($updateResult);
            
            // Load updated survey
            $updatedSurvey = $this->surveyService->getSurvey($surveyId);
            $this->assertNotNull($updatedSurvey);
            
            // Verify updated data
            $this->assertEquals($loadedSurvey->question, $updatedSurvey->question);
            $this->assertEquals($loadedSurvey->options, $updatedSurvey->options);
            $this->assertEquals($loadedSurvey->publicToken, $updatedSurvey->publicToken);
        }
    }
    
    /**
     * Property: getAllSurveys returns all created surveys
     */
    public function testGetAllSurveysReturnsAllCreatedSurveys(): void
    {
        $initialCount = count($this->surveyService->getAllSurveys());
        
        // Create multiple surveys
        $surveyData = [
            ['question' => 'Survey 1', 'options' => ['A', 'B']],
            ['question' => 'Survey 2', 'options' => ['X', 'Y', 'Z']],
            ['question' => 'Survey 3', 'options' => ['Option 1', 'Option 2', 'Option 3', 'Option 4']],
        ];
        
        $createdIds = [];
        foreach ($surveyData as $data) {
            $survey = new Survey();
            $survey->question = $data['question'];
            $survey->options = $data['options'];
            
            $surveyId = $this->surveyService->createSurvey($survey);
            $createdIds[] = $surveyId;
            $this->createdSurveys[] = $surveyId;
        }
        
        // Get all surveys
        $allSurveys = $this->surveyService->getAllSurveys();
        $this->assertCount($initialCount + 3, $allSurveys);
        
        // Verify all created surveys are in the list
        $foundIds = array_map(fn($s) => $s->id, $allSurveys);
        foreach ($createdIds as $createdId) {
            $this->assertContains($createdId, $foundIds);
        }
        
        // Verify surveys are sorted by creation date (newest first)
        for ($i = 0; $i < count($allSurveys) - 1; $i++) {
            $this->assertGreaterThanOrEqual(
                $allSurveys[$i + 1]->createdAt,
                $allSurveys[$i]->createdAt,
                'Surveys should be sorted by creation date (newest first)'
            );
        }
    }
    
    /**
     * Property: getSurveyByToken finds surveys by their public token
     */
    public function testGetSurveyByTokenFindsCorrectSurvey(): void
    {
        // Create surveys with different tokens
        $surveys = [];
        for ($i = 0; $i < 3; $i++) {
            $survey = new Survey();
            $survey->question = "Test Question {$i}";
            $survey->options = ['Option A', 'Option B'];
            
            $surveyId = $this->surveyService->createSurvey($survey);
            $this->createdSurveys[] = $surveyId;
            
            $surveys[] = $this->surveyService->getSurvey($surveyId);
        }
        
        // Test finding each survey by token
        foreach ($surveys as $survey) {
            $foundSurvey = $this->surveyService->getSurveyByToken($survey->publicToken);
            $this->assertNotNull($foundSurvey);
            $this->assertEquals($survey->id, $foundSurvey->id);
            $this->assertEquals($survey->question, $foundSurvey->question);
            $this->assertEquals($survey->options, $foundSurvey->options);
        }
        
        // Test with non-existent token
        $nonExistentSurvey = $this->surveyService->getSurveyByToken('non-existent-token');
        $this->assertNull($nonExistentSurvey);
    }
}