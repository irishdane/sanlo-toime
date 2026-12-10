<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function edit(Request $request)
    {
        return view('profile', ['user' => $request->user()]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'student_no' => ['nullable', 'string', 'max:50'],
            'sched_in' => ['required', 'date_format:H:i'],
            'sched_out' => ['required', 'date_format:H:i', 'after:sched_in'],
        ]);

        $request->user()->update($data);

        return back()->with('status', 'Profile and regular schedule saved.');
    }
}
