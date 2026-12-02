<?php

namespace App\Services;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

class FirebaseIdTokenVerifier
{
    private const string CERTS_URL = 'https://www.googleapis.com/robot/v1/metadata/x509/securetoken@system.gserviceaccount.com';

    /**
     * Verify a Firebase RS256 ID Token and return normalized claims.
     *
     * @return array{uid: string, email: ?string, name: ?string, phone_number: ?string, provider: string, email_verified: bool}
     */
    public function verify(string $idToken): array
    {
        $projectId = trim((string) config('services.firebase.project_id', ''));
        if ($projectId === '') {
            throw new RuntimeException('FIREBASE_PROJECT_ID belum dikonfigurasi pada server.');
        }

        $parts = explode('.', $idToken);
        if (count($parts) !== 3) {
            throw new RuntimeException('Format Firebase ID Token tidak valid.');
        }

        $headerJson = base64_decode(strtr($parts[0], '-_', '+/'), true);
        $header = is_string($headerJson) ? json_decode($headerJson, true) : null;
        $kid = is_array($header) ? ($header['kid'] ?? null) : null;

        if (! is_string($kid) || $kid === '') {
            throw new RuntimeException('Header kid pada Firebase ID Token tidak ditemukan.');
        }

        $certs = $this->fetchPublicCertificates();
        if (! isset($certs[$kid])) {
            Cache::forget('firebase_public_x509_certs');
            $certs = $this->fetchPublicCertificates();
        }

        if (! isset($certs[$kid])) {
            throw new RuntimeException('Sertifikat publik Firebase tidak cocok dengan token.');
        }

        try {
            $decoded = JWT::decode($idToken, new Key($certs[$kid], 'RS256'));
        } catch (Throwable $e) {
            throw new RuntimeException('Firebase ID Token tidak valid atau sudah kedaluwarsa.', 0, $e);
        }

        $expectedIssuer = "https://securetoken.google.com/{$projectId}";
        if (($decoded->iss ?? null) !== $expectedIssuer || ($decoded->aud ?? null) !== $projectId) {
            throw new RuntimeException('Issuer atau audience Firebase ID Token tidak sesuai proyek ini.');
        }

        $uid = (string) ($decoded->sub ?? '');
        if ($uid === '') {
            throw new RuntimeException('UID pengguna pada Firebase ID Token kosong.');
        }

        $firebaseClaim = is_object($decoded->firebase ?? null) ? $decoded->firebase : null;
        $provider = is_string($firebaseClaim->sign_in_provider ?? null)
            ? $firebaseClaim->sign_in_provider
            : 'firebase';

        return [
            'uid' => $uid,
            'email' => is_string($decoded->email ?? null) ? $decoded->email : null,
            'name' => is_string($decoded->name ?? null) ? $decoded->name : null,
            'phone_number' => is_string($decoded->phone_number ?? null) ? $decoded->phone_number : null,
            'provider' => $provider,
            'email_verified' => (bool) ($decoded->email_verified ?? false),
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function fetchPublicCertificates(): array
    {
        return Cache::remember('firebase_public_x509_certs', now()->addHour(), function (): array {
            $response = Http::timeout(8)->get(self::CERTS_URL);

            if (! $response->successful()) {
                throw new RuntimeException('Gagal mengunduh sertifikat publik Firebase.');
            }

            $json = $response->json();

            return is_array($json) ? $json : [];
        });
    }
}
