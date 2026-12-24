<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Repairs\Search;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(Request $request, Search $search): View
    {
        $term = mb_substr(trim((string) $request->query('q')), 0, 100);
        $query = $term === '' ? Customer::query()->orderBy('search_text') : $search->customers($term);

        return view('admin.customers.index', ['customers' => $query->withCount('repairs')->paginate(30)->withQueryString()]);
    }

    public function show(Customer $customer): View
    {
        return view('admin.customers.show', [
            'customer' => $customer,
            'devices' => $customer->devices()->withCount('repairs')->orderBy('id')->get(),
            'repairs' => $customer->repairs()->with(['status', 'customer', 'device', 'technician'])->orderByDesc('number')->get(),
        ]);
    }

    public function edit(Customer $customer): View
    {
        return view('admin.customers.edit', ['customer' => $customer]);
    }

    public function update(Request $request, Customer $customer): RedirectResponse
    {
        $customer->update($request->validate([
            'name' => ['required', 'string', 'max:190'],
            'phone' => ['required', 'string', 'max:40', 'regex:/^[0-9+() .\-\/]*$/'],
            'email' => ['nullable', 'email', 'max:190'],
            'note' => ['nullable', 'string', 'max:2000'],
        ], [], __('admin.job_fields')));

        return redirect()->route('admin.customers.show', $customer)->with('status', __('admin.saved'));
    }

    /** Only a customer who never had a job. Their devices go with them. */
    public function destroy(Customer $customer): RedirectResponse
    {
        if ($customer->repairs()->exists()) {
            return back()->withErrors(['status' => __('admin.customer_has_jobs')]);
        }

        DB::transaction(function () use ($customer) {
            $customer->devices()->delete();
            $customer->delete();
        });

        return redirect()->route('admin.customers.index')->with('status', __('admin.deleted'));
    }
}
