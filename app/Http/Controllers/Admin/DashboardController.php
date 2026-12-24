<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Repair;
use App\Repairs\Stage;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $counts = Repair::query()
            ->join('statuses', 'statuses.id', '=', 'repairs.status_id')
            ->groupBy('statuses.stage')
            ->selectRaw('statuses.stage as stage, count(*) as total')
            ->toBase()
            ->pluck('total', 'stage');

        return view('admin.dashboard', ['stages' => Stage::cases(), 'counts' => $counts]);
    }
}
