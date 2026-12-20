<?php

namespace App\Service;

final class ProductImageStorage
{
    private readonly string $directory;

    public function __construct(string $directory, string $publicDirectory)
    {
        $this->directory = $directory;
        $resolvedStorage = realpath($directory) ?: $this->resolveFromExistingParent($directory);
        $resolvedPublic = realpath($publicDirectory) ?: $publicDirectory;
        $resolvedStorage = $this->normalizePath($resolvedStorage);
        $resolvedPublic = $this->normalizePath($resolvedPublic);

        if (
            $resolvedStorage === $resolvedPublic
            || str_starts_with($resolvedStorage, rtrim($resolvedPublic, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR)
        ) {
            throw new \InvalidArgumentException('Product image storage must be outside the public web root.');
        }
    }

    public function getDirectory(): string
    {
        return $this->directory;
    }

    public function getExistingPath(?string $key): ?string
    {
        if (!$this->isValidKey($key)) {
            return null;
        }

        $path = $this->getPath($key);
        if (is_link($path) || !is_file($path)) {
            return null;
        }

        return $path;
    }

    public function isValidKey(?string $key): bool
    {
        return is_string($key) && preg_match('/\A[a-f0-9]{32}\.png\z/D', $key) === 1;
    }

    public function remove(?string $key): void
    {
        $path = $this->getExistingPath($key);
        if ($path !== null && !unlink($path)) {
            throw new \RuntimeException(sprintf('Unable to remove product image "%s".', $key));
        }
    }

    private function getPath(string $key): string
    {
        return rtrim($this->directory, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.$key;
    }

    private function resolveFromExistingParent(string $directory): string
    {
        $parent = realpath(dirname($directory));

        return $parent === false
            ? $directory
            : $parent.DIRECTORY_SEPARATOR.basename($directory);
    }

    private function normalizePath(string $path): string
    {
        $path = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $path);
        $path = rtrim($path, DIRECTORY_SEPARATOR);

        return DIRECTORY_SEPARATOR === '\\' ? strtolower($path) : $path;
    }
}
