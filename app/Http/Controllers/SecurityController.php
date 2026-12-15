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
    public function logs(Request $request)
    {
        $filters = $request->validate([
            'action' => ['nullable', 'string', 'max:120'],
            'result' => ['nullable', 'in:success,denied'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $logs = ActivityLog::with('user')
            ->when($filters['action'] ?? null, fn ($query, $action) =>
                $query->where('action', 'like', '%'.$action.'%')
            )
            ->when($filters['result'] ?? null, fn ($query, $result) =>
                $query->where('result', $result)
            )
            ->when($filters['from'] ?? null, fn ($query, $from) =>
                $query->whereDate('created_at', '>=', $from)
            )
            ->when($filters['to'] ?? null, fn ($query, $to) =>
                $query->whereDate('created_at', '<=', $to)
            )
            ->latest('created_at')
            ->paginate(25)
            ->withQueryString();

        return view('security.logs', [
            'logs' => $logs,
            'filters' => $filters,
        ]);
    }

    public function alerts(Request $request)
    {
        $filters = $request->validate([
            'status' => ['nullable', 'in:open,resolved'],
            'severity' => ['nullable', 'in:low,medium,high,critical'],
        ]);

        $alerts = SecurityAlert::with('user')
            ->when($filters['status'] ?? null, fn ($query, $status) =>
                $query->where('status', $status)
            )
            ->when($filters['severity'] ?? null, fn ($query, $severity) =>
                $query->where('severity', $severity)
            )
            ->latest('detected_at')
            ->paginate(20)
            ->withQueryString();

        return view('security.alerts', [
            'alerts' => $alerts,
            'filters' => $filters,
        ]);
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
            'threshold' => (int) SystemSetting::getValue('login_attempt_threshold', (string) config('security.login_attempt_threshold', 3)),
            'window' => (int) SystemSetting::getValue('login_window_minutes', (string) config('security.login_window_minutes', 5)),
            'recipients' => SystemSetting::getValue('alert_recipients', (string) config('security.alert_recipients', '')),
        ]);
    }

    public function updateSettings(Request $request, ActivityLogger $logger)
    {
        $data = $request->validate([
            'threshold' => ['required', 'integer', 'min:3', 'max:50'],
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
