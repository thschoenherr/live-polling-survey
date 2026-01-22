<?php

namespace LivePollingSurvey\Services;

use LivePollingSurvey\Models\Vote;

/**
 * Vote Service mit Failure-Safe Submission
 * Implementiert dateibasierte Vote-Persistierung mit atomaren Operationen
 */
class VoteService
{
    private FileService $fileService;
    private SecurityService $securityService;
    private SurveyService $surveyService;
    
    public function __construct()
    {
        $this->fileService = new FileService();
        $this->securityService = new SecurityService();
        $this->surveyService = new SurveyService();
    }
    
    /**
     * Speichert Vote mit Validation und Duplicate-Check
     * Failure-safe: Kein Token-Verbrauch ohne erfolgreiche Vote-Audit-Files
     * Requirements: 3.3, 7.1, 7.3
     */
    public function submitVote(Vote $vote): bool
    {
        $submitLockPath = "data/surveys/{$vote->surveyId}/submit.lock";
        $accepted = false;
        
        $success = $this->fileService->writeWithLock($submitLockPath, function($lockData) use ($vote, &$accepted) {
            // 1. Validate survey and optionIndex under lock
            $survey = $this->surveyService->getSurvey($vote->surveyId);
            if (!$survey) {
                return null; // No-op: Survey not found
            }
            
            $numOptions = count($survey->options);
            if ($vote->optionIndex < 0 || $vote->optionIndex >= $numOptions) {
                return null; // No-op: Invalid option index
            }
            
            // 2. Ensure counts are healthy before processing (but don't rebuild from votes that include current vote)
            $this->ensureCountsHealthy($vote->surveyId, $numOptions);
            
            // 3. Read-only duplicate check (no token consumption yet)
            if ($this->securityService->hasVotedReadOnly($vote->surveyId, $vote->voteToken)) {
                return null; // No-op: Already voted
            }
            
            // 4. Save vote file (audit log) - failure here doesn't consume token
            if (!$this->saveVoteFile($vote)) {
                return null; // No-op: Vote file write failed
            }
            
            // 5. Mark token as voted (only after successful vote file write)
            if (!$this->securityService->tryMarkAsVoted($vote->surveyId, $vote->voteToken)) {
                // This should not happen due to read-only check, but defensive
                return null; // No-op: Token marking failed
            }
            
            // 6. Update cached counts incrementally (counts are already healthy)
            $this->updateCachedCounts($vote->surveyId, $vote->optionIndex, $numOptions);
            
            $accepted = true; // Vote successfully processed
            return ''; // Minimal lock file content
        });
        
        return $success && $accepted;
    }
    
    /**
     * Berechnet Ergebnisse aus cached counts
     * Requirements: 4.1, 4.2, 4.3
     */
    public function getVoteResults(string $surveyId): array
    {
        $survey = $this->surveyService->getSurvey($surveyId);
        if (!$survey) {
            return [];
        }
        
        $counts = $this->getCachedCounts($surveyId);
        $totalVotes = $counts['totalVotes'] ?? 0;
        $optionCounts = $counts['optionCounts'] ?? array_fill(0, count($survey->options), 0);
        
        $results = [];
        foreach ($survey->options as $index => $option) {
            $count = $optionCounts[$index] ?? 0;
            $percentage = $totalVotes > 0 ? round(($count / $totalVotes) * 100, 1) : 0;
            
            $results[] = [
                'option' => $option,
                'count' => $count,
                'percentage' => $percentage
            ];
        }
        
        return [
            'results' => $results,
            'totalVotes' => $totalVotes,
            'totalPercentage' => $totalVotes > 0 ? 100.0 : 0.0
        ];
    }
    
    /**
     * Zählt Votes aus cached counts
     * Requirements: 3.4
     */
    public function getVoteCount(string $surveyId): int
    {
        $counts = $this->getCachedCounts($surveyId);
        return $counts['totalVotes'] ?? 0;
    }
    
    /**
     * Lädt counts.json Cache
     * Requirements: 3.4
     */
    public function getCachedCounts(string $surveyId): array
    {
        $countsPath = "data/surveys/{$surveyId}/counts.json";
        
        if (!file_exists($countsPath)) {
            return [
                'version' => 0,
                'totalVotes' => 0,
                'optionCounts' => [],
                'lastUpdated' => date('c')
            ];
        }
        
        $data = json_decode(file_get_contents($countsPath), true);
        if (!$data) {
            return [
                'version' => 0,
                'totalVotes' => 0,
                'optionCounts' => [],
                'lastUpdated' => date('c')
            ];
        }
        
        return $data;
    }
    
    /**
     * Lädt aktuelle Version für SSE
     * Requirements: 5.4
     */
    public function getCurrentVersion(string $surveyId): int
    {
        $counts = $this->getCachedCounts($surveyId);
        return $counts['version'] ?? 0;
    }
    
    /**
     * Rebuild aus Vote-Audit-Files (Source-of-Truth)
     * Requirements: 3.4
     */
    public function rebuildCountsFromVotes(string $surveyId): bool
    {
        $votesDir = "data/surveys/{$surveyId}/votes/";
        $countsPath = "data/surveys/{$surveyId}/counts.json";
        $configPath = "data/surveys/{$surveyId}/config.json";
        
        if (!is_dir($votesDir) || !file_exists($configPath)) {
            return false;
        }
        
        // Load survey config to get number of options
        $survey = json_decode(file_get_contents($configPath), true);
        if (!$survey || !isset($survey['options'])) {
            return false;
        }
        
        $numOptions = count($survey['options']);
        
        // Initialize fixed-length optionCounts array
        $optionCounts = array_fill(0, $numOptions, 0);
        $totalVotes = 0;
        
        // Read all vote files (Source-of-Truth)
        foreach (glob($votesDir . "*.json") as $voteFile) {
            $vote = json_decode(file_get_contents($voteFile), true);
            if ($vote && isset($vote['optionIndex'])) {
                $optionIndex = (int)$vote['optionIndex'];
                // Validate option index is within bounds
                if ($optionIndex >= 0 && $optionIndex < $numOptions) {
                    $optionCounts[$optionIndex]++;
                    $totalVotes++;
                }
            }
        }
        
        // Rebuild counts.json atomically
        return $this->fileService->writeWithLock($countsPath, function($currentData) use ($optionCounts, $totalVotes) {
            $counts = json_decode($currentData ?: '{"version":0}', true);
            if (!is_array($counts)) {
                $counts = ['version' => 0];
            }
            
            // Ensure version exists
            if (!isset($counts['version'])) {
                $counts['version'] = 0;
            }
            
            $counts['version']++;
            $counts['totalVotes'] = $totalVotes;
            $counts['optionCounts'] = $optionCounts; // Fixed-length array
            $counts['lastUpdated'] = date('c');
            
            return json_encode($counts, JSON_UNESCAPED_UNICODE);
        });
    }
    
    /**
     * Stellt counts.json Konsistenz sicher (deadlock-frei)
     * Requirements: 3.4
     */
    public function ensureCountsHealthy(string $surveyId, int $numOptions): void
    {
        $countsPath = "data/surveys/{$surveyId}/counts.json";
        $votesDir = "data/surveys/{$surveyId}/votes/";
        
        $needsRebuild = false;
        
        if (file_exists($countsPath)) {
            $counts = json_decode(file_get_contents($countsPath) ?: '{}', true);
            $needsRebuild = !is_array($counts) ||
                           !isset($counts['optionCounts']) || 
                           !is_array($counts['optionCounts']) ||
                           count($counts['optionCounts']) !== $numOptions ||
                           !isset($counts['version']) ||
                           !isset($counts['totalVotes']);
        } else {
            $needsRebuild = true;
        }
        
        if ($needsRebuild) {
            // Rebuild from votes/ (Source-of-Truth) if votes exist
            if (is_dir($votesDir) && count(glob($votesDir . "*.json")) > 0) {
                $this->rebuildCountsFromVotes($surveyId);
            } else {
                // Clean initialization if no votes exist
                $counts = [
                    'version' => 0,
                    'totalVotes' => 0,
                    'optionCounts' => array_fill(0, $numOptions, 0),
                    'lastUpdated' => date('c')
                ];
                file_put_contents($countsPath, json_encode($counts, JSON_UNESCAPED_UNICODE));
            }
        }
    }
    
    /**
     * Speichert Vote-Audit-File (Source-of-Truth)
     */
    private function saveVoteFile(Vote $vote): bool
    {
        $votesDir = "data/surveys/{$vote->surveyId}/votes";
        
        // Ensure votes directory exists
        if (!is_dir($votesDir)) {
            mkdir($votesDir, 0755, true);
        }
        
        // Generate unique vote ID
        $vote->id = 'vote_' . bin2hex(random_bytes(8));
        $vote->timestamp = new \DateTime();
        
        $voteFile = "{$votesDir}/{$vote->id}.json";
        
        $voteData = [
            'id' => $vote->id,
            'surveyId' => $vote->surveyId,
            'optionIndex' => $vote->optionIndex,
            'voteToken' => $vote->voteToken,
            'timestamp' => $vote->timestamp->format('c'),
            'ipHash' => $vote->ipHash
        ];
        
        return file_put_contents($voteFile, json_encode($voteData, JSON_UNESCAPED_UNICODE)) !== false;
    }
    
    /**
     * Löscht alle Vote-Daten einer Umfrage
     * Requirements: 12.3, 12.4, 12.5
     */
    public function clearAllVoteData(string $surveyId): bool
    {
        $survey = $this->surveyService->getSurvey($surveyId);
        if (!$survey) {
            return false;
        }
        
        $numOptions = count($survey->options);
        $votesDir = "data/surveys/{$surveyId}/votes/";
        $countsPath = "data/surveys/{$surveyId}/counts.json";
        $votersPath = "data/voters/{$surveyId}.json";
        
        // Clear votes directory
        if (is_dir($votesDir)) {
            foreach (glob($votesDir . "*.json") as $voteFile) {
                unlink($voteFile);
            }
        }
        
        // Reset counts.json to zero
        $resetCounts = [
            'version' => 0,
            'totalVotes' => 0,
            'optionCounts' => array_fill(0, $numOptions, 0),
            'lastUpdated' => date('c')
        ];
        file_put_contents($countsPath, json_encode($resetCounts, JSON_UNESCAPED_UNICODE));
        
        // Clear voters protection file
        if (file_exists($votersPath)) {
            unlink($votersPath);
        }
        
        return true;
    }
    
    /**
     * Aktualisiert cached counts inkrementell
     */
    private function updateCachedCounts(string $surveyId, int $optionIndex, int $numOptions): void
    {
        $countsPath = "data/surveys/{$surveyId}/counts.json";
        
        $this->fileService->writeWithLock($countsPath, function($currentData) use ($optionIndex, $numOptions) {
            $counts = json_decode($currentData ?: '{}', true);
            
            // Initialize if decode failed or invalid structure
            if (!is_array($counts) || !isset($counts['optionCounts']) || !is_array($counts['optionCounts'])) {
                $counts = [
                    'version' => 0,
                    'totalVotes' => 0,
                    'optionCounts' => array_fill(0, $numOptions, 0),
                    'lastUpdated' => date('c')
                ];
            }
            
            // Validate optionIndex bounds and array structure (defensive)
            if ($optionIndex >= 0 && $optionIndex < $numOptions && 
                count($counts['optionCounts']) === $numOptions) {
                
                $counts['version']++;
                $counts['totalVotes']++;
                $counts['optionCounts'][$optionIndex]++;
                $counts['lastUpdated'] = date('c');
                
                return json_encode($counts, JSON_UNESCAPED_UNICODE);
            }
            
            return null; // No-op if validation fails
        });
    }
}