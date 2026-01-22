<?php

namespace LivePollingSurvey\Tests\Unit\Models;

use LivePollingSurvey\Models\Vote;
use PHPUnit\Framework\TestCase;

class VoteTest extends TestCase
{
    public function testConstructorWithDefaults()
    {
        $vote = new Vote();
        
        $this->assertEmpty($vote->id);
        $this->assertEmpty($vote->surveyId);
        $this->assertEquals(0, $vote->optionIndex);
        $this->assertEmpty($vote->voteToken);
        $this->assertInstanceOf(\DateTime::class, $vote->timestamp);
        $this->assertEmpty($vote->ipHash);
    }
    
    public function testConstructorWithParameters()
    {
        $id = 'vote_123';
        $surveyId = 'survey_456';
        $optionIndex = 2;
        $voteToken = 'token_abc';
        $timestamp = new \DateTime('2024-01-01 12:00:00');
        $ipHash = 'hash123';
        
        $vote = new Vote($id, $surveyId, $optionIndex, $voteToken, $timestamp, $ipHash);
        
        $this->assertEquals($id, $vote->id);
        $this->assertEquals($surveyId, $vote->surveyId);
        $this->assertEquals($optionIndex, $vote->optionIndex);
        $this->assertEquals($voteToken, $vote->voteToken);
        $this->assertEquals($timestamp, $vote->timestamp);
        $this->assertEquals($ipHash, $vote->ipHash);
    }
    
    public function testToArray()
    {
        $vote = new Vote(
            'vote_123',
            'survey_456',
            1,
            'token_abc',
            new \DateTime('2024-01-01 12:00:00'),
            'hash123'
        );
        
        $array = $vote->toArray();
        
        $this->assertEquals('vote_123', $array['id']);
        $this->assertEquals('survey_456', $array['surveyId']);
        $this->assertEquals(1, $array['optionIndex']);
        $this->assertEquals('token_abc', $array['voteToken']);
        $this->assertStringContainsString('2024-01-01T12:00:00', $array['timestamp']);
        $this->assertEquals('hash123', $array['ipHash']);
    }
    
    public function testFromArray()
    {
        $data = [
            'id' => 'vote_789',
            'surveyId' => 'survey_123',
            'optionIndex' => 3,
            'voteToken' => 'token_xyz',
            'timestamp' => '2024-01-01T12:00:00+00:00',
            'ipHash' => 'hash789'
        ];
        
        $vote = Vote::fromArray($data);
        
        $this->assertEquals('vote_789', $vote->id);
        $this->assertEquals('survey_123', $vote->surveyId);
        $this->assertEquals(3, $vote->optionIndex);
        $this->assertEquals('token_xyz', $vote->voteToken);
        $this->assertInstanceOf(\DateTime::class, $vote->timestamp);
        $this->assertEquals('hash789', $vote->ipHash);
    }
    
    public function testFromArrayMissingFields()
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Missing required vote fields');
        
        Vote::fromArray(['id' => 'test']);
    }
    
    public function testFromArrayWithoutOptionalFields()
    {
        $data = [
            'id' => 'vote_789',
            'surveyId' => 'survey_123',
            'optionIndex' => 3,
            'voteToken' => 'token_xyz'
            // timestamp and ipHash are optional
        ];
        
        $vote = Vote::fromArray($data);
        
        $this->assertEquals('vote_789', $vote->id);
        $this->assertEquals('survey_123', $vote->surveyId);
        $this->assertEquals(3, $vote->optionIndex);
        $this->assertEquals('token_xyz', $vote->voteToken);
        $this->assertInstanceOf(\DateTime::class, $vote->timestamp);
        $this->assertEmpty($vote->ipHash);
    }
    
    public function testValidateValidVote()
    {
        $vote = new Vote(
            'vote_123',
            'survey_456',
            1,
            'token_abc'
        );
        
        $errors = $vote->validate();
        $this->assertEmpty($errors);
    }
    
    public function testValidateEmptyId()
    {
        $vote = new Vote(
            '',
            'survey_456',
            1,
            'token_abc'
        );
        
        $errors = $vote->validate();
        $this->assertContains('Vote-ID ist erforderlich.', $errors);
    }
    
    public function testValidateEmptySurveyId()
    {
        $vote = new Vote(
            'vote_123',
            '',
            1,
            'token_abc'
        );
        
        $errors = $vote->validate();
        $this->assertContains('Survey-ID ist erforderlich.', $errors);
    }
    
    public function testValidateNegativeOptionIndex()
    {
        $vote = new Vote(
            'vote_123',
            'survey_456',
            -1,
            'token_abc'
        );
        
        $errors = $vote->validate();
        $this->assertContains('Ungültiger Antwortindex.', $errors);
    }
    
    public function testValidateEmptyVoteToken()
    {
        $vote = new Vote(
            'vote_123',
            'survey_456',
            1,
            ''
        );
        
        $errors = $vote->validate();
        $this->assertContains('Vote-Token ist erforderlich.', $errors);
    }
    
    public function testGenerateId()
    {
        $id1 = Vote::generateId();
        $id2 = Vote::generateId();
        
        $this->assertStringStartsWith('vote_', $id1);
        $this->assertStringStartsWith('vote_', $id2);
        $this->assertNotEquals($id1, $id2); // Should be unique
        $this->assertGreaterThan(20, strlen($id1)); // Should be reasonably long
    }
    
    public function testHashIP()
    {
        $ip1 = '192.168.1.1';
        $ip2 = '192.168.1.2';
        
        $hash1 = Vote::hashIP($ip1);
        $hash2 = Vote::hashIP($ip2);
        
        $this->assertNotEquals($hash1, $hash2);
        $this->assertEquals(64, strlen($hash1)); // SHA256 produces 64 character hex string
        $this->assertEquals(64, strlen($hash2));
        
        // Same IP should produce same hash on same day
        $this->assertEquals($hash1, Vote::hashIP($ip1));
    }
}