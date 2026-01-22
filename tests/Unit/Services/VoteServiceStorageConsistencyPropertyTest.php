<?php

namespace Tests\Unit\Services;

use PHPUnit\Framework\TestCase;
use LivePollingSurvey\Services\VoteService;
use LivePollingSurvey\Services\SurveyService;
use LivePollingSurvey\Services\SecurityService;
use LivePollingSurvey\Models\Survey;
use LivePollingSurvey\Models\Vote;

/**
 * Property Test für Vote Storage and Cached Counts Consistency
 * 
 * @Feature: live-polling-survey, Property 4: Vote Storage and Cached Counts Consistency
 * Für jede Sammlung von Votes soll jeder Vote genau eine Audit-Datei erzeugen 
 * und die cached counts.json exakt den gespeicherten Vote-Dateien entsprechen
 * 
 * Validates: Requirements 3.3, 3.4, 4.1, 4.2, 4.3
 */
class VoteServiceStorageConsistencyPropertyTest extends TestCase
{
    private VoteService $voteService;
    private SurveyService $surveyService;
    private SecurityService $securityService;
    private array $createdSurveys = [];
    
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
        // Clean up created surveys
        foreach ($this->createdSurveys as $surveyId) {
            $this->surveyService->deleteSurvey($surveyId);
        }
        $this->createdSurveys = [];
        parent::tearDown();
    }
    
    /**
     * Property: Each successful vote creates exactly one audit file
     */
    public function testEachSuccessfulVoteCreatesExactlyOneAuditFile(): void
    {
        // Create survey with different option counts
        $optionCounts = [2, 3, 5, 10]; // Test various option counts
        
        foreach ($optionCounts as $numOptions) {
            $survey = new Survey();
            $survey->question = "Test Question with {$numOptions} options";
            $survey->options = array_map(fn($i) => "Option {$i}", range(1, $numOptions));
            
            $surveyId = $this->surveyService->createSurvey($survey);
            $this->createdSurveys[] = $surveyId;
            
            $votesDir = "data/surveys/{$surveyId}/votes";
            
            // Submit votes for each option
            for ($optionIndex = 0; $optionIndex < $numOptions; $optionIndex++) {
                $vote = new Vote();
                $vote->surveyId = $surveyId;
                $vote->optionIndex = $optionIndex;
                $vote->voteToken = "token_{$surveyId}_{$optionIndex}";
                $vote->ipHash = hash('sha256', "ip_{$optionIndex}");
                
                $result = $this->voteService->submitVote($vote);
                $this->assertTrue($result, "Vote submission should succeed for option {$optionIndex}");
                
                // Count vote files after each submission
                $voteFiles = glob("{$votesDir}/*.json");
                $this->assertCount($optionIndex + 1, $voteFiles, "Should have exactly " . ($optionIndex + 1) . " vote files");
            }
            
            // Verify final count matches expected
            $voteFiles = glob("{$votesDir}/*.json");
            $this->assertCount($numOptions, $voteFiles, "Should have exactly {$numOptions} vote files");
            
            // Verify each vote file contains valid data
            foreach ($voteFiles as $voteFile) {
                $voteData = json_decode(file_get_contents($voteFile), true);
                $this->assertNotNull($voteData, "Vote file should contain valid JSON");
                $this->assertArrayHasKey('id', $voteData);
                $this->assertArrayHasKey('surveyId', $voteData);
                $this->assertArrayHasKey('optionIndex', $voteData);
                $this->assertArrayHasKey('voteToken', $voteData);
                $this->assertArrayHasKey('timestamp', $voteData);
                $this->assertArrayHasKey('ipHash', $voteData);
                
                $this->assertEquals($surveyId, $voteData['surveyId']);
                $this->assertGreaterThanOrEqual(0, $voteData['optionIndex']);
                $this->assertLessThan($numOptions, $voteData['optionIndex']);
            }
        }
    }
    
    /**
     * Property: Cached counts.json always matches vote audit files (Source-of-Truth)
     */
    public function testCachedCountsAlwaysMatchVoteAuditFiles(): void
    {
        // Test with various vote distributions
        $testCases = [
            [2, [1, 1]], // 2 options, 1 vote each
            [3, [5, 0, 3]], // 3 options, uneven distribution
            [4, [2, 4, 1, 3]], // 4 options, various counts
            [5, [10, 5, 0, 2, 1]], // 5 options, including zero votes
        ];
        
        foreach ($testCases as [$numOptions, $expectedCounts]) {
            $survey = new Survey();
            $survey->question = "Test Question";
            $survey->options = array_map(fn($i) => "Option {$i}", range(1, $numOptions));
            
            $surveyId = $this->surveyService->createSurvey($survey);
            $this->createdSurveys[] = $surveyId;
            
            $votesDir = "data/surveys/{$surveyId}/votes";
            
            // Create vote files manually to simulate various scenarios
            $voteId = 1;
            for ($optionIndex = 0; $optionIndex < $numOptions; $optionIndex++) {
                for ($i = 0; $i < $expectedCounts[$optionIndex]; $i++) {
                    $voteData = [
                        'id' => "vote_{$voteId}",
                        'surveyId' => $surveyId,
                        'optionIndex' => $optionIndex,
                        'voteToken' => "token_{$voteId}",
                        'timestamp' => date('c'),
                        'ipHash' => hash('sha256', "ip_{$voteId}")
                    ];
                    
                    file_put_contents("{$votesDir}/vote_{$voteId}.json", json_encode($voteData));
                    $voteId++;
                }
            }
            
            // Rebuild counts from vote files
            $rebuildResult = $this->voteService->rebuildCountsFromVotes($surveyId);
            $this->assertTrue($rebuildResult, "Rebuild should succeed");
            
            // Verify cached counts match expected
            $cachedCounts = $this->voteService->getCachedCounts($surveyId);
            $this->assertEquals($expectedCounts, $cachedCounts['optionCounts'], "Cached counts should match vote files");
            $this->assertEquals(array_sum($expectedCounts), $cachedCounts['totalVotes'], "Total votes should match sum of option counts");
            
            // Verify vote results calculation is consistent
            $results = $this->voteService->getVoteResults($surveyId);
            $this->assertEquals(array_sum($expectedCounts), $results['totalVotes'], "Results total should match cached total");
            
            for ($i = 0; $i < $numOptions; $i++) {
                $this->assertEquals($expectedCounts[$i], $results['results'][$i]['count'], "Result count for option {$i} should match");
                
                // Verify percentage calculation
                $expectedPercentage = $results['totalVotes'] > 0 ? round(($expectedCounts[$i] / $results['totalVotes']) * 100, 1) : 0;
                $this->assertEquals($expectedPercentage, $results['results'][$i]['percentage'], "Percentage for option {$i} should be correct");
            }
        }
    }
    
    /**
     * Property: Vote submission maintains consistency between audit files and cached counts
     */
    public function testVoteSubmissionMaintainsConsistency(): void
    {
        // Create survey
        $survey = new Survey();
        $survey->question = 'Consistency Test Question';
        $survey->options = ['Option A', 'Option B', 'Option C'];
        
        $surveyId = $this->surveyService->createSurvey($survey);
        $this->createdSurveys[] = $surveyId;
        
        $votesDir = "data/surveys/{$surveyId}/votes";
        
        // Submit votes in sequence and verify consistency after each
        $voteSequence = [0, 1, 2, 0, 1, 0, 2, 2, 1, 0]; // Various option indices
        $expectedCounts = [0, 0, 0]; // Track expected counts
        
        for ($i = 0; $i < count($voteSequence); $i++) {
            $optionIndex = $voteSequence[$i];
            
            $vote = new Vote();
            $vote->surveyId = $surveyId;
            $vote->optionIndex = $optionIndex;
            $vote->voteToken = "unique_token_{$i}";
            $vote->ipHash = hash('sha256', "ip_{$i}");
            
            $result = $this->voteService->submitVote($vote);
            $this->assertTrue($result, "Vote {$i} should be submitted successfully");
            
            // Update expected counts
            $expectedCounts[$optionIndex]++;
            
            // Verify audit files count
            $voteFiles = glob("{$votesDir}/*.json");
            $this->assertCount($i + 1, $voteFiles, "Should have " . ($i + 1) . " vote files after vote {$i}");
            
            // Verify cached counts consistency
            $cachedCounts = $this->voteService->getCachedCounts($surveyId);
            $this->assertEquals($expectedCounts, $cachedCounts['optionCounts'], "Cached counts should be consistent after vote {$i}");
            $this->assertEquals($i + 1, $cachedCounts['totalVotes'], "Total votes should be " . ($i + 1) . " after vote {$i}");
            
            // Verify version increments
            $this->assertEquals($i + 1, $cachedCounts['version'], "Version should increment to " . ($i + 1) . " after vote {$i}");
        }
        
        // Final consistency check: rebuild from audit files and compare
        $this->voteService->rebuildCountsFromVotes($surveyId);
        $rebuiltCounts = $this->voteService->getCachedCounts($surveyId);
        
        $this->assertEquals($expectedCounts, $rebuiltCounts['optionCounts'], "Rebuilt counts should match expected");
        $this->assertEquals(count($voteSequence), $rebuiltCounts['totalVotes'], "Rebuilt total should match vote count");
    }
    
    /**
     * Property: Corrupted counts.json is automatically rebuilt from audit files
     */
    public function testCorruptedCountsIsAutomaticallyRebuilt(): void
    {
        // Create survey
        $survey = new Survey();
        $survey->question = 'Corruption Recovery Test';
        $survey->options = ['A', 'B', 'C', 'D'];
        
        $surveyId = $this->surveyService->createSurvey($survey);
        $this->createdSurveys[] = $surveyId;
        
        $votesDir = "data/surveys/{$surveyId}/votes";
        $countsPath = "data/surveys/{$surveyId}/counts.json";
        
        // Create known vote distribution in audit files
        $knownDistribution = [3, 1, 4, 2]; // 10 total votes
        $voteId = 1;
        
        for ($optionIndex = 0; $optionIndex < 4; $optionIndex++) {
            for ($i = 0; $i < $knownDistribution[$optionIndex]; $i++) {
                $voteData = [
                    'id' => "vote_{$voteId}",
                    'surveyId' => $surveyId,
                    'optionIndex' => $optionIndex,
                    'voteToken' => "token_{$voteId}",
                    'timestamp' => date('c'),
                    'ipHash' => hash('sha256', "ip_{$voteId}")
                ];
                
                file_put_contents("{$votesDir}/vote_{$voteId}.json", json_encode($voteData));
                $voteId++;
            }
        }
        
        // Test various corruption scenarios
        $corruptionScenarios = [
            'invalid_json' => '{"corrupted": json syntax}',
            'missing_fields' => '{"version": 1}',
            'wrong_structure' => '{"optionCounts": "not_an_array"}',
            'wrong_length' => '{"version": 1, "totalVotes": 5, "optionCounts": [1, 2]}', // Wrong length
            'non_object' => '"not_an_object"',
        ];
        
        foreach ($corruptionScenarios as $scenario => $corruptedData) {
            // Corrupt counts.json
            file_put_contents($countsPath, $corruptedData);
            
            // Call ensureCountsHealthy to trigger rebuild
            $this->voteService->ensureCountsHealthy($surveyId, 4);
            
            // Verify counts are rebuilt correctly from audit files
            $counts = $this->voteService->getCachedCounts($surveyId);
            $this->assertEquals($knownDistribution, $counts['optionCounts'], "Counts should be rebuilt correctly for scenario: {$scenario}");
            $this->assertEquals(10, $counts['totalVotes'], "Total votes should be correct for scenario: {$scenario}");
            $this->assertGreaterThan(0, $counts['version'], "Version should be set for scenario: {$scenario}");
        }
    }
    
    /**
     * Property: Vote results percentages always sum to 100% (or 0% if no votes)
     */
    public function testVoteResultsPercentagesAlwaysSumCorrectly(): void
    {
        // Test various vote distributions
        $testCases = [
            [2, [0, 0]], // No votes
            [2, [1, 0]], // Single vote
            [3, [1, 1, 1]], // Equal distribution
            [4, [10, 5, 3, 2]], // Uneven distribution
            [5, [7, 0, 0, 0, 3]], // Sparse distribution
        ];
        
        foreach ($testCases as [$numOptions, $voteCounts]) {
            $survey = new Survey();
            $survey->question = 'Percentage Test';
            $survey->options = array_map(fn($i) => "Option {$i}", range(1, $numOptions));
            
            $surveyId = $this->surveyService->createSurvey($survey);
            $this->createdSurveys[] = $surveyId;
            
            // Set up counts manually
            $countsPath = "data/surveys/{$surveyId}/counts.json";
            $totalVotes = array_sum($voteCounts);
            
            file_put_contents($countsPath, json_encode([
                'version' => 1,
                'totalVotes' => $totalVotes,
                'optionCounts' => $voteCounts,
                'lastUpdated' => date('c')
            ]));
            
            // Get results and verify percentages
            $results = $this->voteService->getVoteResults($surveyId);
            
            $percentageSum = 0;
            foreach ($results['results'] as $result) {
                $percentageSum += $result['percentage'];
                
                // Verify individual percentage calculation
                if ($totalVotes > 0) {
                    $expectedPercentage = round(($result['count'] / $totalVotes) * 100, 1);
                    $this->assertEquals($expectedPercentage, $result['percentage'], "Individual percentage should be correct");
                } else {
                    $this->assertEquals(0, $result['percentage'], "Percentage should be 0 when no votes");
                }
            }
            
            // Verify sum (allowing for rounding differences due to individual rounding)
            if ($totalVotes > 0) {
                $this->assertEqualsWithDelta(100.0, $percentageSum, 1.0, "Percentages should sum to approximately 100% (allowing for rounding)");
            } else {
                $this->assertEquals(0.0, $percentageSum, "Percentages should sum to 0% when no votes");
            }
            
            // Verify total percentage field
            $expectedTotalPercentage = $totalVotes > 0 ? 100.0 : 0.0;
            $this->assertEquals($expectedTotalPercentage, $results['totalPercentage'], "Total percentage field should be correct");
        }
    }
    
    /**
     * Property: Vote count from getVoteCount always matches sum of option counts
     */
    public function testVoteCountAlwaysMatchesSumOfOptionCounts(): void
    {
        // Test with various distributions
        $distributions = [
            [0, 0, 0], // No votes
            [1, 0, 0], // Single vote
            [5, 3, 7], // Multiple votes
            [0, 10, 0], // All votes in one option
            [2, 2, 2, 2, 2], // Even distribution
        ];
        
        foreach ($distributions as $optionCounts) {
            $numOptions = count($optionCounts);
            
            $survey = new Survey();
            $survey->question = 'Count Consistency Test';
            $survey->options = array_map(fn($i) => "Option {$i}", range(1, $numOptions));
            
            $surveyId = $this->surveyService->createSurvey($survey);
            $this->createdSurveys[] = $surveyId;
            
            // Set up counts
            $countsPath = "data/surveys/{$surveyId}/counts.json";
            $expectedTotal = array_sum($optionCounts);
            
            file_put_contents($countsPath, json_encode([
                'version' => 1,
                'totalVotes' => $expectedTotal,
                'optionCounts' => $optionCounts,
                'lastUpdated' => date('c')
            ]));
            
            // Verify getVoteCount matches
            $actualCount = $this->voteService->getVoteCount($surveyId);
            $this->assertEquals($expectedTotal, $actualCount, "Vote count should match expected total");
            
            // Verify cached counts consistency
            $cachedCounts = $this->voteService->getCachedCounts($surveyId);
            $this->assertEquals($expectedTotal, $cachedCounts['totalVotes'], "Cached total should match");
            $this->assertEquals($optionCounts, $cachedCounts['optionCounts'], "Cached option counts should match");
            
            // Verify sum consistency
            $sumOfOptions = array_sum($cachedCounts['optionCounts']);
            $this->assertEquals($cachedCounts['totalVotes'], $sumOfOptions, "Total votes should equal sum of option counts");
        }
    }
}