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
    ) {}

    /**
     * Hybrid Free NZ number plate lookup:
     * 1. Official CarJam API if CARJAM_API_KEY is configured.
     * 2. Polite best-effort public fetch (no CAPTCHA bypass) if PLATE_LOOKUP_AUTO_FETCH=true.
     * 3. Graceful fallback payload pointing to 1-click CarJam & RightCar Guided Import.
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
                'requires_guided_import' => true,
                'message' => 'Please enter a valid New Zealand number plate (e.g. ABC123).',
                'links' => $this->externalLinks($plate),
                'vehicle' => null,
                'odometer_history' => [],
            ];
        }

        // 1. Official CarJam API if configured
        $apiKey = (string) config('services.plate_lookup.carjam_api_key', '');
        if ($apiKey !== '') {
            $apiResult = $this->fetchFromCarJamApi($plate, $apiKey);
            if ($apiResult !== null) {
                return $apiResult;
            }
        }

        // 2. Polite best-effort public metadata lookup (never bypasses anti-bot/CAPTCHA)
        if ((bool) config('services.plate_lookup.auto_fetch', true)) {
            $publicResult = $this->attemptPolitePublicLookup($plate);
            if ($publicResult !== null) {
                return $publicResult;
            }
        }

        // 3. Seamless Guided Import fallback
        return [
            'found' => false,
            'plate' => $plate,
            'source' => 'guided_fallback',
            'requires_guided_import' => true,
            'message' => 'Automated lookup was unavailable (NZ portals restrict direct bot requests). Open CarJam or RightCar below, then paste the page text or drop a screenshot to auto-fill vehicle specs and odometer history for free.',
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

        // If deterministic parser extracted strong vehicle data, return immediately (0 AI tokens!)
        if (! empty($parsed['vehicle']['make']) || ! empty($parsed['odometer_history'])) {
            return [
                'found' => true,
                'plate' => $parsed['vehicle']['plate'] ?? Vehicle::normalizePlate((string) $hintPlate),
                'source' => 'carjam_paste_parser',
                'requires_guided_import' => false,
                'message' => 'Extracted vehicle details from pasted text. Review and accept or decline fields below.',
                'links' => $this->externalLinks($parsed['vehicle']['plate'] ?? (string) $hintPlate),
                'vehicle' => $parsed['vehicle'],
                'odometer_history' => $this->annotateOdometerAnomalies($parsed['odometer_history']),
            ];
        }

        // Fallback to configured AI text extraction if available
        if ($this->aiExtractor->isConfigured()) {
            $aiParsed = $this->aiExtractor->extractVehicleFromText($text, $hintPlate);
            if ($aiParsed !== null) {
                return [
                    'found' => true,
                    'plate' => $aiParsed['vehicle']['plate'] ?? Vehicle::normalizePlate((string) $hintPlate),
                    'source' => 'ai_text_parser',
                    'requires_guided_import' => false,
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
            'message' => 'Could not detect vehicle fields in the pasted text. Make sure you copied the full CarJam or RightCar page (Ctrl+A, Ctrl+C), or enter details manually.',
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
                'message' => 'AI Vision is not configured yet (set GEMINI_API_KEY in .env). You can still paste CarJam text for instant free parsing without an API key.',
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
                'message' => 'Could not read vehicle details from that image. Try a clearer photo or paste CarJam text.',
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
            'message' => 'Extracted vehicle details from image. Review and accept or decline fields below.',
            'links' => $this->externalLinks($plate),
            'vehicle' => $aiParsed['vehicle'],
            'odometer_history' => $this->annotateOdometerAnomalies($aiParsed['odometer_history'] ?? []),
        ];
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

                $idh = is_array($payload['idh'] ?? null) ? $payload['idh'] : [];
                $v = is_array($idh['vehicle'] ?? null) ? $idh['vehicle'] : $payload;

                if (empty($v['make']) && empty($v['model'])) {
                    return null;
                }

                $odometerHistory = [];
                $rawHistory = $payload['odometer_history'] ?? $idh['odometer_history'] ?? [];
                if (is_array($rawHistory)) {
                    foreach ($rawHistory as $row) {
                        if (! is_array($row)) {
                            continue;
                        }
                        $km = isset($row['odometer_reading']) ? (int) $row['odometer_reading'] : (isset($row['km']) ? (int) $row['km'] : 0);
                        $date = $this->normalizeDateString((string) ($row['odometer_date'] ?? $row['date'] ?? ''));
                        if ($km > 0 && $date !== null) {
                            $odometerHistory[] = [
                                'date' => $date,
                                'km' => $km,
                                'source' => 'carjam_import',
                                'notes' => (string) ($row['source'] ?? 'CarJam WOF/Inspection record'),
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

                $fuel = $this->normalizeFuelType((string) ($v['fuel_type'] ?? 'petrol'));

                return [
                    'found' => true,
                    'plate' => Vehicle::normalizePlate((string) ($v['registration_plate'] ?? $plate)),
                    'source' => 'carjam_api',
                    'requires_guided_import' => false,
                    'message' => 'Retrieved vehicle record from CarJam API. Review and accept or decline fields below.',
                    'links' => $this->externalLinks($plate),
                    'vehicle' => [
                        'plate' => Vehicle::normalizePlate((string) ($v['registration_plate'] ?? $plate)),
                        'make' => $this->titleCase((string) ($v['make'] ?? '')),
                        'model' => $this->titleCase((string) ($v['model'] ?? '')),
                        'submodel' => $this->titleCase((string) ($v['submodel'] ?? '')) ?: null,
                        'year' => isset($v['year_of_manufacture']) ? (int) $v['year_of_manufacture'] : null,
                        'colour' => $this->titleCase((string) ($v['main_colour'] ?? '')) ?: null,
                        'vin' => ! empty($v['vin']) ? strtoupper((string) $v['vin']) : null,
                        'chassis' => ! empty($v['chassis']) ? strtoupper((string) $v['chassis']) : null,
                        'fuel_type' => $fuel,
                        'engine_cc' => isset($v['cc_rating']) ? (int) $v['cc_rating'] : null,
                        'transmission' => $this->titleCase((string) ($v['transmission'] ?? '')) ?: null,
                        'body_style' => $this->titleCase((string) ($v['body_style'] ?? '')) ?: null,
                        'first_registered_nz_at' => $this->normalizeDateString((string) ($v['date_of_first_registration_in_nz'] ?? '')),
                        'wof_expires_at' => $this->normalizeDateString((string) ($v['expiry_date_of_last_successful_wof'] ?? '')),
                        'rego_expires_at' => $this->normalizeDateString((string) ($v['licence_expiry_date'] ?? '')),
                        'ruc_enabled' => in_array($fuel, ['diesel', 'ev', 'phev'], true),
                    ],
                    'odometer_history' => $this->annotateOdometerAnomalies($odometerHistory),
                ];
            } catch (\Throwable) {
                return null;
            }
        });
    }

    /**
     * Polite, cached best-effort public lookup. Strictly stops if Cloudflare/anti-bot responds.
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
                    ->get("https://www.carjam.co.nz/car/", ['plate' => $plate]);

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

                // Extract plain text from HTML cleanly and parse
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
                    'message' => 'Retrieved public vehicle details from CarJam. Review and accept or decline fields below.',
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
     * Deterministic parser for CarJam / RightCar copied report text.
     *
     * @return array{vehicle:array<string,mixed>,odometer_history:list<array{date:string,km:int,source:string,notes:string}>}
     */
    public function parseCarJamTextDeterministically(string $rawText, ?string $hintPlate = null): array
    {
        $text = preg_replace('/\r\n?/', "\n", $rawText) ?? $rawText;
        $lines = array_values(array_filter(array_map('trim', explode("\n", $text)), fn (string $l) => $l !== ''));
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
                // CarJam sometimes puts label on one line and value on the very next line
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

        // Also match headline like "2018 Toyota Corolla"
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

        // Extract historical odometer rows:
        // Matches lines like "14/03/2024  128,450 km", "2023-09-12   115200", "14 Mar 2024   128,450 km  WOF"
        $odometerHistory = [];
        $seen = [];

        foreach ($lines as $idx => $line) {
            $date = null;
            $km = null;
            $note = 'Imported from CarJam';

            if (preg_match('/(\d{4}-\d{2}-\d{2}|\d{1,2}[\/-]\d{1,2}[\/-]\d{2,4}|\d{1,2}\s+[A-Za-z]{3,9}\s+\d{4})\s*[\t,|\s]+\s*([\d,]{3,7})\s*(?:km|kms)?\b/i', $line, $om)) {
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

        // Handle NZ DD/MM/YYYY explicitly first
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
