<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Models\User;
use App\Support\ValidPasswordInput;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

#[Signature('maasim:create-admin')]
#[Description('Create the first administrator for an installation without demo accounts')]
class CreateAdministrator extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        if (User::query()->where('role', Role::Admin->value)->where('is_active', true)->exists()) {
            $this->error('An active administrator already exists. Use People & access to add additional administrators.');

            return self::FAILURE;
        }
        if (! $this->input->isInteractive()) {
            $this->error('Run this command interactively so the administrator password can be entered privately.');

            return self::FAILURE;
        }
        $data = [
            'name' => trim((string) $this->ask('Administrator name')),
            'email' => Str::lower(trim((string) $this->ask('Administrator email'))),
            'password' => $this->secret('Administrator password'),
            'password_confirmation' => $this->secret('Confirm password'),
        ];
        $validator = Validator::make($data, [
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', new ValidPasswordInput, 'confirmed', Password::min(12)->mixedCase()->numbers()->symbols()],
        ]);
        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }
        $user = User::create([
            'name' => $data['name'], 'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'role' => Role::Admin, 'is_active' => true,
        ]);
        $this->info('Administrator created: '.$user->email);

        return self::SUCCESS;
    }
}
