<?php

namespace Tests\Feature;

use App\Models\LoginAttempt;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use OpenSSLAsymmetricKey;
use Tests\TestCase;

class CloudflareAccessTest extends TestCase
{
    use RefreshDatabase;

    private string $teamDomain = 'https://servicelog-test.cloudflareaccess.com';

    private string $aud = 'servicelog-test-aud-tag';

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();

        config([
            'services.cloudflare_access.enabled' => true,
            'services.cloudflare_access.team_domain' => $this->teamDomain,
            'services.cloudflare_access.aud' => $this->aud,
        ]);
    }

    public function test_valid_jwt_authenticates_first_user_as_admin(): void
    {
        $pair = $this->generateRsaKeyPair('kid-initial');

        Http::fake([
            "{$this->teamDomain}/cdn-cgi/access/certs" => Http::response([
                'keys' => [$pair['jwk']],
            ], 200),
        ]);

        $jwt = $this->signJwt($pair['private'], 'kid-initial', [
            'iss' => $this->teamDomain,
            'aud' => [$this->aud],
            'email' => 'Garage.Owner@Example.COM',
            'name' => 'Garage Owner',
            'nbf' => time() - 10,
            'exp' => time() + 600,
        ]);

        $response = $this->withHeaders([
            'Cf-Access-Jwt-Assertion' => $jwt,
            'CF-Connecting-IP' => '203.0.113.10',
        ])->get('/');

        $response->assertOk();

        $user = User::query()->where('email', 'garage.owner@example.com')->first();
        $this->assertNotNull($user);
        $this->assertTrue($user->is_admin);
        $this->assertAuthenticatedAs($user);

        $this->assertDatabaseHas('login_attempts', [
            'email' => 'garage.owner@example.com',
            'status' => 'success',
            'auth_method' => 'cloudflare_access',
            'ip_address' => '203.0.113.10',
        ]);
    }

    public function test_rotated_kid_refreshes_jwks_once_and_succeeds(): void
    {
        $user = User::factory()->create([
            'email' => 'member@example.com',
            'is_admin' => false,
        ]);

        $oldPair = $this->generateRsaKeyPair('kid-old');
        $newPair = $this->generateRsaKeyPair('kid-rotated');

        Cache::put('cf_access_jwks', [$oldPair['jwk']], 3600);

        Http::fake([
            "{$this->teamDomain}/cdn-cgi/access/certs" => Http::response([
                'keys' => [$newPair['jwk']],
            ], 200),
        ]);

        $jwt = $this->signJwt($newPair['private'], 'kid-rotated', [
            'iss' => $this->teamDomain,
            'aud' => [$this->aud],
            'email' => 'member@example.com',
            'nbf' => time() - 10,
            'exp' => time() + 600,
        ]);

        $response = $this->withHeaders([
            'Cf-Access-Jwt-Assertion' => $jwt,
        ])->get('/');

        $response->assertOk();
        $this->assertAuthenticatedAs($user);

        Http::assertSentCount(1);
    }

    public function test_token_missing_exp_claim_is_rejected_with_401(): void
    {
        User::factory()->create([
            'email' => 'admin@example.com',
            'is_admin' => true,
        ]);

        $pair = $this->generateRsaKeyPair('kid-no-exp');

        Http::fake([
            "{$this->teamDomain}/cdn-cgi/access/certs" => Http::response([
                'keys' => [$pair['jwk']],
            ], 200),
        ]);

        $jwt = $this->signJwt($pair['private'], 'kid-no-exp', [
            'iss' => $this->teamDomain,
            'aud' => [$this->aud],
            'email' => 'admin@example.com',
            'nbf' => time() - 10,
        ]);

        $response = $this->withHeaders([
            'Cf-Access-Jwt-Assertion' => $jwt,
        ])->get('/');

        $response->assertStatus(401);
        $this->assertGuest();
    }

    public function test_unregistered_email_is_rejected_in_invite_only_mode_with_audit_log(): void
    {
        User::factory()->create([
            'email' => 'admin@example.com',
            'is_admin' => true,
        ]);

        $pair = $this->generateRsaKeyPair('kid-invite-check');

        Http::fake([
            "{$this->teamDomain}/cdn-cgi/access/certs" => Http::response([
                'keys' => [$pair['jwk']],
            ], 200),
        ]);

        $jwt = $this->signJwt($pair['private'], 'kid-invite-check', [
            'iss' => $this->teamDomain,
            'aud' => [$this->aud],
            'email' => 'Uninvited@Example.COM',
            'nbf' => time() - 10,
            'exp' => time() + 600,
        ]);

        $response = $this->withHeaders([
            'Cf-Access-Jwt-Assertion' => $jwt,
            'CF-Connecting-IP' => '198.51.100.42',
        ])->get('/');

        $response->assertStatus(401);
        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'uninvited@example.com']);

        $attempt = LoginAttempt::query()
            ->where('email', 'uninvited@example.com')
            ->first();

        $this->assertNotNull($attempt);
        $this->assertSame('failed', $attempt->status);
        $this->assertSame('cloudflare_access', $attempt->auth_method);
        $this->assertSame('invite_only_unregistered', $attempt->failure_reason);
        $this->assertSame('198.51.100.42', $attempt->ip_address);
    }

    /**
     * @return array{private: OpenSSLAsymmetricKey, jwk: array<string, string>}
     */
    private function generateRsaKeyPair(string $kid): array
    {
        $options = [
            'private_key_bits' => 2048,
            'private_key_type' => OPENSSL_KEYTYPE_RSA,
        ];

        $bundledCnf = dirname(PHP_BINARY).DIRECTORY_SEPARATOR.'extras'.DIRECTORY_SEPARATOR.'ssl'.DIRECTORY_SEPARATOR.'openssl.cnf';
        if (is_file($bundledCnf)) {
            $options['config'] = $bundledCnf;
        }

        $privateKey = openssl_pkey_new($options);
        $this->assertNotFalse($privateKey, 'Failed to generate ephemeral RSA keypair.');

        $details = openssl_pkey_get_details($privateKey);
        $this->assertIsArray($details);
        $this->assertArrayHasKey('rsa', $details);

        return [
            'private' => $privateKey,
            'jwk' => [
                'kty' => 'RSA',
                'kid' => $kid,
                'use' => 'sig',
                'alg' => 'RS256',
                'n' => $this->base64UrlEncode($details['rsa']['n']),
                'e' => $this->base64UrlEncode($details['rsa']['e']),
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $claims
     */
    private function signJwt(OpenSSLAsymmetricKey $privateKey, string $kid, array $claims): string
    {
        $header = $this->base64UrlEncode((string) json_encode([
            'alg' => 'RS256',
            'typ' => 'JWT',
            'kid' => $kid,
        ]));

        $payload = $this->base64UrlEncode((string) json_encode($claims));
        $signingInput = "{$header}.{$payload}";

        $signature = '';
        $signed = openssl_sign($signingInput, $signature, $privateKey, OPENSSL_ALGO_SHA256);
        $this->assertTrue($signed, 'Failed to sign JWT.');

        return "{$signingInput}.".$this->base64UrlEncode($signature);
    }

    private function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
}
