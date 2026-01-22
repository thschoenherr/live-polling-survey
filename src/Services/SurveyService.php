<?php

namespace LivePollingSurvey\Services;

use LivePollingSurvey\Models\Survey;

/**
 * Survey Service für CRUD-Operationen
 * Implementiert dateibasierte Persistierung für Umfragen
 */
class SurveyService
{
    private FileService $fileService;
    private SecurityService $securityService;
    
    public function __construct()
    {
        $this->fileService = new FileService();
        $this->securityService = new SecurityService();
    }
    
    /**
     * Erstellt neue Umfrage mit Ordnerstruktur
     * Requirements: 2.4, 3.1, 3.2
     */
    public function createSurvey(Survey $survey): string
    {
        // Generate unique ID and public token
        $survey->id = 'survey_' . bin2hex(random_bytes(8));
        $survey->publicToken = $this->securityService->generatePublicToken();
        $survey->createdAt = new \DateTime();
        $survey->updatedAt = new \DateTime();
        
        $surveyPath = "data/surveys/{$survey->id}";
        $configPath = "{$surveyPath}/config.json";
        
        // Create survey directory structure
        if (!is_dir($surveyPath)) {
            mkdir($surveyPath, 0755, true);
        }
        if (!is_dir("{$surveyPath}/votes")) {
            mkdir("{$surveyPath}/votes", 0755, true);
        }
        
        // Save survey configuration
        $success = $this->fileService->writeWithLock($configPath, function($currentData) use ($survey) {
            return json_encode([
                'id' => $survey->id,
                'question' => $survey->question,
                'options' => $survey->options,
                'publicToken' => $survey->publicToken,
                'createdAt' => $survey->createdAt->format('c'),
                'updatedAt' => $survey->updatedAt->format('c')
            ], JSON_UNESCAPED_UNICODE);
        });
        
        if (!$success) {
            throw new \RuntimeException('Fehler beim Erstellen der Umfrage');
        }
        
        return $survey->id;
    }
    
    /**
     * Aktualisiert bestehende Umfrage
     * Requirements: 2.4, 3.2
     */
    public function updateSurvey(Survey $survey): bool
    {
        $configPath = "data/surveys/{$survey->id}/config.json";
        
        if (!file_exists($configPath)) {
            return false;
        }
        
        // Load current survey to check for option changes
        $currentSurvey = $this->getSurvey($survey->id);
        if (!$currentSurvey) {
            return false;
        }
        
        // Check if options changed - if so, reset votes
        $optionsChanged = $currentSurvey->options !== $survey->options;
        
        // Preserve original creation date and public token
        $survey->createdAt = $currentSurvey->createdAt;
        $survey->publicToken = $currentSurvey->publicToken;
        
        // Ensure updated timestamp is different
        $survey->updatedAt = new \DateTime();
        if ($survey->updatedAt <= $currentSurvey->updatedAt) {
            // Add microseconds to ensure different timestamp
            $survey->updatedAt = clone $currentSurvey->updatedAt;
            $survey->updatedAt->modify('+1 microsecond');
        }
        
        $success = $this->fileService->writeWithLock($configPath, function($currentData) use ($survey) {
            return json_encode([
                'id' => $survey->id,
                'question' => $survey->question,
                'options' => $survey->options,
                'publicToken' => $survey->publicToken,
                'createdAt' => $survey->createdAt->format('c'),
                'updatedAt' => $survey->updatedAt->format('c')
            ], JSON_UNESCAPED_UNICODE);
        });
        
        // Reset votes if options changed
        if ($success && $optionsChanged) {
            $this->resetSurveyVotes($survey->id);
        }
        
        return $success;
    }
    
    /**
     * Löscht Umfrage und alle zugehörigen Dateien
     * Requirements: 1.5, 3.1
     */
    public function deleteSurvey(string $id): bool
    {
        $surveyPath = "data/surveys/{$id}";
        $votersPath = "data/voters/{$id}.json";
        
        if (!is_dir($surveyPath)) {
            return false;
        }
        
        // Remove all vote files
        $votesPath = "{$surveyPath}/votes";
        if (is_dir($votesPath)) {
            foreach (glob("{$votesPath}/*.json") as $voteFile) {
                unlink($voteFile);
            }
            rmdir($votesPath);
        }
        
        // Remove survey files
        if (file_exists("{$surveyPath}/config.json")) {
            unlink("{$surveyPath}/config.json");
        }
        if (file_exists("{$surveyPath}/counts.json")) {
            unlink("{$surveyPath}/counts.json");
        }
        
        // Remove survey directory
        rmdir($surveyPath);
        
        // Remove voters file
        if (file_exists($votersPath)) {
            unlink($votersPath);
        }
        
        return true;
    }
    
    /**
     * Lädt Umfrage nach ID
     * Requirements: 3.2
     */
    public function getSurvey(string $id): ?Survey
    {
        $configPath = "data/surveys/{$id}/config.json";
        
        if (!file_exists($configPath)) {
            return null;
        }
        
        $data = json_decode(file_get_contents($configPath), true);
        if (!$data) {
            return null;
        }
        
        $survey = new Survey();
        $survey->id = $data['id'];
        $survey->question = $data['question'];
        $survey->options = $data['options'];
        $survey->publicToken = $data['publicToken'];
        $survey->createdAt = new \DateTime($data['createdAt']);
        $survey->updatedAt = new \DateTime($data['updatedAt']);
        
        return $survey;
    }
    
    /**
     * Lädt alle Umfragen
     * Requirements: 1.1, 3.4
     */
    public function getAllSurveys(): array
    {
        $surveysPath = "data/surveys";
        $surveys = [];
        
        if (!is_dir($surveysPath)) {
            return $surveys;
        }
        
        foreach (glob("{$surveysPath}/*/config.json") as $configFile) {
            $data = json_decode(file_get_contents($configFile), true);
            if ($data) {
                $survey = new Survey();
                $survey->id = $data['id'];
                $survey->question = $data['question'];
                $survey->options = $data['options'];
                $survey->publicToken = $data['publicToken'];
                $survey->createdAt = new \DateTime($data['createdAt']);
                $survey->updatedAt = new \DateTime($data['updatedAt']);
                
                $surveys[] = $survey;
            }
        }
        
        // Sort by creation date (newest first)
        usort($surveys, function($a, $b) {
            return $b->createdAt <=> $a->createdAt;
        });
        
        return $surveys;
    }
    
    /**
     * Lädt Umfrage via Public Token
     * Requirements: 6.1
     */
    public function getSurveyByToken(string $token): ?Survey
    {
        $surveys = $this->getAllSurveys();
        
        foreach ($surveys as $survey) {
            if ($survey->publicToken === $token) {
                return $survey;
            }
        }
        
        return null;
    }
    
    /**
     * Validiert Umfrage-Eingaben
     * Requirements: 2.3, 11.2
     */
    public function validateSurvey(Survey $survey): array
    {
        $errors = [];
        
        if (empty(trim($survey->question))) {
            $errors[] = 'Die Frage darf nicht leer sein.';
        }
        
        if (empty($survey->options)) {
            $errors[] = 'Mindestens eine Antwortoption ist erforderlich.';
        } elseif (count($survey->options) > 10) {
            $errors[] = 'Maximal 10 Antwortoptionen sind erlaubt.';
        } else {
            // Check for empty options
            foreach ($survey->options as $index => $option) {
                if (empty(trim($option))) {
                    $errors[] = "Antwortoption " . ($index + 1) . " darf nicht leer sein.";
                }
            }
        }
        
        return $errors;
    }
    
    /**
     * Löscht nur Vote-Daten einer Umfrage, behält Survey-Config
     * Requirements: 12.3, 12.4, 12.5, 12.6, 12.7
     */
    public function clearVoteData(string $surveyId): bool
    {
        $survey = $this->getSurvey($surveyId);
        if (!$survey) {
            return false;
        }
        
        $voteService = new VoteService();
        return $voteService->clearAllVoteData($surveyId);
    }
    
    /**
     * Setzt alle Votes einer Umfrage zurück (bei Optionsänderung)
     * Requirements: 2.4, 11.2
     */
    private function resetSurveyVotes(string $surveyId): void
    {
        $surveyPath = "data/surveys/{$surveyId}";
        $votesPath = "{$surveyPath}/votes";
        $countsPath = "{$surveyPath}/counts.json";
        $votersPath = "data/voters/{$surveyId}.json";
        
        // Remove all vote files
        if (is_dir($votesPath)) {
            foreach (glob("{$votesPath}/*.json") as $voteFile) {
                unlink($voteFile);
            }
        }
        
        // Remove counts cache
        if (file_exists($countsPath)) {
            unlink($countsPath);
        }
        
        // Remove voters tracking
        if (file_exists($votersPath)) {
            unlink($votersPath);
        }
    }
}