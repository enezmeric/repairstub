<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Repair;
use App\Models\RepairPhoto;
use App\Repairs\PhotoStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

/** Photos are only ever sent through here, to a signed-in and active panel user. */
class RepairPhotoController extends Controller
{
    public function show(Repair $repair, RepairPhoto $photo): Response
    {
        $disk = Storage::disk(RepairPhoto::DISK);
        abort_unless($disk->exists($photo->path), 404);

        return $disk->response($photo->path, "job-{$repair->number}-{$photo->id}.jpg", [
            'Content-Type' => 'image/jpeg',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function store(Request $request, Repair $repair, PhotoStore $photos): RedirectResponse
    {
        $request->validate([
            'photos' => ['required', 'array'],
            'photos.*' => ['file', 'max:'.config('shop.photos.max_kilobytes')],
        ], [], ['photos' => __('admin.job_fields.photos'), 'photos.*' => __('admin.job_fields.photos')]);

        $max = config('shop.photos.max_per_job');

        if ($repair->photos()->count() + count($request->file('photos')) > $max) {
            throw ValidationException::withMessages(['photos' => __('admin.photo_limit', ['max' => $max])]);
        }

        $pictures = array_map($photos->encode(...), array_values($request->file('photos')));

        $photos->transaction(function () use ($photos, $repair, $pictures) {
            foreach ($pictures as $picture) {
                $photos->add($repair, $picture);
            }
        });

        return redirect()->route('admin.repairs.show', $repair)->withFragment('photos')->with('status', __('admin.saved'));
    }

    public function destroy(Repair $repair, RepairPhoto $photo): RedirectResponse
    {
        $photo->delete();

        return redirect()->route('admin.repairs.show', $repair)->withFragment('photos')->with('status', __('admin.deleted'));
    }
}
