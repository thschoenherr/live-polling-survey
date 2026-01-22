<?php

/**
 * Live-Polling Survey Tool - Single Entry Point
 * Front Controller für alle Routen (Admin + Public + SSE)
 */

// Error reporting für Entwicklung
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Set working directory to project root (one level up from public/)
chdir(__DIR__ . '/..');

// Autoloader
require_once __DIR__ . '/../vendor/autoload.php';

// Konfiguration laden
require_once __DIR__ . '/../config/config.php';

use LivePollingSurvey\Controllers\AdminController;
use LivePollingSurvey\Controllers\PublicController;
use LivePollingSurvey\Controllers\SSEController;

// Route aus Query Parameter extrahieren
$route = $_GET['route'] ?? 'surveys';
$method = $_SERVER['REQUEST_METHOD'];

// CORS Headers für AJAX-Requests
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle OPTIONS preflight requests
if ($method === 'OPTIONS') {
    http_response_code(200);
    exit;
}

try {
    // Route Dispatch
    switch ($route) {
        // Admin Routes (mit Auth-Guard)
        case 'surveys':
            $controller = new AdminController();
            $controller->listSurveys();
            break;
            
        case 'survey/create':
            $controller = new AdminController();
            if ($method === 'GET') {
                $controller->createSurvey();
            } else {
                $controller->saveSurvey();
            }
            break;
            
        case 'survey/edit':
            $controller = new AdminController();
            $surveyId = $_GET['id'] ?? '';
            if ($method === 'GET') {
                $controller->editSurvey($surveyId);
            } else {
                $controller->updateSurvey($surveyId);
            }
            break;
            
        case 'survey/save':
            $controller = new AdminController();
            $controller->saveSurvey();
            break;
            
        case 'survey/delete':
            $controller = new AdminController();
            $surveyId = $_GET['id'] ?? $_POST['id'] ?? '';
            $controller->deleteSurvey($surveyId);
            break;
            
        case 'survey/clear-votes':
            $controller = new AdminController();
            $surveyId = $_GET['id'] ?? $_POST['id'] ?? '';
            $controller->clearVotes($surveyId);
            break;
            
        case 'survey/results':
            $controller = new AdminController();
            $surveyId = $_GET['id'] ?? '';
            $controller->showResults($surveyId);
            break;
            
        case 'survey/live':
            $controller = new AdminController();
            $surveyId = $_GET['id'] ?? '';
            $controller->showLiveView($surveyId);
            break;
            
        // Public Routes (ohne Auth)
        case 'answer':
            $controller = new PublicController();
            $token = $_GET['token'] ?? '';
            if ($method === 'GET') {
                $controller->showAnswerPage($token);
            } else {
                $controller->submitVote($token);
            }
            break;
            
        case 'vote':
            $controller = new PublicController();
            $token = $_GET['token'] ?? $_POST['token'] ?? '';
            $controller->submitVote($token);
            break;
            
        case 'thanks':
            $controller = new PublicController();
            $controller->showThanksPage();
            break;
            
        // SSE Route
        case 'sse':
            $controller = new SSEController();
            $surveyId = $_GET['survey'] ?? '';
            $lastVersion = (int)($_GET['lastVersion'] ?? 0);
            $controller->streamUpdates($surveyId, $lastVersion);
            break;
            
        // Default: Redirect to surveys
        default:
            header('Location: /?route=surveys');
            exit;
    }
    
} catch (Exception $e) {
    // Error handling
    http_response_code(500);
    
    // In Entwicklung: Zeige Fehlerdetails
    if (defined('APP_DEBUG') && APP_DEBUG) {
        echo "<h1>Fehler</h1>";
        echo "<p>" . htmlspecialchars($e->getMessage()) . "</p>";
        echo "<pre>" . htmlspecialchars($e->getTraceAsString()) . "</pre>";
    } else {
        echo "<h1>Ein Fehler ist aufgetreten</h1>";
        echo "<p>Bitte versuchen Sie es später erneut.</p>";
    }
}