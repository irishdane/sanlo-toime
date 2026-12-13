<?php

namespace App\Http\Controllers;

use App\Models\Section;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/** Coordinator only: create head librarian accounts and choose their sections. */
class HeadController extends Controller
{
    public function index()
    {
        return view('heads.index', [
            'heads' => User::where('role', User::ROLE_HEAD)->with('headSections')->orderByRaw('archived_at is not null')->orderBy('name')->get(),
            'sections' => Section::withCount([
                'scholars as confirmed_count' => fn ($q) => $q->whereNotNull('section_confirmed_at'),
                'scholars as pending_count' => fn ($q) => $q->whereNull('section_confirmed_at'),
            ])->with('heads')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users', User::notCoordinatorEmail()],
            'password' => ['required', Password::defaults()],
            'sections' => ['array'],
            'sections.*' => ['integer', 'exists:sections,id'],
        ]);

        $head = new User([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
        ]);
        $head->role = User::ROLE_HEAD;
        // Heads don't render duty, so they skip the scholar's schedule step.
        $head->schedule_set_at = now();
        $head->save();
        $head->headSections()->sync($data['sections'] ?? []);

        return redirect()->route('heads.index')->with('status',
            "Head Librarian account created for {$head->name}. Give them the email and temporary password in person, and ask them to change it in Profile.");
    }

    public function update(Request $request, User $head)
    {
        abort_unless($head->isHead(), 404);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($head->id), User::notCoordinatorEmail()],
            'sections' => ['array'],
            'sections.*' => ['integer', 'exists:sections,id'],
            'password' => ['nullable', Password::defaults()],
        ]);

        $head->fill(['name' => $data['name'], 'email' => $data['email']]);
        if (! empty($data['password'])) {
            $head->password = Hash::make($data['password']);
        }
        $head->save();
        $head->headSections()->sync($data['sections'] ?? []);

        return redirect()->route('heads.index')->with('status', "Saved {$head->name}."
            .(! empty($data['password']) ? ' Give them the new password in person.' : ''));
    }

    public function archive(User $head)
    {
        abort_unless($head->isHead(), 404);

        $head->archived_at = now();
        $head->save();

        return redirect()->route('heads.index')->with('status', "{$head->name} is archived and can't sign in. Restore them any time.");
    }

    public function restore(User $head)
    {
        abort_unless($head->isHead(), 404);

        $head->archived_at = null;
        $head->save();

        return redirect()->route('heads.index')->with('status', "{$head->name} is restored and can sign in again.");
    }

    public function destroy(User $head)
    {
        abort_unless($head->isHead(), 404);

        $name = $head->name;
        $head->delete(); // their section links go with it; scholars and DTRs are untouched

        return redirect()->route('heads.index')->with('status', "Removed {$name}'s Head Librarian account.");
    }
}
