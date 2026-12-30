<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MaintenanceSchedule extends Model
{
    use HasFactory;

    protected $fillable = [
        'vehicle_id',
        'last_service_event_id',
        'name',
        'category',
        'interval_km',
        'interval_months',
        'last_completed_at',
        'last_completed_km',
        'enabled',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'interval_km' => 'integer',
            'interval_months' => 'integer',
            'last_completed_at' => 'date:Y-m-d',
            'last_completed_km' => 'integer',
            'enabled' => 'boolean',
        ];
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function lastServiceEvent(): BelongsTo
    {
        return $this->belongsTo(ServiceEvent::class, 'last_service_event_id');
    }
}
