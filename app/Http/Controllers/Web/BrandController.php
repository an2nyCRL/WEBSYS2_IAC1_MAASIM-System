<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Client;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BrandController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('manage-clients');
        $request->validate(['page' => ['nullable', 'integer', 'min:1']]);
        $user = $request->user();
        $brands = Brand::query()->visibleTo($user)->with('client')->withCount([
            'projects' => fn ($query) => $query->visibleTo($user),
        ])->orderBy('name')->paginate(15);
        $clients = Client::query()->when(! $user->isAdmin(), fn ($query) => $query->where('account_manager_id', $user->id))->orderBy('name')->get();

        return view('brands.index', compact('brands', 'clients'));
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Brand::class);
        $data = $request->validate([
            'client_id' => ['required', 'integer', 'exists:clients,id'],
            'name' => ['required', 'string', 'max:150', Rule::unique('brands')->where('client_id', $request->integer('client_id'))],
        ]);
        $client = Client::query()->visibleTo($request->user())->findOrFail($data['client_id']);
        Gate::authorize('update', $client);
        Brand::create($data);

        return redirect()->route('brands.index')->with('success', 'Brand created.');
    }

    public function update(Request $request, Brand $brand): RedirectResponse
    {
        Gate::authorize('update', $brand);
        $data = $request->validate([
            'client_id' => ['sometimes', 'integer', Rule::in([$brand->client_id])],
            'name' => ['required', 'string', 'max:150', Rule::unique('brands')->where('client_id', $brand->client_id)->ignore($brand)],
        ]);
        $brand->update(['name' => $data['name']]);

        return redirect()->route('brands.index')->with('success', 'Brand updated.');
    }
}
