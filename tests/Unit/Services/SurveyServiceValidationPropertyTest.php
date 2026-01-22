<?php

namespace Tests\Unit\Services;

use PHPUnit\Framework\TestCase;
use LivePollingSurvey\Services\SurveyService;
use LivePollingSurvey\Models\Survey;

/**
 * Property Test für Survey Input Validation
 * 
 * @Feature: live-polling-survey, Property 11: Survey Input Validation
 * Für alle Umfrage-Eingaben soll das System 1-10 Antwortoptionen akzeptieren 
 * und mehr als 10 Optionen ablehnen
 * 
 * Validates: Requirements 2.3
 */
class SurveyServiceValidationPropertyTest extends TestCase
{
    private SurveyService $surveyService;
    
    protected function setUp(): void
    {
        parent::setUp();
        $this->surveyService = new SurveyService();
    }
    
    /**
     * Property: Valid surveys (1-10 options) are always accepted
     */
    public function testValidSurveysAreAlwaysAccepted(): void
    {
        // Test all valid option counts (1-10)
        for ($optionCount = 1; $optionCount <= 10; $optionCount++) {
            $survey = new Survey();
            $survey->question = "Test Question with {$optionCount} options";
            $survey->options = array_map(fn($i) => "Option {$i}", range(1, $optionCount));
            
            $errors = $this->surveyService->validateSurvey($survey);
            
            $this->assertEmpty($errors, "Survey with {$optionCount} options should be valid");
        }
    }
    
    /**
     * Property: Invalid surveys (0 or >10 options) are always rejected
     */
    public function testInvalidSurveysAreAlwaysRejected(): void
    {
        // Test 0 options
        $survey = new Survey();
        $survey->question = "Test Question with 0 options";
        $survey->options = [];
        
        $errors = $this->surveyService->validateSurvey($survey);
        $this->assertNotEmpty($errors, "Survey with 0 options should be invalid");
        $this->assertContains('Mindestens eine Antwortoption ist erforderlich.', $errors);
        
        // Test various invalid option counts (11-20)
        for ($optionCount = 11; $optionCount <= 20; $optionCount++) {
            $survey = new Survey();
            $survey->question = "Test Question with {$optionCount} options";
            $survey->options = array_map(fn($i) => "Option {$i}", range(1, $optionCount));
            
            $errors = $this->surveyService->validateSurvey($survey);
            
            $this->assertNotEmpty($errors, "Survey with {$optionCount} options should be invalid");
            $this->assertContains('Maximal 10 Antwortoptionen sind erlaubt.', $errors);
        }
    }
    
    /**
     * Property: Empty or whitespace-only questions are always rejected
     */
    public function testEmptyQuestionsAreAlwaysRejected(): void
    {
        $invalidQuestions = [
            '',           // Empty string
            ' ',          // Single space
            '  ',         // Multiple spaces
            "\t",         // Tab
            "\n",         // Newline
            "\r\n",       // Windows line ending
            "   \t  \n ", // Mixed whitespace
        ];
        
        foreach ($invalidQuestions as $question) {
            $survey = new Survey();
            $survey->question = $question;
            $survey->options = ['Option A', 'Option B'];
            
            $errors = $this->surveyService->validateSurvey($survey);
            
            $this->assertNotEmpty($errors, "Empty/whitespace question should be invalid: " . json_encode($question));
            $this->assertContains('Die Frage darf nicht leer sein.', $errors);
        }
    }
    
    /**
     * Property: Empty or whitespace-only options are always rejected
     */
    public function testEmptyOptionsAreAlwaysRejected(): void
    {
        $invalidOptions = [
            '',           // Empty string
            ' ',          // Single space
            '  ',         // Multiple spaces
            "\t",         // Tab
            "\n",         // Newline
            "\r\n",       // Windows line ending
            "   \t  \n ", // Mixed whitespace
        ];
        
        foreach ($invalidOptions as $emptyOption) {
            for ($position = 0; $position < 3; $position++) {
                $options = ['Valid Option A', 'Valid Option B', 'Valid Option C'];
                $options[$position] = $emptyOption;
                
                $survey = new Survey();
                $survey->question = 'Valid Question';
                $survey->options = $options;
                
                $errors = $this->surveyService->validateSurvey($survey);
                
                $this->assertNotEmpty($errors, "Empty option at position {$position} should be invalid: " . json_encode($emptyOption));
                $expectedError = "Antwortoption " . ($position + 1) . " darf nicht leer sein.";
                $this->assertContains($expectedError, $errors);
            }
        }
    }
    
    /**
     * Property: Valid questions with various characters are always accepted
     */
    public function testValidQuestionsAreAlwaysAccepted(): void
    {
        $validQuestions = [
            'Simple question?',
            'Question with numbers 123',
            'Question with special chars: !@#$%^&*()',
            'Question with German umlauts: äöüÄÖÜß',
            'Question with emoji: 🤔❓',
            'Very long question that contains many words and should still be valid because there is no length limit specified in the requirements',
            'Question with\nnewline',
            'Question with\ttab',
            'Question with "quotes" and \'apostrophes\'',
            'Question with [brackets] and {braces} and (parentheses)',
            'Question with math: 2+2=4, x²+y²=z²',
            'Question with currency: €, $, £, ¥',
            'Question with accents: café, naïve, résumé',
        ];
        
        foreach ($validQuestions as $question) {
            $survey = new Survey();
            $survey->question = $question;
            $survey->options = ['Option A', 'Option B'];
            
            $errors = $this->surveyService->validateSurvey($survey);
            
            // Should have no errors related to the question
            $questionErrors = array_filter($errors, fn($error) => str_contains($error, 'Frage'));
            $this->assertEmpty($questionErrors, "Valid question should be accepted: " . json_encode($question));
        }
    }
    
    /**
     * Property: Valid options with various characters are always accepted
     */
    public function testValidOptionsAreAlwaysAccepted(): void
    {
        $validOptions = [
            ['Yes', 'No'],
            ['Option 1', 'Option 2', 'Option 3'],
            ['äöüÄÖÜß', 'Café', 'Naïve'],
            ['🎉', '🎊', '🎈'],
            ['Very long option text that should still be valid'],
            ['Option with "quotes"', 'Option with \'apostrophes\''],
            ['Math: x²+y²=z²', 'Currency: €$£¥'],
            ['Special: !@#$%^&*()', 'Brackets: []{()}'],
        ];
        
        foreach ($validOptions as $options) {
            $survey = new Survey();
            $survey->question = 'Valid Question';
            $survey->options = $options;
            
            $errors = $this->surveyService->validateSurvey($survey);
            
            // Should have no errors related to options being empty
            $optionErrors = array_filter($errors, fn($error) => str_contains($error, 'Antwortoption') && str_contains($error, 'leer'));
            $this->assertEmpty($optionErrors, "Valid options should be accepted: " . json_encode($options));
        }
    }
    
    /**
     * Property: Boundary conditions (exactly 1 and exactly 10 options) work correctly
     */
    public function testBoundaryConditionsWorkCorrectly(): void
    {
        // Test exactly 1 option (minimum valid)
        $survey1 = new Survey();
        $survey1->question = 'Question with minimum options';
        $survey1->options = ['Single Option'];
        
        $errors1 = $this->surveyService->validateSurvey($survey1);
        $this->assertEmpty($errors1, "Survey with exactly 1 option should be valid");
        
        // Test exactly 10 options (maximum valid)
        $survey10 = new Survey();
        $survey10->question = 'Question with maximum options';
        $survey10->options = array_map(fn($i) => "Option {$i}", range(1, 10));
        
        $errors10 = $this->surveyService->validateSurvey($survey10);
        $this->assertEmpty($errors10, "Survey with exactly 10 options should be valid");
        
        // Test exactly 11 options (minimum invalid)
        $survey11 = new Survey();
        $survey11->question = 'Question with too many options';
        $survey11->options = array_map(fn($i) => "Option {$i}", range(1, 11));
        
        $errors11 = $this->surveyService->validateSurvey($survey11);
        $this->assertNotEmpty($errors11, "Survey with exactly 11 options should be invalid");
        $this->assertContains('Maximal 10 Antwortoptionen sind erlaubt.', $errors11);
    }
    
    /**
     * Property: Multiple validation errors are accumulated correctly
     */
    public function testMultipleValidationErrorsAreAccumulated(): void
    {
        // Create survey with multiple validation issues
        $survey = new Survey();
        $survey->question = ''; // Empty question
        $survey->options = ['Valid Option', '', 'Another Valid Option', '   ']; // Mixed valid/invalid options
        
        $errors = $this->surveyService->validateSurvey($survey);
        
        // Should have error for empty question
        $this->assertContains('Die Frage darf nicht leer sein.', $errors);
        
        // Should have errors for empty options
        $this->assertContains('Antwortoption 2 darf nicht leer sein.', $errors);
        $this->assertContains('Antwortoption 4 darf nicht leer sein.', $errors);
        
        // Should have exactly 3 errors
        $this->assertCount(3, $errors);
    }
}