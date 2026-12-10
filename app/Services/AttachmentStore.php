<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\Paths;

/**
 * Stores uploaded result documents in storage/uploads (SPEC §10.3): PDF, JPG, PNG;
 * HEIC is converted to JPG when the server's Imagick can read it. The MIME type is
 * taken from the file content, never from the browser. Files get random names.
 */
final class AttachmentStore
{
    public const MAX_BYTES = 10 * 1024 * 1024;
    private const TYPES = [
        'application/pdf' => 'pdf',
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
    ];

    public function __construct(private ?string $dir = null)
    {
    }

    public function dir(): string
    {
        return $this->dir ?? Paths::storage('uploads');
    }

    /**
     * @param bool $uploaded true for a PHP upload (moved with move_uploaded_file)
     * @return array{error: string|null, file: array{stored_name: string, original_name: string, mime: string, size: int, sha256: string}|null}
     */
    public function store(string $tmpPath, string $originalName, int $uploadError = UPLOAD_ERR_OK, bool $uploaded = true): array
    {
        if ($uploadError === UPLOAD_ERR_INI_SIZE || $uploadError === UPLOAD_ERR_FORM_SIZE) {
            return self::fail('lab.error.file_size');
        }
        if ($uploadError !== UPLOAD_ERR_OK || !is_file($tmpPath)) {
            return self::fail('lab.error.file_upload');
        }
        $size = (int) filesize($tmpPath);
        if ($size <= 0 || $size > self::MAX_BYTES) {
            return self::fail('lab.error.file_size');
        }
        $mime = self::sniff($tmpPath);
        $converted = null;
        if ($mime === 'image/heic') {
            $converted = self::heicToJpeg($tmpPath);
            if ($converted === null) {
                return self::fail('lab.error.file_heic');
            }
            $mime = 'image/jpeg';
        }
        if (!isset(self::TYPES[$mime]) || !self::contentMatches($converted ?? $tmpPath, $mime)) {
            return self::fail('lab.error.file_type');
        }

        $dir = $this->dir();
        if (!is_dir($dir) && !@mkdir($dir, 0750, true) && !is_dir($dir)) {
            return self::fail('lab.error.file_upload');
        }
        $stored = bin2hex(random_bytes(16)) . '.' . self::TYPES[$mime];
        $target = $dir . DIRECTORY_SEPARATOR . $stored;
        if ($converted !== null) {
            $ok = @rename($converted, $target);
        } else {
            $ok = $uploaded ? @move_uploaded_file($tmpPath, $target) : @copy($tmpPath, $target);
        }
        if (!$ok) {
            return self::fail('lab.error.file_upload');
        }

        return ['error' => null, 'file' => [
            'stored_name' => $stored,
            'original_name' => self::cleanName($originalName, self::TYPES[$mime]),
            'mime' => $mime,
            'size' => (int) filesize($target),
            'sha256' => (string) hash_file('sha256', $target),
        ]];
    }

    /** Absolute path of a stored file, or null for an unexpected name. */
    public function path(string $storedName): ?string
    {
        if (preg_match('/^[a-f0-9]{32}\.(pdf|jpg|png)$/', $storedName) !== 1) {
            return null;
        }
        $path = $this->dir() . DIRECTORY_SEPARATOR . $storedName;

        return is_file($path) ? $path : null;
    }

    public function delete(string $storedName): void
    {
        $path = $this->path($storedName);
        if ($path !== null) {
            @unlink($path);
        }
    }

    private static function sniff(string $path): string
    {
        $head = (string) @file_get_contents($path, false, null, 0, 16);
        if (strlen($head) >= 12 && substr($head, 4, 4) === 'ftyp' && preg_match('/^(heic|heix|hevc|heim|heis|mif1)$/', substr($head, 8, 4)) === 1) {
            return 'image/heic';
        }
        if (function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime = $finfo !== false ? (string) finfo_file($finfo, $path) : '';

            return $mime;
        }
        if (str_starts_with($head, '%PDF-')) {
            return 'application/pdf';
        }
        if (str_starts_with($head, "\xFF\xD8\xFF")) {
            return 'image/jpeg';
        }

        return str_starts_with($head, "\x89PNG\r\n\x1A\n") ? 'image/png' : 'application/octet-stream';
    }

    /** Second check on the content itself: a real PDF header or a decodable image. */
    private static function contentMatches(string $path, string $mime): bool
    {
        if ($mime === 'application/pdf') {
            return str_starts_with((string) @file_get_contents($path, false, null, 0, 5), '%PDF-');
        }
        $info = @getimagesize($path);

        return is_array($info) && ($info['mime'] ?? '') === $mime && $info[0] > 0 && $info[1] > 0;
    }

    private static function heicToJpeg(string $path): ?string
    {
        if (!class_exists(\Imagick::class)) {
            return null;
        }
        try {
            $image = new \Imagick($path);
            $image->setImageFormat('jpeg');
            $image->setImageCompressionQuality(85);
            $image->stripImage();
            $out = tempnam(sys_get_temp_dir(), 'bkt');
            if ($out === false || !$image->writeImage($out)) {
                return null;
            }

            return $out;
        } catch (\Throwable) {
            return null;
        }
    }

    private static function cleanName(string $name, string $ext): string
    {
        $base = pathinfo($name, PATHINFO_FILENAME);
        $base = trim((string) preg_replace('/[^\p{L}\p{N} ._-]+/u', '', $base));
        $base = mb_substr($base === '' ? 'belge' : $base, 0, 120);

        return $base . '.' . $ext;
    }

    /** @return array{error: string, file: null} */
    private static function fail(string $key): array
    {
        return ['error' => $key, 'file' => null];
    }
}
