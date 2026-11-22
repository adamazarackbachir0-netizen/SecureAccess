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
