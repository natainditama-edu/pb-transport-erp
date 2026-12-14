<?php

namespace App\Libraries;

use CodeIgniter\HTTP\Files\UploadedFile;
use Config\Storage;
use DomainException;
use GdImage;

/**
 * Private storage for customer ID card (KTP/passport) photos.
 *
 * - Files live in Config\Storage::$identityPhotoDir (default writable/uploads/identity), outside the public web root, and are only served
 *   through an authenticated controller.
 * - The decoded image is re-encoded as JPEG: this drops EXIF/GPS metadata and any payload
 *   hidden after the image data, and the original filename and extension are never reused.
 * - Stored names are random UUIDs, so they cannot be guessed or collide.
 */
class IdentityPhotoStorage
{
    public const MAX_BYTES = 2 * 1024 * 1024;

    /**
     * Guards against decompression bombs (a tiny file that expands to a huge bitmap) and keeps
     * GD's decode (~4 bytes per pixel) well inside a 128 MB memory_limit. 16 MP covers phone cameras.
     */
    public const MAX_PIXELS = 16_000_000;

    /** Longest edge after resize; plenty to read an ID card, small enough to keep files light. */
    public const MAX_EDGE = 1600;

    public const ALLOWED_MIME = ['image/jpeg', 'image/png', 'image/webp'];

    private const NAME_PATTERN = '/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}\.jpg$/';

    private string $directory;

    public function __construct(?string $directory = null)
    {
        $this->directory = rtrim($directory ?? config(Storage::class)->identityPhotoDir, '/\\') . DIRECTORY_SEPARATOR;
    }

    /**
     * Validate, sanitise and store an uploaded photo. Returns the stored file name.
     */
    public function storeUpload(UploadedFile $file): string
    {
        if (! $file->isValid() || $file->hasMoved()) {
            throw new DomainException(lang('App.customers.err_photo_upload'));
        }
        if ($file->getSize() > self::MAX_BYTES) {
            throw new DomainException(lang('App.customers.err_photo_size', [self::MAX_BYTES / 1024 / 1024]));
        }

        return $this->storeFromPath($file->getTempName());
    }

    /**
     * Store an image already on disk (used by the upload flow and by the sample seeder).
     */
    public function storeFromPath(string $sourcePath): string
    {
        // finfo reads the magic bytes; the browser-supplied Content-Type is never trusted.
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($sourcePath) ?: '';
        if (! in_array($mime, self::ALLOWED_MIME, true)) {
            throw new DomainException(lang('App.customers.err_photo_type'));
        }

        $info = @getimagesize($sourcePath);
        if ($info === false || $info['mime'] !== $mime || $info[0] < 1 || $info[1] < 1) {
            throw new DomainException(lang('App.customers.err_photo_type'));
        }
        if ($info[0] * $info[1] > self::MAX_PIXELS) {
            throw new DomainException(lang('App.customers.err_photo_dimensions'));
        }

        $image = match ($mime) {
            'image/jpeg' => @imagecreatefromjpeg($sourcePath),
            'image/png'  => @imagecreatefrompng($sourcePath),
            'image/webp' => @imagecreatefromwebp($sourcePath),
        };
        if (! $image instanceof GdImage) {
            throw new DomainException(lang('App.customers.err_photo_type'));
        }

        return $this->writeJpeg($image);
    }

    public function writeJpeg(GdImage $image): string
    {
        $image = $this->downscale($image);

        if (! is_dir($this->directory) && ! mkdir($this->directory, 0750, true) && ! is_dir($this->directory)) {
            throw new DomainException(lang('App.customers.err_photo_upload'));
        }

        $name = self::uuid4() . '.jpg';
        if (! imagejpeg($image, $this->directory . $name, 85)) {
            throw new DomainException(lang('App.customers.err_photo_upload'));
        }
        imagedestroy($image);

        return $name;
    }

    /**
     * Absolute path of a stored photo, or null when the name is not one this class produced.
     */
    public function pathFor(?string $name): ?string
    {
        if ($name === null || preg_match(self::NAME_PATTERN, $name) !== 1) {
            return null;
        }
        $path = $this->directory . $name;

        return is_file($path) ? $path : null;
    }

    public function delete(?string $name): void
    {
        $path = $this->pathFor($name);
        if ($path !== null) {
            @unlink($path);
        }
    }

    /**
     * Remove every stored photo. Used only when the seeder wipes all customers.
     */
    public function purgeAll(): int
    {
        $removed = 0;
        foreach (glob($this->directory . '*.jpg') ?: [] as $file) {
            if ($this->pathFor(basename($file)) !== null && unlink($file)) {
                $removed++;
            }
        }

        return $removed;
    }

    private function downscale(GdImage $image): GdImage
    {
        $w = imagesx($image);
        $h = imagesy($image);
        $scale = min(1, self::MAX_EDGE / max($w, $h));

        // Flatten onto white so transparent PNG/WebP areas do not turn black in JPEG.
        $nw = max(1, (int) round($w * $scale));
        $nh = max(1, (int) round($h * $scale));
        $canvas = imagecreatetruecolor($nw, $nh);
        imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));
        imagecopyresampled($canvas, $image, 0, 0, 0, 0, $nw, $nh, $w, $h);
        imagedestroy($image);

        return $canvas;
    }

    private static function uuid4(): string
    {
        $bytes    = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);

        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
    }
}
