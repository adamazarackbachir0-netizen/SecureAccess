<?php

namespace App\Http\Controllers;

use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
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

    public function changePassword(Request $request, ActivityLogger $logger)
    {
        $user = $request->user();
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
        ]);

        $user->forceFill([
            'password' => Hash::make($data['password']),
            'remember_token' => null,
        ])->save();

        DB::table('sessions')->where('user_id', $user->id)->delete();
        $logger->record($request, 'profile.password_changed', 'success', 'Le mot de passe du compte a été modifié et toutes les sessions ont été révoquées.');

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Mot de passe modifié. Reconnectez-vous avec votre nouveau mot de passe.');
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

    public function revokeOtherSessions(Request $request, ActivityLogger $logger)
    {
        if (config('session.driver') !== 'database') {
            abort(422, 'La révocation des sessions nécessite SESSION_DRIVER=database.');
        }

        $removed = DB::table('sessions')
            ->where('user_id', $request->user()->id)
            ->where('id', '!=', $request->session()->getId())
            ->delete();

        $logger->record(
            $request,
            'profile.sessions_revoked',
            'success',
            "Les autres sessions du compte ont été révoquées ($removed session(s))."
        );

        return back()->with('success', 'Les autres sessions actives ont été déconnectées.');
    }
}
