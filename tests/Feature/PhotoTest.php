<?php

namespace Tests\Feature;

use App\Models\Repair;
use App\Repairs\PhotoStore;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PhotoTest extends TestCase
{
    protected bool $demo = false;

    private Repair $repair;

    protected function setUp(): void
    {
        parent::setUp();

        $this->repair = $this->repair();
    }

    private function upload(UploadedFile ...$files)
    {
        return $this->post("/admin/repairs/{$this->repair->id}/photos", ['photos' => $files]);
    }

    /** A wide JPEG carrying EXIF that says "turn me a quarter" and where it was taken. */
    private function phonePhoto(int $width, int $height): UploadedFile
    {
        $image = imagecreatetruecolor($width, $height);
        ob_start();
        imagejpeg($image);
        $jpeg = (string) ob_get_clean();

        // Big-endian TIFF with one entry: Orientation (0x0112) = 6.
        $tiff = 'MM'.pack('nN', 42, 8).pack('n', 1).pack('nnNnn', 0x0112, 3, 1, 6, 0).pack('N', 0).'GPS-SECRET-PLACE';
        $exif = "Exif\0\0".$tiff;
        $segment = "\xFF\xE1".pack('n', strlen($exif) + 2).$exif;

        return UploadedFile::fake()->createWithContent('phone.jpg', substr($jpeg, 0, 2).$segment.substr($jpeg, 2));
    }

    public function test_a_photo_is_turned_shrunk_and_loses_its_exif(): void
    {
        $this->actingAs($this->technician());

        $this->upload($this->phonePhoto(2400, 1200))->assertSessionHasNoErrors();

        $stored = Storage::disk('private')->get($this->repair->photos()->sole()->path);
        $this->assertStringNotContainsString('GPS-SECRET-PLACE', $stored);
        $this->assertStringNotContainsString('Exif', $stored);
        $this->assertSame([800, 1600], array_slice(getimagesizefromstring($stored), 0, 2));
        $this->assertEmpty(Storage::disk('public')->allFiles());
    }

    public function test_png_and_webp_become_jpeg(): void
    {
        $this->actingAs($this->technician());

        $this->upload(UploadedFile::fake()->image('a.png', 40, 30), UploadedFile::fake()->image('b.webp', 40, 30))
            ->assertSessionHasNoErrors();

        foreach ($this->repair->photos()->get() as $photo) {
            $this->assertSame(IMAGETYPE_JPEG, getimagesizefromstring(Storage::disk('private')->get($photo->path))[2]);
        }
    }

    public function test_only_a_signed_in_active_user_sees_a_photo(): void
    {
        $user = $this->technician();
        $this->actingAs($user)->upload(UploadedFile::fake()->image('a.jpg', 40, 30));
        $photo = $this->repair->photos()->sole();
        $address = "/admin/repairs/{$this->repair->id}/photos/{$photo->id}";

        $this->get($address)->assertOk()
            ->assertHeader('Content-Type', 'image/jpeg')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Cache-Control', 'no-store, private');

        $other = $this->repair();
        $this->get("/admin/repairs/{$other->id}/photos/{$photo->id}")->assertNotFound();

        $user->active = false;
        $user->save();
        $this->get($address)->assertRedirect('/admin/login');

        $this->post('/admin/logout');
        $this->get($address)->assertRedirect('/admin/login');
        // Nothing serves the private disk by its file name.
        $this->get("/storage/{$photo->path}")->assertNotFound();
    }

    public function test_things_that_are_not_pictures_are_refused(): void
    {
        $this->actingAs($this->technician());

        $fake = UploadedFile::fake()->createWithContent('shell.jpg', '<?php echo 1; ?>');
        $gif = UploadedFile::fake()->image('a.gif', 10, 10);

        foreach ([$fake, $gif] as $file) {
            $this->upload($file)->assertSessionHasErrors('photos');
        }

        $this->assertSame(0, $this->repair->photos()->count());
    }

    public function test_a_huge_picture_is_refused_before_it_is_decoded(): void
    {
        $this->actingAs($this->technician());

        // Only a header claiming 30000 x 30000 pixels.
        $header = 'IHDR'.pack('NN', 30000, 30000)."\x08\x02\x00\x00\x00";
        $png = "\x89PNG\r\n\x1a\n".pack('N', 13).$header.pack('N', crc32($header));

        $this->upload(UploadedFile::fake()->createWithContent('bomb.png', $png))->assertSessionHasErrors('photos');
        $this->assertSame(0, $this->repair->photos()->count());
    }

    public function test_size_and_number_are_limited(): void
    {
        $this->actingAs($this->technician());

        $this->upload(UploadedFile::fake()->image('a.jpg')->size(9000))->assertSessionHasErrors('photos.0');

        config(['shop.photos.max_per_job' => 2]);
        $this->upload(UploadedFile::fake()->image('a.jpg', 9, 9), UploadedFile::fake()->image('b.jpg', 9, 9))->assertSessionHasNoErrors();
        $this->upload(UploadedFile::fake()->image('c.jpg', 9, 9))->assertSessionHasErrors('photos');
        $this->assertSame(2, $this->repair->photos()->count());
        $this->assertGreaterThan(0, PhotoStore::uploadLimit());
    }

    public function test_a_bad_photo_on_a_new_job_saves_nothing(): void
    {
        $this->actingAs($this->technician());

        $this->post('/admin/repairs', [
            'name' => 'A', 'phone' => '0555 222 33 44', 'category' => 'phone', 'brand' => 'B', 'model' => 'C', 'fault' => 'D', 'locale' => 'en',
            'photos' => [UploadedFile::fake()->createWithContent('x.jpg', 'not a picture')],
        ])->assertSessionHasErrors('photos');

        $this->assertSame(1, Repair::query()->count());
    }

    public function test_deleting_a_photo_or_a_job_removes_the_files(): void
    {
        $this->actingAs($this->owner());
        $this->upload(UploadedFile::fake()->image('a.jpg', 9, 9), UploadedFile::fake()->image('b.jpg', 9, 9));
        $first = $this->repair->photos()->first();

        $this->delete("/admin/repairs/{$this->repair->id}/photos/{$first->id}");
        Storage::disk('private')->assertMissing($first->path);
        $this->assertCount(1, Storage::disk('private')->allFiles());

        $this->delete("/admin/repairs/{$this->repair->id}");
        $this->assertEmpty(Storage::disk('private')->allFiles());
    }
}
