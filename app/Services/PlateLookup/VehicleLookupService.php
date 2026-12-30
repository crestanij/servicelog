<?php

namespace App\Services\PlateLookup;

use App\Models\Vehicle;
use App\Services\Ingestion\DocumentExtractionService;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class VehicleLookupService
{
    public function __construct(
        private readonly DocumentExtractionService $aiExtractor,
        private readonly CarJamMcpClient $carJamMcp,
    ) {}

    /**
     * 3-Tier NZ Number Plate Lookup Waterfall:
     * 1. Primary: CarJam MCP (configured via Admin -> Integrations OAuth/API key, or .env fallback).
     *    (Also checks optional legacy REST CARJAM_API_KEY if explicitly configured.)
     * 2. Secondary: Polite public CarJam scraper fallback (no CAPTCHA bypass).
     * 3. Tertiary: Clean Manual Entry fallback (with optional paste/photo import).
     *
     * @return array<string, mixed>
     */
    public function lookupByPlate(string $rawPlate): array
    {
        $plate = Vehicle::normalizePlate($rawPlate);
        if ($plate === '' || strlen($plate) > 10) {
            return [
                'found' => false,
                'plate' => $plate,
                'source' => 'none',
                'requires_guided_import' => false,
                'mcp_configured' => $this->carJamMcp->isConfigured(),
                'message' => 'Please enter a valid New Zealand number plate (e.g. ABC123).',
                'links' => $this->externalLinks($plate),
                'vehicle' => null,
                'odometer_history' => [],
            ];
        }

        // 1. Primary: CarJam MCP
        if ($this->carJamMcp->isConfigured()) {
            $mcpResult = $this->fetchFromCarJamMcp($plate);
            if ($mcpResult !== null) {
                return $mcpResult;
            }
        }

        // Optional legacy CarJam REST API if explicitly configured in .env
        $legacyApiKey = (string) config('services.plate_lookup.carjam_api_key', '');
        if ($legacyApiKey !== '') {
            $apiResult = $this->fetchFromCarJamApi($plate, $legacyApiKey);
            if ($apiResult !== null) {
                return $apiResult;
            }
        }

        // 2. Secondary: Polite public scraper fallback (never bypasses anti-bot/CAPTCHA)
        if ($this->carJamMcp->isScraperFallbackEnabled()) {
            $publicResult = $this->attemptPolitePublicLookup($plate);
            if ($publicResult !== null) {
                return $publicResult;
            }
        }

        // 3. Tertiary: Manual entry fallback
        $mcpConfigured = $this->carJamMcp->isConfigured();

        return [
            'found' => false,
            'plate' => $plate,
            'source' => 'manual_fallback',
            'requires_guided_import' => true,
            'mcp_configured' => $mcpConfigured,
            'message' => $mcpConfigured
                ? 'CarJam MCP and the public lookup fallback could not retrieve this plate. Enter the vehicle details manually below (or use Paste / Photo import).'
                : 'Public lookup could not retrieve this plate automatically. Enter the vehicle details manually below (or ask an Admin to connect CarJam MCP in Admin -> Integrations).',
            'links' => $this->externalLinks($plate),
            'vehicle' => [
                'plate' => $plate,
            ],
            'odometer_history' => [],
        ];
    }

    /**
     * Parse pasted CarJam / RightCar report text (or bookmarklet payload) deterministically first,
     * falling back to Vision/Text AI if unstructured.
     *
     * @return array<string, mixed>
     */
    public function parsePastedText(string $text, ?string $hintPlate = null): array
    {
        $parsed = $this->parseCarJamTextDeterministically($text, $hintPlate);

        if (! empty($parsed['vehicle']['make']) || ! empty($parsed['odometer_history'])) {
            return [
                'found' => true,
                'plate' => $parsed['vehicle']['plate'] ?? Vehicle::normalizePlate((string) $hintPlate),
                'source' => 'carjam_paste_parser',
                'requires_guided_import' => false,
                'mcp_configured' => $this->carJamMcp->isConfigured(),
                'message' => 'Extracted vehicle details from pasted text. Review and accept or decline fields below.',
                'links' => $this->externalLinks($parsed['vehicle']['plate'] ?? (string) $hintPlate),
                'vehicle' => $parsed['vehicle'],
                'odometer_history' => $this->annotateOdometerAnomalies($parsed['odometer_history']),
            ];
        }

        if ($this->aiExtractor->isConfigured()) {
            $aiParsed = $this->aiExtractor->extractVehicleFromText($text, $hintPlate);
            if ($aiParsed !== null) {
                return [
                    'found' => true,
                    'plate' => $aiParsed['vehicle']['plate'] ?? Vehicle::normalizePlate((string) $hintPlate),
                    'source' => 'ai_text_parser',
                    'requires_guided_import' => false,
                    'mcp_configured' => $this->carJamMcp->isConfigured(),
                    'message' => 'Parsed vehicle information with AI. Please review before accepting.',
                    'links' => $this->externalLinks($aiParsed['vehicle']['plate'] ?? (string) $hintPlate),
                    'vehicle' => $aiParsed['vehicle'],
                    'odometer_history' => $this->annotateOdometerAnomalies($aiParsed['odometer_history'] ?? []),
                ];
            }
        }

        return [
            'found' => false,
            'plate' => Vehicle::normalizePlate((string) $hintPlate),
            'source' => 'carjam_paste_parser',
            'requires_guided_import' => true,
            'mcp_configured' => $this->carJamMcp->isConfigured(),
            'message' => 'Could not detect vehicle fields in the pasted text. Enter details manually below.',
            'links' => $this->externalLinks((string) $hintPlate),
            'vehicle' => ['plate' => Vehicle::normalizePlate((string) $hintPlate)],
            'odometer_history' => [],
        ];
    }

    /**
     * Parse an uploaded CarJam/RightCar screenshot or NZ windscreen Rego/WOF label photo.
     *
     * @return array<string, mixed>
     */
    public function parseUploadedImage(UploadedFile $image, ?string $hintPlate = null): array
    {
        if (! $this->aiExtractor->isConfigured()) {
            return [
                'found' => false,
                'plate' => Vehicle::normalizePlate((string) $hintPlate),
                'source' => 'image_unconfigured',
                'requires_guided_import' => true,
                'mcp_configured' => $this->carJamMcp->isConfigured(),
                'message' => 'AI Vision is not configured yet (set GEMINI_API_KEY in .env). You can still paste CarJam text or enter details manually.',
                'links' => $this->externalLinks((string) $hintPlate),
                'vehicle' => ['plate' => Vehicle::normalizePlate((string) $hintPlate)],
                'odometer_history' => [],
            ];
        }

        $bytes = file_get_contents($image->getRealPath());
        $mime = (string) ($image->getMimeType() ?: 'image/jpeg');
        $aiParsed = $this->aiExtractor->extractVehicleFromImage($bytes ?: '', $mime, $hintPlate);

        if ($aiParsed === null) {
            return [
                'found' => false,
                'plate' => Vehicle::normalizePlate((string) $hintPlate),
                'source' => 'ai_vision_failed',
                'requires_guided_import' => true,
                'mcp_configured' => $this->carJamMcp->isConfigured(),
                'message' => 'Could not read vehicle details from that image. Try a clearer photo or enter details manually.',
                'links' => $this->externalLinks((string) $hintPlate),
                'vehicle' => ['plate' => Vehicle::normalizePlate((string) $hintPlate)],
                'odometer_history' => [],
            ];
        }

        $plate = $aiParsed['vehicle']['plate'] ?? Vehicle::normalizePlate((string) $hintPlate);

        return [
            'found' => true,
            'plate' => $plate,
            'source' => 'ai_vision_image',
            'requires_guided_import' => false,
            'mcp_configured' => $this->carJamMcp->isConfigured(),
            'message' => 'Extracted vehicle details from image. Review and accept or decline fields below.',
            'links' => $this->externalLinks($plate),
            'vehicle' => $aiParsed['vehicle'],
            'odometer_history' => $this->annotateOdometerAnomalies($aiParsed['odometer_history'] ?? []),
        ];
    }

    /**
     * Primary lookup via CarJam MCP (Streamable HTTP JSON-RPC).
     *
     * @return array<string, mixed>|null
     */
    private function fetchFromCarJamMcp(string $plate): ?array
    {
        $raw = $this->carJamMcp->lookupPlateRaw($plate);
        if ($raw === null) {
            return null;
        }

        if (is_array($raw['structured'])) {
            $mapped = $this->mapCarJamStructuredPayload($raw['structured'], $plate);
            if ($mapped !== null) {
                return [
                    'found' => true,
                    'plate' => $mapped['vehicle']['plate'] ?: $plate,
                    'source' => 'carjam_mcp',
                    'requires_guided_import' => false,
                    'mcp_configured' => true,
                    'message' => 'Retrieved vehicle record via CarJam MCP. Review and accept or decline fields below.',
                    'links' => $this->externalLinks($plate),
                    'vehicle' => $mapped['vehicle'],
                    'odometer_history' => $this->annotateOdometerAnomalies($mapped['odometer_history']),
                ];
            }
        }

        // Fall back to deterministic text parser on MCP text output
        if ($raw['text'] !== '') {
            $parsed = $this->parseCarJamTextDeterministically($raw['text'], $plate);
            if (! empty($parsed['vehicle']['make']) || ! empty($parsed['odometer_history'])) {
                return [
                    'found' => true,
                    'plate' => $parsed['vehicle']['plate'] ?: $plate,
                    'source' => 'carjam_mcp',
                    'requires_guided_import' => false,
                    'mcp_configured' => true,
                    'message' => 'Retrieved vehicle record via CarJam MCP. Review and accept or decline fields below.',
                    'links' => $this->externalLinks($plate),
                    'vehicle' => $parsed['vehicle'],
                    'odometer_history' => $this->annotateOdometerAnomalies($parsed['odometer_history']),
                ];
            }
        }

        return null;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function fetchFromCarJamApi(string $plate, string $apiKey): ?array
    {
        $isTest = (bool) config('services.plate_lookup.carjam_test_mode', false);
        $baseUrl = $isTest ? 'https://test.carjam.co.nz/api/car/' : 'https://www.carjam.co.nz/api/car/';

        return Cache::remember("plate_lookup:carjam_api:{$plate}", 3600, function () use ($baseUrl, $apiKey, $plate): ?array {
            try {
                $response = Http::timeout(10)
                    ->acceptJson()
                    ->get($baseUrl, [
                        'key' => $apiKey,
                        'plate' => $plate,
                        'basic' => 1,
                        'cache' => 1,
                        'f' => 'json',
                    ]);

                if (! $response->successful()) {
                    return null;
                }

                $payload = $response->json();
                if (! is_array($payload)) {
                    return null;
                }

                $mapped = $this->mapCarJamStructuredPayload($payload, $plate);
                if ($mapped === null) {
                    return null;
                }

                return [
                    'found' => true,
                    'plate' => $mapped['vehicle']['plate'] ?: $plate,
                    'source' => 'carjam_api',
                    'requires_guided_import' => false,
                    'mcp_configured' => $this->carJamMcp->isConfigured(),
                    'message' => 'Retrieved vehicle record from CarJam API. Review and accept or decline fields below.',
                    'links' => $this->externalLinks($plate),
                    'vehicle' => $mapped['vehicle'],
                    'odometer_history' => $this->annotateOdometerAnomalies($mapped['odometer_history']),
                ];
            } catch (\Throwable) {
                return null;
            }
        });
    }

    /**
     * Map CarJam JSON payloads (from either CarJam MCP or CarJam REST API) into ServiceLog's normalized structure.
     *
     * @param  array<string, mixed>  $payload
     * @return array{vehicle:array<string,mixed>,odometer_history:list<array{date:string,km:int,source:string,notes:string}>}|null
     */
    private function mapCarJamStructuredPayload(array $payload, string $plate): ?array
    {
        $idh = is_array($payload['idh'] ?? null) ? $payload['idh'] : [];
        $v = match (true) {
            is_array($idh['vehicle'] ?? null) => $idh['vehicle'],
            is_array($payload['vehicle'] ?? null) => $payload['vehicle'],
            is_array($payload['data']['vehicle'] ?? null) => $payload['data']['vehicle'],
            default => $payload,
        };

        if (empty($v['make']) && empty($v['model'])) {
            return null;
        }

        $odometerHistory = [];
        $rawHistory = $payload['odometer_history']
            ?? $payload['odometer_readings']
            ?? $idh['odometer_history']
            ?? $v['odometer_history']
            ?? $v['odometer_readings']
            ?? [];

        if (is_array($rawHistory)) {
            foreach ($rawHistory as $row) {
                if (! is_array($row)) {
                    continue;
                }
                $km = isset($row['odometer_reading'])
                    ? (int) $row['odometer_reading']
                    : (isset($row['reading']) ? (int) $row['reading'] : (isset($row['km']) ? (int) $row['km'] : 0));
                $date = $this->normalizeDateString((string) ($row['odometer_date'] ?? $row['date'] ?? $row['recorded_at'] ?? ''));
                if ($km > 0 && $date !== null) {
                    $odometerHistory[] = [
                        'date' => $date,
                        'km' => $km,
                        'source' => 'carjam_import',
                        'notes' => (string) ($row['source'] ?? $row['notes'] ?? 'CarJam WOF/Inspection record'),
                    ];
                }
            }
        }

        if ($odometerHistory === [] && ! empty($v['latest_odometer_reading'])) {
            $odometerHistory[] = [
                'date' => $this->normalizeDateString((string) ($v['latest_odometer_date'] ?? '')) ?? now()->format('Y-m-d'),
                'km' => (int) $v['latest_odometer_reading'],
                'source' => 'carjam_import',
                'notes' => 'Latest CarJam odometer reading',
            ];
        }

        $fuel = $this->normalizeFuelType((string) ($v['fuel_type'] ?? $v['fuel'] ?? 'petrol'));

        return [
            'vehicle' => [
                'plate' => Vehicle::normalizePlate((string) ($v['registration_plate'] ?? $v['plate'] ?? $plate)),
                'make' => $this->titleCase((string) ($v['make'] ?? '')),
                'model' => $this->titleCase((string) ($v['model'] ?? '')),
                'submodel' => $this->titleCase((string) ($v['submodel'] ?? $v['variant'] ?? '')) ?: null,
                'year' => isset($v['year_of_manufacture']) ? (int) $v['year_of_manufacture'] : (isset($v['year']) ? (int) $v['year'] : null),
                'colour' => $this->titleCase((string) ($v['main_colour'] ?? $v['colour'] ?? $v['color'] ?? '')) ?: null,
                'vin' => ! empty($v['vin']) ? strtoupper((string) $v['vin']) : null,
                'chassis' => ! empty($v['chassis']) ? strtoupper((string) $v['chassis']) : null,
                'fuel_type' => $fuel,
                'engine_cc' => isset($v['cc_rating']) ? (int) $v['cc_rating'] : (isset($v['engine_cc']) ? (int) $v['engine_cc'] : null),
                'transmission' => $this->titleCase((string) ($v['transmission'] ?? '')) ?: null,
                'body_style' => $this->titleCase((string) ($v['body_style'] ?? '')) ?: null,
                'first_registered_nz_at' => $this->normalizeDateString((string) ($v['date_of_first_registration_in_nz'] ?? $v['first_registered_nz_at'] ?? '')),
                'wof_expires_at' => $this->normalizeDateString((string) ($v['expiry_date_of_last_successful_wof'] ?? $v['wof_expires_at'] ?? $v['wof_expiry'] ?? '')),
                'rego_expires_at' => $this->normalizeDateString((string) ($v['licence_expiry_date'] ?? $v['rego_expires_at'] ?? $v['licence_expiry'] ?? '')),
                'ruc_enabled' => isset($v['ruc_enabled']) ? (bool) $v['ruc_enabled'] : in_array($fuel, ['diesel', 'ev', 'phev'], true),
            ],
            'odometer_history' => $odometerHistory,
        ];
    }

    /**
     * Secondary fallback: Polite, cached best-effort public lookup. Strictly stops if Cloudflare/anti-bot responds.
     *
     * @return array<string, mixed>|null
     */
    private function attemptPolitePublicLookup(string $plate): ?array
    {
        return Cache::remember("plate_lookup:public:{$plate}", 1800, function () use ($plate): ?array {
            try {
                $response = Http::timeout(6)
                    ->withHeaders([
                        'User-Agent' => 'ServiceLog/1.0 (NZ personal vehicle logbook)',
                        'Accept' => 'text/html,application/xhtml+xml',
                    ])
                    ->get('https://www.carjam.co.nz/car/', ['plate' => $plate]);

                if (! $response->successful()) {
                    return null;
                }

                $body = $response->body();
                if (
                    str_contains($body, 'cf-turnstile')
                    || str_contains($body, 'Just a moment...')
                    || str_contains($body, 'Checking your browser')
                    || strlen($body) < 800
                ) {
                    return null;
                }

                $plain = html_entity_decode(strip_tags(preg_replace('/<(script|style)\b[^>]*>.*?<\/\1>/is', ' ', $body) ?? $body));
                $parsed = $this->parseCarJamTextDeterministically($plain, $plate);

                if (empty($parsed['vehicle']['make'])) {
                    return null;
                }

                return [
                    'found' => true,
                    'plate' => $parsed['vehicle']['plate'] ?? $plate,
                    'source' => 'carjam_public',
                    'requires_guided_import' => false,
                    'mcp_configured' => $this->carJamMcp->isConfigured(),
                    'message' => 'Retrieved public vehicle details from CarJam fallback. Review and accept or decline fields below.',
                    'links' => $this->externalLinks($plate),
                    'vehicle' => $parsed['vehicle'],
                    'odometer_history' => $this->annotateOdometerAnomalies($parsed['odometer_history']),
                ];
            } catch (\Throwable) {
                return null;
            }
        });
    }

    /**
     * Deterministic parser for CarJam / RightCar copied or MCP markdown/text report output.
     *
     * @return array{vehicle:array<string,mixed>,odometer_history:list<array{date:string,km:int,source:string,notes:string}>}
     */
    public function parseCarJamTextDeterministically(string $rawText, ?string $hintPlate = null): array
    {
        $text = preg_replace('/\r\n?/', "\n", $rawText) ?? $rawText;
        // Strip lightweight markdown emphasis (e.g. **Make:** Toyota -> Make: Toyota)
        $text = str_replace(['**', '__'], '', $text);
        $lines = array_values(array_filter(array_map(fn (string $l) => trim(ltrim(trim($l), '-*• ')), explode("\n", $text)), fn (string $l) => $l !== ''));
        $joined = implode("\n", $lines);

        $extractField = function (array $labels) use ($joined): ?string {
            foreach ($labels as $label) {
                $pattern = '/^'.preg_quote($label, '/').'\s*[:\t]+\s*([^\n]+)$/im';
                if (preg_match($pattern, $joined, $m)) {
                    $val = trim($m[1]);
                    if ($val !== '' && ! in_array(strtolower($val), ['unknown', 'n/a', '-', '—'], true)) {
                        return $val;
                    }
                }
                $nextLinePattern = '/^'.preg_quote($label, '/').'\s*$\n^([^\n]+)$/im';
                if (preg_match($nextLinePattern, $joined, $m)) {
                    $val = trim($m[1]);
                    if ($val !== '' && ! in_array(strtolower($val), ['unknown', 'n/a', '-', '—'], true)) {
                        return $val;
                    }
                }
            }

            return null;
        };

        $plate = Vehicle::normalizePlate((string) ($extractField(['Plate', 'Registration Plate', 'Number Plate', 'Rego']) ?: $hintPlate));
        $make = $this->titleCase((string) ($extractField(['Make']) ?? ''));
        $model = $this->titleCase((string) ($extractField(['Model']) ?? ''));
        $submodel = $this->titleCase((string) ($extractField(['Submodel', 'Variant']) ?? '')) ?: null;

        if ($make === '' && preg_match('/\b(19[6-9]\d|20[0-3]\d)\s+([A-Z][A-Za-z-]+)\s+([A-Za-z0-9][A-Za-z0-9\s-]{1,30})/', $joined, $m)) {
            $year = (int) $m[1];
            $make = $this->titleCase($m[2]);
            $model = $this->titleCase(trim($m[3]));
        } else {
            $yearRaw = $extractField(['Year', 'Year of Manufacture', 'Model Year']);
            $year = ($yearRaw && preg_match('/(19\d{2}|20\d{2})/', $yearRaw, $ym)) ? (int) $ym[1] : null;
        }

        $ccRaw = $extractField(['CC rating', 'Engine CC', 'Engine Size', 'Engine Capacity']);
        $engineCc = null;
        if ($ccRaw && preg_match('/([\d,]+)\s*cc/i', $ccRaw, $cm)) {
            $engineCc = (int) str_replace(',', '', $cm[1]);
        } elseif ($ccRaw && preg_match('/^[\d,]{3,5}$/', trim($ccRaw))) {
            $engineCc = (int) str_replace(',', '', trim($ccRaw));
        }

        $fuelRaw = $extractField(['Fuel Type', 'Fuel']) ?? 'petrol';
        $fuelType = $this->normalizeFuelType($fuelRaw);

        $wofRaw = $extractField(['WOF Expiry', 'WoF Expiry', 'Warrant of Fitness Expiry', 'Expiry Date of Last Successful WOF']);
        $regoRaw = $extractField(['Licence Expiry', 'License Expiry', 'Rego Expiry', 'Registration Expiry']);
        $firstNzRaw = $extractField(['First Registered in NZ', 'Date of First Registration in NZ', 'NZ First Registration']);

        $odometerHistory = [];
        $seen = [];

        foreach ($lines as $idx => $line) {
            $date = null;
            $km = null;
            $note = 'Imported from CarJam';

            if (preg_match('/(\d{4}-\d{2}-\d{2}|\d{1,2}[\/-]\d{1,2}[\/-]\d{2,4}|\d{1,2}\s+[A-Za-z]{3,9}\s+\d{4})\s*[\t,|\s:]+\s*([\d,]{3,7})\s*(?:km|kms)?\b/i', $line, $om)) {
                $date = $this->normalizeDateString($om[1]);
                $km = (int) str_replace(',', '', $om[2]);
            } elseif (preg_match('/([\d,]{3,7})\s*(?:km|kms)\b.*?(\d{4}-\d{2}-\d{2}|\d{1,2}[\/-]\d{1,2}[\/-]\d{2,4}|\d{1,2}\s+[A-Za-z]{3,9}\s+\d{4})/i', $line, $om)) {
                $km = (int) str_replace(',', '', $om[1]);
                $date = $this->normalizeDateString($om[2]);
            } elseif (
                isset($lines[$idx + 1])
                && preg_match('/^(\d{4}-\d{2}-\d{2}|\d{1,2}[\/-]\d{1,2}[\/-]\d{2,4}|\d{1,2}\s+[A-Za-z]{3,9}\s+\d{4})$/', $line, $dm)
                && preg_match('/^([\d,]{3,7})\s*(?:km|kms)?$/i', $lines[$idx + 1], $kmMatch)
            ) {
                $date = $this->normalizeDateString($dm[1]);
                $km = (int) str_replace(',', '', $kmMatch[1]);
            }

            if ($date !== null && $km !== null && $km >= 50 && $km <= 2000000) {
                if (stripos($line, 'wof') !== false || stripos($line, 'inspection') !== false) {
                    $note = 'WOF inspection reading (CarJam)';
                } elseif (stripos($line, 'border') !== false || stripos($line, 'import') !== false) {
                    $note = 'Border inspection reading (CarJam)';
                }

                $key = "{$date}:{$km}";
                if (! isset($seen[$key])) {
                    $seen[$key] = true;
                    $odometerHistory[] = [
                        'date' => $date,
                        'km' => $km,
                        'source' => 'carjam_import',
                        'notes' => $note,
                    ];
                }
            }
        }

        usort($odometerHistory, fn ($a, $b) => strcmp($a['date'], $b['date']) ?: ($a['km'] <=> $b['km']));

        return [
            'vehicle' => [
                'plate' => $plate,
                'make' => $make,
                'model' => $model,
                'submodel' => $submodel,
                'year' => $year,
                'colour' => $this->titleCase((string) ($extractField(['Main Colour', 'Colour', 'Color']) ?? '')) ?: null,
                'vin' => ($v = $extractField(['VIN'])) ? strtoupper($v) : null,
                'chassis' => ($c = $extractField(['Chassis', 'Chassis Number'])) ? strtoupper($c) : null,
                'fuel_type' => $fuelType,
                'engine_cc' => $engineCc,
                'transmission' => $this->titleCase((string) ($extractField(['Transmission']) ?? '')) ?: null,
                'body_style' => $this->titleCase((string) ($extractField(['Body Style', 'Body Type']) ?? '')) ?: null,
                'first_registered_nz_at' => $this->normalizeDateString((string) $firstNzRaw),
                'wof_expires_at' => $this->normalizeDateString((string) $wofRaw),
                'rego_expires_at' => $this->normalizeDateString((string) $regoRaw),
                'ruc_enabled' => in_array($fuelType, ['diesel', 'ev', 'phev'], true),
            ],
            'odometer_history' => $odometerHistory,
        ];
    }

    /**
     * @param  list<array{date:string,km:int,source:string,notes:string}>  $rows
     * @return list<array{date:string,km:int,source:string,notes:string,anomaly:bool,selected:bool}>
     */
    private function annotateOdometerAnomalies(array $rows): array
    {
        usort($rows, fn ($a, $b) => strcmp($a['date'], $b['date']) ?: ($a['km'] <=> $b['km']));

        $result = [];
        $maxSoFar = 0;

        foreach ($rows as $row) {
            $anomaly = $row['km'] < $maxSoFar;
            $maxSoFar = max($maxSoFar, $row['km']);
            $result[] = [
                ...$row,
                'anomaly' => $anomaly,
                'selected' => ! $anomaly,
            ];
        }

        return $result;
    }

    /**
     * @return array{carjam:string,rightcar:string,nzta_check:string}
     */
    private function externalLinks(string $plate): array
    {
        $encoded = urlencode(Vehicle::normalizePlate($plate));

        return [
            'carjam' => "https://www.carjam.co.nz/car/?plate={$encoded}",
            'rightcar' => "https://rightcar.govt.nz/detail?plate={$encoded}",
            'nzta_check' => 'https://transact.nzta.govt.nz/transactions/CheckExpiry/entry',
        ];
    }

    private function normalizeFuelType(string $raw): string
    {
        $lower = strtolower(trim($raw));

        return match (true) {
            str_contains($lower, 'plug-in') || str_contains($lower, 'phev') => 'phev',
            str_contains($lower, 'hybrid') => 'hybrid',
            str_contains($lower, 'electric') || $lower === 'ev' => 'ev',
            str_contains($lower, 'diesel') => 'diesel',
            str_contains($lower, 'lpg') || str_contains($lower, 'cng') => 'lpg',
            default => 'petrol',
        };
    }

    private function normalizeDateString(string $raw): ?string
    {
        $raw = trim($raw);
        if ($raw === '') {
            return null;
        }

        if (preg_match('/^(\d{1,2})[\/-](\d{1,2})[\/-](\d{2,4})$/', $raw, $m)) {
            $day = (int) $m[1];
            $month = (int) $m[2];
            $year = (int) $m[3];
            if ($year < 100) {
                $year += $year >= 50 ? 1900 : 2000;
            }
            if (checkdate($month, $day, $year)) {
                return sprintf('%04d-%02d-%02d', $year, $month, $day);
            }
        }

        try {
            return CarbonImmutable::parse($raw)->format('Y-m-d');
        } catch (\Throwable) {
            return null;
        }
    }

    private function titleCase(string $value): string
    {
        $value = trim($value);
        if ($value === '') {
            return '';
        }

        if ($value === strtoupper($value) && strlen($value) > 3) {
            return ucwords(strtolower($value));
        }

        return $value;
    }
}
