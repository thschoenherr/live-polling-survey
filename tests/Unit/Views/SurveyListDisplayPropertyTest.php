<?php

namespace Tests\Unit\Views;

use PHPUnit\Framework\TestCase;
use LivePollingSurvey\Services\SurveyService;
use LivePollingSurvey\Services\VoteService;
use LivePollingSurvey\Models\Survey;

/**
 * Property Test für Survey List Display Accuracy
 * 
 * @Feature: live-polling-survey, Property 1: Survey List Display Accuracy
 * Für jede Sammlung von Umfragen im Dateisystem soll die Listenansicht 
 * genau diese Umfragen mit korrekten Fragetexten und Vote-Anzahlen anzeigen
 * 
 * Validates: Requirements 1.1, 3.4
 */
class SurveyListDisplayPropertyTest extends TestCase
{
    private SurveyService $surveyService;
    private VoteService $voteService;
    private array $createdSurveys = [];
    
    protected function setUp(): void
    {
        parent::setUp();
        
        // Load configuration for tests
        if (!defined('ADMIN_KEY')) {
            define('ADMIN_KEY', 'demo-admin-key-123');
        }
        
        $this->surveyService = new SurveyService();
        $this->voteService = new VoteService();
        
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
     * Property: Survey list always displays all existing surveys with correct data
     */
    public function testSurveyListDisplaysAllExistingSurveysWithCorrectData(): void
    {
        // Test with various survey configurations
        $surveyConfigs = [
            ['question' => 'Simple Question?', 'options' => ['Yes', 'No']],
            ['question' => 'Multiple Choice Question', 'options' => ['A', 'B', 'C', 'D']],
            ['question' => 'Question with German umlauts: äöüß', 'options' => ['Äpfel', 'Öl', 'Über']],
            ['question' => 'Question with special chars: !@#$%^&*()', 'options' => ['Option 1', 'Option 2']],
            ['question' => 'Very long question that should still be displayed correctly in the list view without breaking the layout or causing issues', 'options' => ['Short', 'Medium length option', 'Very long option text that should also be handled correctly']],
        ];
        
        $createdSurveys = [];
        
        // Create surveys
        foreach ($surveyConfigs as $config) {
            $survey = new Survey();
            $survey->question = $config['question'];
            $survey->options = $config['options'];
            
            $surveyId = $this->surveyService->createSurvey($survey);
            $this->createdSurveys[] = $surveyId;
            
            $createdSurveys[] = $this->surveyService->getSurvey($surveyId);
        }
        
        // Get all surveys from service
        $allSurveys = $this->surveyService->getAllSurveys();
        
        // Verify all created surveys are in the list
        $this->assertGreaterThanOrEqual(count($createdSurveys), count($allSurveys), 
            'Survey list should contain at least all created surveys');
        
        // Verify each created survey appears in the list with correct data
        foreach ($createdSurveys as $createdSurvey) {
            $foundSurvey = null;
            foreach ($allSurveys as $listedSurvey) {
                if ($listedSurvey->id === $createdSurvey->id) {
                    $foundSurvey = $listedSurvey;
                    break;
                }
            }
            
            $this->assertNotNull($foundSurvey, "Created survey should be found in list: {$createdSurvey->id}");
            $this->assertEquals($createdSurvey->question, $foundSurvey->question, 
                'Survey question should match exactly');
            $this->assertEquals($createdSurvey->options, $foundSurvey->options, 
                'Survey options should match exactly');
            $this->assertEquals($createdSurvey->publicToken, $foundSurvey->publicToken, 
                'Survey public token should match exactly');
        }
    }
    
    /**
     * Property: Survey list displays correct vote counts for each survey
     */
    public function testSurveyListDisplaysCorrectVoteCountsForEachSurvey(): void
    {
        // Create surveys with different vote counts
        $surveyVoteCounts = [
            ['question' => 'Survey with 0 votes', 'options' => ['A', 'B'], 'votes' => 0],
            ['question' => 'Survey with 1 vote', 'options' => ['X', 'Y'], 'votes' => 1],
            ['question' => 'Survey with 5 votes', 'options' => ['1', '2', '3'], 'votes' => 5],
            ['question' => 'Survey with 10 votes', 'options' => ['Alpha', 'Beta'], 'votes' => 10],
        ];
        
        $surveyIds = [];
        
        foreach ($surveyVoteCounts as $config) {
            // Create survey
            $survey = new Survey();
            $survey->question = $config['question'];
            $survey->options = $config['options'];
            
            $surveyId = $this->surveyService->createSurvey($survey);
            $this->createdSurveys[] = $surveyId;
            $surveyIds[] = $surveyId;
            
            // Create vote files manually to simulate votes
            $votesDir = "data/surveys/{$surveyId}/votes";
            for ($i = 0; $i < $config['votes']; $i++) {
                $voteData = [
                    'id' => "vote_{$i}",
                    'surveyId' => $surveyId,
                    'optionIndex' => $i % count($config['options']),
                    'voteToken' => "token_{$i}",
                    'timestamp' => date('c'),
                    'ipHash' => hash('sha256', "ip_{$i}")
                ];
                
                file_put_contents("{$votesDir}/vote_{$i}.json", json_encode($voteData));
            }
            
            // Rebuild counts to ensure consistency
            if ($config['votes'] > 0) {
                $this->voteService->rebuildCountsFromVotes($surveyId);
            }
        }
        
        // Get all surveys (this is what the admin controller does)
        $allSurveys = $this->surveyService->getAllSurveys();
        
        // Add vote counts (simulating AdminController::listSurveys)
        foreach ($allSurveys as $survey) {
            $survey->voteCount = $this->voteService->getVoteCount($survey->id);
        }
        
        // Verify vote counts match expected values
        foreach ($surveyVoteCounts as $index => $config) {
            $surveyId = $surveyIds[$index];
            
            $foundSurvey = null;
            foreach ($allSurveys as $survey) {
                if ($survey->id === $surveyId) {
                    $foundSurvey = $survey;
                    break;
                }
            }
            
            $this->assertNotNull($foundSurvey, "Survey should be found: {$surveyId}");
            $this->assertEquals($config['votes'], $foundSurvey->voteCount, 
                "Vote count should match for survey: {$config['question']}");
        }
    }
    
    /**
     * Property: Survey list is sorted by creation date (newest first)
     */
    public function testSurveyListIsSortedByCreationDateNewestFirst(): void
    {
        // Create surveys with small delays to ensure different timestamps
        $surveyQuestions = [
            'First Survey (oldest)',
            'Second Survey',
            'Third Survey',
            'Fourth Survey (newest)',
        ];
        
        $createdSurveyIds = [];
        
        foreach ($surveyQuestions as $question) {
            $survey = new Survey();
            $survey->question = $question;
            $survey->options = ['Option A', 'Option B'];
            
            $surveyId = $this->surveyService->createSurvey($survey);
            $this->createdSurveys[] = $surveyId;
            $createdSurveyIds[] = $surveyId;
            
            // Larger delay to ensure different timestamps
            usleep(10000); // 10ms
        }
        
        // Get all surveys
        $allSurveys = $this->surveyService->getAllSurveys();
        
        // Filter to only our created surveys and sort by creation order
        $ourSurveys = [];
        foreach ($allSurveys as $survey) {
            $index = array_search($survey->id, $createdSurveyIds);
            if ($index !== false) {
                $ourSurveys[$index] = $survey;
            }
        }
        
        // Sort by index to get creation order
        ksort($ourSurveys);
        $ourSurveys = array_values($ourSurveys);
        
        // Verify we have all our surveys
        $this->assertCount(4, $ourSurveys, 'Should have all 4 created surveys');
        
        // Verify sorting in getAllSurveys (newest first)
        // The service should return surveys sorted by creation date descending
        $sortedSurveys = [];
        foreach ($allSurveys as $survey) {
            if (in_array($survey->id, $createdSurveyIds)) {
                $sortedSurveys[] = $survey;
            }
        }
        
        // Take only the first 4 (our surveys) from the sorted list
        $sortedSurveys = array_slice($sortedSurveys, 0, 4);
        
        // Verify sorting (newest first) - the last created should be first
        if (count($sortedSurveys) >= 2) {
            for ($i = 0; $i < count($sortedSurveys) - 1; $i++) {
                $this->assertGreaterThanOrEqual(
                    $sortedSurveys[$i + 1]->createdAt,
                    $sortedSurveys[$i]->createdAt,
                    'Surveys should be sorted by creation date (newest first)'
                );
            }
        }
    }
    
    /**
     * Property: Survey list handles empty state correctly
     */
    public function testSurveyListHandlesEmptyStateCorrectly(): void
    {
        // Ensure no surveys exist (clean state)
        $allSurveys = $this->surveyService->getAllSurveys();
        
        // Delete any existing surveys for clean test
        foreach ($allSurveys as $survey) {
            $this->surveyService->deleteSurvey($survey->id);
        }
        
        // Verify empty list
        $emptySurveys = $this->surveyService->getAllSurveys();
        $this->assertEmpty($emptySurveys, 'Survey list should be empty');
        
        // This property verifies that the service correctly returns an empty array
        // The view layer should handle this by showing an empty state message
        $this->assertIsArray($emptySurveys, 'Empty survey list should still be an array');
    }
    
    /**
     * Property: Survey list preserves data integrity across multiple retrievals
     */
    public function testSurveyListPreservesDataIntegrityAcrossMultipleRetrievals(): void
    {
        // Create a survey with specific data
        $survey = new Survey();
        $survey->question = 'Data Integrity Test Question';
        $survey->options = ['Option Alpha', 'Option Beta', 'Option Gamma'];
        
        $surveyId = $this->surveyService->createSurvey($survey);
        $this->createdSurveys[] = $surveyId;
        
        // Retrieve the survey multiple times
        $retrievals = [];
        for ($i = 0; $i < 5; $i++) {
            $allSurveys = $this->surveyService->getAllSurveys();
            $foundSurvey = null;
            
            foreach ($allSurveys as $s) {
                if ($s->id === $surveyId) {
                    $foundSurvey = $s;
                    break;
                }
            }
            
            $this->assertNotNull($foundSurvey, "Survey should be found in retrieval {$i}");
            $retrievals[] = $foundSurvey;
        }
        
        // Verify all retrievals have identical data
        $firstRetrieval = $retrievals[0];
        foreach ($retrievals as $index => $retrieval) {
            $this->assertEquals($firstRetrieval->question, $retrieval->question, 
                "Question should be consistent across retrieval {$index}");
            $this->assertEquals($firstRetrieval->options, $retrieval->options, 
                "Options should be consistent across retrieval {$index}");
            $this->assertEquals($firstRetrieval->publicToken, $retrieval->publicToken, 
                "Public token should be consistent across retrieval {$index}");
            $this->assertEquals($firstRetrieval->createdAt, $retrieval->createdAt, 
                "Created date should be consistent across retrieval {$index}");
        }
    }
    
    /**
     * Property: Survey list handles special characters and Unicode correctly
     */
    public function testSurveyListHandlesSpecialCharactersAndUnicodeCorrectly(): void
    {
        $specialCharSurveys = [
            ['question' => 'Question with "quotes" and \'apostrophes\'', 'options' => ['Option "A"', 'Option \'B\'']],
            ['question' => 'Question with <HTML> & XML entities', 'options' => ['<script>', '&amp;', '&lt;test&gt;']],
            ['question' => 'Question with German: äöüÄÖÜß', 'options' => ['Äpfel', 'Öl', 'Über', 'Weiß']],
            ['question' => 'Question with emoji: 🤔❓🎉', 'options' => ['👍', '👎', '🤷‍♂️']],
            ['question' => 'Question with math: x²+y²=z²', 'options' => ['∑', '∆', '∞']],
            ['question' => 'Question with currency: €$£¥', 'options' => ['€uro', '$Dollar', '£Pound']],
        ];
        
        $createdIds = [];
        
        foreach ($specialCharSurveys as $config) {
            $survey = new Survey();
            $survey->question = $config['question'];
            $survey->options = $config['options'];
            
            $surveyId = $this->surveyService->createSurvey($survey);
            $this->createdSurveys[] = $surveyId;
            $createdIds[] = $surveyId;
        }
        
        // Retrieve all surveys
        $allSurveys = $this->surveyService->getAllSurveys();
        
        // Verify each special character survey is correctly preserved
        foreach ($specialCharSurveys as $index => $config) {
            $surveyId = $createdIds[$index];
            
            $foundSurvey = null;
            foreach ($allSurveys as $survey) {
                if ($survey->id === $surveyId) {
                    $foundSurvey = $survey;
                    break;
                }
            }
            
            $this->assertNotNull($foundSurvey, "Special character survey should be found: {$config['question']}");
            $this->assertEquals($config['question'], $foundSurvey->question, 
                'Special characters in question should be preserved exactly');
            $this->assertEquals($config['options'], $foundSurvey->options, 
                'Special characters in options should be preserved exactly');
        }
    }
}