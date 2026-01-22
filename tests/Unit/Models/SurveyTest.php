<?php

namespace LivePollingSurvey\Tests\Unit\Models;

use LivePollingSurvey\Models\Survey;
use PHPUnit\Framework\TestCase;

class SurveyTest extends TestCase
{
    public function testConstructorWithDefaults()
    {
        $survey = new Survey();
        
        $this->assertEmpty($survey->id);
        $this->assertEmpty($survey->question);
        $this->assertEmpty($survey->options);
        $this->assertEmpty($survey->publicToken);
        $this->assertInstanceOf(\DateTime::class, $survey->createdAt);
        $this->assertInstanceOf(\DateTime::class, $survey->updatedAt);
    }
    
    public function testConstructorWithParameters()
    {
        $id = 'survey_123';
        $question = 'Welche Programmiersprache bevorzugen Sie?';
        $options = ['PHP', 'JavaScript', 'Python'];
        $publicToken = 'abc123token';
        $createdAt = new \DateTime('2024-01-01 10:00:00');
        $updatedAt = new \DateTime('2024-01-01 11:00:00');
        
        $survey = new Survey($id, $question, $options, $publicToken, $createdAt, $updatedAt);
        
        $this->assertEquals($id, $survey->id);
        $this->assertEquals($question, $survey->question);
        $this->assertEquals($options, $survey->options);
        $this->assertEquals($publicToken, $survey->publicToken);
        $this->assertEquals($createdAt, $survey->createdAt);
        $this->assertEquals($updatedAt, $survey->updatedAt);
    }
    
    public function testToArray()
    {
        $survey = new Survey(
            'survey_123',
            'Test Question?',
            ['Option 1', 'Option 2'],
            'token123',
            new \DateTime('2024-01-01 10:00:00'),
            new \DateTime('2024-01-01 11:00:00')
        );
        
        $array = $survey->toArray();
        
        $this->assertEquals('survey_123', $array['id']);
        $this->assertEquals('Test Question?', $array['question']);
        $this->assertEquals(['Option 1', 'Option 2'], $array['options']);
        $this->assertEquals('token123', $array['publicToken']);
        $this->assertStringContainsString('2024-01-01T10:00:00', $array['createdAt']);
        $this->assertStringContainsString('2024-01-01T11:00:00', $array['updatedAt']);
    }
    
    public function testFromArray()
    {
        $data = [
            'id' => 'survey_456',
            'question' => 'Test Question?',
            'options' => ['A', 'B', 'C'],
            'publicToken' => 'token456',
            'createdAt' => '2024-01-01T10:00:00+00:00',
            'updatedAt' => '2024-01-01T11:00:00+00:00'
        ];
        
        $survey = Survey::fromArray($data);
        
        $this->assertEquals('survey_456', $survey->id);
        $this->assertEquals('Test Question?', $survey->question);
        $this->assertEquals(['A', 'B', 'C'], $survey->options);
        $this->assertEquals('token456', $survey->publicToken);
        $this->assertInstanceOf(\DateTime::class, $survey->createdAt);
        $this->assertInstanceOf(\DateTime::class, $survey->updatedAt);
    }
    
    public function testFromArrayMissingFields()
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Missing required survey fields');
        
        Survey::fromArray(['id' => 'test']);
    }
    
    public function testValidateValidSurvey()
    {
        $survey = new Survey(
            'survey_123',
            'Valid Question?',
            ['Option 1', 'Option 2'],
            'token123'
        );
        
        $errors = $survey->validate();
        $this->assertEmpty($errors);
    }
    
    public function testValidateEmptyQuestion()
    {
        $survey = new Survey(
            'survey_123',
            '',
            ['Option 1', 'Option 2'],
            'token123'
        );
        
        $errors = $survey->validate();
        $this->assertContains('Die Frage darf nicht leer sein.', $errors);
    }
    
    public function testValidateNoOptions()
    {
        $survey = new Survey(
            'survey_123',
            'Valid Question?',
            [],
            'token123'
        );
        
        $errors = $survey->validate();
        $this->assertContains('Mindestens eine Antwortoption ist erforderlich.', $errors);
    }
    
    public function testValidateTooManyOptions()
    {
        $survey = new Survey(
            'survey_123',
            'Valid Question?',
            ['1', '2', '3', '4', '5', '6', '7', '8', '9', '10', '11'], // 11 options
            'token123'
        );
        
        $errors = $survey->validate();
        $this->assertContains('Maximal 10 Antwortoptionen sind erlaubt.', $errors);
    }
    
    public function testValidateEmptyOption()
    {
        $survey = new Survey(
            'survey_123',
            'Valid Question?',
            ['Option 1', '', 'Option 3'],
            'token123'
        );
        
        $errors = $survey->validate();
        $this->assertContains('Antwortoption 2 darf nicht leer sein.', $errors);
    }
    
    public function testValidateEmptyId()
    {
        $survey = new Survey(
            '',
            'Valid Question?',
            ['Option 1', 'Option 2'],
            'token123'
        );
        
        $errors = $survey->validate();
        $this->assertContains('Survey-ID ist erforderlich.', $errors);
    }
    
    public function testValidateEmptyPublicToken()
    {
        $survey = new Survey(
            'survey_123',
            'Valid Question?',
            ['Option 1', 'Option 2'],
            ''
        );
        
        $errors = $survey->validate();
        $this->assertContains('Public Token ist erforderlich.', $errors);
    }
    
    public function testTouch()
    {
        $survey = new Survey();
        $originalUpdatedAt = $survey->updatedAt;
        
        // Wait a moment to ensure timestamp difference
        usleep(1000);
        $survey->touch();
        
        $this->assertGreaterThan($originalUpdatedAt, $survey->updatedAt);
    }
    
    /**
     * Property 3: Survey Configuration Round-Trip
     * **Validates: Requirements 3.2**
     * 
     * For any valid survey, saving it to a file and loading it back 
     * results in an equivalent survey object.
     * 
     * @dataProvider surveyRoundTripProvider
     */
    public function testSurveyConfigurationRoundTrip($survey)
    {
        // Convert to array (simulating file save)
        $array = $survey->toArray();
        
        // Convert back from array (simulating file load)
        $loadedSurvey = Survey::fromArray($array);
        
        // Assert all properties are equivalent
        $this->assertEquals($survey->id, $loadedSurvey->id);
        $this->assertEquals($survey->question, $loadedSurvey->question);
        $this->assertEquals($survey->options, $loadedSurvey->options);
        $this->assertEquals($survey->publicToken, $loadedSurvey->publicToken);
        
        // For timestamps, we need to compare the formatted strings since 
        // DateTime objects might have microsecond differences
        $this->assertEquals(
            $survey->createdAt->format('c'), 
            $loadedSurvey->createdAt->format('c')
        );
        $this->assertEquals(
            $survey->updatedAt->format('c'), 
            $loadedSurvey->updatedAt->format('c')
        );
    }
    
    /**
     * Data provider for property-based testing of survey round-trip
     * Generates multiple random valid surveys to test the property
     */
    public function surveyRoundTripProvider()
    {
        $surveys = [];
        
        // Generate 100 random valid surveys for property testing
        for ($i = 0; $i < 100; $i++) {
            $surveys[] = [$this->generateRandomValidSurvey()];
        }
        
        return $surveys;
    }
    
    /**
     * Generate a random valid survey for property testing
     */
    private function generateRandomValidSurvey(): Survey
    {
        // Generate random number of options (1-10)
        $numOptions = rand(1, 10);
        
        // Generate random non-empty strings
        $id = 'survey_' . uniqid();
        $question = 'Test Question ' . rand(1, 1000) . '?';
        $publicToken = 'token_' . bin2hex(random_bytes(8));
        
        // Generate random options
        $options = [];
        for ($j = 0; $j < $numOptions; $j++) {
            $options[] = 'Option ' . ($j + 1) . ' - ' . rand(1, 1000);
        }
        
        // Generate random timestamps
        $createdAt = new \DateTime('@' . rand(strtotime('2020-01-01'), strtotime('2030-12-31')));
        $updatedAt = new \DateTime('@' . rand(strtotime('2020-01-01'), strtotime('2030-12-31')));
        
        return new Survey($id, $question, $options, $publicToken, $createdAt, $updatedAt);
    }
}