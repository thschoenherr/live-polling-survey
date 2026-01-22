<?php

namespace LivePollingSurvey\Controllers;

use LivePollingSurvey\Services\VoteService;
use LivePollingSurvey\Services\SurveyService;

/**
 * SSE Controller für Echtzeit-Updates
 * Server-Sent Events für Live View
 */
class SSEController
{
    private VoteService $voteService;
    private SurveyService $surveyService;
    
    public function __construct()
    {
        $this->voteService = new VoteService();
        $this->surveyService = new SurveyService();
    }
    
    /**
     * Streamt Echtzeit-Updates via Server-Sent Events
     * Requirements: 5.4
     */
    public function streamUpdates(string $surveyId, int $lastVersion = 0): void
    {
        // Validierung
        if (empty($surveyId)) {
            http_response_code(400);
            echo "data: " . json_encode(['error' => 'Survey ID required']) . "\n\n";
            return;
        }
        
        $survey = $this->surveyService->getSurvey($surveyId);
        if (!$survey) {
            http_response_code(404);
            echo "data: " . json_encode(['error' => 'Survey not found']) . "\n\n";
            return;
        }
        
        // SSE Configuration für Stabilität
        set_time_limit(0); // Keine Ausführungszeit-Begrenzung
        ini_set('output_buffering', 'off');
        ini_set('zlib.output_compression', false);
        
        // SSE Headers
        header('Content-Type: text/event-stream');
        header('Cache-Control: no-cache');
        header('Connection: keep-alive');
        header('X-Accel-Buffering: no'); // Nginx Kompatibilität
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Headers: Cache-Control');
        
        // Client Retry-Intervall
        echo "retry: 1000\n"; // 1 Sekunde
        
        // Sofort aktuelle Daten senden (auch wenn Version 0 ist)
        try {
            $counts = $this->voteService->getCachedCounts($surveyId);
            $currentVersion = $counts['version'] ?? 0;
            
            $initialData = [
                'type' => 'update',
                'version' => $currentVersion,
                'optionCounts' => $counts['optionCounts'] ?? array_fill(0, count($survey->options), 0),
                'totalVotes' => $counts['totalVotes'] ?? 0,
                'timestamp' => time()
            ];
            
            echo "data: " . json_encode($initialData) . "\n\n";
            flush();
            $lastVersion = $currentVersion;
        } catch (Exception $e) {
            // Fehler beim initialen Laden
            echo "data: " . json_encode([
                'type' => 'error',
                'message' => 'Failed to load initial data',
                'timestamp' => time()
            ]) . "\n\n";
            flush();
        }
        
        // Keep-Alive Loop
        $heartbeatCounter = 0;
        while (true) {
            // Prüfen ob Client getrennt
            if (connection_aborted()) {
                break;
            }
            
            try {
                $currentVersion = $this->voteService->getCurrentVersion($surveyId);
                
                if ($currentVersion > $lastVersion) {
                    // Echte Daten-Updates senden
                    $counts = $this->voteService->getCachedCounts($surveyId);
                    
                    $updateData = [
                        'type' => 'update',
                        'version' => $currentVersion,
                        'optionCounts' => $counts['optionCounts'] ?? [],
                        'totalVotes' => $counts['totalVotes'] ?? 0,
                        'timestamp' => time()
                    ];
                    
                    echo "data: " . json_encode($updateData) . "\n\n";
                    $lastVersion = $currentVersion;
                    $heartbeatCounter = 0; // Reset heartbeat counter nach Update
                } else {
                    // Heartbeat senden um Verbindung am Leben zu halten
                    $heartbeatCounter++;
                    
                    // Alle 10 Sekunden ein Heartbeat
                    if ($heartbeatCounter >= 10) {
                        echo "data: " . json_encode([
                            'type' => 'heartbeat',
                            'timestamp' => time()
                        ]) . "\n\n";
                        $heartbeatCounter = 0;
                    }
                }
                
                flush();
                
                // 1 Sekunde warten
                sleep(1);
                
            } catch (Exception $e) {
                // Fehler-Event senden
                echo "data: " . json_encode([
                    'type' => 'error',
                    'message' => 'Server error occurred',
                    'timestamp' => time()
                ]) . "\n\n";
                flush();
                break;
            }
        }
    }
}