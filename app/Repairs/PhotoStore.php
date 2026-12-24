<?php

namespace App\Repairs;

use App\Models\Repair;
use App\Models\RepairPhoto;
use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Device photos. An upload is never stored as it came: it is decoded and written again as a
 * JPEG, which drops EXIF (and with it the place where it was taken) and anything hidden in
 * the file. The size is checked before decoding, so a huge picture cannot exhaust memory.
 */
class PhotoStore
{
    private const MEMORY = '256M';

    /**
     * @return string the JPEG to store
     *
     * @throws ValidationException
     */
    public function encode(UploadedFile $file): string
    {
        $size = $file->isValid() ? @getimagesize($file->getPathname()) : false;
        $decoder = match ($size[2] ?? null) {
            IMAGETYPE_JPEG => imagecreatefromjpeg(...),
            IMAGETYPE_PNG => imagecreatefrompng(...),
            IMAGETYPE_WEBP => imagecreatefromwebp(...),
            default => $this->refuse('admin.photo_not_image'),
        };

        if ($size[0] < 1 || $size[1] < 1 || config('shop.photos.max_pixels') < $size[0] * $size[1]) {
            $this->refuse('admin.photo_too_many_pixels');
        }

        $this->allowMemory();
        $image = @$decoder($file->getPathname());

        if (! $image) {
            $this->refuse('admin.photo_not_image');
        }

        // Shrink first, turn afterwards: turning a large picture doubles the memory.
        $image = $this->fit($image);

        if ($size[2] === IMAGETYPE_JPEG) {
            $image = $this->upright($image, $file->getPathname());
        }

        ob_start();
        imagejpeg($image, null, 82);

        return (string) ob_get_clean();
    }

    public function add(Repair $repair, string $jpeg): RepairPhoto
    {
        $path = "photos/{$repair->getKey()}/".Str::random(40).'.jpg';
        Storage::disk(RepairPhoto::DISK)->put($path, $jpeg);

        return $repair->photos()->create(['path' => $path]);
    }

    /** Largest upload in bytes: ours, or PHP's when that is smaller. */
    public static function uploadLimit(): int
    {
        $php = UploadedFile::getMaxFilesize();

        return (int) min(config('shop.photos.max_kilobytes') * 1024, $php);
    }

    /** Scales to the longest side allowed, on white so that transparent parts do not turn black. */
    private function fit(GdImage $image): GdImage
    {
        [$width, $height] = [imagesx($image), imagesy($image)];
        $scale = min(1, config('shop.photos.max_side') / max($width, $height));
        [$toWidth, $toHeight] = [max(1, (int) round($width * $scale)), max(1, (int) round($height * $scale))];

        $canvas = imagecreatetruecolor($toWidth, $toHeight);
        imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));
        imagecopyresampled($canvas, $image, 0, 0, 0, 0, $toWidth, $toHeight, $width, $height);

        return $canvas;
    }

    /** Phones store the picture as the sensor saw it and write the turn into EXIF. */
    private function upright(GdImage $image, string $path): GdImage
    {
        $orientation = (int) (@exif_read_data($path)['Orientation'] ?? 1);

        if (in_array($orientation, [2, 5, 7], true)) {
            imageflip($image, IMG_FLIP_HORIZONTAL);
        } elseif ($orientation === 4) {
            imageflip($image, IMG_FLIP_VERTICAL);
        }

        // imagerotate turns anticlockwise.
        $angle = match ($orientation) {
            3 => 180,
            6, 7 => 270,
            5, 8 => 90,
            default => 0,
        };

        return $angle ? imagerotate($image, $angle, 0) : $image;
    }

    private function allowMemory(): void
    {
        $limit = ini_get('memory_limit');

        if ($limit !== '-1' && ini_parse_quantity($limit) < ini_parse_quantity(self::MEMORY)) {
            ini_set('memory_limit', self::MEMORY);
        }
    }

    private function refuse(string $message): never
    {
        throw ValidationException::withMessages(['photos' => __($message)]);
    }
}
