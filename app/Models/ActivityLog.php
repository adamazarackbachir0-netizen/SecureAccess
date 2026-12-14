<?php

namespace App\Models;

use App\Support\UiLabels;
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
        return UiLabels::browserName($this->user_agent);
    }

    public function operatingSystemName(): string
    {
        return UiLabels::operatingSystemName($this->user_agent);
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
