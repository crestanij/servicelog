<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Vehicle extends Model
{
    use HasFactory;

    protected $fillable = [
        'created_by',
        'plate',
        'nickname',
        'make',
        'model',
        'submodel',
        'year',
        'colour',
        'vin',
        'chassis',
        'fuel_type',
        'engine_cc',
        'transmission',
        'body_style',
        'first_registered_nz_at',
        'purchased_at',
        'sold_at',
        'is_active',
        'wof_expires_at',
        'rego_expires_at',
        'ruc_enabled',
        'ruc_paid_to_km',
        'ruc_licence_number',
        'specs_json',
        'photo_path',
        'external_source',
        'external_synced_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'engine_cc' => 'integer',
            'is_active' => 'boolean',
            'ruc_enabled' => 'boolean',
            'ruc_paid_to_km' => 'integer',
            'first_registered_nz_at' => 'date:Y-m-d',
            'purchased_at' => 'date:Y-m-d',
            'sold_at' => 'date:Y-m-d',
            'wof_expires_at' => 'date:Y-m-d',
            'rego_expires_at' => 'date:Y-m-d',
            'specs_json' => 'array',
            'external_synced_at' => 'datetime',
        ];
    }

    public static function normalizePlate(string $plate): string
    {
        return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', trim($plate)) ?? '');
    }

    public function displayName(): string
    {
        if ($this->nickname) {
            return $this->nickname;
        }

        return trim(implode(' ', array_filter([
            $this->year ? (string) $this->year : null,
            $this->make,
            $this->model,
        ])));
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function serviceEvents(): HasMany
    {
        return $this->hasMany(ServiceEvent::class)->orderByDesc('serviced_at')->orderByDesc('id');
    }

    public function odometerReadings(): HasMany
    {
        return $this->hasMany(OdometerReading::class)->orderBy('recorded_at')->orderBy('odometer_km');
    }

    public function latestOdometer(): HasOne
    {
        return $this->hasOne(OdometerReading::class)->ofMany([
            'recorded_at' => 'max',
            'odometer_km' => 'max',
        ]);
    }

    public function maintenanceSchedules(): HasMany
    {
        return $this->hasMany(MaintenanceSchedule::class)->orderBy('name');
    }

    public function ingestions(): HasMany
    {
        return $this->hasMany(ServiceIngestion::class)->latest();
    }
}
