<?php

namespace App\Tests\Service;

use App\Service\ProductImageStorage;
use PHPUnit\Framework\TestCase;

final class ProductImageStorageTest extends TestCase
{
    private string $temporaryRoot;
    private string $publicDirectory;
    private string $storageDirectory;

    protected function setUp(): void
    {
        $this->temporaryRoot = sys_get_temp_dir().DIRECTORY_SEPARATOR.'image-storage-'.bin2hex(random_bytes(6));
        $this->publicDirectory = $this->temporaryRoot.DIRECTORY_SEPARATOR.'public';
        $this->storageDirectory = $this->temporaryRoot.DIRECTORY_SEPARATOR.'private-images';
        self::assertTrue(mkdir($this->publicDirectory, 0750, true));
    }

    protected function tearDown(): void
    {
        $file = $this->storageDirectory.DIRECTORY_SEPARATOR.str_repeat('a', 32).'.png';
        if (is_file($file)) {
            unlink($file);
        }
        if (is_dir($this->storageDirectory)) {
            rmdir($this->storageDirectory);
        }
        rmdir($this->publicDirectory);
        rmdir($this->temporaryRoot);
    }

    public function testOnlyRandomPngKeysAreAcceptedAndExistingFilesCanBeRemoved(): void
    {
        $storage = new ProductImageStorage($this->storageDirectory, $this->publicDirectory);
        $key = str_repeat('a', 32).'.png';

        self::assertTrue($storage->isValidKey($key));
        self::assertFalse($storage->isValidKey('../'.$key));
        self::assertFalse($storage->isValidKey(null));
        self::assertNull($storage->getExistingPath($key));

        self::assertTrue(mkdir($this->storageDirectory));
        $path = $this->storageDirectory.DIRECTORY_SEPARATOR.$key;
        self::assertNotFalse(file_put_contents($path, 'image'));
        self::assertSame($path, $storage->getExistingPath($key));

        $storage->remove($key);
        self::assertFileDoesNotExist($path);
    }

    public function testStorageInsidePublicWebRootIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Product image storage must be outside the public web root.');

        new ProductImageStorage(
            $this->publicDirectory.DIRECTORY_SEPARATOR.'uploads',
            $this->publicDirectory,
        );
    }
}
