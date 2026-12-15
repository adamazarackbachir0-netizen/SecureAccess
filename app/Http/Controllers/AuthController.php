<?php

namespace App\Http\Controllers;

use App\Models\SystemSetting;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\SecurityAlertService;
<<<<<<< HEAD
use Illuminate\Http\JsonResponse;
=======
>>>>>>> 003c88ed927f3f8c192ca61fb729340b0719843c
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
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
        return view('auth.login');
    }

    public function captureLoginUserFingerprint(Request $request): JsonResponse
    {
        $fingerprint = $request->validate([
            'screen_width' => ['nullable', 'integer', 'min:1', 'max:16384'],
            'screen_height' => ['nullable', 'integer', 'min:1', 'max:16384'],
            'timezone' => ['nullable', 'string', 'max:64'],
            'hardware_concurrency' => ['nullable', 'integer', 'min:1', 'max:256'],
            'battery_level' => ['nullable', 'numeric', 'min:0', 'max:1'],
        ]);

        if (isset($fingerprint['timezone']) && ! in_array($fingerprint['timezone'], timezone_identifiers_list(), true)) {
            throw ValidationException::withMessages([
                'timezone' => 'Le fuseau horaire transmis est invalide.',
            ]);
        }

        $request->session()->put('login_user_fingerprint', array_filter(
            $fingerprint,
            static fn ($value) => $value !== null
        ));

        return response()->json(['captured' => true]);
    }

    public function login(Request $request)
    {
        $userFingerprint = $request->session()->pull('login_user_fingerprint');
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
                $fingerprint,
                $userFingerprint
            );
            $this->securityAlerts->loginFailures($request, $user, $fingerprint);

            throw ValidationException::withMessages([
                'email' => $this->loginLockoutMessage($lockoutKey),
            ]);
        }

        $authenticated = Auth::attempt([
            'email' => $email,
            'password' => $credentials['password'],
            'is_active' => true,
        ]);
        if ($authenticated && ! $request->user()->roles()->exists()) {
            Auth::logout();
            $authenticated = false;
        }

        if ($authenticated) {
            RateLimiter::clear($key);
            RateLimiter::clear($lockoutKey);
            $request->session()->regenerate();
            $user = $request->user();
            $user->forceFill(['last_login_at' => now()])->save();
            $activity = $this->activityLogger->record(
                $request,
                'auth.login_succeeded',
                'success',
                'Connexion réussie.',
                $user,
                userFingerprint: $userFingerprint
            );
            $this->securityAlerts->newLoginEnvironment($user, $activity);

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
            $fingerprint,
            $userFingerprint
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
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'confirmed', PasswordRule::defaults()],
        ]);

<<<<<<< HEAD
        $user = DB::transaction(function () use ($data) {
            return User::create([
=======
        // Les rôles doivent être créés par « php artisan db:seed », jamais pendant une requête.
        $employeeRole = Role::where('name', 'employee')->first();
        abort_if(
            $employeeRole === null,
            503,
            'Application non initialisée : exécutez « php artisan db:seed ».'
        );
        $user = DB::transaction(function () use ($data, $employeeRole) {
            $user = User::create([
>>>>>>> 003c88ed927f3f8c192ca61fb729340b0719843c
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
                'is_active' => false,
            ]);
        });

        $this->activityLogger->record($request, 'users.created', 'success', 'Création d’un compte en attente d’attribution de rôle et d’activation.', $user, 'user', (string) $user->id);

        return redirect()->route('login')->with('success', 'Votre compte est en attente d’attribution d’un rôle et d’activation par un administrateur.');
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
            'password' => ['required', 'string', 'confirmed', PasswordRule::defaults()],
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
