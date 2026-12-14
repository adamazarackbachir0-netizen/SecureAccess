<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActivityLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'action',
        'description',
        'ip_address',
        'user_agent',
        'accepted_language',
        'user_fingerprint',
        'resource_type',
        'resource_id',
        'result',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
            'user_fingerprint' => 'array',
        ];
    }

    public function browserName(): string
    {
        $userAgent = (string) $this->user_agent;
        $browsers = [
            'Edge' => '/Edg(?:e|A|iOS)?\//i',
            'Opera' => '/(?:OPR|Opera)\//i',
            'Firefox' => '/(?:Firefox|FxiOS)\//i',
            'Chrome' => '/(?:Chrome|CriOS)\//i',
            'Safari' => '/Safari\//i',
        ];

        foreach ($browsers as $browser => $pattern) {
            if (preg_match($pattern, $userAgent) === 1) {
                return $browser;
            }
        }

        return $userAgent === '' ? 'Inconnu' : 'Autre navigateur';
    }

    public function operatingSystemName(): string
    {
        $userAgent = (string) $this->user_agent;
        $systems = [
            'Windows' => '/Windows NT/i',
            'Android' => '/Android/i',
            'iOS' => '/(?:iPhone|iPad|iPod)/i',
            'macOS' => '/Mac OS X/i',
            'Linux' => '/Linux/i',
        ];

        foreach ($systems as $system => $pattern) {
            if (preg_match($pattern, $userAgent) === 1) {
                return $system;
            }
        }

        return $userAgent === '' ? 'Inconnu' : 'Autre système';
    }

    public function deviceProfile(): array
    {
        $fingerprint = $this->user_fingerprint ?? [];

        return [
            'browser' => $this->browserName(),
            'operating_system' => $this->operatingSystemName(),
            'screen' => isset($fingerprint['screen_width'], $fingerprint['screen_height'])
                ? $fingerprint['screen_width'].'x'.$fingerprint['screen_height']
                : null,
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
