<?php

namespace App\Http\Controllers;

use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    public function edit(Request $request)
    {
        return view('profile.edit', ['user' => $request->user()]);
    }

    public function update(Request $request, ActivityLogger $logger)
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
        ]);
        $user->update($data);
        $logger->record($request, 'profile.updated', 'success', 'Le profil personnel a été modifié.');

        return back()->with('success', 'Profil mis à jour.');
    }

    public function sessions(Request $request)
    {
        $sessions = config('session.driver') === 'database'
            ? DB::table('sessions')->where('user_id', $request->user()->id)->orderByDesc('last_activity')->get()
            : collect();

        return view('profile.sessions', [
            'sessions' => $sessions,
            'databaseSessions' => config('session.driver') === 'database',
        ]);
    }
}
