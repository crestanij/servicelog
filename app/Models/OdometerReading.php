<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OdometerReading extends Model
{
    use HasFactory;

    protected $fillable = [
        'vehicle_id',
        'service_event_id',
        'created_by',
        'recorded_at',
        'odometer_km',
        'source',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'recorded_at' => 'date:Y-m-d',
            'odometer_km' => 'integer',
        ];
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function serviceEvent(): BelongsTo
    {
        return $this->belongsTo(ServiceEvent::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
