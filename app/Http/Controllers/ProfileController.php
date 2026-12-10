<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\AssetVersion;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Str;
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
        $emailChanged = DB::transaction(function () use ($request): bool {
            $user = User::query()->lockForUpdate()->findOrFail($request->user()->id);
            $data = $request->safe()->only(['name', 'email']);
            $emailChanged = $user->email !== $data['email'];

            if ($emailChanged) {
                Password::deleteToken($user);
                $user->email_verified_at = null;
                $user->remember_token = Str::random(60);
                $user->tokens()->delete();

                if (config('session.driver') === 'database') {
                    DB::connection(config('session.connection'))->table(config('session.table', 'sessions'))
                        ->where('user_id', $user->id)
                        ->where('id', '!=', $request->session()->getId())
                        ->delete();
                }
            }

            $user->fill($data)->save();

            return $emailChanged;
        });
        $request->user()->refresh();

        if ($emailChanged) {
            $request->session()->regenerate(true);
        }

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

        DB::transaction(function () use ($user): void {
            $locked = User::query()->lockForUpdate()->findOrFail($user->id);
            abort_unless($this->canDeleteAccount($locked), 403, 'This account has agency responsibilities or asset history. Ask an administrator to deactivate it instead.');
            Password::deleteToken($locked);
            $locked->tokens()->delete();

            if (config('session.driver') === 'database') {
                DB::connection(config('session.connection'))->table(config('session.table', 'sessions'))
                    ->where('user_id', $locked->id)->delete();
            }

            $locked->delete();
        });

        Auth::logout();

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
