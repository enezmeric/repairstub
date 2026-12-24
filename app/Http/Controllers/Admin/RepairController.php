<?php

namespace App\Http\Controllers\Admin;

use App\Admin\MoneyAmount;
use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Device;
use App\Models\Repair;
use App\Models\Status;
use App\Models\User;
use App\Repairs\AskPrice;
use App\Repairs\ChangeStatus;
use App\Repairs\CustomerMessage;
use App\Repairs\OpenRepair;
use App\Repairs\PhotoStore;
use App\Repairs\Search;
use App\Repairs\SetPrice;
use App\Repairs\Stage;
use App\Support\Locales;
use App\Support\Money;
use App\Support\Phone;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RepairController extends Controller
{
    /** The archive: handed over and cancelled jobs. */
    public function index(Request $request): View
    {
        $stage = Stage::tryFrom($this->queryText($request, 'stage'));
        $stages = $stage?->closed() ? [$stage->value] : [Stage::HandedOver->value, Stage::Cancelled->value];

        return view('admin.repairs.index', [
            'stage' => $stage?->closed() ? $stage : null,
            'repairs' => Repair::query()
                ->whereHas('status', fn (Builder $status) => $status->whereIn('stage', $stages))
                ->with(['status', 'customer', 'device', 'technician'])
                ->orderByDesc('updated_at')->orderByDesc('number')
                ->paginate(30)->withQueryString(),
        ]);
    }

    public function create(Request $request, Search $search): View
    {
        $chosen = $request->old('customer_id', $request->query('customer'));
        $customer = is_scalar($chosen) ? Customer::query()->with('devices')->find($chosen) : null;
        $term = $this->queryText($request, 'q');

        return view('admin.repairs.create', [
            'customer' => $customer,
            'term' => $term,
            'matches' => ! $customer && $term !== '' ? $search->customers($term)->limit(10)->get() : null,
            'duplicates' => Customer::query()->whereKey(session('duplicates', []))->get(),
            'technicians' => $this->technicians(),
        ]);
    }

    public function store(Request $request, OpenRepair $open, PhotoStore $photos): RedirectResponse
    {
        if ($step = $this->customerStep($request)) {
            return $step;
        }

        $existing = $request->filled('customer_id');
        $newDevice = ! $existing || in_array($request->input('device_id'), [null, 'new'], true);
        $needed = fn (bool $when) => $when ? 'required' : 'nullable';

        $data = $request->validate([
            'customer_id' => ['nullable', 'integer', 'exists:customers,id'],
            'name' => [$needed(! $existing), 'string', 'max:190'],
            'phone' => [$needed(! $existing), 'string', 'max:40', 'regex:/^[0-9+() .\-\/]*$/', $this->enoughDigits()],
            'email' => ['nullable', 'email', 'max:190'],
            'device_id' => $newDevice ? ['nullable'] : ['integer', Rule::exists('devices', 'id')->where('customer_id', $request->input('customer_id'))],
            'category' => [$needed($newDevice), Rule::in(Device::CATEGORIES)],
            'brand' => [$needed($newDevice), 'string', 'max:80'],
            'model' => [$needed($newDevice), 'string', 'max:120'],
            'serial' => ['nullable', 'string', 'max:120'],
            ...$this->jobRules(null),
            'promised_on' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:today'],
            'public_note' => ['nullable', 'string', 'max:2000'],
            'internal_note' => ['nullable', 'string', 'max:2000'],
            'photos' => ['nullable', 'array', 'max:'.config('shop.photos.max_per_job')],
            'photos.*' => ['file', 'max:'.config('shop.photos.max_kilobytes')],
        ], [], $this->names());

        if (! $existing && ! $request->boolean('confirm_new')) {
            $duplicates = $this->samePhone($data['phone']);

            if ($duplicates) {
                return back()->withInput($request->except(['passcode', 'photos']))->with('duplicates', $duplicates)
                    ->withErrors(['phone' => __('admin.phone_taken')]);
            }
        }

        // Read every photo before anything is saved, so that a bad one saves nothing.
        $pictures = array_map($photos->encode(...), array_values($request->file('photos', [])));

        $repair = $photos->transaction(function () use ($request, $data, $existing, $newDevice, $open, $photos, $pictures) {
            $customer = $existing
                ? Customer::query()->findOrFail($data['customer_id'])
                : Customer::query()->create(['name' => $data['name'], 'phone' => $data['phone'], 'email' => $data['email'] ?? null]);

            $device = $newDevice
                ? $customer->devices()->create([
                    'category' => $data['category'], 'brand' => $data['brand'], 'model' => $data['model'], 'serial' => $data['serial'] ?? null,
                ])
                : Device::query()->findOrFail($data['device_id']);

            $repair = $open($device, [
                ...$this->jobData($data),
                'passcode' => $data['passcode'] ?? null,
                'public_note' => $data['public_note'] ?? null,
                'internal_note' => $data['internal_note'] ?? null,
            ], $request->user());

            foreach ($pictures as $picture) {
                $photos->add($repair, $picture);
            }

            return $repair;
        });

        return redirect()->route('admin.repairs.show', $repair)->with('status', __('admin.job_opened', ['number' => $repair->number]))->with('new_job', true);
    }

    public function show(Repair $repair, CustomerMessage $message): View
    {
        $repair->load(['status', 'customer', 'device', 'technician', 'items', 'photos', 'events.user']);

        return view('admin.repairs.show', [
            'repair' => $repair,
            'statuses' => Status::query()->ordered()->get(),
            'messageText' => $message->text($repair),
            'messageLacksPrice' => $message->lacksPrice($repair),
            'whatsappUrl' => $message->whatsappUrl($repair),
        ]);
    }

    public function edit(Repair $repair): View
    {
        $repair->load(['status', 'customer', 'device']);

        return view('admin.repairs.edit', ['repair' => $repair, 'technicians' => $this->technicians($repair)]);
    }

    public function update(Request $request, Repair $repair, SetPrice $setPrice): RedirectResponse
    {
        try {
            $data = $request->validate([
                ...$this->jobRules($repair),
                'promised_on' => ['nullable', 'date_format:Y-m-d'],
                'remove_passcode' => ['boolean'],
            ], [], $this->names());

            DB::transaction(function () use ($request, $repair, $data, $setPrice) {
                $values = $this->jobData($data);
                $revision = $request->input('price_revision');

                // First, so that a form that is out of date saves nothing at all.
                $setPrice($repair, $values['estimated_price'], $request->user(),
                    seenRevision: is_string($revision) && ctype_digit($revision) ? (int) $revision : -1);
                unset($values['estimated_price']);

                // A closed job keeps no lock code.
                if (! $repair->isClosed()) {
                    if (($data['passcode'] ?? null) !== null) {
                        $this->forgetUnreadablePasscode($repair);
                        $values['passcode'] = $data['passcode'];
                    } elseif ($request->boolean('remove_passcode')) {
                        $this->forgetUnreadablePasscode($repair);
                        $values['passcode'] = null;
                    }
                }

                $repair->update($values);
            });
        } catch (ValidationException $e) {
            // A price nobody touched must not come back and overwrite the newer one on the next save.
            if ($request->input('estimated_price') === $request->input('price_was')) {
                $request->request->remove('estimated_price');
            }

            throw $e;
        }

        return redirect()->route('admin.repairs.show', $repair)->with('status', __('admin.saved'));
    }

    /**
     * Eloquent decrypts the old value to see whether it changed, which fails for a code
     * written with another APP_KEY. Drop it from the row and from the model first.
     */
    private function forgetUnreadablePasscode(Repair $repair): void
    {
        if ($repair->hasPasscode() && $repair->readablePasscode() === null) {
            Repair::query()->whereKey($repair->getKey())->update(['passcode' => null]);
            $repair->refresh()->load('status');
        }
    }

    public function notes(Request $request, Repair $repair): RedirectResponse
    {
        $data = $request->validate([
            'public_note' => ['nullable', 'string', 'max:2000'],
            'internal_note' => ['nullable', 'string', 'max:2000'],
        ], [], $this->names());

        $repair->update(['public_note' => $data['public_note'] ?? null, 'internal_note' => $data['internal_note'] ?? null]);

        return redirect()->route('admin.repairs.show', $repair)->withFragment('notes')->with('status', __('admin.saved'));
    }

    /** A line written by hand into the history, for the shop only or for the customer too. */
    public function history(Request $request, Repair $repair): RedirectResponse
    {
        $data = $request->validate([
            'history_note' => ['required', 'string', 'max:500'],
            'history_public' => ['boolean'],
        ], [], ['history_note' => __('admin.job_fields.note')]);

        $repair->record('note', ['text' => $data['history_note']], $request->boolean('history_public'), $request->user());

        return redirect()->route('admin.repairs.show', $repair)->withFragment('history')->with('status', __('admin.note_added'));
    }

    public function status(Request $request, Repair $repair, ChangeStatus $change): RedirectResponse
    {
        $data = $request->validate(['status_id' => [
            'required', 'integer',
            Rule::exists('statuses', 'id')->where(fn ($query) => $query->where('active', true)->orWhere('id', $repair->status_id)),
        ]], [], $this->names());

        $change($repair, Status::query()->findOrFail($data['status_id']), $request->user());

        return back()->with('status', __('admin.status_changed', ['number' => $repair->number, 'status' => $repair->status->t('name')]));
    }

    public function price(Request $request, Repair $repair, AskPrice $ask): RedirectResponse
    {
        $data = $request->validate(['price' => ['required', 'string', new MoneyAmount]], [], $this->names());

        $ask($repair, Money::parse($data['price']), $request->user());

        return redirect()->route('admin.repairs.show', $repair)->withFragment('price')->with('status', __('admin.price_asked'));
    }

    public function destroy(Repair $repair): RedirectResponse
    {
        $directory = "photos/{$repair->getKey()}";
        $repair->delete();
        Storage::disk('private')->deleteDirectory($directory);

        return redirect()->route('admin.dashboard')->with('status', __('admin.deleted'));
    }

    /** The buttons that only choose the customer: nothing is saved and nothing typed is lost. */
    private function customerStep(Request $request): ?RedirectResponse
    {
        // The lock code is typed again: it is never kept for the next page.
        $input = $request->except(['_token', 'find', 'pick', 'unpick', 'customer_id', 'device_id', 'photos', 'passcode']);
        $search = $request->input('customer_search');

        return match (true) {
            $request->has('find') => redirect()->route('admin.repairs.create', ['q' => is_string($search) ? $search : null])->withInput($input),
            $request->has('pick') => redirect()->route('admin.repairs.create', ['customer' => (int) $request->input('pick')])->withInput($input),
            $request->has('unpick') => redirect()->route('admin.repairs.create')->withInput($input),
            default => null,
        };
    }

    /** @return list<int> customers who already have this number */
    private function samePhone(string $phone): array
    {
        $tail = substr(Phone::digits($phone), -7);
        $code = setting('whatsapp_code', '90');

        return Customer::query()->where('phone_key', 'like', "%{$tail}")->get()
            ->filter(fn (Customer $customer) => Phone::same($customer->phone, $phone, $code))
            ->modelKeys();
    }

    private function enoughDigits(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) {
            if (strlen(Phone::digits((string) $value)) < 7) {
                $fail(__('admin.phone_short'));
            }
        };
    }

    /** What both the new and the edit form have. */
    private function jobRules(?Repair $repair): array
    {
        return [
            'fault' => ['required', 'string', 'max:2000'],
            'accessories' => ['nullable', 'string', 'max:500'],
            'passcode' => ['nullable', 'string', 'max:100'],
            'estimated_price' => ['nullable', 'string', new MoneyAmount],
            'technician_id' => ['nullable', 'integer', Rule::exists('users', 'id')
                ->where(fn ($query) => $query->where('active', true)->orWhere('id', $repair?->technician_id))],
            'locale' => ['required', Rule::in(Locales::codes())],
        ];
    }

    private function jobData(array $data): array
    {
        return [
            'fault' => $data['fault'],
            'accessories' => $data['accessories'] ?? null,
            'estimated_price' => Money::parse($data['estimated_price'] ?? null),
            'promised_on' => $data['promised_on'] ?? null,
            'technician_id' => $data['technician_id'] ?? null,
            'locale' => $data['locale'],
        ];
    }

    private function technicians(?Repair $repair = null)
    {
        return User::query()->where(fn (Builder $query) => $query->where('active', true)->orWhere('id', $repair?->technician_id))
            ->orderBy('name')->get();
    }

    /** Field names as people read them, for error messages. */
    private function names(): array
    {
        $names = __('admin.job_fields');
        $names['photos.*'] = $names['photos'];

        return $names;
    }
}
