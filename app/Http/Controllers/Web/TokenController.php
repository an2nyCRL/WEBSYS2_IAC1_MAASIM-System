<?php

namespace App\Http\Controllers\Web;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;

class TokenController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('manage-tokens');
        $request->validate(['page' => ['nullable', 'integer', 'min:1']]);
        $query = PersonalAccessToken::query()->where('tokenable_type', (new User)->getMorphClass())->with('tokenable.brands');
        if (! $request->user()->isAdmin()) {
            $query->where('tokenable_id', $request->user()->id);
        }
        $tokens = $query->latest('id')->paginate(15);
        $integrationUsers = User::query()->where('role', Role::ApiDeveloper->value)->where('is_active', true)
            ->when(! $request->user()->isAdmin(), fn ($q) => $q->whereKey($request->user()->id))
            ->with('brands')->orderBy('name')->get();

        return response()->view('tokens.index', compact('tokens', 'integrationUsers'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('manage-tokens');
        $data = $request->validate([
            'integration_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'name' => ['required', 'string', 'max:100'],
            'abilities' => ['required', 'array', 'min:1', 'max:2'],
            'abilities.*' => ['required', 'distinct', Rule::in(['assets:read', 'assets:download'])],
            'expires_in' => ['required', 'integer', 'min:1', 'max:365'],
        ]);
        $ownerId = (int) ($data['integration_user_id'] ?? $request->user()->id);
        abort_unless($request->user()->isAdmin() || $ownerId === $request->user()->id, 403);
        $owner = User::findOrFail($ownerId);
        if (! $owner->isApiDeveloper() || ! $owner->is_active || ! $owner->brands()->exists()) {
            throw ValidationException::withMessages(['integration_user_id' => 'Choose an active API developer with at least one assigned brand.']);
        }
        $token = $owner->createToken($data['name'], $data['abilities'], now()->addDays((int) $data['expires_in']));

        return redirect()->route('tokens.index')->with('token', $token->plainTextToken)->with('success', 'Token created. Copy it now; it will not be shown again.');
    }

    public function destroy(Request $request, PersonalAccessToken $token): RedirectResponse
    {
        Gate::authorize('manage-tokens');
        abort_unless($token->tokenable_type === (new User)->getMorphClass() && ($request->user()->isAdmin() || (int) $token->tokenable_id === $request->user()->id), 403);
        $token->delete();

        return redirect()->route('tokens.index')->with('success', 'Token revoked. Requests using it are now blocked.');
    }
}
