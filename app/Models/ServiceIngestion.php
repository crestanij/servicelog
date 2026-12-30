<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServiceIngestion extends Model
{
    use HasFactory;

    protected $fillable = [
        'vehicle_id',
        'created_by',
        'committed_service_event_id',
        'source_type',
        'status',
        'ai_driver',
        'source_files_json',
        'extracted_payload_json',
        'confidence_level',
        'error_message',
    ];

    protected function casts(): array
    {
        return [
            'source_files_json' => 'array',
            'extracted_payload_json' => 'array',
        ];
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function committedEvent(): BelongsTo
    {
        return $this->belongsTo(ServiceEvent::class, 'committed_service_event_id');
    }
}
