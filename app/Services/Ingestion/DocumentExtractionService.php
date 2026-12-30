<?php

namespace App\Services\Ingestion;

use Illuminate\Support\Facades\Http;

class DocumentExtractionService
{
    public function driver(): string
    {
        return (string) config('services.ai_vision.driver', 'gemini');
    }

    public function isConfigured(): bool
    {
        return match ($this->driver()) {
            'gemini' => filled(config('services.ai_vision.gemini.api_key')),
            'openai' => filled(config('services.ai_vision.openai.api_key')),
            'anthropic' => filled(config('services.ai_vision.anthropic.api_key')),
            'ollama' => filled(config('services.ai_vision.ollama.base_url')),
            default => false,
        };
    }

    /**
     * Extract one or more service event drafts from uploaded invoice/logbook images or PDFs.
     *
     * @param  list<array{bytes:string,mime_type:string,filename:string}>  $files
     * @param  list<array{id:int,plate:string,name:string}>  $knownVehicles
     * @return array<string, mixed>
     */
    public function extractServiceEntries(array $files, string $sourceType, array $knownVehicles = []): array
    {
        $vehicleHint = $knownVehicles !== []
            ? 'Known household vehicles: '.json_encode($knownVehicles)
            : 'No known vehicles provided.';

        $prompt = <<<PROMPT
You are an automotive service record extraction assistant for New Zealand vehicle owners.
Analyze the attached {$sourceType} image(s)/document(s) — which may be a printed commercial NZ garage invoice (15% GST, DD/MM/YYYY dates) OR handwritten entries in a vehicle service logbook.

{$vehicleHint}

Return ONLY valid JSON (no markdown fences) matching this exact structure:
{
  "confidence_level": "high" | "medium" | "low",
  "detected_plate": "ABC123 or null",
  "entries": [
    {
      "serviced_at": "YYYY-MM-DD or null",
      "odometer_km": 123456,
      "title": "Concise service title e.g. 100,000km Oil & Filter Service",
      "category": "routine_service" | "repair" | "wof_cof" | "tyres" | "brakes" | "battery" | "diagnostics" | "body_glass" | "compliance" | "other",
      "workshop_name": "Garage name or DIY or null",
      "performed_by": "Technician or workshop contact or null",
      "invoice_number": "Invoice/Job number or null",
      "labour_cost": 150.00,
      "parts_cost": 120.50,
      "total_cost": 270.50,
      "gst_included": true,
      "summary": "Clear summary of work completed",
      "recommendations": "Any mechanic advisories or next-service notes, or null",
      "low_confidence_fields": ["field_name_if_unclear"],
      "items": [
        {
          "item_type": "part" | "consumable" | "labour" | "fee",
          "category": "engine_oil" | "oil_filter" | "air_filter" | "cabin_filter" | "brake_pads" | "tyre" | "coolant" | "spark_plugs" | "battery" | "wof" | "other",
          "name": "Item description",
          "brand": "Brand or null",
          "part_number": "SKU/part code or null",
          "specification": "e.g. 5W-30 Full Synthetic or null",
          "quantity": 1,
          "unit": "L" | "each" | "set" | "hrs" | null,
          "unit_cost": 25.00,
          "total_cost": 25.00
        }
      ]
    }
  ]
}

Rules:
- If the image is a handwritten logbook page containing multiple dated entries, include every legible entry in the "entries" array.
- Convert NZ dates (DD/MM/YYYY) to ISO YYYY-MM-DD.
- Strip commas and "km" from odometer_km so it is an integer or null.
- Never fabricate numbers; set unclear fields to null and list them in low_confidence_fields.
PROMPT;

        $rawJson = $this->callProvider($prompt, $files);
        $decoded = $this->decodeJsonObject($rawJson);

        if (! is_array($decoded) || ! is_array($decoded['entries'] ?? null)) {
            throw new \RuntimeException('AI vision response did not contain a valid entries payload.');
        }

        return $decoded;
    }

    /**
     * Extract NZ vehicle metadata + optional odometer history from a CarJam/RightCar screenshot or windscreen label photo.
     *
     * @return array<string, mixed>|null
     */
    public function extractVehicleFromImage(string $bytes, string $mimeType, ?string $hintPlate = null): ?array
    {
        $prompt = $this->vehicleExtractionPrompt($hintPlate);

        try {
            $raw = $this->callProvider($prompt, [
                ['bytes' => $bytes, 'mime_type' => $mimeType, 'filename' => 'vehicle.jpg'],
            ]);

            return $this->decodeJsonObject($raw);
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Extract NZ vehicle metadata + odometer history from arbitrary pasted text using AI fallback.
     *
     * @return array<string, mixed>|null
     */
    public function extractVehicleFromText(string $text, ?string $hintPlate = null): ?array
    {
        $prompt = $this->vehicleExtractionPrompt($hintPlate)."\n\nSOURCE TEXT:\n".mb_substr($text, 0, 14000);

        try {
            $raw = $this->callProvider($prompt, []);

            return $this->decodeJsonObject($raw);
        } catch (\Throwable) {
            return null;
        }
    }

    private function vehicleExtractionPrompt(?string $hintPlate): string
    {
        $plateLine = $hintPlate ? "Expected NZ Plate hint: {$hintPlate}" : 'Detect the NZ Plate if visible.';

        return <<<PROMPT
Extract New Zealand vehicle information and any historical odometer readings from this CarJam screenshot, RightCar page, or NZ windscreen Rego/WOF/RUC label.
{$plateLine}

Return ONLY valid JSON (no markdown fences):
{
  "vehicle": {
    "plate": "ABC123",
    "make": "Toyota",
    "model": "Corolla",
    "submodel": "GX or null",
    "year": 2018,
    "colour": "Silver or null",
    "vin": "VIN or null",
    "chassis": "Chassis or null",
    "fuel_type": "petrol" | "diesel" | "hybrid" | "phev" | "ev" | "lpg" | "other",
    "engine_cc": 1800,
    "transmission": "Automatic or null",
    "body_style": "Hatchback or null",
    "first_registered_nz_at": "YYYY-MM-DD or null",
    "wof_expires_at": "YYYY-MM-DD or null",
    "rego_expires_at": "YYYY-MM-DD or null",
    "ruc_enabled": false,
    "ruc_paid_to_km": null
  },
  "odometer_history": [
    { "date": "YYYY-MM-DD", "km": 84210, "source": "carjam_import", "notes": "WOF inspection" }
  ]
}
PROMPT;
    }

    /**
     * @param  list<array{bytes:string,mime_type:string,filename:string}>  $files
     */
    private function callProvider(string $prompt, array $files): string
    {
        return match ($this->driver()) {
            'gemini' => $this->callGemini($prompt, $files),
            'openai' => $this->callOpenAi($prompt, $files),
            'anthropic' => $this->callAnthropic($prompt, $files),
            'ollama' => $this->callOllama($prompt, $files),
            default => throw new \RuntimeException("Unsupported AI vision driver [{$this->driver()}]."),
        };
    }

    /**
     * @param  list<array{bytes:string,mime_type:string,filename:string}>  $files
     */
    private function callGemini(string $prompt, array $files): string
    {
        $apiKey = (string) config('services.ai_vision.gemini.api_key');
        $model = (string) config('services.ai_vision.gemini.model', 'gemini-2.5-flash');
        $baseUrl = rtrim((string) config('services.ai_vision.gemini.base_url', 'https://generativelanguage.googleapis.com/v1beta'), '/');

        if ($apiKey === '') {
            throw new \RuntimeException('GEMINI_API_KEY is not configured.');
        }

        $parts = [['text' => $prompt]];
        foreach ($files as $file) {
            $parts[] = [
                'inline_data' => [
                    'mime_type' => $file['mime_type'],
                    'data' => base64_encode($file['bytes']),
                ],
            ];
        }

        $response = Http::timeout(90)
            ->post("{$baseUrl}/models/{$model}:generateContent?key={$apiKey}", [
                'contents' => [['parts' => $parts]],
                'generationConfig' => [
                    'temperature' => 0.1,
                    'responseMimeType' => 'application/json',
                ],
            ]);

        if (! $response->successful()) {
            throw new \RuntimeException('Gemini API error: '.$response->status().' '.$response->body());
        }

        return (string) data_get($response->json(), 'candidates.0.content.parts.0.text', '');
    }

    /**
     * @param  list<array{bytes:string,mime_type:string,filename:string}>  $files
     */
    private function callOpenAi(string $prompt, array $files): string
    {
        $apiKey = (string) config('services.ai_vision.openai.api_key');
        $model = (string) config('services.ai_vision.openai.model', 'gpt-4.1-mini');
        $baseUrl = rtrim((string) config('services.ai_vision.openai.base_url', 'https://api.openai.com/v1'), '/');

        if ($apiKey === '') {
            throw new \RuntimeException('OPENAI_API_KEY is not configured.');
        }

        $content = [['type' => 'text', 'text' => $prompt]];
        foreach ($files as $file) {
            $b64 = base64_encode($file['bytes']);
            $content[] = [
                'type' => 'image_url',
                'image_url' => [
                    'url' => "data:{$file['mime_type']};base64,{$b64}",
                ],
            ];
        }

        $response = Http::timeout(90)
            ->withToken($apiKey)
            ->post("{$baseUrl}/chat/completions", [
                'model' => $model,
                'temperature' => 0.1,
                'response_format' => ['type' => 'json_object'],
                'messages' => [['role' => 'user', 'content' => $content]],
            ]);

        if (! $response->successful()) {
            throw new \RuntimeException('OpenAI API error: '.$response->status().' '.$response->body());
        }

        return (string) data_get($response->json(), 'choices.0.message.content', '');
    }

    /**
     * @param  list<array{bytes:string,mime_type:string,filename:string}>  $files
     */
    private function callAnthropic(string $prompt, array $files): string
    {
        $apiKey = (string) config('services.ai_vision.anthropic.api_key');
        $model = (string) config('services.ai_vision.anthropic.model', 'claude-sonnet-4-5');
        $baseUrl = rtrim((string) config('services.ai_vision.anthropic.base_url', 'https://api.anthropic.com/v1'), '/');

        if ($apiKey === '') {
            throw new \RuntimeException('ANTHROPIC_API_KEY is not configured.');
        }

        $content = [];
        foreach ($files as $file) {
            $content[] = [
                'type' => $file['mime_type'] === 'application/pdf' ? 'document' : 'image',
                'source' => [
                    'type' => 'base64',
                    'media_type' => $file['mime_type'],
                    'data' => base64_encode($file['bytes']),
                ],
            ];
        }
        $content[] = ['type' => 'text', 'text' => $prompt];

        $response = Http::timeout(90)
            ->withHeaders([
                'x-api-key' => $apiKey,
                'anthropic-version' => '2023-06-01',
            ])
            ->post("{$baseUrl}/messages", [
                'model' => $model,
                'max_tokens' => 4096,
                'temperature' => 0.1,
                'messages' => [['role' => 'user', 'content' => $content]],
            ]);

        if (! $response->successful()) {
            throw new \RuntimeException('Anthropic API error: '.$response->status().' '.$response->body());
        }

        return (string) data_get($response->json(), 'content.0.text', '');
    }

    /**
     * @param  list<array{bytes:string,mime_type:string,filename:string}>  $files
     */
    private function callOllama(string $prompt, array $files): string
    {
        $baseUrl = rtrim((string) config('services.ai_vision.ollama.base_url', 'http://127.0.0.1:11434'), '/');
        $model = (string) config('services.ai_vision.ollama.model', 'llama3.2-vision');

        $images = array_map(fn ($f) => base64_encode($f['bytes']), $files);

        $response = Http::timeout(120)
            ->post("{$baseUrl}/api/generate", [
                'model' => $model,
                'prompt' => $prompt,
                'images' => $images,
                'format' => 'json',
                'stream' => false,
            ]);

        if (! $response->successful()) {
            throw new \RuntimeException('Ollama error: '.$response->status().' '.$response->body());
        }

        return (string) data_get($response->json(), 'response', '');
    }

    /**
     * @return array<string, mixed>|null
     */
    private function decodeJsonObject(string $raw): ?array
    {
        $trimmed = trim($raw);
        if (str_starts_with($trimmed, '```')) {
            $trimmed = preg_replace('/^```(?:json)?\s*|\s*```$/s', '', $trimmed) ?? $trimmed;
        }

        $decoded = json_decode(trim($trimmed), true);
        if (is_array($decoded)) {
            return $decoded;
        }

        if (preg_match('/\{.*\}/s', $trimmed, $m)) {
            $decoded = json_decode($m[0], true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }

        return null;
    }
}
