<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ServiceEvent extends Model
{
    use HasFactory;

    protected $fillable = [
        'vehicle_id',
        'workshop_id',
        'created_by',
        'serviced_at',
        'odometer_km',
        'title',
        'category',
        'performed_by',
        'invoice_number',
        'labour_cost',
        'parts_cost',
        'total_cost',
        'gst_included',
        'summary',
        'recommendations',
        'recommendations_resolved',
    ];

    protected function casts(): array
    {
        return [
            'serviced_at' => 'date:Y-m-d',
            'odometer_km' => 'integer',
            'labour_cost' => 'decimal:2',
            'parts_cost' => 'decimal:2',
            'total_cost' => 'decimal:2',
            'gst_included' => 'boolean',
            'recommendations_resolved' => 'boolean',
        ];
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function workshop(): BelongsTo
    {
        return $this->belongsTo(Workshop::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(ServiceItem::class)->orderBy('id');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(ServiceAttachment::class)->orderBy('id');
    }

    public function odometerReading(): HasOne
    {
        return $this->hasOne(OdometerReading::class);
    }
}
