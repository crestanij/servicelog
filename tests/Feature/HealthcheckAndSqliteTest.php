<?php

namespace Tests\Feature;

use App\Models\User;
use App\Providers\AppServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Tests\TestCase;

class HealthcheckAndSqliteTest extends TestCase
{
    use RefreshDatabase;

    public function test_healthcheck_returns_ok_even_when_cloudflare_access_is_enabled(): void
    {
        config([
            'services.cloudflare_access.enabled' => true,
            'services.cloudflare_access.team_domain' => 'https://example-team.cloudflareaccess.com',
            'services.cloudflare_access.aud' => 'test-audience-tag',
        ]);

        $response = $this->get('/up');

        $response->assertOk();
    }

    public function test_app_routes_send_no_store_cache_control_and_inertia_vary_headers(): void
    {
        $user = User::factory()->create(['is_admin' => true]);

        $guestResponse = $this->get('/login');
        $guestResponse->assertOk();
        $this->assertStringContainsString('no-store', (string) $guestResponse->headers->get('Cache-Control'));
        $this->assertStringContainsString('X-Inertia', (string) $guestResponse->headers->get('Vary'));

        $authResponse = $this->actingAs($user)->get('/');
        $authResponse->assertOk();
        $this->assertStringContainsString('no-store', (string) $authResponse->headers->get('Cache-Control'));
        $this->assertStringContainsString('X-Inertia', (string) $authResponse->headers->get('Vary'));
    }

    public function test_file_backed_sqlite_enforces_wal_mode_and_foreign_keys(): void
    {
        $tempFile = sys_get_temp_dir().DIRECTORY_SEPARATOR.'servicelog-wal-test-'.uniqid('', true).'.sqlite';
        touch($tempFile);

        $originalDefault = config('database.default');

        try {
            config([
                'database.connections.sqlite_wal_probe' => [
                    ...config('database.connections.sqlite'),
                    'database' => $tempFile,
                ],
                'database.default' => 'sqlite_wal_probe',
            ]);

            (new AppServiceProvider($this->app))->boot();

            $journalMode = DB::connection('sqlite_wal_probe')->selectOne('PRAGMA journal_mode');
            $foreignKeys = DB::connection('sqlite_wal_probe')->selectOne('PRAGMA foreign_keys');

            $this->assertSame('wal', strtolower((string) ($journalMode->journal_mode ?? '')));
            $this->assertSame(1, (int) ($foreignKeys->foreign_keys ?? 0));
        } finally {
            DB::disconnect('sqlite_wal_probe');
            DB::purge('sqlite_wal_probe');
            config(['database.default' => $originalDefault]);

            foreach ([$tempFile, $tempFile.'-wal', $tempFile.'-shm'] as $path) {
                if (is_file($path)) {
                    @unlink($path);
                }
            }
        }
    }

    public function test_inertia_page_paths_and_component_casing_match_case_sensitive_filesystems(): void
    {
        $expectedPath = resource_path('js/pages');

        $this->assertSame([$expectedPath], config('inertia.page_paths'));
        $this->assertSame([$expectedPath], config('inertia.testing.page_paths'));

        $directories = [app_path('Http/Controllers'), base_path('routes')];
        $checked = 0;

        foreach ($directories as $directory) {
            $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory));
            foreach ($iterator as $file) {
                if (! $file->isFile() || $file->getExtension() !== 'php') {
                    continue;
                }
                $contents = file_get_contents($file->getPathname()) ?: '';
                if (! preg_match_all("/Inertia::render\(\s*'([^']+)'/", $contents, $matches)) {
                    continue;
                }
                foreach ($matches[1] as $component) {
                    $currentDir = $expectedPath;
                    foreach (explode('/', $component.'.vue') as $segment) {
                        $entries = scandir($currentDir);
                        $this->assertIsArray($entries);
                        $this->assertContains($segment, $entries, "Exact-case entry [{$segment}] missing in {$currentDir}");
                        $currentDir .= DIRECTORY_SEPARATOR.$segment;
                    }
                    $checked++;
                }
            }
        }

        $this->assertGreaterThan(0, $checked);
    }

    public function test_app_version_matches_trimmed_version_file(): void
    {
        $versionFile = base_path('VERSION');
        $this->assertFileExists($versionFile);
        $expectedVersion = trim((string) file_get_contents($versionFile));

        $this->assertNotSame('', $expectedVersion);
        $this->assertSame($expectedVersion, config('app.version'));
    }
}
