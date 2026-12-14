<?php

namespace App\Http\Controllers;

use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
<<<<<<< HEAD
=======
use Illuminate\Support\Str;
>>>>>>> 003c88ed927f3f8c192ca61fb729340b0719843c
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class ProfileController extends Controller
{
    public function edit(Request $request)
    {
        return view('profile.edit', ['user' => $request->user()]);
    }

    public function update(Request $request, ActivityLogger $logger)
    {
        $user = $request->user();
        $emailChanged = Str::lower(trim((string) $request->input('email'))) !== $user->email;

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            // Changer l'e-mail permet ensuite de réinitialiser le mot de passe :
            // on exige donc le mot de passe actuel (protection contre le vol de session).
            'current_password' => [Rule::requiredIf($emailChanged), 'nullable', 'string', 'current_password'],
        ], [
            'current_password.required' => 'Saisissez votre mot de passe actuel pour changer d’adresse e-mail.',
            'current_password.current_password' => 'Le mot de passe actuel est incorrect.',
        ]);

        $user->update([
            'name' => $data['name'],
            'email' => Str::lower(trim($data['email'])),
        ]);

        if ($emailChanged) {
            $logger->record($request, 'profile.email_changed', 'success', 'L’adresse e-mail du compte a été modifiée.');
        } else {
            $logger->record($request, 'profile.updated', 'success', 'Le profil personnel a été modifié.');
        }

        return back()->with('success', 'Profil mis à jour.');
    }

<<<<<<< HEAD
    public function changePassword(Request $request, ActivityLogger $logger)
    {
        $user = $request->user();
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
=======
    public function updatePassword(Request $request, ActivityLogger $logger)
    {
        $user = $request->user();
        $data = $request->validate([
            'current_password' => ['required', 'string', 'current_password'],
            'password' => ['required', 'string', 'confirmed', 'different:current_password', Password::defaults()],
        ], [
            'current_password.current_password' => 'Le mot de passe actuel est incorrect.',
            'password.different' => 'Le nouveau mot de passe doit être différent de l’actuel.',
>>>>>>> 003c88ed927f3f8c192ca61fb729340b0719843c
        ]);

        $user->forceFill([
            'password' => Hash::make($data['password']),
<<<<<<< HEAD
            'remember_token' => null,
        ])->save();

        DB::table('sessions')->where('user_id', $user->id)->delete();
        $logger->record($request, 'profile.password_changed', 'success', 'Le mot de passe du compte a été modifié et toutes les sessions ont été révoquées.');

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Mot de passe modifié. Reconnectez-vous avec votre nouveau mot de passe.');
=======
            'remember_token' => Str::random(60),
        ])->save();

        // Toutes les autres sessions et tous les jetons API sont révoqués.
        $user->tokens()->delete();
        $this->deleteOtherSessions($request);
        $request->session()->regenerate(true);

        $logger->record($request, 'auth.password_changed', 'success', 'Le mot de passe a été modifié depuis le profil ; les autres sessions ont été fermées.');

        return back()->with('success', 'Mot de passe modifié. Vos autres sessions ont été déconnectées.');
>>>>>>> 003c88ed927f3f8c192ca61fb729340b0719843c
    }

    public function sessions(Request $request)
    {
        $databaseSessions = config('session.driver') === 'database';
        $currentId = $request->session()->getId();

        $sessions = $databaseSessions
            ? DB::table('sessions')
                ->where('user_id', $request->user()->id)
                ->orderByDesc('last_activity')
                ->get()
                ->map(fn ($session) => (object) [
                    // L'identifiant réel d'une session est un secret (il permet de la voler) :
                    // la page n'affiche qu'une empreinte SHA-256.
                    'key' => hash('sha256', $session->id),
                    'is_current' => hash_equals($session->id, $currentId),
                    'ip_address' => $session->ip_address,
                    'user_agent' => $session->user_agent,
                    'last_activity' => $session->last_activity,
                ])
            : collect();

        return view('profile.sessions', [
            'sessions' => $sessions,
            'databaseSessions' => $databaseSessions,
        ]);
    }

<<<<<<< HEAD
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
=======
    public function destroySession(Request $request, string $session, ActivityLogger $logger)
    {
        abort_unless(config('session.driver') === 'database', 404);
        abort_unless(preg_match('/^[a-f0-9]{64}$/', $session) === 1, 404);

        $currentId = $request->session()->getId();
        $target = DB::table('sessions')
            ->where('user_id', $request->user()->id)
            ->pluck('id')
            ->first(fn (string $id) => hash_equals(hash('sha256', $id), $session));

        abort_if($target === null, 404);
        if (hash_equals($target, $currentId)) {
            return back()->withErrors(['session' => 'Utilisez « Déconnexion » pour fermer la session actuelle.']);
        }

        DB::table('sessions')->where('id', $target)->where('user_id', $request->user()->id)->delete();
        $logger->record($request, 'sessions.revoked', 'success', 'Une session du compte a été fermée à distance.');

        return back()->with('success', 'Session déconnectée.');
    }

    public function destroyOtherSessions(Request $request, ActivityLogger $logger)
    {
        abort_unless(config('session.driver') === 'database', 404);
        $request->validate([
            'current_password' => ['required', 'string', 'current_password'],
        ], [
            'current_password.current_password' => 'Le mot de passe actuel est incorrect.',
        ]);

        $count = $this->deleteOtherSessions($request);
        $logger->record($request, 'sessions.revoked_others', 'success', "Déconnexion des autres appareils ($count session(s) fermée(s)).");

        return back()->with('success', 'Vos autres sessions ont été déconnectées.');
    }

    private function deleteOtherSessions(Request $request): int
    {
        if (config('session.driver') !== 'database') {
            return 0;
        }

        return DB::table('sessions')
            ->where('user_id', $request->user()->id)
            ->where('id', '!=', $request->session()->getId())
            ->delete();
>>>>>>> 003c88ed927f3f8c192ca61fb729340b0719843c
    }
}
