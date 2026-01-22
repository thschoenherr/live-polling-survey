<?php

namespace Tests\Unit\Services;

use PHPUnit\Framework\TestCase;
use LivePollingSurvey\Services\SurveyService;
use LivePollingSurvey\Models\Survey;

/**
 * Unit Test für Survey Input Validation
 * 
 * Tests für deutsche Fehlermeldungen und 1-10 Antwortoptionen Validierung
 * Requirements: 2.3, 11.2
 */
class SurveyServiceValidationTest extends TestCase
{
    private SurveyService $surveyService;
    
    protected function setUp(): void
    {
        parent::setUp();
        $this->surveyService = new SurveyService();
    }
    
    /**
     * Test: Leere Frage wird abgelehnt
     */
    public function testEmptyQuestionIsRejected(): void
    {
        $survey = new Survey();
        $survey->question = '';
        $survey->options = ['Option A', 'Option B'];
        
        $errors = $this->surveyService->validateSurvey($survey);
        
        $this->assertNotEmpty($errors);
        $this->assertContains('Die Frage darf nicht leer sein.', $errors);
    }
    
    /**
     * Test: Whitespace-only Frage wird abgelehnt
     */
    public function testWhitespaceOnlyQuestionIsRejected(): void
    {
        $survey = new Survey();
        $survey->question = '   ';
        $survey->options = ['Option A', 'Option B'];
        
        $errors = $this->surveyService->validateSurvey($survey);
        
        $this->assertNotEmpty($errors);
        $this->assertContains('Die Frage darf nicht leer sein.', $errors);
    }
    
    /**
     * Test: Keine Antwortoptionen werden abgelehnt
     */
    public function testNoOptionsAreRejected(): void
    {
        $survey = new Survey();
        $survey->question = 'Valid Question?';
        $survey->options = [];
        
        $errors = $this->surveyService->validateSurvey($survey);
        
        $this->assertNotEmpty($errors);
        $this->assertContains('Mindestens eine Antwortoption ist erforderlich.', $errors);
    }
    
    /**
     * Test: Mehr als 10 Antwortoptionen werden abgelehnt
     */
    public function testMoreThan10OptionsAreRejected(): void
    {
        $survey = new Survey();
        $survey->question = 'Valid Question?';
        $survey->options = array_fill(0, 11, 'Option'); // 11 options
        
        $errors = $this->surveyService->validateSurvey($survey);
        
        $this->assertNotEmpty($errors);
        $this->assertContains('Maximal 10 Antwortoptionen sind erlaubt.', $errors);
    }
    
    /**
     * Test: Leere Antwortoptionen werden abgelehnt
     */
    public function testEmptyOptionsAreRejected(): void
    {
        $survey = new Survey();
        $survey->question = 'Valid Question?';
        $survey->options = ['Option A', '', 'Option C'];
        
        $errors = $this->surveyService->validateSurvey($survey);
        
        $this->assertNotEmpty($errors);
        $this->assertContains('Antwortoption 2 darf nicht leer sein.', $errors);
    }
    
    /**
     * Test: Whitespace-only Antwortoptionen werden abgelehnt
     */
    public function testWhitespaceOnlyOptionsAreRejected(): void
    {
        $survey = new Survey();
        $survey->question = 'Valid Question?';
        $survey->options = ['Option A', '   ', 'Option C'];
        
        $errors = $this->surveyService->validateSurvey($survey);
        
        $this->assertNotEmpty($errors);
        $this->assertContains('Antwortoption 2 darf nicht leer sein.', $errors);
    }
    
    /**
     * Test: Gültige Umfrage mit 1 Option wird akzeptiert
     */
    public function testValidSurveyWith1OptionIsAccepted(): void
    {
        $survey = new Survey();
        $survey->question = 'Valid Question?';
        $survey->options = ['Single Option'];
        
        $errors = $this->surveyService->validateSurvey($survey);
        
        $this->assertEmpty($errors);
    }
    
    /**
     * Test: Gültige Umfrage mit 10 Optionen wird akzeptiert
     */
    public function testValidSurveyWith10OptionsIsAccepted(): void
    {
        $survey = new Survey();
        $survey->question = 'Valid Question?';
        $survey->options = ['1', '2', '3', '4', '5', '6', '7', '8', '9', '10'];
        
        $errors = $this->surveyService->validateSurvey($survey);
        
        $this->assertEmpty($errors);
    }
    
    /**
     * Test: Gültige Umfrage mit deutschen Umlauten wird akzeptiert
     */
    public function testValidSurveyWithGermanCharactersIsAccepted(): void
    {
        $survey = new Survey();
        $survey->question = 'Welche Farbe gefällt Ihnen am besten?';
        $survey->options = ['Grün', 'Blau', 'Röt', 'Gelb', 'Weiß'];
        
        $errors = $this->surveyService->validateSurvey($survey);
        
        $this->assertEmpty($errors);
    }
    
    /**
     * Test: Mehrere Validierungsfehler werden alle gesammelt
     */
    public function testMultipleValidationErrorsAreCollected(): void
    {
        $survey = new Survey();
        $survey->question = ''; // Empty question
        $survey->options = array_fill(0, 12, ''); // Too many empty options
        
        $errors = $this->surveyService->validateSurvey($survey);
        
        $this->assertNotEmpty($errors);
        $this->assertContains('Die Frage darf nicht leer sein.', $errors);
        $this->assertContains('Maximal 10 Antwortoptionen sind erlaubt.', $errors);
        // Note: Empty option errors won't be checked if there are too many options
    }
    
    /**
     * Test: Validierung mit gemischten leeren und gültigen Optionen
     */
    public function testValidationWithMixedEmptyAndValidOptions(): void
    {
        $survey = new Survey();
        $survey->question = 'Valid Question?';
        $survey->options = ['Valid Option 1', '', 'Valid Option 3', '   ', 'Valid Option 5'];
        
        $errors = $this->surveyService->validateSurvey($survey);
        
        $this->assertNotEmpty($errors);
        $this->assertContains('Antwortoption 2 darf nicht leer sein.', $errors);
        $this->assertContains('Antwortoption 4 darf nicht leer sein.', $errors);
        $this->assertCount(2, $errors); // Should have exactly 2 errors
    }
}