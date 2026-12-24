<?php

namespace App\Repairs;

use App\Models\Repair;
use App\Models\RepairPhoto;
use Closure;
use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Device photos. An upload is never stored as it came: it is decoded and written again as a
 * JPEG, which drops EXIF (and with it the place where it was taken) and anything hidden in
 * the file. The size is checked before decoding, so a huge picture cannot exhaust memory.
 * The shop's logo is written again the same way, in its own format.
 */
class PhotoStore
{
    private const MEMORY = '256M';

    /** @var list<string> files written by the running transaction */
    private array $written = [];

    /**
     * @return string the JPEG to store
     *
     * @throws ValidationException
     */
    public function encode(UploadedFile $file): string
    {
        [$image] = $this->read($file, 'photos', keepTransparency: false);

        ob_start();
        imagejpeg($image, null, 82);

        return (string) ob_get_clean();
    }

    /**
     * A public picture such as the logo: same format, transparency kept, nothing else.
     *
     * @return array{string, string} the bytes and the file extension
     *
     * @throws ValidationException under the name of the form field
     */
    public function rewrite(UploadedFile $file, string $field): array
    {
        [$image, $type] = $this->read($file, $field, keepTransparency: true);

        ob_start();
        match ($type) {
            IMAGETYPE_PNG => imagepng($image),
            IMAGETYPE_WEBP => imagewebp($image, null, 90),
            default => imagejpeg($image, null, 90),
        };

        return [(string) ob_get_clean(), image_type_to_extension($type, false)];
    }

    /** @return array{GdImage, int} the picture, shrunk and upright, and its IMAGETYPE_ */
    private function read(UploadedFile $file, string $field, bool $keepTransparency): array
    {
        $size = $file->isValid() ? @getimagesize($file->getPathname()) : false;
        $decoder = match ($size[2] ?? null) {
            IMAGETYPE_JPEG => imagecreatefromjpeg(...),
            IMAGETYPE_PNG => imagecreatefrompng(...),
            IMAGETYPE_WEBP => imagecreatefromwebp(...),
            default => $this->refuse('admin.photo_not_image', $field),
        };

        if ($size[0] < 1 || $size[1] < 1 || config('shop.photos.max_pixels') < $size[0] * $size[1]) {
            $this->refuse('admin.photo_too_many_pixels', $field);
        }

        $this->allowMemory();
        $image = @$decoder($file->getPathname());

        if (! $image) {
            $this->refuse('admin.photo_not_image', $field);
        }

        imagepalettetotruecolor($image);

        // Shrink first, turn afterwards: turning a large picture doubles the memory.
        $image = $this->fit($image, $keepTransparency && $size[2] !== IMAGETYPE_JPEG);

        if ($size[2] === IMAGETYPE_JPEG) {
            $image = $this->upright($image, $file->getPathname());
        }

        return [$image, $size[2]];
    }

    /**
     * Runs the work in a database transaction. When it fails, the photo files it wrote
     * are removed again, as the rows are.
     */
    public function transaction(Closure $work): mixed
    {
        $this->written = [];

        try {
            return DB::transaction($work);
        } catch (Throwable $e) {
            Storage::disk(RepairPhoto::DISK)->delete($this->written);

            throw $e;
        }
    }

    /** Call inside transaction(). The count is checked here, so two uploads cannot pass the limit together. */
    public function add(Repair $repair, string $jpeg): RepairPhoto
    {
        return DB::transaction(function () use ($repair, $jpeg) {
            $max = config('shop.photos.max_per_job');

            if ($repair->photos()->count() >= $max) {
                throw ValidationException::withMessages(['photos' => __('admin.photo_limit', ['max' => $max])]);
            }

            $path = "photos/{$repair->getKey()}/".Str::random(40).'.jpg';
            $this->written[] = $path;
            Storage::disk(RepairPhoto::DISK)->put($path, $jpeg);

            return $repair->photos()->create(['path' => $path]);
        });
    }

    /** Largest upload in bytes: ours, or PHP's when that is smaller. */
    public static function uploadLimit(): int
    {
        $php = UploadedFile::getMaxFilesize();

        return (int) min(config('shop.photos.max_kilobytes') * 1024, $php);
    }

    /** Scales to the longest side allowed; unless kept, transparent parts turn white, not black. */
    private function fit(GdImage $image, bool $keepTransparency): GdImage
    {
        [$width, $height] = [imagesx($image), imagesy($image)];
        $scale = min(1, config('shop.photos.max_side') / max($width, $height));
        [$toWidth, $toHeight] = [max(1, (int) round($width * $scale)), max(1, (int) round($height * $scale))];

        $canvas = imagecreatetruecolor($toWidth, $toHeight);
        if ($keepTransparency) {
            imagealphablending($canvas, false);
            imagesavealpha($canvas, true);
            imagefill($canvas, 0, 0, imagecolorallocatealpha($canvas, 255, 255, 255, 127));
        } else {
            imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));
        }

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

    private function refuse(string $message, string $field): never
    {
        throw ValidationException::withMessages([$field => __($message)]);
    }
}
