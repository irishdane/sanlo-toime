<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
 * Creates the OSA coordinator account for the fixed COORDINATOR_EMAIL in .env,
 * or makes that existing account the coordinator.
 * Run on the server:  php artisan dtr:coordinator
 * The password is typed in hidden and never shown or saved anywhere but the database (hashed).
 * There is only one coordinator: if the email in .env changes (a new coordinator),
 * the old coordinator account loses the role (it becomes a Head Librarian with no sections).
 */
Artisan::command('dtr:coordinator', function () {
    $email = config('app.coordinator_email');
    if (! $email || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $this->error('Set COORDINATOR_EMAIL in .env first (see DEPLOY.md), then run this again.');

        return 1;
    }
    $this->line("Coordinator email: {$email}");

    $user = \App\Models\User::whereRaw('lower(email) = ?', [$email])->first();

    if ($user) {
        if (! $user->isCoordinator() && ! $this->confirm("{$user->name} already has an account with this email. Make it the coordinator account?", true)) {
            return 0;
        }
        if ($user->isCoordinator() && $this->confirm('This account is already the coordinator. Set a new password for it?', false)) {
            $password = (string) $this->secret('New password (hidden, at least 8 characters with letters and numbers)');
            $check = \Illuminate\Support\Facades\Validator::make(['password' => $password], ['password' => ['required', \Illuminate\Validation\Rules\Password::defaults()]]);
            if ($check->fails() || $password !== (string) $this->secret('Type the password again')) {
                $this->error($check->fails() ? $check->errors()->first() : 'The passwords do not match. Nothing was saved.');

                return 1;
            }
            $user->password = \Illuminate\Support\Facades\Hash::make($password);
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

    // Only one coordinator: an older coordinator account (different email) steps down.
    \App\Models\User::where('role', \App\Models\User::ROLE_COORDINATOR)->whereKeyNot($user->id)->get()
        ->each(function (\App\Models\User $old) {
            $old->role = \App\Models\User::ROLE_HEAD;
            $old->save();
            $this->warn("{$old->email} is no longer the coordinator (now a Head Librarian with no sections; remove it on the Head Librarians page if not needed).");
        });

    $this->info("{$user->name} is now the coordinator. They can sign in at ".url('/login'));

    return 0;
})->purpose('Create or assign the OSA coordinator account');
