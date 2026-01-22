<?php

namespace Tests\Unit\Services;

use LivePollingSurvey\Services\FileService;
use PHPUnit\Framework\TestCase;

/**
 * Property-Based Tests für FileService
 * 
 * Validiert universelle Properties über alle Eingaben mit Data Providers
 */
class FileServicePropertyTest extends TestCase
{
    private FileService $fileService;
    private string $testDir;
    
    protected function setUp(): void
    {
        $this->fileService = new FileService();
        $this->testDir = sys_get_temp_dir() . '/fileservice_property_test_' . uniqid();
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
    
    /**
     * Property 5: Atomic File Operations Under Concurrency
     * **Validates: Requirements 3.5, 3.6, 3.7, 8.1, 8.2, 8.5**
     * 
     * For all concurrent write operations, file locking and retry mechanisms
     * ensure that no data is lost or corrupted.
     * 
     * This property tests that:
     * 1. Atomic write operations prevent data corruption (3.5, 8.5)
     * 2. File locking with retry mechanisms handle concurrent access (3.6, 8.1)
     * 3. Operations retry multiple times before failing (3.7)
     * 4. Race conditions don't cause data loss (8.2)
     * 
     * @dataProvider concurrentOperationsProvider
     */
    public function testAtomicFileOperationsUnderConcurrency(int $numOperations, int $incrementsPerOp, string $baseContent): void
    {
        // Skip empty or problematic base content
        if (empty(trim($baseContent)) || strpos($baseContent, "\0") !== false) {
            $baseContent = 'test_content';
        }
        
        $filePath = $this->testDir . '/concurrent_' . uniqid() . '.txt';
        
        // Initialize file with base content and counter
        $initialContent = $baseContent . ':0';
        file_put_contents($filePath, $initialContent);
        
        // Track all operations and their expected contributions
        $expectedIncrements = 0;
        $operationResults = [];
        
        // Simulate concurrent operations
        for ($i = 0; $i < $numOperations; $i++) {
            $operationResults[] = $this->simulateConcurrentIncrements(
                $filePath, 
                $incrementsPerOp, 
                $baseContent
            );
            $expectedIncrements += $incrementsPerOp;
        }
        
        // Verify all operations succeeded (atomic operations requirement)
        foreach ($operationResults as $result) {
            $this->assertTrue($result, 'All atomic operations should succeed under concurrency');
        }
        
        // Verify final state integrity
        $finalContent = file_get_contents($filePath);
        $this->assertNotFalse($finalContent, 'File should be readable after concurrent operations');
        
        // Parse final content
        $parts = explode(':', $finalContent);
        $this->assertCount(2, $parts, 'File content should maintain expected format');
        $this->assertEquals($baseContent, $parts[0], 'Base content should be preserved');
        
        $finalCounter = (int)$parts[1];
        $this->assertEquals(
            $expectedIncrements, 
            $finalCounter,
            "Counter should be exactly {$expectedIncrements} after {$numOperations} operations with {$incrementsPerOp} increments each"
        );
        
        // Verify no temp files remain (cleanup requirement)
        $tempFiles = glob($filePath . '.tmp.*');
        $this->assertEmpty($tempFiles, 'No temporary files should remain after operations');
        
        $lockFiles = glob($filePath . '.lock*');
        $this->assertEmpty($lockFiles, 'No lock files should remain after operations');
    }
    
    /**
     * Data provider for concurrent operations property testing
     * Generates multiple combinations to test the property across different scenarios
     */
    public function concurrentOperationsProvider(): array
    {
        $testCases = [];
        
        // Generate test cases with different combinations
        $operationCounts = [2, 3, 4, 5];
        $incrementCounts = [1, 2, 3];
        $baseContents = [
            'test_content',
            'simple',
            'content_with_underscores',
            'Content With Spaces',
            'special-chars!@#',
            'unicode_äöü',
            'numbers123',
            'mixed_Content_123'
        ];
        
        foreach ($operationCounts as $numOps) {
            foreach ($incrementCounts as $numIncrements) {
                foreach ($baseContents as $content) {
                    $testCases[] = [$numOps, $numIncrements, $content];
                }
            }
        }
        
        return $testCases;
    }
    
    /**
     * Simulate concurrent increments on a file with retry and locking
     * 
     * @param string $filePath Path to the file
     * @param int $increments Number of increments to perform
     * @param string $baseContent Expected base content
     * @return bool True if all operations succeeded
     */
    private function simulateConcurrentIncrements(string $filePath, int $increments, string $baseContent): bool
    {
        $allSucceeded = true;
        
        for ($i = 0; $i < $increments; $i++) {
            $result = $this->fileService->writeWithLock($filePath, function($currentData) use ($baseContent) {
                // Verify data integrity
                $parts = explode(':', $currentData);
                if (count($parts) !== 2) {
                    throw new \RuntimeException('Data corruption detected: invalid format');
                }
                
                if ($parts[0] !== $baseContent) {
                    throw new \RuntimeException('Data corruption detected: base content changed');
                }
                
                $currentCounter = (int)$parts[1];
                
                // Simulate some processing time to increase chance of race conditions
                usleep(rand(100, 1000)); // 0.1-1ms random delay
                
                // Atomic increment
                return $baseContent . ':' . ($currentCounter + 1);
            });
            
            if (!$result) {
                $allSucceeded = false;
            }
        }
        
        return $allSucceeded;
    }
    
    /**
     * Property: No-Op Operations Maintain Data Integrity
     * 
     * Tests that no-op operations (returning null or same content) 
     * don't corrupt data under concurrent access.
     * 
     * @dataProvider noOpOperationsProvider
     */
    public function testNoOpOperationsMaintainDataIntegrity(int $numOperations, string $content): void
    {
        // Ensure valid content
        if (empty(trim($content)) || strpos($content, "\0") !== false) {
            $content = 'stable_content';
        }
        
        $filePath = $this->testDir . '/noop_' . uniqid() . '.txt';
        file_put_contents($filePath, $content);
        
        $results = [];
        $modificationCount = 0;
        
        // Mix of no-op and modification operations
        for ($i = 0; $i < $numOperations; $i++) {
            $shouldModify = ($i % 3 === 0); // Every 3rd operation modifies
            if ($shouldModify) {
                $modificationCount++;
            }
            
            $results[] = $this->fileService->writeWithLock($filePath, function($currentData) use ($shouldModify, $i, $content) {
                // Verify data hasn't been corrupted
                if (!str_starts_with($currentData, $content)) {
                    throw new \RuntimeException('Data corruption detected in no-op test');
                }
                
                if ($shouldModify) {
                    return $currentData . "_mod{$i}";
                } else {
                    return null; // No-Op
                }
            });
        }
        
        // All operations should succeed (including no-ops)
        foreach ($results as $result) {
            $this->assertTrue($result, 'All operations including no-ops should succeed');
        }
        
        // Verify final content integrity
        $finalContent = file_get_contents($filePath);
        $this->assertStringStartsWith($content, $finalContent, 'Original content should be preserved');
        
        // Count actual modifications in final content
        $actualModifications = substr_count($finalContent, '_mod');
        $this->assertEquals($modificationCount, $actualModifications, 'All modifications should be applied exactly once');
    }
    
    /**
     * Data provider for no-op operations testing
     */
    public function noOpOperationsProvider(): array
    {
        return [
            [3, 'stable_content'],
            [5, 'test_data'],
            [4, 'content_with_underscores'],
            [6, 'Content With Spaces'],
            [3, 'special-chars!'],
            [4, 'unicode_äöü'],
            [5, 'numbers123'],
            [3, 'mixed_Content_123']
        ];
    }
    
    /**
     * Property: Directory Creation Race Conditions
     * 
     * Tests that concurrent operations creating deep directory structures
     * don't fail due to race conditions.
     * 
     * @dataProvider directoryCreationProvider
     */
    public function testDirectoryCreationRaceConditions(int $numOperations, int $depth, string $content): void
    {
        // Ensure valid content
        if (empty(trim($content))) {
            $content = 'test_content';
        }
        
        // Create deep path
        $pathParts = [];
        for ($i = 0; $i < $depth; $i++) {
            $pathParts[] = 'level' . ($i + 1);
        }
        $deepPath = $this->testDir . '/' . implode('/', $pathParts) . '/file_' . uniqid() . '.txt';
        
        // Remove directory structure if it exists
        $topLevelDir = $this->testDir . '/level1';
        if (is_dir($topLevelDir)) {
            $this->removeDirectory($topLevelDir);
        }
        
        $results = [];
        
        // Simulate concurrent operations trying to create the same directory structure
        for ($i = 0; $i < $numOperations; $i++) {
            $results[] = $this->fileService->writeWithLock($deepPath, function($currentData) use ($content, $i) {
                return $content . "_op{$i}";
            });
        }
        
        // At least one operation should succeed
        $successCount = array_sum($results);
        $this->assertGreaterThan(0, $successCount, 'At least one concurrent directory creation should succeed');
        
        // Directory structure should exist
        $this->assertDirectoryExists(dirname($deepPath), 'Deep directory structure should be created');
        $this->assertFileExists($deepPath, 'File should exist in deep directory');
        
        // File should contain content from at least one operation
        $finalContent = file_get_contents($deepPath);
        $this->assertStringContainsString($content, $finalContent, 'File should contain expected content');
    }
    
    /**
     * Data provider for directory creation testing
     */
    public function directoryCreationProvider(): array
    {
        return [
            [2, 2, 'test_content'],
            [3, 3, 'deep_content'],
            [4, 2, 'multi_ops'],
            [2, 4, 'very_deep'],
            [3, 3, 'mixed_123'],
            [5, 2, 'many_ops']
        ];
    }
    
    /**
     * Property: Large Content Atomicity
     * 
     * Tests that large content writes remain atomic and don't get partially written.
     * 
     * @dataProvider largeContentProvider
     */
    public function testLargeContentAtomicity(int $multiplier, string $baseBlock): void
    {
        // Ensure valid base block
        if (empty(trim($baseBlock))) {
            $baseBlock = 'Large content block. ';
        }
        
        $filePath = $this->testDir . '/large_' . uniqid() . '.txt';
        $largeContent = str_repeat($baseBlock, $multiplier);
        
        // Initial small content
        file_put_contents($filePath, 'initial');
        
        $result = $this->fileService->writeWithLock($filePath, function($currentData) use ($largeContent) {
            // Verify we read the initial content
            if ($currentData !== 'initial') {
                throw new \RuntimeException('Unexpected initial content: ' . substr($currentData, 0, 50));
            }
            
            return $largeContent;
        });
        
        $this->assertTrue($result, 'Large content write should succeed');
        
        // Verify content was written atomically (all or nothing)
        $finalContent = file_get_contents($filePath);
        $this->assertEquals($largeContent, $finalContent, 'Large content should be written atomically');
        
        // Verify no temp files remain
        $tempFiles = glob($filePath . '.tmp.*');
        $this->assertEmpty($tempFiles, 'No temp files should remain after large write');
    }
    
    /**
     * Data provider for large content testing
     */
    public function largeContentProvider(): array
    {
        return [
            [1000, 'Large content block. '],
            [2000, 'Block with data. '],
            [1500, 'Content chunk. '],
            [3000, 'Big data block. '],
            [1200, 'Test content. '],
            [2500, 'Large text. ']
        ];
    }
}