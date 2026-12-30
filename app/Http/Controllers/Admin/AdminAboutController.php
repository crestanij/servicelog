<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\PlateLookup\CarJamMcpClient;
use Inertia\Inertia;
use Inertia\Response;

class AdminAboutController extends Controller
{
    public function __construct(
        private readonly CarJamMcpClient $carJamMcp,
    ) {}

    public function index(): Response
    {
        $driver = (string) config('services.ai_vision.driver', 'gemini');
        $aiConfigured = match ($driver) {
            'gemini' => filled(config('services.ai_vision.gemini.api_key')),
            'openai' => filled(config('services.ai_vision.openai.api_key')),
            'anthropic' => filled(config('services.ai_vision.anthropic.api_key')),
            'ollama' => filled(config('services.ai_vision.ollama.base_url')),
            default => false,
        };

        return Inertia::render('Admin/About', [
            'system' => [
                'appName' => config('app.name', 'ServiceLog'),
                'version' => config('app.version', '0.1.0'),
                'buildSha' => config('app.build_sha', ''),
                'buildDate' => config('app.build_date', ''),
                'phpVersion' => PHP_VERSION,
                'laravelVersion' => app()->version(),
                'authMode' => 'Invite-Only Multi-User (Shared Household Garage)',
                'cloudflareAccessEnabled' => (bool) config('services.cloudflare_access.enabled'),
                'aiVisionDriver' => $driver,
                'aiVisionConfigured' => $aiConfigured,
                'plateLookupAutoFetch' => $this->carJamMcp->isScraperFallbackEnabled(),
                'carjamMcpConfigured' => $this->carJamMcp->isConfigured(),
                'carjamMcpAuthMode' => $this->carJamMcp->resolveActiveAuthMode(),
                'carjamApiConfigured' => filled(config('services.plate_lookup.carjam_api_key')),
                'timezone' => config('app.timezone', 'Pacific/Auckland'),
            ],
        ]);
    }
}
