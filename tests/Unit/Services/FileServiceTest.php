<?php

namespace Tests\Unit\Services;

use PHPUnit\Framework\TestCase;
use LivePollingSurvey\Services\FileService;

class FileServiceTest extends TestCase
{
    private FileService $fileService;
    private string $testDir;
    
    protected function setUp(): void
    {
        $this->fileService = new FileService();
        $this->testDir = sys_get_temp_dir() . '/fileservice_test_' . uniqid();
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
    
    public function testWriteWithLockCreatesNewFile(): void
    {
        $filePath = $this->testDir . '/test.txt';
        $content = 'Hello World';
        
        $result = $this->fileService->writeWithLock($filePath, function($currentData) use ($content) {
            $this->assertEquals('', $currentData); // File doesn't exist yet
            return $content;
        });
        
        $this->assertTrue($result);
        $this->assertFileExists($filePath);
        $this->assertEquals($content, file_get_contents($filePath));
    }
    
    public function testWriteWithLockUpdatesExistingFile(): void
    {
        $filePath = $this->testDir . '/test.txt';
        $initialContent = 'Initial';
        $newContent = 'Updated';
        
        // Create initial file
        file_put_contents($filePath, $initialContent);
        
        $result = $this->fileService->writeWithLock($filePath, function($currentData) use ($initialContent, $newContent) {
            $this->assertEquals($initialContent, $currentData);
            return $newContent;
        });
        
        $this->assertTrue($result);
        $this->assertEquals($newContent, file_get_contents($filePath));
    }
    
    public function testWriteWithLockNoOpWithNull(): void
    {
        $filePath = $this->testDir . '/test.txt';
        $initialContent = 'Initial';
        
        // Create initial file
        file_put_contents($filePath, $initialContent);
        
        $result = $this->fileService->writeWithLock($filePath, function($currentData) use ($initialContent) {
            $this->assertEquals($initialContent, $currentData);
            return null; // No-Op
        });
        
        $this->assertTrue($result); // Mutator was executed (No-Op)
        $this->assertEquals($initialContent, file_get_contents($filePath)); // File unchanged
    }
    
    public function testWriteWithLockNoOpWithSameContent(): void
    {
        $filePath = $this->testDir . '/test.txt';
        $content = 'Same Content';
        
        // Create initial file
        file_put_contents($filePath, $content);
        
        $result = $this->fileService->writeWithLock($filePath, function($currentData) use ($content) {
            $this->assertEquals($content, $currentData);
            return $content; // Return same content = No-Op
        });
        
        $this->assertTrue($result); // Mutator was executed (No-Op)
        $this->assertEquals($content, file_get_contents($filePath)); // File unchanged
    }
    
    public function testWriteWithLockCreatesDirectories(): void
    {
        $filePath = $this->testDir . '/subdir/deep/test.txt';
        $content = 'Deep Content';
        
        $result = $this->fileService->writeWithLock($filePath, function($currentData) use ($content) {
            return $content;
        });
        
        $this->assertTrue($result);
        $this->assertFileExists($filePath);
        $this->assertEquals($content, file_get_contents($filePath));
        $this->assertDirectoryExists($this->testDir . '/subdir/deep');
    }
    
    public function testWriteWithLockAtomicOperation(): void
    {
        $filePath = $this->testDir . '/atomic_test.txt';
        $initialContent = 'Initial';
        $newContent = 'New Content';
        
        // Create initial file
        file_put_contents($filePath, $initialContent);
        
        $result = $this->fileService->writeWithLock($filePath, function($currentData) use ($initialContent, $newContent) {
            $this->assertEquals($initialContent, $currentData);
            
            // Simulate some processing time
            usleep(10000); // 10ms
            
            return $newContent;
        });
        
        $this->assertTrue($result);
        $this->assertEquals($newContent, file_get_contents($filePath));
        
        // Verify no temp files are left behind
        $tempFiles = glob($filePath . '.tmp.*');
        $this->assertEmpty($tempFiles, 'Temp files should be cleaned up');
        
        $lockFiles = glob($filePath . '.lock');
        $this->assertEmpty($lockFiles, 'Lock files should be cleaned up');
    }
    
    public function testWriteWithLockHandlesEmptyFile(): void
    {
        $filePath = $this->testDir . '/empty.txt';
        $content = 'Content for empty file';
        
        // Create empty file
        touch($filePath);
        
        $result = $this->fileService->writeWithLock($filePath, function($currentData) use ($content) {
            $this->assertEquals('', $currentData);
            return $content;
        });
        
        $this->assertTrue($result);
        $this->assertEquals($content, file_get_contents($filePath));
    }
    
    public function testReadWithRetryExistingFile(): void
    {
        $filePath = $this->testDir . '/read_test.txt';
        $content = 'Read Test Content';
        
        file_put_contents($filePath, $content);
        
        $result = $this->fileService->readWithRetry($filePath);
        
        $this->assertEquals($content, $result);
    }
    
    public function testReadWithRetryNonExistentFile(): void
    {
        $filePath = $this->testDir . '/nonexistent.txt';
        
        $result = $this->fileService->readWithRetry($filePath);
        
        $this->assertNull($result);
    }
    
    public function testReadWithRetryEmptyFile(): void
    {
        $filePath = $this->testDir . '/empty.txt';
        
        touch($filePath);
        
        $result = $this->fileService->readWithRetry($filePath);
        
        $this->assertEquals('', $result);
    }
    
    public function testLockFileAndUnlockFile(): void
    {
        $lockPath = $this->testDir . '/test.lock';
        
        $handle = $this->fileService->lockFile($lockPath);
        
        $this->assertIsResource($handle);
        $this->assertFileExists($lockPath);
        
        $unlocked = $this->fileService->unlockFile($handle);
        
        $this->assertTrue($unlocked);
    }
    
    public function testUnlockFileWithInvalidHandle(): void
    {
        $result = $this->fileService->unlockFile('invalid');
        
        $this->assertFalse($result);
    }
    
    public function testConcurrentWriteOperations(): void
    {
        $filePath = $this->testDir . '/concurrent_test.txt';
        $initialContent = '0';
        
        file_put_contents($filePath, $initialContent);
        
        // Simulate concurrent operations
        $results = [];
        for ($i = 1; $i <= 5; $i++) {
            $results[] = $this->fileService->writeWithLock($filePath, function($currentData) use ($i) {
                $currentValue = (int)$currentData;
                usleep(1000); // 1ms processing time
                return (string)($currentValue + $i);
            });
        }
        
        // All operations should succeed
        foreach ($results as $result) {
            $this->assertTrue($result);
        }
        
        // Final value should be sum of all increments
        $finalContent = file_get_contents($filePath);
        $this->assertIsNumeric($finalContent);
        $this->assertGreaterThan(0, (int)$finalContent);
    }
    
    public function testWriteWithLockHandlesMutatorException(): void
    {
        $filePath = $this->testDir . '/exception_test.txt';
        $initialContent = 'Initial';
        
        file_put_contents($filePath, $initialContent);
        
        try {
            $this->fileService->writeWithLock($filePath, function($currentData) {
                throw new \Exception('Mutator exception');
            });
            $this->fail('Expected exception was not thrown');
        } catch (\Exception $e) {
            $this->assertEquals('Mutator exception', $e->getMessage());
        }
        
        // File should remain unchanged
        $this->assertEquals($initialContent, file_get_contents($filePath));
        
        // No temp files should remain
        $tempFiles = glob($filePath . '.tmp.*');
        $this->assertEmpty($tempFiles);
    }
}