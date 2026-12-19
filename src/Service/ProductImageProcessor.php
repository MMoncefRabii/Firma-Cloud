<?php

namespace App\Service;

use Symfony\Component\HttpFoundation\File\UploadedFile;
use RuntimeException;

final class ProductImageProcessor
{
    public const SUPPORTED_MIME_TYPES = [
        'image/jpeg',
        'image/png',
        'image/gif',
    ];

    private const MAX_SIZE_BYTES = 2000000;
    private const MAX_WIDTH = 4096;
    private const MAX_HEIGHT = 4096;
    private const MAX_PIXELS = 12000000;

    public function processAndStore(UploadedFile $file, string $directory): string
    {
        if (!extension_loaded('gd')) {
            throw new RuntimeException('The GD extension is required to process product images.');
        }

        $fileSize = filesize($file->getPathname());
        if ($fileSize === false || $fileSize > self::MAX_SIZE_BYTES) {
            throw new InvalidProductImageException('The image must not exceed 2 MB.');
        }

        $mimeType = $file->getMimeType();
        $imageInfo = @getimagesize($file->getPathname());
        if (
            !in_array($mimeType, self::SUPPORTED_MIME_TYPES, true)
            || $imageInfo === false
            || !isset($imageInfo['mime'])
            || $imageInfo['mime'] !== $mimeType
        ) {
            throw new InvalidProductImageException('Please upload a valid JPEG, PNG, or GIF image.');
        }

        [$width, $height] = $imageInfo;
        if (
            $width < 1
            || $height < 1
            || $width > self::MAX_WIDTH
            || $height > self::MAX_HEIGHT
            || $width * $height > self::MAX_PIXELS
        ) {
            throw new InvalidProductImageException('The image dimensions are too large.');
        }

        $contents = file_get_contents($file->getPathname());
        if ($contents === false) {
            throw new RuntimeException('Unable to read the uploaded product image.');
        }

        $filename = bin2hex(random_bytes(16)).'.png';
        $image = @imagecreatefromstring($contents);
        if ($image === false) {
            throw new InvalidProductImageException('The uploaded file could not be decoded as an image.');
        }

        if (!is_dir($directory) && !mkdir($directory, 0750, true) && !is_dir($directory)) {
            imagedestroy($image);
            throw new RuntimeException(sprintf('Unable to create product image directory "%s".', $directory));
        }

        $temporaryPath = tempnam($directory, '.product-image-');
        if ($temporaryPath === false) {
            imagedestroy($image);
            throw new RuntimeException('Unable to create a temporary product image file.');
        }

        $destination = rtrim($directory, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.$filename;

        try {
            if (!imagepng($image, $temporaryPath)) {
                throw new RuntimeException('Unable to encode the processed product image.');
            }
            if (!chmod($temporaryPath, 0644)) {
                throw new RuntimeException('Unable to set permissions on the processed product image.');
            }
            if (!rename($temporaryPath, $destination)) {
                throw new RuntimeException('Unable to store the processed product image.');
            }
        } finally {
            imagedestroy($image);
            if (is_file($temporaryPath)) {
                unlink($temporaryPath);
            }
        }

        return $filename;
    }
}
