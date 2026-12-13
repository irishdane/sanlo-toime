<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
 * Creates the OSA coordinator account, or makes an existing account the coordinator.
 * Run on the server:  php artisan dtr:coordinator
 * The password is typed in hidden and never shown or saved anywhere but the database (hashed).
 */
Artisan::command('dtr:coordinator {email? : Email address of the coordinator}', function (?string $email = null) {
    $email = strtolower(trim($email ?: $this->ask('Coordinator email')));
    if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $this->error('That is not a valid email address.');

        return 1;
    }

    $user = \App\Models\User::where('email', $email)->first();

    if ($user) {
        if (! $this->confirm("{$user->name} ({$email}) already has an account. Make them the coordinator?", true)) {
            return 0;
        }
    } else {
        $name = trim((string) $this->ask('Full name'));
        $password = (string) $this->secret('Password (hidden, at least 8 characters with letters and numbers)');
        $check = \Illuminate\Support\Facades\Validator::make(
            ['name' => $name, 'password' => $password],
            ['name' => ['required', 'max:255'], 'password' => ['required', \Illuminate\Validation\Rules\Password::defaults()]]
        );
        if ($check->fails()) {
            foreach ($check->errors()->all() as $message) {
                $this->error($message);
            }

            return 1;
        }
        if ($password !== (string) $this->secret('Type the password again')) {
            $this->error('The passwords do not match. Nothing was saved.');

            return 1;
        }
        $user = new \App\Models\User(['name' => $name, 'email' => $email, 'password' => \Illuminate\Support\Facades\Hash::make($password)]);
    }

    $user->role = \App\Models\User::ROLE_COORDINATOR;
    $user->schedule_set_at ??= now(); // coordinators don't render duty
    $user->section_id = null;
    $user->section_confirmed_at = null;
    $user->save();
    $user->headSections()->detach();

    $this->info("{$user->name} is now the coordinator. They can sign in at ".url('/login'));

    return 0;
})->purpose('Create or assign the OSA coordinator account');
