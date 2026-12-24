<?php

namespace App\Http\Controllers\Admin;

use App\Admin\Field;
use App\Admin\StatusFields;
use App\Http\Controllers\Admin\Concerns\HandlesFields;
use App\Http\Controllers\Controller;
use App\Models\Status;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class StatusController extends Controller
{
    use HandlesFields;

    public function index(): View
    {
        return view('admin.statuses.index', ['statuses' => Status::query()->ordered()->withCount('repairs')->get()]);
    }

    public function create(): View
    {
        return $this->form(new Status);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->read($request);
        $data['sort'] = (int) Status::query()->max('sort') + 1;
        Status::query()->create($data);

        return redirect()->route('admin.statuses.index')->with('status', __('admin.saved'));
    }

    public function edit(Status $status): View
    {
        return $this->form($status);
    }

    public function update(Request $request, Status $status): RedirectResponse
    {
        $status->update($this->read($request));

        return redirect()->route('admin.statuses.index')->with('status', __('admin.saved'));
    }

    /** Switch a status on or off. */
    public function toggle(Status $status): RedirectResponse
    {
        $status->update(['active' => ! $status->active]);

        return back()->with('status', __('admin.saved'));
    }

    /** One place up or down in the list. */
    public function move(Request $request, Status $status): RedirectResponse
    {
        $direction = $request->validate(['direction' => ['required', 'in:up,down']])['direction'];

        DB::transaction(function () use ($status, $direction) {
            $all = Status::query()->ordered()->get()->values();
            $from = $all->search(fn (Status $other) => $other->is($status));
            $to = $direction === 'up' ? $from - 1 : $from + 1;

            if (! isset($all[$to])) {
                return;
            }

            [$all[$from], $all[$to]] = [$all[$to], $all[$from]];

            foreach ($all as $position => $each) {
                $each->update(['sort' => $position + 1]);
            }
        });

        return back();
    }

    public function destroy(Status $status): RedirectResponse
    {
        $status->delete();

        return redirect()->route('admin.statuses.index')->with('status', __('admin.deleted'));
    }

    private function form(Status $status): View
    {
        return view('admin.statuses.form', [
            'status' => $status,
            'fields' => StatusFields::all(),
            'value' => fn (Field $field) => match (true) {
                ! $status->exists => $field->default,
                $field->name === 'stage' => $status->stage->value,
                default => $status->getAttribute($field->name),
            },
        ]);
    }

    private function read(Request $request): array
    {
        $fields = StatusFields::all();
        $this->validateFields($request, $fields, 'admin.status_fields');
        $data = [];

        foreach ($fields as $field) {
            $data[$field->name] = $this->fieldValue($request, $field, null);
        }

        return $data;
    }
}
