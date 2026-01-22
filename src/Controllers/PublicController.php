<?php

namespace LivePollingSurvey\Controllers;

use LivePollingSurvey\Services\SurveyService;
use LivePollingSurvey\Services\VoteService;
use LivePollingSurvey\Services\SecurityService;
use LivePollingSurvey\Models\Vote;

/**
 * Public Controller für Antwortseiten und Vote-Submission
 * Keine Admin-Authentifizierung erforderlich
 */
class PublicController
{
    private SurveyService $surveyService;
    private VoteService $voteService;
    private SecurityService $securityService;
    
    public function __construct()
    {
        $this->surveyService = new SurveyService();
        $this->voteService = new VoteService();
        $this->securityService = new SecurityService();
    }
    
    /**
     * Zeigt mobile-optimierte Antwortseite
     * Requirements: 6.1, 6.2, 6.5, 11.1
     */
    public function showAnswerPage(string $token): void
    {
        if (empty($token)) {
            $this->showError(ERROR_MESSAGES['invalid_token']);
            return;
        }
        
        $survey = $this->surveyService->getSurveyByToken($token);
        
        if (!$survey) {
            $this->showError(ERROR_MESSAGES['survey_not_found']);
            return;
        }
        
        // Prüfen ob bereits abgestimmt
        $voteToken = $this->securityService->getOrCreateVoteToken();
        $hasVoted = $this->securityService->hasVotedReadOnly($survey->id, $voteToken);
        
        if ($hasVoted) {
            $this->renderView('public/already-voted', [
                'survey' => $survey,
                'title' => 'Bereits abgestimmt'
            ]);
            return;
        }
        
        $this->renderView('public/answer', [
            'survey' => $survey,
            'token' => $token,
            'title' => $survey->question
        ]);
    }
    
    /**
     * Verarbeitet Vote-Submission
     * Requirements: 6.3, 6.4
     */
    public function submitVote(string $token): void
    {
        if (empty($token)) {
            $this->showError(ERROR_MESSAGES['invalid_token']);
            return;
        }
        
        $survey = $this->surveyService->getSurveyByToken($token);
        
        if (!$survey) {
            $this->showError(ERROR_MESSAGES['survey_not_found']);
            return;
        }
        
        // Option Index aus POST-Daten
        $optionIndex = (int)($_POST['option'] ?? -1);
        
        if ($optionIndex < 0 || $optionIndex >= count($survey->options)) {
            $this->showError(ERROR_MESSAGES['invalid_option']);
            return;
        }
        
        // Vote erstellen
        $vote = new Vote();
        $vote->surveyId = $survey->id;
        $vote->optionIndex = $optionIndex;
        $vote->voteToken = $this->securityService->getOrCreateVoteToken();
        $vote->ipHash = $this->hashIP($_SERVER['REMOTE_ADDR'] ?? '');
        
        // Vote speichern
        $success = $this->voteService->submitVote($vote);
        
        if ($success) {
            // Erfolg: Weiterleitung zur Danke-Seite
            header('Location: /?route=thanks');
            exit;
        } else {
            // Fehler: Prüfen ob bereits abgestimmt
            $hasVoted = $this->securityService->hasVotedReadOnly($survey->id, $vote->voteToken);
            
            if ($hasVoted) {
                $this->renderView('public/already-voted', [
                    'survey' => $survey,
                    'title' => 'Bereits abgestimmt'
                ]);
            } else {
                $this->showError(ERROR_MESSAGES['vote_failed']);
            }
        }
    }
    
    /**
     * Zeigt Danke-Seite nach erfolgreichem Vote
     * Requirements: 6.4, 11.4
     */
    public function showThanksPage(): void
    {
        $this->renderView('public/thanks', [
            'title' => 'Vielen Dank!'
        ]);
    }
    
    /**
     * Rendert View-Template
     */
    private function renderView(string $template, array $data = []): void
    {
        // Daten für Template verfügbar machen
        extract($data);
        
        // Template-Pfad
        $templatePath = __DIR__ . "/../../views/{$template}.php";
        
        if (!file_exists($templatePath)) {
            throw new \Exception("Template nicht gefunden: {$template}");
        }
        
        // Public Layout mit Template rendern
        include __DIR__ . '/../../views/public-layout.php';
    }
    
    /**
     * Zeigt Fehlerseite
     */
    private function showError(string $message): void
    {
        http_response_code(400);
        $this->renderView('public/error', [
            'message' => $message,
            'title' => 'Fehler'
        ]);
    }
    
    /**
     * Hasht IP-Adresse für Privacy
     */
    private function hashIP(string $ip): string
    {
        return hash('sha256', $ip . 'survey-salt');
    }
}