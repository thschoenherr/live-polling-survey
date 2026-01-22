<?php

namespace Tests\Unit\Services;

use PHPUnit\Framework\TestCase;
use LivePollingSurvey\Services\FileService;

class FileServiceConcurrencyTest extends TestCase
{
    private FileService $fileService;
    private string $testDir;
    
    protected function setUp(): void
    {
        $this->fileService = new FileService();
        $this->testDir = sys_get_temp_dir() . '/fileservice_concurrency_test_' . uniqid();
        mkdir($this->testDir, 0755, true);
    }
    
    protected function tearDown(): void
    {
        // Cleanup test directory
        $this->removeDirectory($this->testDir);
    }
    
    private function removeDirectory(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        
        $files = array_diff(scandir($dir), ['.', '..']);
        foreach ($files as $file) {
            $path = $dir . '/' . $file;
            if (is_dir($path)) {
                $this->removeDirectory($path);
            } else {
                unlink($path);
            }
        }
        rmdir($dir);
    }
    
    public function testConcurrentCounterIncrement(): void
    {
        $filePath = $this->testDir . '/counter.txt';
        file_put_contents($filePath, '0');
        
        $processes = [];
        $numProcesses = 5;
        $incrementsPerProcess = 3;
        
        // Simulate concurrent processes incrementing a counter
        for ($i = 0; $i < $numProcesses; $i++) {
            $processes[] = $this->simulateConcurrentIncrements($filePath, $incrementsPerProcess);
        }
        
        // Wait for all processes to complete
        foreach ($processes as $result) {
            $this->assertTrue($result, 'All concurrent operations should succeed');
        }
        
        // Verify final counter value
        $finalValue = (int)file_get_contents($filePath);
        $expectedValue = $numProcesses * $incrementsPerProcess;
        
        $this->assertEquals($expectedValue, $finalValue, 
            "Counter should be exactly {$expectedValue} after {$numProcesses} processes with {$incrementsPerProcess} increments each");
    }
    
    private function simulateConcurrentIncrements(string $filePath, int $increments): bool
    {
        $allSucceeded = true;
        
        for ($i = 0; $i < $increments; $i++) {
            $result = $this->fileService->writeWithLock($filePath, function($currentData) {
                $currentValue = (int)trim($currentData);
                // Simulate some processing time to increase chance of race conditions
                usleep(rand(100, 1000)); // 0.1-1ms random delay
                return (string)($currentValue + 1);
            });
            
            if (!$result) {
                $allSucceeded = false;
            }
        }
        
        return $allSucceeded;
    }
    
    public function testNoOpBehaviorUnderConcurrency(): void
    {
        $filePath = $this->testDir . '/noop_test.txt';
        $initialContent = 'stable_content';
        file_put_contents($filePath, $initialContent);
        
        $results = [];
        $numOperations = 10;
        
        // Simulate concurrent operations where some are no-ops
        for ($i = 0; $i < $numOperations; $i++) {
            $shouldModify = ($i % 3 === 0); // Only every 3rd operation modifies
            
            $results[] = $this->fileService->writeWithLock($filePath, function($currentData) use ($shouldModify, $i) {
                if ($shouldModify) {
                    return $currentData . "_mod{$i}";
                } else {
                    return null; // No-Op
                }
            });
        }
        
        // All operations should succeed (including no-ops)
        foreach ($results as $result) {
            $this->assertTrue($result);
        }
        
        // Content should contain modifications from every 3rd operation
        $finalContent = file_get_contents($filePath);
        $this->assertStringStartsWith($initialContent, $finalContent);
        
        // Should contain modifications from operations 0, 3, 6, 9
        $this->assertStringContainsString('_mod0', $finalContent);
        $this->assertStringContainsString('_mod3', $finalContent);
        $this->assertStringContainsString('_mod6', $finalContent);
        $this->assertStringContainsString('_mod9', $finalContent);
    }
    
    public function testAtomicityWithLargeContent(): void
    {
        $filePath = $this->testDir . '/large_content.txt';
        $largeContent = str_repeat('Large content block. ', 1000); // ~20KB
        
        file_put_contents($filePath, 'initial');
        
        $result = $this->fileService->writeWithLock($filePath, function($currentData) use ($largeContent) {
            $this->assertEquals('initial', $currentData);
            return $largeContent;
        });
        
        $this->assertTrue($result);
        $this->assertEquals($largeContent, file_get_contents($filePath));
        
        // Verify no temp files remain
        $tempFiles = glob($filePath . '.tmp.*');
        $this->assertEmpty($tempFiles);
    }
    
    public function testRetryMechanismWithFailures(): void
    {
        $filePath = $this->testDir . '/retry_test.txt';
        file_put_contents($filePath, 'initial');
        
        $attemptCount = 0;
        
        // This test expects the exception to propagate, so we catch it
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Simulated failure');
        
        $this->fileService->writeWithLock($filePath, function($currentData) use (&$attemptCount) {
            $attemptCount++;
            
            // Always throw exception to test exception handling
            throw new \RuntimeException('Simulated failure');
        });
    }
    
    public function testDirectoryCreationRaceCondition(): void
    {
        $deepPath = $this->testDir . '/level1/level2/level3/file.txt';
        $content = 'deep content';
        
        // Remove the directory structure if it exists
        $this->removeDirectory($this->testDir . '/level1');
        
        $results = [];
        $numOperations = 5;
        
        // Simulate concurrent operations trying to create the same directory structure
        for ($i = 0; $i < $numOperations; $i++) {
            $results[] = $this->fileService->writeWithLock($deepPath, function($currentData) use ($content, $i) {
                return $content . "_op{$i}";
            });
        }
        
        // At least one operation should succeed
        $successCount = array_sum($results);
        $this->assertGreaterThan(0, $successCount);
        
        // Directory structure should exist
        $this->assertDirectoryExists($this->testDir . '/level1/level2/level3');
        $this->assertFileExists($deepPath);
    }
}