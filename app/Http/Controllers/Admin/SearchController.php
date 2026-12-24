<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Repairs\Search;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SearchController extends Controller
{
    public function __invoke(Request $request, Search $search): View
    {
        $term = mb_substr(trim((string) $request->query('q')), 0, 100);

        return view('admin.search', [
            'term' => $term,
            'repairs' => $term === '' ? null : $search->jobs($term)
                ->with(['status', 'customer', 'device', 'technician'])->paginate(30)->withQueryString(),
            'customers' => $term === '' ? collect() : $search->customers($term)->withCount('repairs')->limit(10)->get(),
        ]);
    }
}
