<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

/** Decode and re-encode raster pixels; no client filename or metadata is retained. */
final readonly class DraftProductImage
{
    public const MAX_BYTES = 2 * 1024 * 1024;
    public const MAX_DIMENSION = 4096;
    public const MAX_PIXELS = 8000000;

    private function __construct(public string $bytes, public string $extension, public string $mime,
        public int $width, public int $height) {}

    public static function fromUpload(mixed $upload): self
    {
        $invalid = static fn () => throw ValidationException::withMessages(['image' => __('draftproducts.invalid_image')]);
        if (!$upload instanceof UploadedFile || !$upload->isValid() || $upload->getSize() < 1
            || $upload->getSize() > self::MAX_BYTES) { $invalid(); }
        $bytes = file_get_contents($upload->getRealPath());
        if (!is_string($bytes) || strlen($bytes) > self::MAX_BYTES) { $invalid(); }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($bytes);
        $types = ['image/jpeg' => [IMAGETYPE_JPEG, 'jpg'], 'image/png' => [IMAGETYPE_PNG, 'png'], 'image/webp' => [IMAGETYPE_WEBP, 'webp']];
        if (!isset($types[$mime])) { $invalid(); }
        $info = @getimagesizefromstring($bytes);
        if ($info === false || $info[2] !== $types[$mime][0] || $info[0] < 1 || $info[1] < 1
            || $info[0] > self::MAX_DIMENSION || $info[1] > self::MAX_DIMENSION || $info[0] * $info[1] > self::MAX_PIXELS) { $invalid(); }
        $image = @imagecreatefromstring($bytes);
        if (!$image instanceof \GdImage) { $invalid(); }
        $level = ob_get_level();
        ob_start();
        try {
            if ($mime !== 'image/jpeg') { imagesavealpha($image, true); }
            $success = match ($mime) {
                'image/jpeg' => imagejpeg($image, null, 90),
                'image/png' => imagepng($image),
                'image/webp' => imagewebp($image, null, 90),
            };
            $clean = ob_get_contents();
        } finally {
            while (ob_get_level() > $level) { ob_end_clean(); }
            imagedestroy($image);
        }
        if (!$success || !is_string($clean) || strlen($clean) > self::MAX_BYTES) { $invalid(); }

        return new self($clean, $types[$mime][1], $mime, $info[0], $info[1]);
    }
}
