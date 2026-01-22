<?php

namespace LivePollingSurvey\Models;

/**
 * Survey Model
 * Represents a survey with question, options, and metadata
 * Requirements: 3.2, 7.2
 */
class Survey
{
    public string $id;
    public string $question;
    public array $options;        // max 10 options
    public string $publicToken;   // unguessable URL token
    public \DateTime $createdAt;
    public \DateTime $updatedAt;
    public int $voteCount = 0;    // For display purposes (not persisted)
    
    public function __construct(
        string $id = '',
        string $question = '',
        array $options = [],
        string $publicToken = '',
        ?\DateTime $createdAt = null,
        ?\DateTime $updatedAt = null
    ) {
        $this->id = $id;
        $this->question = $question;
        $this->options = $options;
        $this->publicToken = $publicToken;
        $this->createdAt = $createdAt ?? new \DateTime();
        $this->updatedAt = $updatedAt ?? new \DateTime();
    }
    
    /**
     * Convert Survey to array for JSON storage
     * @return array
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'question' => $this->question,
            'options' => $this->options,
            'publicToken' => $this->publicToken,
            'createdAt' => $this->createdAt->format('c'), // ISO 8601 format
            'updatedAt' => $this->updatedAt->format('c')
        ];
    }
    
    /**
     * Create Survey from array (JSON deserialization)
     * @param array $data
     * @return self
     * @throws \InvalidArgumentException
     */
    public static function fromArray(array $data): self
    {
        if (!isset($data['id'], $data['question'], $data['options'], $data['publicToken'])) {
            throw new \InvalidArgumentException('Missing required survey fields');
        }
        
        $createdAt = isset($data['createdAt']) 
            ? new \DateTime($data['createdAt']) 
            : new \DateTime();
            
        $updatedAt = isset($data['updatedAt']) 
            ? new \DateTime($data['updatedAt']) 
            : new \DateTime();
        
        return new self(
            $data['id'],
            $data['question'],
            $data['options'],
            $data['publicToken'],
            $createdAt,
            $updatedAt
        );
    }
    
    /**
     * Validate survey data
     * Requirements: 2.3 - 1-10 options validation
     * @return array Array of German error messages, empty if valid
     */
    public function validate(): array
    {
        $errors = [];
        
        // Question validation
        if (empty(trim($this->question))) {
            $errors[] = 'Die Frage darf nicht leer sein.';
        }
        
        // Options validation - must have 1-10 options
        if (empty($this->options)) {
            $errors[] = 'Mindestens eine Antwortoption ist erforderlich.';
        } elseif (count($this->options) > 10) {
            $errors[] = 'Maximal 10 Antwortoptionen sind erlaubt.';
        } else {
            // Check for empty options
            foreach ($this->options as $index => $option) {
                if (empty(trim($option))) {
                    $errors[] = "Antwortoption " . ($index + 1) . " darf nicht leer sein.";
                }
            }
        }
        
        // ID validation
        if (empty(trim($this->id))) {
            $errors[] = 'Survey-ID ist erforderlich.';
        }
        
        // Public token validation
        if (empty(trim($this->publicToken))) {
            $errors[] = 'Public Token ist erforderlich.';
        }
        
        return $errors;
    }
    
    /**
     * Update the updatedAt timestamp
     */
    public function touch(): void
    {
        $this->updatedAt = new \DateTime();
    }
}