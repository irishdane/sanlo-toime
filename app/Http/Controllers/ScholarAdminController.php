<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/** Coordinator only: edit, archive, restore and delete scholar accounts. */
class ScholarAdminController extends Controller
{
    public function update(Request $request, User $scholar)
    {
        abort_unless($scholar->isScholar(), 404);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'student_no' => ['nullable', 'string', 'max:50'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($scholar->id), User::notCoordinatorEmail()],
            'section_id' => ['required', 'integer', 'exists:sections,id'],
            'password' => ['nullable', Password::defaults()],
        ]);

        $scholar->fill([
            'name' => $data['name'],
            'student_no' => $data['student_no'] ?? null,
            'email' => $data['email'],
            'section_id' => $data['section_id'],
        ]);
        $scholar->section_confirmed_at = $request->boolean('confirmed') ? ($scholar->section_confirmed_at ?? now()) : null;
        if (! empty($data['password'])) {
            $scholar->password = Hash::make($data['password']);
        }
        $scholar->save();

        return back()->with('status', "Saved {$scholar->name}'s details."
            .(! empty($data['password']) ? ' Give them the new password in person.' : ''));
    }

    public function archive(User $scholar)
    {
        abort_unless($scholar->isScholar(), 404);

        $scholar->archived_at = now();
        $scholar->save();

        return redirect()->route('team.index')->with('status',
            "{$scholar->name} is archived. They can't sign in, and their records are kept. You can restore them under Archived scholars.");
    }

    public function restore(User $scholar)
    {
        abort_unless($scholar->isScholar(), 404);

        $scholar->archived_at = null;
        $scholar->save();

        return back()->with('status', "{$scholar->name} is restored and can sign in again.");
    }

    /** Permanent: the account, every DTR day, schedule and scanned photo. */
    public function destroy(User $scholar)
    {
        abort_unless($scholar->isScholar(), 404);

        $name = $scholar->name;
        Storage::delete($scholar->dtrUploads()->pluck('path')->all());
        $scholar->delete(); // DTR days, uploads and schedule rows are removed with it

        return redirect()->route('team.index')->with('status', "{$name}'s account and records were deleted.");
    }
}
