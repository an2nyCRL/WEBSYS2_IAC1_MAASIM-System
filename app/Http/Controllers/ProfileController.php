<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\AssetVersion;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
            'canDeleteAccount' => $this->canDeleteAccount($request->user()),
        ]);
    }

    /**
     * Display password, session, and account removal options.
     */
    public function account(Request $request): View
    {
        return view('profile.account', [
            'user' => $request->user(),
            'canDeleteAccount' => $this->canDeleteAccount($request->user()),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['bail', 'required', 'string', 'current_password'],
        ]);

        $user = $request->user();

        abort_unless($this->canDeleteAccount($user), 403, 'This account has agency responsibilities or asset history. Ask an administrator to deactivate it instead.');
        $user->tokens()->delete();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }

    private function canDeleteAccount(User $user): bool
    {
        return ! $user->isAdmin()
            && ! $user->managedClients()->exists()
            && ! $user->managedProjects()->exists()
            && ! $user->projects()->exists()
            && ! $user->assets()->exists()
            && ! AssetVersion::query()->where(fn ($query) => $query
                ->where('uploaded_by', $user->id)
                ->orWhere('approved_by', $user->id))->exists();
    }
}
