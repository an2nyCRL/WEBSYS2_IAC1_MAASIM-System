<?php

namespace App\Http\Controllers\Web;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Client;
use App\Models\Project;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('manage-users');
        $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'role' => ['nullable', Rule::enum(Role::class)],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);
        $users = User::query()->with(['brands.client', 'projects'])
            ->when($request->filled('q'), fn ($query) => $query->where(fn ($search) => $search
                ->whereLike('name', '%'.$request->string('q').'%')
                ->orWhereLike('email', '%'.$request->string('q').'%')))
            ->when($request->filled('role'), fn ($query) => $query->where('role', $request->string('role')->toString()))
            ->orderByDesc('id')->paginate(12)->withQueryString();
        $brands = Brand::query()->with('client')->orderBy('name')->get();
        $roles = Role::cases();
        $pendingCount = User::query()->where('role', Role::Pending)->count();

        return view('users.index', compact('users', 'brands', 'roles', 'pendingCount'));
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('manage-users');
        $data = $request->validate($this->rules());
        DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => $data['name'], 'email' => $data['email'], 'password' => Hash::make($data['password']),
                'role' => $data['role'], 'is_active' => $data['is_active'] ?? true,
            ]);
            $user->brands()->sync(in_array($data['role'], [Role::ClientRep->value, Role::ApiDeveloper->value], true) ? ($data['brand_ids'] ?? []) : []);
        });

        return redirect()->route('users.index')->with('success', 'User created. Assign designers and account managers through Projects.');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('manage-users');
        $data = $request->validate($this->rules($user));
        DB::transaction(function () use ($request, $user, $data) {
            $locked = User::query()->lockForUpdate()->findOrFail($user->id);
            $nextRole = Role::from($data['role']);
            $active = (bool) ($data['is_active'] ?? false);
            if ($locked->id === $request->user()->id && ($nextRole !== Role::Admin || ! $active)) {
                throw ValidationException::withMessages(['role' => 'Keep your own administrator account active. Use another administrator to change this account.']);
            }
            if ($locked->isAdmin() && ($nextRole !== Role::Admin || ! $active)) {
                $otherAdmins = User::query()->where('role', Role::Admin->value)->where('is_active', true)->whereKeyNot($locked->id)->lockForUpdate()->get();
                if ($otherAdmins->isEmpty()) {
                    throw ValidationException::withMessages(['role' => 'At least one active administrator is required.']);
                }
            }
            $changes = ['name' => $data['name'], 'email' => $data['email'], 'role' => $nextRole, 'is_active' => $active];
            if (! empty($data['password'])) {
                $changes['password'] = Hash::make($data['password']);
            }
            if ($locked->email !== $data['email']) {
                $changes['email_verified_at'] = null;
            }
            $changes['remember_token'] = Str::random(60);
            $locked->forceFill($changes)->save();
            $locked->brands()->sync(in_array($nextRole, [Role::ClientRep, Role::ApiDeveloper], true) ? ($data['brand_ids'] ?? []) : []);
            if ($nextRole !== Role::LeadDesigner) {
                $locked->projects()->detach();
            }
            if ($nextRole !== Role::AccountManager || ! $active) {
                Client::query()->where('account_manager_id', $locked->id)->update(['account_manager_id' => null]);
                Project::query()->where('account_manager_id', $locked->id)->update(['account_manager_id' => null]);
            }
            $locked->tokens()->delete();
            DB::table('sessions')->where('user_id', $locked->id)->when($locked->id === $request->user()->id, fn ($q) => $q->where('id', '!=', $request->session()->getId()))->delete();
        });
        if ($user->is($request->user())) {
            $request->user()->refresh();
            $request->session()->regenerate(true);
        }

        return redirect()->route('users.index')->with('success', 'User access updated. Existing integration tokens were revoked.');
    }

    private function rules(?User $user = null): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'lowercase', 'max:255', Rule::unique('users')->ignore($user)],
            'password' => [$user ? 'nullable' : 'required', 'string', Password::min(8)],
            'role' => ['required', Rule::enum(Role::class)],
            'is_active' => ['required', 'boolean'],
            'brand_ids' => ['sometimes', 'array', 'max:100'],
            'brand_ids.*' => ['integer', 'distinct', 'exists:brands,id'],
        ];
    }
}
