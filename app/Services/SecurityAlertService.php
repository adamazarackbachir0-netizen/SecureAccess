<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\SecurityAlert;
use App\Models\SystemSetting;
use App\Models\User;
use App\Notifications\SecurityAlertNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class SecurityAlertService
{
    public function loginFailures(Request $request, ?User $user, string $fingerprint): void
    {
        $threshold = max(3, (int) SystemSetting::getValue(
            'login_attempt_threshold',
            (string) config('security.login_attempt_threshold', 3)
        ));
        $window = max(1, (int) SystemSetting::getValue(
            'login_window_minutes',
            (string) config('security.login_window_minutes', 5)
        ));
        $since = now()->subMinutes($window);

        $attempts = ActivityLog::query()
            ->where('action', 'auth.login_failed')
            ->where('resource_type', 'login_attempt')
            ->where('resource_id', $fingerprint)
            ->where('created_at', '>=', $since)
            ->count();

        if ($attempts < $threshold) {
            return;
        }

        $alert = SecurityAlert::firstOrNew(['fingerprint' => $fingerprint]);
        $shouldNotify = ! $alert->exists
            || $alert->status !== 'open'
            || $alert->detected_at->lt($since);
        if (! $shouldNotify) {
            return;
        }

        $alert->fill([
            'user_id' => $user?->id,
            'type' => 'repeated_login_failures',
            'description' => "Au moins $threshold échecs de connexion ont été détectés pour un compte en $window minutes.",
            'severity' => 'high',
            'status' => 'open',
            'detected_at' => now(),
            'resolved_at' => null,
        ])->save();

        $this->notifyRecipients($alert);
    }

    public function newLoginEnvironment(User $user, ActivityLog $activity): void
    {
        $history = ActivityLog::query()
            ->where('user_id', $user->id)
            ->where('action', 'auth.login_succeeded')
            ->whereKeyNot($activity->id)
            ->latest('created_at')
            ->limit(30)
            ->get();

        if ($history->isEmpty()) {
            return;
        }

        $newIp = ! $history->pluck('ip_address')->contains($activity->ip_address);
        $profileHistory = $history->filter(
            fn (ActivityLog $log) => filled($log->user_agent) || filled($log->user_fingerprint)
        );
        $profile = json_encode($activity->deviceProfile());
        $newDeviceProfile = $profileHistory->isNotEmpty()
            && ! $profileHistory->contains(fn (ActivityLog $log) => json_encode($log->deviceProfile()) === $profile);

        if (! $newIp && ! $newDeviceProfile) {
            return;
        }

        $signals = array_filter([
            $newIp ? 'une nouvelle adresse IP ('.$activity->ip_address.')' : null,
            $newDeviceProfile ? 'un nouvel environnement navigateur, système ou écran' : null,
        ]);
        $fingerprint = hash_hmac(
            'sha256',
            'login_anomaly|'.$user->id.'|'.$activity->ip_address.'|'.$profile,
            (string) config('app.key')
        );
        $alert = SecurityAlert::firstOrNew(['fingerprint' => $fingerprint]);
        $shouldNotify = ! $alert->exists || $alert->status !== 'open';

        $alert->fill([
            'user_id' => $user->id,
            'type' => 'unusual_login_environment',
            'description' => 'Connexion détectée depuis '.implode(' et ', $signals).'.',
            'severity' => $newIp && $newDeviceProfile ? 'high' : 'medium',
            'status' => 'open',
            'detected_at' => now(),
            'resolved_at' => null,
        ])->save();

        if ($shouldNotify) {
            $this->notifyRecipients($alert);
        }
    }

    private function notifyRecipients(SecurityAlert $alert): void
    {
        $recipientValue = SystemSetting::getValue('alert_recipients', (string) config('security.alert_recipients', ''));
        $recipients = array_unique(array_filter(array_map('trim', explode(',', $recipientValue))));
        if ($recipients === []) {
            return;
        }

        try {
            foreach ($recipients as $recipient) {
                if (filter_var($recipient, FILTER_VALIDATE_EMAIL) === false) {
                    Log::error('Un destinataire d’alerte de sécurité n’a pas une adresse e-mail valide.');

                    continue;
                }
                Notification::route('mail', $recipient)->notify(new SecurityAlertNotification($alert));
            }
        } catch (TransportExceptionInterface $exception) {
            Log::error('Envoi de la notification de sécurité impossible.', [
                'alert_id' => $alert->id,
                'exception' => $exception->getMessage(),
            ]);
        }
    }
}
