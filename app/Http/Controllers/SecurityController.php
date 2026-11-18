<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\SecurityAlert;
use App\Models\SystemSetting;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SecurityController extends Controller
{
    public function logs()
    {
        $logs = ActivityLog::with('user')->latest('created_at')->paginate(25);

        return view('security.logs', compact('logs'));
    }

    public function alerts()
    {
        $alerts = SecurityAlert::with('user')->latest('detected_at')->paginate(20);

        return view('security.alerts', compact('alerts'));
    }

    public function resolve(Request $request, SecurityAlert $alert, ActivityLogger $logger)
    {
        if ($alert->status !== 'resolved') {
            $alert->update(['status' => 'resolved', 'resolved_at' => now()]);
            $logger->record($request, 'security.alert_resolved', 'success', 'Une alerte de sécurité a été traitée.', null, 'security_alert', (string) $alert->id);
        }

        return back()->with('success', 'Alerte marquée comme traitée.');
    }

    public function settings()
    {
        return view('security.settings', [
            'threshold' => (int) SystemSetting::getValue('login_attempt_threshold', (string) config('security.login_attempt_threshold', 5)),
            'window' => (int) SystemSetting::getValue('login_window_minutes', (string) config('security.login_window_minutes', 5)),
            'recipients' => SystemSetting::getValue('alert_recipients', (string) config('security.alert_recipients', '')),
        ]);
    }

    public function updateSettings(Request $request, ActivityLogger $logger)
    {
        $data = $request->validate([
            'threshold' => ['required', 'integer', 'min:2', 'max:50'],
            'window' => ['required', 'integer', 'min:1', 'max:60'],
            'recipients' => ['nullable', 'string', 'max:2000'],
        ]);
        $emails = array_values(array_filter(array_map('trim', preg_split('/[,;\r\n]+/', $data['recipients'] ?? ''))));
        validator(['emails' => $emails], ['emails' => ['array', 'max:20'], 'emails.*' => ['email', 'max:255']])->validate();

        DB::transaction(function () use ($data, $emails): void {
            SystemSetting::updateOrCreate(['key' => 'login_attempt_threshold'], ['value' => (string) $data['threshold']]);
            SystemSetting::updateOrCreate(['key' => 'login_window_minutes'], ['value' => (string) $data['window']]);
            SystemSetting::updateOrCreate(['key' => 'alert_recipients'], ['value' => implode(',', $emails)]);
        });
        $logger->record($request, 'security.settings_updated', 'success', 'Les paramètres de détection ont été modifiés.');

        return back()->with('success', 'Paramètres de sécurité enregistrés.');
    }
}
