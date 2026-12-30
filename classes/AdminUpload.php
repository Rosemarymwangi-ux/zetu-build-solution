<?php
declare(strict_types=1);

final class AdminUpload
{
    private const MAX_FILE_BYTES = 8388608;
    private const MAX_FILES_PER_REQUEST = 12;

    /**
     * Store one or more verified raster images and return paths relative to assets/.
     *
     * @param array<string, mixed> $file
     * @return list<string>
     */
    public static function storeImages(array $file, string $bucket): array
    {
        if (!in_array($bucket, ['projects', 'gallery', 'services', 'testimonials', 'profiles'], true)) {
            throw new InvalidArgumentException('The upload destination is not allowed.');
        }

        $entries = self::normalizeFiles($file);
        if (count($entries) > self::MAX_FILES_PER_REQUEST) {
            throw new InvalidArgumentException('Upload no more than 12 images at a time.');
        }

        $storedPaths = [];
        try {
            foreach ($entries as $entry) {
                if ($entry['error'] === UPLOAD_ERR_NO_FILE) {
                    continue;
                }
                if ($entry['error'] !== UPLOAD_ERR_OK) {
                    throw new InvalidArgumentException('An image upload failed. Check the file size and try again.');
                }
                $storedPaths[] = self::storeImage($entry, $bucket);
            }
        } catch (Throwable $exception) {
            foreach ($storedPaths as $path) {
                self::deleteStoredPath($path);
            }
            throw $exception;
        }

        return $storedPaths;
    }

    public static function deleteStoredPath(string $relativePath): void
    {
        $absolutePath = self::absoluteStoredPath($relativePath);
        if ($absolutePath !== null && is_file($absolutePath) && !unlink($absolutePath)) {
            throw new RuntimeException('An uploaded image could not be removed from storage.');
        }
    }

    private static function storeImage(array $entry, string $bucket): string
    {
        $temporaryPath = $entry['tmp_name'];
        if (!is_uploaded_file($temporaryPath)) {
            throw new InvalidArgumentException('The uploaded image could not be verified.');
        }

        $fileSize = filesize($temporaryPath);
        if ($fileSize === false || $fileSize < 1 || $fileSize > self::MAX_FILE_BYTES) {
            throw new InvalidArgumentException('Each image must be smaller than 8 MB.');
        }

        $extension = strtolower(pathinfo($entry['name'], PATHINFO_EXTENSION));
        $mimeByExtension = [
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp',
        ];
        if (!isset($mimeByExtension[$extension])) {
            throw new InvalidArgumentException('Use a JPG, PNG, or WebP image.');
        }

        $fileInfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $fileInfo->file($temporaryPath);
        $imageInfo = @getimagesize($temporaryPath);
        if (
            $mime !== $mimeByExtension[$extension]
            || !is_array($imageInfo)
            || ($imageInfo['mime'] ?? null) !== $mime
            || !isset($imageInfo[0], $imageInfo[1], $imageInfo[2])
            || !in_array($imageInfo[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)
            || $imageInfo[0] < 1
            || $imageInfo[1] < 1
            || $imageInfo[0] > 12000
            || $imageInfo[1] > 12000
            || $imageInfo[0] * $imageInfo[1] > 40000000
        ) {
            throw new InvalidArgumentException('The file contents do not match a supported image format or dimensions.');
        }

        $safeExtension = $extension === 'jpeg' ? 'jpg' : $extension;
        $fileName = bin2hex(random_bytes(16)) . '.' . $safeExtension;
        $relativePath = 'uploads/' . $bucket . '/' . $fileName;
        $uploadRoot = dirname(__DIR__) . '/assets/uploads/' . $bucket;
        if (!is_dir($uploadRoot) && !mkdir($uploadRoot, 0755, true) && !is_dir($uploadRoot)) {
            throw new RuntimeException('The image upload directory is unavailable.');
        }

        $targetPath = $uploadRoot . '/' . $fileName;
        if (!move_uploaded_file($temporaryPath, $targetPath)) {
            throw new RuntimeException('The uploaded image could not be stored.');
        }
        if (!chmod($targetPath, 0644)) {
            unlink($targetPath);
            throw new RuntimeException('The stored image permissions could not be secured.');
        }

        return $relativePath;
    }

    /**
     * @param array<string, mixed> $file
     * @return list<array{name: string, tmp_name: string, error: int}>
     */
    private static function normalizeFiles(array $file): array
    {
        $names = $file['name'] ?? null;
        $temporaryPaths = $file['tmp_name'] ?? null;
        $errors = $file['error'] ?? null;
        if (!is_array($names)) {
            if (!is_string($names) || !is_string($temporaryPaths) || !is_int($errors)) {
                throw new InvalidArgumentException('The image upload data is invalid.');
            }

            return [['name' => $names, 'tmp_name' => $temporaryPaths, 'error' => $errors]];
        }

        if (!is_array($temporaryPaths) || !is_array($errors)) {
            throw new InvalidArgumentException('The image upload data is invalid.');
        }

        $entries = [];
        foreach ($names as $index => $name) {
            if (
                !is_string($name)
                || !is_string($temporaryPaths[$index] ?? null)
                || !is_int($errors[$index] ?? null)
            ) {
                throw new InvalidArgumentException('The image upload data is invalid.');
            }
            $entries[] = [
                'name' => $name,
                'tmp_name' => $temporaryPaths[$index],
                'error' => $errors[$index],
            ];
        }

        return $entries;
    }

    private static function absoluteStoredPath(string $relativePath): ?string
    {
        if (preg_match(
            '#^uploads/(projects|gallery|services|testimonials|profiles)/[a-f0-9]{32}\.(jpg|png|webp)$#D',
            $relativePath
        ) !== 1) {
            return null;
        }

        $uploadRoot = realpath(dirname(__DIR__) . '/assets/uploads');
        $absolutePath = realpath(dirname(__DIR__) . '/assets/' . $relativePath);
        if ($uploadRoot === false || $absolutePath === false) {
            return null;
        }

        $normalizedRoot = rtrim(str_replace('\\', '/', $uploadRoot), '/') . '/';
        $normalizedPath = str_replace('\\', '/', $absolutePath);
        if (stripos($normalizedPath, $normalizedRoot) !== 0) {
            return null;
        }

        return $absolutePath;
    }
}
