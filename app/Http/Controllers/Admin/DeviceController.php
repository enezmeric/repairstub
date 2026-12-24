<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Device;
use App\Support\Text;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DeviceController extends Controller
{
    public function index(Request $request): View
    {
        $words = array_filter(explode(' ', Text::fold(mb_substr((string) $request->query('q'), 0, 100))), fn (string $word) => $word !== '');

        $devices = Device::query()->with('customer')->withCount('repairs');

        foreach ($words as $word) {
            $devices->where(fn (Builder $query) => $query->whereRaw("search_text like ? escape '\\'", [Text::like($word)]));
        }

        return view('admin.devices.index', ['devices' => $devices->orderBy('search_text')->paginate(30)->withQueryString()]);
    }

    public function show(Device $device): View
    {
        return view('admin.devices.show', [
            'device' => $device->load('customer'),
            'repairs' => $device->repairs()->with(['status', 'customer', 'device', 'technician'])->orderByDesc('number')->get(),
        ]);
    }

    public function edit(Device $device): View
    {
        return view('admin.devices.edit', ['device' => $device->load('customer')]);
    }

    public function update(Request $request, Device $device): RedirectResponse
    {
        $device->update($request->validate([
            'category' => ['required', Rule::in(Device::CATEGORIES)],
            'brand' => ['required', 'string', 'max:80'],
            'model' => ['required', 'string', 'max:120'],
            'serial' => ['nullable', 'string', 'max:120'],
            'note' => ['nullable', 'string', 'max:2000'],
        ], [], __('admin.job_fields')));

        return redirect()->route('admin.devices.show', $device)->with('status', __('admin.saved'));
    }

    public function destroy(Device $device): RedirectResponse
    {
        if ($device->repairs()->exists()) {
            return back()->withErrors(['status' => __('admin.device_has_jobs')]);
        }

        $customer = $device->customer_id;
        $device->delete();

        return redirect()->route('admin.customers.show', $customer)->with('status', __('admin.deleted'));
    }
}
