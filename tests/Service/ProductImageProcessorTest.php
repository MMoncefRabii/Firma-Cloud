<?php

namespace App\Tests\Service;

use App\Service\InvalidProductImageException;
use App\Service\ProductImageProcessor;
use App\Service\ProductImageStorage;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\File\UploadedFile;

final class ProductImageProcessorTest extends TestCase
{
    private string $temporaryDirectory;

    protected function setUp(): void
    {
        if (!extension_loaded('gd')) {
            self::markTestSkipped('The GD extension is required for product image processing tests.');
        }

        $this->temporaryDirectory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'product-image-'.bin2hex(random_bytes(8));
        self::assertTrue(mkdir($this->temporaryDirectory));
    }

    protected function tearDown(): void
    {
        foreach (new \DirectoryIterator($this->temporaryDirectory) as $file) {
            if (!$file->isDot()) {
                unlink($file->getPathname());
            }
        }

        rmdir($this->temporaryDirectory);
    }

    public function testItDecodesAndReencodesAnImageWithARandomPngName(): void
    {
        $source = $this->createPngUpload('image.png');
        file_put_contents($source, 'untrusted trailing content', FILE_APPEND);
        $upload = new UploadedFile($source, 'image.png', null, null, true);

        $storage = new ProductImageStorage($this->temporaryDirectory, sys_get_temp_dir().DIRECTORY_SEPARATOR.'public');
        $filename = (new ProductImageProcessor($storage))->processAndStore($upload);
        $storedImage = $this->temporaryDirectory.DIRECTORY_SEPARATOR.$filename;
        $imageInfo = getimagesize($storedImage);

        self::assertMatchesRegularExpression('/^[a-f0-9]{32}\.png$/', $filename);
        self::assertSame('image/png', $imageInfo['mime']);
        self::assertStringNotContainsString('untrusted trailing content', file_get_contents($storedImage));
    }

    public function testItRejectsHtmlEvenWhenTheFilenameLooksLikeAnImage(): void
    {
        $source = $this->writeUpload('<script>alert(1)</script>', 'image.png');
        $upload = new UploadedFile($source, 'image.png', null, null, true);

        $this->expectException(InvalidProductImageException::class);
        $storage = new ProductImageStorage($this->temporaryDirectory, sys_get_temp_dir().DIRECTORY_SEPARATOR.'public');
        (new ProductImageProcessor($storage))->processAndStore($upload);
    }

    public function testItRejectsUploadsLargerThanTheConfiguredLimit(): void
    {
        $source = $this->writeUpload(str_repeat('x', 2_000_001), 'large.png');
        $upload = new UploadedFile($source, 'large.png', null, null, true);
        $storage = new ProductImageStorage($this->temporaryDirectory, sys_get_temp_dir().DIRECTORY_SEPARATOR.'public');

        try {
            (new ProductImageProcessor($storage))->processAndStore($upload);
            self::fail('Oversized image uploads must be rejected.');
        } catch (InvalidProductImageException $exception) {
            self::assertSame('The image must not exceed 1 MB.', $exception->getMessage());
        }

        self::assertCount(1, array_filter(
            iterator_to_array(new \FilesystemIterator($this->temporaryDirectory)),
            static fn(\SplFileInfo $file): bool => $file->getFilename() === 'large.png',
        ));
    }

    private function writeUpload(string $contents, string $filename): string
    {
        $path = $this->temporaryDirectory.DIRECTORY_SEPARATOR.$filename;
        self::assertNotFalse(file_put_contents($path, $contents));

        return $path;
    }

    private function createPngUpload(string $filename): string
    {
        $image = imagecreatetruecolor(2, 2);
        self::assertNotFalse($image);

        $path = $this->temporaryDirectory.DIRECTORY_SEPARATOR.$filename;
        try {
            self::assertTrue(imagepng($image, $path));
        } finally {
            imagedestroy($image);
        }

        return $path;
    }
}
