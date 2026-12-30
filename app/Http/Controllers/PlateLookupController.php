<?php

namespace App\Http\Controllers;

use App\Services\PlateLookup\VehicleLookupService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PlateLookupController extends Controller
{
    public function __construct(
        private readonly VehicleLookupService $lookup,
    ) {}

    public function lookup(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'plate' => ['required', 'string', 'max:16'],
        ]);

        return response()->json(
            $this->lookup->lookupByPlate($validated['plate'])
        );
    }

    public function parseText(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'text' => ['required', 'string', 'max:100000'],
            'plate' => ['nullable', 'string', 'max:16'],
        ]);

        return response()->json(
            $this->lookup->parsePastedText($validated['text'], $validated['plate'] ?? null)
        );
    }

    public function parseImage(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'image' => ['required', 'image', 'max:15360'],
            'plate' => ['nullable', 'string', 'max:16'],
        ]);

        return response()->json(
            $this->lookup->parseUploadedImage($request->file('image'), $validated['plate'] ?? null)
        );
    }
}
