<?php

namespace App\Http\Controllers;

use App\Models\Section;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class ProfileController extends Controller
{
    public function edit(Request $request)
    {
        return view('profile', [
            'user' => $request->user()->load('section', 'headSections'),
            'sections' => Section::orderBy('name')->get(),
        ]);
    }

    public function update(Request $request)
    {
        $user = $request->user();
        $rules = ['name' => ['required', 'string', 'max:255']];
        if ($user->isScholar()) {
            $rules['student_no'] = ['nullable', 'string', 'max:50'];
            $rules['section_id'] = ['required', 'integer', 'exists:sections,id'];
        }
        $data = $request->validate($rules);

        $moved = $user->isScholar() && (int) $data['section_id'] !== (int) $user->section_id;
        $user->fill($data);
        if ($moved) {
            // The new section's head librarian has to confirm the scholar again.
            $user->section_confirmed_at = null;
        }
        $user->save();

        return redirect()->route('profile')->with('status', $moved
            ? "Profile saved. Your section's Head Librarian needs to confirm you."
            : 'Profile saved.');
    }

    public function password(Request $request)
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::defaults(), 'different:current_password'],
        ]);

        $request->user()->update(['password' => Hash::make($request->input('password'))]);

        return redirect()->route('profile')->with('status', 'Password changed.');
    }
}
