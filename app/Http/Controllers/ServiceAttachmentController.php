<?php

namespace App\Http\Controllers;

use App\Models\ServiceAttachment;
use App\Models\ServiceEvent;
use App\Services\AttachmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ServiceAttachmentController extends Controller
{
    public function __construct(
        private readonly AttachmentService $attachments,
    ) {}

    public function store(Request $request, ServiceEvent $serviceEvent): RedirectResponse
    {
        $validated = $request->validate([
            'files' => ['required', 'array', 'min:1', 'max:12'],
            'files.*' => ['file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:20480'],
            'category' => ['required', 'string', Rule::in(['invoice', 'logbook_page', 'workshop_note', 'photo', 'receipt'])],
            'caption' => ['nullable', 'string', 'max:255'],
        ]);

        foreach ((array) $request->file('files') as $file) {
            $this->attachments->storeForEvent(
                event: $serviceEvent,
                file: $file,
                category: $validated['category'],
                caption: $validated['caption'] ?? null,
                userId: $request->user()?->id,
            );
        }

        return back()->with('success', 'Attachment(s) uploaded.');
    }

    public function show(ServiceAttachment $attachment): BinaryFileResponse
    {
        abort_unless(Storage::disk('local')->exists($attachment->disk_path), 404);

        return response()->file(Storage::disk('local')->path($attachment->disk_path), [
            'Content-Type' => $attachment->mime_type,
            'Content-Disposition' => 'inline; filename="'.addslashes($attachment->original_filename).'"',
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }

    public function thumbnail(ServiceAttachment $attachment): BinaryFileResponse
    {
        $path = $attachment->thumbnail_path && Storage::disk('local')->exists($attachment->thumbnail_path)
            ? $attachment->thumbnail_path
            : $attachment->disk_path;

        abort_unless(Storage::disk('local')->exists($path), 404);

        return response()->file(Storage::disk('local')->path($path), [
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }

    public function destroy(ServiceAttachment $attachment): RedirectResponse
    {
        $this->attachments->delete($attachment);

        return back()->with('success', 'Attachment deleted.');
    }
}
