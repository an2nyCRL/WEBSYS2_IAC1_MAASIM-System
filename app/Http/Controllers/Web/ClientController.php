<?php

namespace App\Http\Controllers\Web;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ClientController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('manage-clients');
        $request->validate(['page' => ['nullable', 'integer', 'min:1']]);
        $user = $request->user();
        $clients = Client::query()->visibleTo($user)->with('accountManager')->withCount([
            'brands' => fn ($query) => $query->visibleTo($user),
            'projects' => fn ($query) => $query->visibleTo($user),
            'assets' => fn ($query) => $query->visibleTo($user)->whereNull('assets.archived_at'),
        ])->orderBy('name')->paginate(15);
        $managers = User::query()->where('role', Role::AccountManager->value)->where('is_active', true)->orderBy('name')->get();

        return view('clients.index', compact('clients', 'managers'));
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Client::class);
        $data = $request->validate($this->rules());
        $data['brand_name'] = $data['name'];
        Client::create($data);

        return redirect()->route('clients.index')->with('success', 'Client created. Add a brand and project to begin uploading assets.');
    }

    public function update(Request $request, Client $client): RedirectResponse
    {
        Gate::authorize('update', $client);
        $data = $request->validate($this->rules($client));
        if (! $request->user()->isAdmin()) {
            $data['account_manager_id'] = $client->account_manager_id;
        }
        $client->update($data);

        return redirect()->route('clients.index')->with('success', 'Client details updated.');
    }

    private function rules(?Client $client = null): array
    {
        return [
            'name' => ['required', 'string', 'max:150', Rule::unique('clients', 'name')->ignore($client)],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'account_manager_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('role', Role::AccountManager->value)->where('is_active', true)],
        ];
    }
}
