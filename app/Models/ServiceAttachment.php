<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServiceAttachment extends Model
{
    use HasFactory;

    protected $fillable = [
        'service_event_id',
        'uploaded_by',
        'category',
        'disk_path',
        'thumbnail_path',
        'original_filename',
        'mime_type',
        'size_bytes',
        'caption',
    ];

    protected function casts(): array
    {
        return [
            'size_bytes' => 'integer',
        ];
    }

    public function serviceEvent(): BelongsTo
    {
        return $this->belongsTo(ServiceEvent::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function isImage(): bool
    {
        return str_starts_with($this->mime_type, 'image/');
    }
}
