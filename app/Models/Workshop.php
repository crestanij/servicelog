<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Workshop extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'type',
        'phone',
        'email',
        'address',
        'website',
        'notes',
    ];

    public function serviceEvents(): HasMany
    {
        return $this->hasMany(ServiceEvent::class)->orderByDesc('serviced_at');
    }
}
