<?php

namespace LivePollingSurvey\Controllers;

use LivePollingSurvey\Services\SurveyService;
use LivePollingSurvey\Services\VoteService;
use LivePollingSurvey\Services\SecurityService;
use LivePollingSurvey\Models\Survey;

/**
 * Admin Controller für CRUD-Operationen
 * Alle Methoden erfordern Admin-Authentifizierung
 */
class AdminController
{
    private SurveyService $surveyService;
    private VoteService $voteService;
    private SecurityService $securityService;
    
    public function __construct()
    {
        $this->surveyService = new SurveyService();
        $this->voteService = new VoteService();
        $this->securityService = new SecurityService();
        
        // Admin-Authentifizierung für alle Methoden
        $this->requireAdminAuth();
    }
    
    /**
     * Zeigt Liste aller Umfragen
     */
    public function listSurveys(): void
    {
        $surveys = $this->surveyService->getAllSurveys();
        
        // Vote-Anzahl für jede Umfrage laden
        foreach ($surveys as $survey) {
            $survey->voteCount = $this->voteService->getVoteCount($survey->id);
        }
        
        $this->renderView('admin/surveys', [
            'surveys' => $surveys,
            'title' => 'Umfragen verwalten'
        ]);
    }
    
    /**
     * Zeigt Formular für neue Umfrage
     */
    public function createSurvey(): void
    {
        $this->renderView('admin/survey-form', [
            'survey' => null,
            'title' => 'Neue Umfrage erstellen',
            'action' => '/?route=survey/save',
            'errors' => []
        ]);
    }
    
    /**
     * Zeigt Formular für Umfrage bearbeiten
     */
    public function editSurvey(string $surveyId): void
    {
        $survey = $this->surveyService->getSurvey($surveyId);
        
        if (!$survey) {
            $this->showError(ERROR_MESSAGES['survey_not_found']);
            return;
        }
        
        $this->renderView('admin/survey-form', [
            'survey' => $survey,
            'title' => 'Umfrage bearbeiten',
            'action' => "/?route=survey/edit&id={$surveyId}",
            'errors' => []
        ]);
    }
    
    /**
     * Speichert neue Umfrage
     */
    public function saveSurvey(): void
    {
        $survey = new Survey();
        $survey->question = trim($_POST['question'] ?? '');
        
        // Optionen aus POST-Daten extrahieren und leere entfernen
        $options = [];
        for ($i = 1; $i <= 10; $i++) {
            $option = trim($_POST["option_{$i}"] ?? '');
            if (!empty($option)) {
                $options[] = $option;
            }
        }
        $survey->options = $options;
        
        // Validierung
        $errors = $this->surveyService->validateSurvey($survey);
        
        if (empty($errors)) {
            try {
                $surveyId = $this->surveyService->createSurvey($survey);
                header('Location: /?route=surveys&success=created');
                exit;
            } catch (Exception $e) {
                $errors[] = ERROR_MESSAGES['file_error'];
            }
        }
        
        // Bei Fehlern: Formular erneut anzeigen
        $this->renderView('admin/survey-form', [
            'survey' => $survey,
            'title' => 'Neue Umfrage erstellen',
            'action' => '/?route=survey/save',
            'errors' => $errors
        ]);
    }
    
    /**
     * Aktualisiert bestehende Umfrage
     */
    public function updateSurvey(string $surveyId): void
    {
        $survey = $this->surveyService->getSurvey($surveyId);
        
        if (!$survey) {
            $this->showError(ERROR_MESSAGES['survey_not_found']);
            return;
        }
        
        // Daten aus POST aktualisieren
        $survey->question = trim($_POST['question'] ?? '');
        
        // Optionen aus POST-Daten extrahieren
        $options = [];
        for ($i = 1; $i <= 10; $i++) {
            $option = trim($_POST["option_{$i}"] ?? '');
            if (!empty($option)) {
                $options[] = $option;
            }
        }
        
        // Prüfen ob Optionen geändert wurden (für Warnung)
        $optionsChanged = $survey->options !== $options;
        $survey->options = $options;
        
        // Validierung
        $errors = $this->surveyService->validateSurvey($survey);
        
        if (empty($errors)) {
            try {
                $result = $this->surveyService->updateSurvey($survey);
                if ($result) {
                    $message = $optionsChanged ? 
                        'Umfrage aktualisiert. Änderung der Antwortoptionen hat alle bisherigen Stimmen zurückgesetzt.' :
                        'Umfrage erfolgreich aktualisiert.';
                    header("Location: /?route=surveys&success=" . urlencode($message));
                    exit;
                } else {
                    $errors[] = ERROR_MESSAGES['file_error'];
                }
            } catch (Exception $e) {
                $errors[] = ERROR_MESSAGES['file_error'];
            }
        }
        
        // Bei Fehlern: Formular erneut anzeigen
        $this->renderView('admin/survey-form', [
            'survey' => $survey,
            'title' => 'Umfrage bearbeiten',
            'action' => "/?route=survey/edit&id={$surveyId}",
            'errors' => $errors
        ]);
    }
    
    /**
     * Löscht Umfrage nach Bestätigung
     */
    public function deleteSurvey(string $surveyId): void
    {
        $survey = $this->surveyService->getSurvey($surveyId);
        
        if (!$survey) {
            $this->showError(ERROR_MESSAGES['survey_not_found']);
            return;
        }
        
        // POST-Request = Bestätigung erhalten
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            try {
                $result = $this->surveyService->deleteSurvey($surveyId);
                if ($result) {
                    header('Location: /?route=surveys&success=deleted');
                    exit;
                } else {
                    $this->showError(ERROR_MESSAGES['file_error']);
                }
            } catch (Exception $e) {
                $this->showError(ERROR_MESSAGES['file_error']);
            }
        } else {
            // GET-Request = Bestätigungsseite anzeigen
            $this->renderView('admin/confirm-delete', [
                'survey' => $survey,
                'title' => 'Umfrage löschen'
            ]);
        }
    }
    
    /**
     * Zeigt Umfrageergebnisse
     */
    public function showResults(string $surveyId): void
    {
        $survey = $this->surveyService->getSurvey($surveyId);
        
        if (!$survey) {
            $this->showError(ERROR_MESSAGES['survey_not_found']);
            return;
        }
        
        $results = $this->voteService->getVoteResults($surveyId);
        
        $this->renderView('admin/results', [
            'survey' => $survey,
            'results' => $results,
            'title' => 'Ergebnisse: ' . $survey->question
        ]);
    }
    
    /**
     * Löscht Vote-Daten einer Umfrage nach Bestätigung
     * Requirements: 12.1, 12.2, 12.7
     */
    public function clearVotes(string $surveyId): void
    {
        $survey = $this->surveyService->getSurvey($surveyId);
        
        if (!$survey) {
            $this->showError(ERROR_MESSAGES['survey_not_found']);
            return;
        }
        
        // POST-Request = Bestätigung erhalten
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            try {
                $result = $this->surveyService->clearVoteData($surveyId);
                if ($result) {
                    header('Location: /?route=surveys&success=' . urlencode('Alle Stimmen wurden erfolgreich gelöscht. Die Umfrage kann nun erneut verwendet werden.'));
                    exit;
                } else {
                    $this->showError(ERROR_MESSAGES['file_error']);
                }
            } catch (Exception $e) {
                $this->showError(ERROR_MESSAGES['file_error']);
            }
        } else {
            // GET-Request = Bestätigungsseite anzeigen
            $voteCount = $this->voteService->getVoteCount($surveyId);
            $this->renderView('admin/confirm-clear-votes', [
                'survey' => $survey,
                'voteCount' => $voteCount,
                'title' => 'Stimmen löschen'
            ]);
        }
    }
    
    /**
     * Zeigt Live View für Präsentation
     */
    public function showLiveView(string $surveyId): void
    {
        $survey = $this->surveyService->getSurvey($surveyId);
        
        if (!$survey) {
            $this->showError(ERROR_MESSAGES['survey_not_found']);
            return;
        }
        
        $answerUrl = $this->getBaseUrl() . "/?route=answer&token=" . $survey->publicToken;
        
        // Render Live View directly without admin layout
        $templatePath = __DIR__ . "/../../views/admin/live-view.php";
        
        if (!file_exists($templatePath)) {
            throw new \Exception("Template nicht gefunden: admin/live-view");
        }
        
        // Extract data for template
        extract([
            'survey' => $survey,
            'answerUrl' => $answerUrl,
            'title' => 'Live View: ' . $survey->question
        ]);
        
        // Include template directly (no layout wrapper)
        include $templatePath;
    }
    
    /**
     * Admin-Authentifizierung prüfen
     */
    private function requireAdminAuth(): void
    {
        // Admin-Key aus Cookie, Header oder Query-Parameter
        $adminKey = $_COOKIE['admin_key'] ?? $_GET['key'] ?? $_SERVER['HTTP_X_ADMIN_KEY'] ?? '';
        
        // Wenn Key im Query-Parameter und gültig: Cookie setzen
        if (!empty($_GET['key']) && $this->securityService->validateAdminAccess($_GET['key'])) {
            if (!headers_sent()) {
                setcookie('admin_key', $_GET['key'], time() + 3600, '/', '', false, true);
            }
            // Weiterleitung nur wenn wir auf der Standard-Route sind
            if (($_GET['route'] ?? 'surveys') === 'surveys' && !isset($_GET['success'])) {
                header("Location: /?route=surveys");
                exit;
            }
            return; // Cookie gesetzt, Authentifizierung erfolgreich
        }
        
        if (!$this->securityService->validateAdminAccess($adminKey)) {
            // Zugriff verweigert
            http_response_code(403);
            $this->renderView('admin/access-denied', [
                'title' => 'Zugriff verweigert'
            ]);
            exit;
        }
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
        
        // Layout mit Template rendern
        include __DIR__ . '/../../views/layout.php';
    }
    
    /**
     * Zeigt Fehlerseite
     */
    private function showError(string $message): void
    {
        http_response_code(400);
        $this->renderView('admin/error', [
            'message' => $message,
            'title' => 'Fehler'
        ]);
    }
    
    /**
     * Ermittelt Basis-URL
     */
    private function getBaseUrl(): string
    {
        $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'];
        $path = dirname($_SERVER['SCRIPT_NAME']);
        
        return $protocol . '://' . $host . rtrim($path, '/');
    }
}