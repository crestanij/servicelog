<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServiceItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'service_event_id',
        'item_type',
        'category',
        'name',
        'brand',
        'part_number',
        'specification',
        'quantity',
        'unit',
        'unit_cost',
        'total_cost',
        'warranty_months',
        'warranty_km',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:2',
            'unit_cost' => 'decimal:2',
            'total_cost' => 'decimal:2',
            'warranty_months' => 'integer',
            'warranty_km' => 'integer',
        ];
    }

    public function serviceEvent(): BelongsTo
    {
        return $this->belongsTo(ServiceEvent::class);
    }
}
