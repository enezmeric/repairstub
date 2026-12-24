<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Repair;
use App\Models\Status;
use App\Models\User;
use App\Repairs\Stage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** The board: every open job in the column of its stage. */
class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $technician = (string) $request->query('technician', '');

        $repairs = Repair::query()->open()
            ->with(['status', 'customer', 'device', 'technician'])
            // When it got to where it is now.
            ->withMax(['events as moved_at' => fn (Builder $events) => $events->where('type', 'status')], 'created_at')
            ->when($technician === 'none', fn (Builder $query) => $query->whereNull('technician_id'))
            ->when(ctype_digit($technician), fn (Builder $query) => $query->where('technician_id', (int) $technician))
            // Promised days first, soonest on top; then the oldest job.
            ->orderByRaw('promised_on is null')->orderBy('promised_on')->orderBy('number')
            ->get();

        $stages = array_values(array_filter(Stage::cases(), fn (Stage $stage) => ! $stage->closed()));
        $columns = $repairs->groupBy(fn (Repair $repair) => $repair->status->stage->value);

        // The longest waiting device first: those are the ones to call about.
        $columns->put(Stage::Ready->value, $columns->get(Stage::Ready->value, collect())->sortBy('moved_at')->values());

        $staleDays = config('shop.ready_stale_days');

        return view('admin.dashboard', [
            'stages' => $stages,
            'columns' => $columns,
            'statuses' => Status::query()->ordered()->get(),
            'technicians' => User::query()->active()->orderBy('name')->get(),
            'technician' => $technician,
            'staleDays' => $staleDays,
            'stale' => $columns->get(Stage::Ready->value)->filter(fn (Repair $repair) => $repair->daysWaiting() >= $staleDays)->count(),
        ]);
    }
}
