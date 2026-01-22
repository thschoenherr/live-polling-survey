<?php

namespace Tests\Unit\Services;

use PHPUnit\Framework\TestCase;
use LivePollingSurvey\Services\SurveyService;
use LivePollingSurvey\Models\Survey;

/**
 * Unit Test für Options Change Reset Funktionalität
 * 
 * Tests für das Zurücksetzen von Votes bei Änderung der Antwortoptionen
 * Requirements: 2.4, 11.2
 */
class SurveyServiceOptionsChangeTest extends TestCase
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
     * Test: Änderung der Optionen setzt Votes zurück
     */
    public function testOptionsChangeResetsVotes(): void
    {
        // Create survey
        $survey = new Survey();
        $survey->question = 'Original Question';
        $survey->options = ['Option A', 'Option B'];
        
        $surveyId = $this->surveyService->createSurvey($survey);
        $this->createdSurveys[] = $surveyId;
        
        // Create dummy vote files and related data
        $votesDir = "data/surveys/{$surveyId}/votes";
        $countsFile = "data/surveys/{$surveyId}/counts.json";
        $votersFile = "data/voters/{$surveyId}.json";
        
        // Create dummy vote files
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
        
        // Create counts file
        file_put_contents($countsFile, json_encode([
            'version' => 2,
            'totalVotes' => 2,
            'optionCounts' => [1, 1],
            'lastUpdated' => date('c')
        ]));
        
        // Create voters file
        file_put_contents($votersFile, json_encode([
            'votedTokens' => ['hash1', 'hash2'],
            'lastUpdated' => date('c')
        ]));
        
        // Verify files exist before update
        $this->assertFileExists("{$votesDir}/vote1.json");
        $this->assertFileExists("{$votesDir}/vote2.json");
        $this->assertFileExists($countsFile);
        $this->assertFileExists($votersFile);
        
        // Update survey with different options
        $loadedSurvey = $this->surveyService->getSurvey($surveyId);
        $loadedSurvey->options = ['New Option X', 'New Option Y', 'New Option Z']; // Changed options
        
        $updateResult = $this->surveyService->updateSurvey($loadedSurvey);
        $this->assertTrue($updateResult);
        
        // Verify all vote-related files are removed
        $this->assertFileDoesNotExist("{$votesDir}/vote1.json");
        $this->assertFileDoesNotExist("{$votesDir}/vote2.json");
        $this->assertFileDoesNotExist($countsFile);
        $this->assertFileDoesNotExist($votersFile);
        
        // Verify survey config is updated
        $updatedSurvey = $this->surveyService->getSurvey($surveyId);
        $this->assertEquals(['New Option X', 'New Option Y', 'New Option Z'], $updatedSurvey->options);
    }
    
    /**
     * Test: Änderung nur der Frage setzt Votes NICHT zurück
     */
    public function testQuestionOnlyChangeDoesNotResetVotes(): void
    {
        // Create survey
        $survey = new Survey();
        $survey->question = 'Original Question';
        $survey->options = ['Option A', 'Option B'];
        
        $surveyId = $this->surveyService->createSurvey($survey);
        $this->createdSurveys[] = $surveyId;
        
        // Create dummy vote files
        $votesDir = "data/surveys/{$surveyId}/votes";
        $countsFile = "data/surveys/{$surveyId}/counts.json";
        $votersFile = "data/voters/{$surveyId}.json";
        
        file_put_contents("{$votesDir}/vote1.json", json_encode([
            'id' => 'vote1',
            'surveyId' => $surveyId,
            'optionIndex' => 0,
            'voteToken' => 'token1',
            'timestamp' => date('c'),
            'ipHash' => 'hash1'
        ]));
        
        file_put_contents($countsFile, json_encode([
            'version' => 1,
            'totalVotes' => 1,
            'optionCounts' => [1, 0],
            'lastUpdated' => date('c')
        ]));
        
        file_put_contents($votersFile, json_encode([
            'votedTokens' => ['hash1'],
            'lastUpdated' => date('c')
        ]));
        
        // Update survey with same options but different question
        $loadedSurvey = $this->surveyService->getSurvey($surveyId);
        $loadedSurvey->question = 'Updated Question'; // Changed question
        // Keep same options: ['Option A', 'Option B']
        
        $updateResult = $this->surveyService->updateSurvey($loadedSurvey);
        $this->assertTrue($updateResult);
        
        // Verify vote files are NOT removed (options didn't change)
        $this->assertFileExists("{$votesDir}/vote1.json");
        $this->assertFileExists($countsFile);
        $this->assertFileExists($votersFile);
        
        // Verify survey question is updated
        $updatedSurvey = $this->surveyService->getSurvey($surveyId);
        $this->assertEquals('Updated Question', $updatedSurvey->question);
        $this->assertEquals(['Option A', 'Option B'], $updatedSurvey->options);
    }
    
    /**
     * Test: Reordering von Optionen setzt Votes zurück
     */
    public function testOptionsReorderingResetsVotes(): void
    {
        // Create survey
        $survey = new Survey();
        $survey->question = 'Test Question';
        $survey->options = ['Option A', 'Option B', 'Option C'];
        
        $surveyId = $this->surveyService->createSurvey($survey);
        $this->createdSurveys[] = $surveyId;
        
        // Create dummy vote files
        $votesDir = "data/surveys/{$surveyId}/votes";
        $votersFile = "data/voters/{$surveyId}.json";
        
        file_put_contents("{$votesDir}/vote1.json", '{"test": "vote"}');
        file_put_contents($votersFile, '{"votedTokens": ["hash1"]}');
        
        // Reorder options (same options, different order)
        $loadedSurvey = $this->surveyService->getSurvey($surveyId);
        $loadedSurvey->options = ['Option C', 'Option A', 'Option B']; // Reordered
        
        $updateResult = $this->surveyService->updateSurvey($loadedSurvey);
        $this->assertTrue($updateResult);
        
        // Verify votes are reset (because option order changed)
        $this->assertFileDoesNotExist("{$votesDir}/vote1.json");
        $this->assertFileDoesNotExist($votersFile);
    }
    
    /**
     * Test: Hinzufügen von Optionen setzt Votes zurück
     */
    public function testAddingOptionsResetsVotes(): void
    {
        // Create survey
        $survey = new Survey();
        $survey->question = 'Test Question';
        $survey->options = ['Option A', 'Option B'];
        
        $surveyId = $this->surveyService->createSurvey($survey);
        $this->createdSurveys[] = $surveyId;
        
        // Create dummy vote files
        $votesDir = "data/surveys/{$surveyId}/votes";
        file_put_contents("{$votesDir}/vote1.json", '{"test": "vote"}');
        
        // Add option
        $loadedSurvey = $this->surveyService->getSurvey($surveyId);
        $loadedSurvey->options = ['Option A', 'Option B', 'Option C']; // Added option
        
        $updateResult = $this->surveyService->updateSurvey($loadedSurvey);
        $this->assertTrue($updateResult);
        
        // Verify votes are reset
        $this->assertFileDoesNotExist("{$votesDir}/vote1.json");
    }
    
    /**
     * Test: Entfernen von Optionen setzt Votes zurück
     */
    public function testRemovingOptionsResetsVotes(): void
    {
        // Create survey
        $survey = new Survey();
        $survey->question = 'Test Question';
        $survey->options = ['Option A', 'Option B', 'Option C'];
        
        $surveyId = $this->surveyService->createSurvey($survey);
        $this->createdSurveys[] = $surveyId;
        
        // Create dummy vote files
        $votesDir = "data/surveys/{$surveyId}/votes";
        file_put_contents("{$votesDir}/vote1.json", '{"test": "vote"}');
        
        // Remove option
        $loadedSurvey = $this->surveyService->getSurvey($surveyId);
        $loadedSurvey->options = ['Option A', 'Option B']; // Removed option C
        
        $updateResult = $this->surveyService->updateSurvey($loadedSurvey);
        $this->assertTrue($updateResult);
        
        // Verify votes are reset
        $this->assertFileDoesNotExist("{$votesDir}/vote1.json");
    }
    
    /**
     * Test: Änderung von Option-Text setzt Votes zurück
     */
    public function testChangingOptionTextResetsVotes(): void
    {
        // Create survey
        $survey = new Survey();
        $survey->question = 'Test Question';
        $survey->options = ['Option A', 'Option B'];
        
        $surveyId = $this->surveyService->createSurvey($survey);
        $this->createdSurveys[] = $surveyId;
        
        // Create dummy vote files
        $votesDir = "data/surveys/{$surveyId}/votes";
        file_put_contents("{$votesDir}/vote1.json", '{"test": "vote"}');
        
        // Change option text
        $loadedSurvey = $this->surveyService->getSurvey($surveyId);
        $loadedSurvey->options = ['Modified Option A', 'Option B']; // Changed text
        
        $updateResult = $this->surveyService->updateSurvey($loadedSurvey);
        $this->assertTrue($updateResult);
        
        // Verify votes are reset
        $this->assertFileDoesNotExist("{$votesDir}/vote1.json");
    }
    
    /**
     * Test: Keine Änderung der Optionen setzt Votes NICHT zurück
     */
    public function testNoOptionsChangeDoesNotResetVotes(): void
    {
        // Create survey
        $survey = new Survey();
        $survey->question = 'Test Question';
        $survey->options = ['Option A', 'Option B'];
        
        $surveyId = $this->surveyService->createSurvey($survey);
        $this->createdSurveys[] = $surveyId;
        
        // Create dummy vote files
        $votesDir = "data/surveys/{$surveyId}/votes";
        file_put_contents("{$votesDir}/vote1.json", '{"test": "vote"}');
        
        // Update without changing options
        $loadedSurvey = $this->surveyService->getSurvey($surveyId);
        $loadedSurvey->question = 'Updated Question'; // Only change question
        // Keep same options: ['Option A', 'Option B']
        
        $updateResult = $this->surveyService->updateSurvey($loadedSurvey);
        $this->assertTrue($updateResult);
        
        // Verify votes are NOT reset
        $this->assertFileExists("{$votesDir}/vote1.json");
    }
}