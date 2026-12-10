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
        $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'client_id' => ['nullable', 'integer', 'min:1'],
            'create' => ['nullable', 'boolean'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);
        $user = $request->user();
        $brands = Brand::query()->visibleTo($user)->with('client')->withCount([
            'projects' => fn ($query) => $query->visibleTo($user),
        ])->when($request->filled('q'), fn ($query) => $query->where(fn ($search) => $search
            ->whereLike('name', '%'.$request->string('q').'%')
            ->orWhereHas('client', fn ($client) => $client->whereLike('name', '%'.$request->string('q').'%'))))
            ->when($request->filled('client_id'), fn ($query) => $query->where('client_id', $request->integer('client_id')))
            ->orderBy('name')->orderBy('id')->paginate(15)->withQueryString();
        $clients = Client::query()->when(! $user->isAdmin(), fn ($query) => $query->where('account_manager_id', $user->id))->orderBy('name')->get();
        $selectedClient = $request->filled('client_id')
            ? Client::query()->visibleTo($user)->findOrFail($request->integer('client_id'))
            : null;

        return view('brands.index', compact('brands', 'clients', 'selectedClient'));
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
        $brand = Brand::create($data);

        return redirect()->route('brands.index')
            ->with('success', 'Brand created. It is ready for projects.')
            ->with('created_brand_id', $brand->id);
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
