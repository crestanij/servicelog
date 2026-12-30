<?php

namespace App\Services;

use App\Models\ServiceAttachment;
use App\Models\ServiceEvent;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AttachmentService
{
    public function storeForEvent(
        ServiceEvent $event,
        UploadedFile $file,
        string $category = 'photo',
        ?string $caption = null,
        ?int $userId = null,
    ): ServiceAttachment {
        $ext = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'bin');
        $baseName = Str::uuid()->toString();
        $dir = "servicelog/vehicles/{$event->vehicle_id}/events/{$event->id}";
        $path = $file->storeAs($dir, "{$baseName}.{$ext}", 'local');
        $mime = (string) ($file->getMimeType() ?: 'application/octet-stream');

        $thumbnailPath = null;
        if (str_starts_with($mime, 'image/')) {
            $thumbnailPath = $this->generateThumbnail($path, "{$dir}/thumbs/{$baseName}.jpg");
        }

        return $event->attachments()->create([
            'uploaded_by' => $userId,
            'category' => $category,
            'disk_path' => $path,
            'thumbnail_path' => $thumbnailPath,
            'original_filename' => $file->getClientOriginalName(),
            'mime_type' => $mime,
            'size_bytes' => (int) ($file->getSize() ?: 0),
            'caption' => $caption,
        ]);
    }

    /**
     * Copy an existing private file (e.g. from an ingestion draft) onto a ServiceEvent.
     *
     * @param  array{path:string,original_name:string,mime_type:string,size_bytes:int}  $sourceFile
     */
    public function attachExistingFile(
        ServiceEvent $event,
        array $sourceFile,
        string $category,
        ?string $caption = null,
        ?int $userId = null,
    ): ?ServiceAttachment {
        if (! Storage::disk('local')->exists($sourceFile['path'])) {
            return null;
        }

        $ext = pathinfo($sourceFile['path'], PATHINFO_EXTENSION) ?: 'jpg';
        $baseName = Str::uuid()->toString();
        $dir = "servicelog/vehicles/{$event->vehicle_id}/events/{$event->id}";
        $destPath = "{$dir}/{$baseName}.{$ext}";

        Storage::disk('local')->copy($sourceFile['path'], $destPath);

        $thumbnailPath = null;
        if (str_starts_with($sourceFile['mime_type'], 'image/')) {
            $thumbnailPath = $this->generateThumbnail($destPath, "{$dir}/thumbs/{$baseName}.jpg");
        }

        return $event->attachments()->create([
            'uploaded_by' => $userId,
            'category' => $category,
            'disk_path' => $destPath,
            'thumbnail_path' => $thumbnailPath,
            'original_filename' => $sourceFile['original_name'],
            'mime_type' => $sourceFile['mime_type'],
            'size_bytes' => $sourceFile['size_bytes'],
            'caption' => $caption,
        ]);
    }

    public function delete(ServiceAttachment $attachment): void
    {
        if (Storage::disk('local')->exists($attachment->disk_path)) {
            Storage::disk('local')->delete($attachment->disk_path);
        }
        if ($attachment->thumbnail_path && Storage::disk('local')->exists($attachment->thumbnail_path)) {
            Storage::disk('local')->delete($attachment->thumbnail_path);
        }

        $attachment->delete();
    }

    private function generateThumbnail(string $sourceDiskPath, string $thumbDiskPath, int $maxEdge = 480): ?string
    {
        if (! extension_loaded('gd')) {
            return null;
        }

        $fullSource = Storage::disk('local')->path($sourceDiskPath);
        $bytes = @file_get_contents($fullSource);
        if (! is_string($bytes) || $bytes === '') {
            return null;
        }

        $src = @imagecreatefromstring($bytes);
        if ($src === false) {
            return null;
        }

        $width = imagesx($src);
        $height = imagesy($src);
        if ($width <= 0 || $height <= 0) {
            return null;
        }

        $scale = min(1.0, $maxEdge / max($width, $height));
        $newWidth = max(1, (int) round($width * $scale));
        $newHeight = max(1, (int) round($height * $scale));

        $dst = imagecreatetruecolor($newWidth, $newHeight);
        $white = imagecolorallocate($dst, 255, 255, 255);
        imagefilledrectangle($dst, 0, 0, $newWidth, $newHeight, $white);
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

        ob_start();
        imagejpeg($dst, null, 82);
        $jpegBytes = ob_get_clean();

        if (! is_string($jpegBytes) || $jpegBytes === '') {
            return null;
        }

        Storage::disk('local')->put($thumbDiskPath, $jpegBytes);

        return $thumbDiskPath;
    }
}
