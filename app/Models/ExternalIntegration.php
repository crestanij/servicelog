<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExternalIntegration extends Model
{
    protected $fillable = [
        'provider',
        'auth_mode',
        'mcp_url',
        'client_id',
        'client_secret',
        'api_key',
        'access_token',
        'refresh_token',
        'token_expires_at',
        'settings_json',
        'connected_by',
        'connected_at',
        'last_tested_at',
        'last_error',
    ];

    protected $hidden = [
        'client_secret',
        'api_key',
        'access_token',
        'refresh_token',
    ];

    protected function casts(): array
    {
        return [
            'client_secret' => 'encrypted',
            'api_key' => 'encrypted',
            'access_token' => 'encrypted',
            'refresh_token' => 'encrypted',
            'token_expires_at' => 'datetime',
            'settings_json' => 'array',
            'connected_at' => 'datetime',
            'last_tested_at' => 'datetime',
        ];
    }

    public function connector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'connected_by');
    }

    public static function carJamMcp(): self
    {
        return self::query()->firstOrCreate(
            ['provider' => 'carjam_mcp'],
            [
                'auth_mode' => 'none',
                'mcp_url' => (string) config('services.plate_lookup.mcp_url', 'https://www.carjam.co.nz/mcp/'),
                'settings_json' => [
                    'scraper_fallback_enabled' => (bool) config('services.plate_lookup.auto_fetch', true),
                ],
            ],
        );
    }
}
