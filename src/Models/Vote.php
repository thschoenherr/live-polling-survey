<?php

namespace LivePollingSurvey\Models;

/**
 * Vote Model
 * Represents a single vote on a survey
 * Requirements: 3.2, 7.2
 */
class Vote
{
    public string $id;
    public string $surveyId;
    public int $optionIndex;
    public string $voteToken;      // Consistent terminology
    public \DateTime $timestamp;
    public string $ipHash;        // for additional protection
    
    public function __construct(
        string $id = '',
        string $surveyId = '',
        int $optionIndex = 0,
        string $voteToken = '',
        ?\DateTime $timestamp = null,
        string $ipHash = ''
    ) {
        $this->id = $id;
        $this->surveyId = $surveyId;
        $this->optionIndex = $optionIndex;
        $this->voteToken = $voteToken;
        $this->timestamp = $timestamp ?? new \DateTime();
        $this->ipHash = $ipHash;
    }
    
    /**
     * Convert Vote to array for JSON storage
     * @return array
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'surveyId' => $this->surveyId,
            'optionIndex' => $this->optionIndex,
            'voteToken' => $this->voteToken,
            'timestamp' => $this->timestamp->format('c'), // ISO 8601 format
            'ipHash' => $this->ipHash
        ];
    }
    
    /**
     * Create Vote from array (JSON deserialization)
     * @param array $data
     * @return self
     * @throws \InvalidArgumentException
     */
    public static function fromArray(array $data): self
    {
        if (!isset($data['id'], $data['surveyId'], $data['optionIndex'], $data['voteToken'])) {
            throw new \InvalidArgumentException('Missing required vote fields');
        }
        
        $timestamp = isset($data['timestamp']) 
            ? new \DateTime($data['timestamp']) 
            : new \DateTime();
        
        return new self(
            $data['id'],
            $data['surveyId'],
            (int)$data['optionIndex'],
            $data['voteToken'],
            $timestamp,
            $data['ipHash'] ?? ''
        );
    }
    
    /**
     * Validate vote data
     * @return array Array of German error messages, empty if valid
     */
    public function validate(): array
    {
        $errors = [];
        
        // ID validation
        if (empty(trim($this->id))) {
            $errors[] = 'Vote-ID ist erforderlich.';
        }
        
        // Survey ID validation
        if (empty(trim($this->surveyId))) {
            $errors[] = 'Survey-ID ist erforderlich.';
        }
        
        // Option index validation (must be non-negative)
        if ($this->optionIndex < 0) {
            $errors[] = 'Ungültiger Antwortindex.';
        }
        
        // Vote token validation
        if (empty(trim($this->voteToken))) {
            $errors[] = 'Vote-Token ist erforderlich.';
        }
        
        return $errors;
    }
    
    /**
     * Generate a unique vote ID
     * @return string
     */
    public static function generateId(): string
    {
        return 'vote_' . bin2hex(random_bytes(8)) . '_' . time();
    }
    
    /**
     * Hash an IP address for privacy protection
     * @param string $ip
     * @return string
     */
    public static function hashIP(string $ip): string
    {
        return hash('sha256', $ip . 'vote_salt_' . date('Y-m-d'));
    }
}