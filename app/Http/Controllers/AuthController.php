<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\SecurityAlertService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class AuthController extends Controller
{
    public function __construct(
        private readonly ActivityLogger $activityLogger,
        private readonly SecurityAlertService $securityAlerts,
    ) {}

    public function showLogin()
    {
        return view()->file(base_path('routes/login/login.blade.php'));
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);
        $email = Str::lower(trim($credentials['email']));
        $key = hash('sha256', $email.'|'.$request->ip());
        $lockoutKey = $key.':lockout';
        $fingerprint = hash_hmac('sha256', $email, (string) config('app.key'));

        $attemptThreshold = max(3, (int) SystemSetting::getValue(
            'login_attempt_threshold',
            (string) config('security.login_attempt_threshold', 3)
        ));
        if (RateLimiter::tooManyAttempts($lockoutKey, 1)) {
            $user = User::where('email', $email)->first();
            $this->activityLogger->record(
                $request,
                'auth.login_throttled',
                'denied',
                'Une tentative de connexion a été limitée.',
                null,
                'login_attempt',
                $fingerprint
            );
            $this->securityAlerts->loginFailures($request, $user, $fingerprint);

            throw ValidationException::withMessages([
                'email' => $this->loginLockoutMessage($lockoutKey),
            ]);
        }

        if (Auth::attempt([
            'email' => $email,
            'password' => $credentials['password'],
            'is_active' => true,
        ])) {
            RateLimiter::clear($key);
            RateLimiter::clear($lockoutKey);
            $request->session()->regenerate();
            $user = $request->user();
            $user->forceFill(['last_login_at' => now()])->save();
            $this->activityLogger->record($request, 'auth.login_succeeded', 'success', 'Connexion réussie.', $user);

            if ($user->hasPermission('dashboard.view')) {
                return redirect()->route('secure.dashboard');
            }

            return redirect()->route('home');
        }

        $windowMinutes = max(1, (int) SystemSetting::getValue(
            'login_window_minutes',
            (string) config('security.login_window_minutes', 5)
        ));
        RateLimiter::hit($key, $windowMinutes * 60);
        $user = User::where('email', $email)->first();
        $this->activityLogger->record(
            $request,
            'auth.login_failed',
            'denied',
            'Échec de connexion : identifiants invalides ou compte inactif.',
            $user,
            'login_attempt',
            $fingerprint
        );
        $this->securityAlerts->loginFailures($request, $user, $fingerprint);

        if (RateLimiter::tooManyAttempts($key, $attemptThreshold)) {
            RateLimiter::clear($key);
            RateLimiter::hit(
                $lockoutKey,
                max(1, (int) config('security.login_lockout_minutes', 15)) * 60
            );
        }

        throw ValidationException::withMessages([
            'email' => RateLimiter::tooManyAttempts($lockoutKey, 1)
                ? $this->loginLockoutMessage($lockoutKey)
                : 'Email, mot de passe ou statut du compte incorrect.',
        ]);
    }

    private function loginLockoutMessage(string $key): string
    {
        $minutes = max(1, (int) ceil(RateLimiter::availableIn($key) / 60));

        return "Trop d’échecs depuis cette connexion. Réessayez dans $minutes minute(s).";
    }

    public function showRegister()
    {
        return view()->file(base_path('routes/register/register.blade.php'));
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
        ]);

        if (! Role::where('name', 'employee')->exists()) {
            app(RolePermissionSeeder::class)->run();
        }
        $employeeRole = Role::where('name', 'employee')->firstOrFail();
        $user = DB::transaction(function () use ($data, $employeeRole) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
                'is_active' => true,
            ]);
            $user->roles()->sync([$employeeRole->id]);

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();
        $this->activityLogger->record($request, 'users.created', 'success', 'Création du compte Employé par inscription.', $user, 'user', (string) $user->id);

        return redirect()->route('secure.dashboard');
    }

    public function logout(Request $request)
    {
        $this->activityLogger->record($request, 'auth.logout', 'success', 'Déconnexion réussie.');
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    public function showForgotPassword()
    {
        return view('auth.forgot-password');
    }

    public function sendResetLink(Request $request)
    {
        $data = $request->validate(['email' => ['required', 'email']]);
        try {
            Password::sendResetLink($data);
        } catch (TransportExceptionInterface $exception) {
            Log::error('Envoi du lien de réinitialisation impossible.', [
                'exception' => $exception->getMessage(),
            ]);
        }

        return back()->with('success', 'Si un compte est associé à cette adresse, un lien de réinitialisation sera envoyé.');
    }

    public function showResetPassword(Request $request, string $token)
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => $request->query('email'),
        ]);
    }

    public function resetPassword(Request $request, ActivityLogger $logger)
    {
        $data = $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
        ]);

        $status = Password::reset($data, function (User $user, string $password): void {
            $user->forceFill([
                'password' => Hash::make($password),
                'remember_token' => Str::random(60),
            ])->save();
            $user->tokens()->delete();
            DB::table('sessions')->where('user_id', $user->id)->delete();
        });

        if ($status !== Password::PASSWORD_RESET) {
            return back()->withErrors(['email' => 'Le lien est invalide ou a expiré.']);
        }

        $user = User::where('email', $data['email'])->first();
        $logger->record($request, 'auth.password_reset', 'success', 'Le mot de passe du compte a été réinitialisé.', $user);

        return redirect()->route('login')->with('success', 'Mot de passe réinitialisé. Vous pouvez vous connecter.');
    }
}
