<?php

namespace App\Http\Middleware;

use App\Models\Customer;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Authenticates Server-to-Server (S2S) requests from trusted HTUT ecosystem
 * backends (e.g. BalloneStar, Nayla, Tatlan, StarChannel) using:
 *   - X-S2S-Key (shared API key)
 *   - X-S2S-Project (allowlisted project slug)
 *   - X-S2S-Timestamp (unix seconds, replay-protected ±5 min)
 *   - X-S2S-Signature (HMAC-SHA256 of timestamp|METHOD|/path|project|uuid)
 *   - Optional IP allowlist (HTUT_AI_S2S_ALLOWED_IPS)
 *
 * When $scope === 'user', also requires X-Central-Auth-Uuid, resolves or
 * provisions the local Customer record, enforces ban checks, and binds
 * $request->user() so existing template/generation/billing logic works identically.
 */
class VerifyEcosystemS2S
{
    public function handle(Request $request, Closure $next, string $scope = 'app'): Response
    {
        $configuredKey = (string) config('services.ecosystem_s2s.api_key', '');
        $configuredSecret = (string) config('services.ecosystem_s2s.secret', '');

        if ($configuredKey === '' || $configuredSecret === '') {
            return response()->json([
                'message' => 'Ecosystem S2S integration is not configured.',
            ], 503);
        }

        $allowedIps = (array) config('services.ecosystem_s2s.allowed_ips', []);
        if ($allowedIps !== [] && ! in_array($request->ip(), $allowedIps, true)) {
            Log::warning('S2S request rejected: IP not allowlisted', ['ip' => $request->ip()]);

            return response()->json(['message' => 'Forbidden IP address.'], 403);
        }

        $apiKey = (string) $request->header('X-S2S-Key', '');
        if ($apiKey === '' || ! hash_equals($configuredKey, $apiKey)) {
            return response()->json(['message' => 'Invalid S2S API key.'], 401);
        }

        $project = strtolower(trim((string) $request->header('X-S2S-Project', '')));
        $allowedProjects = (array) config('services.ecosystem_s2s.allowed_projects', []);
        if ($project === '' || ! in_array($project, $allowedProjects, true)) {
            return response()->json(['message' => 'Unauthorized S2S project.'], 403);
        }

        $timestamp = (string) $request->header('X-S2S-Timestamp', '');
        $signature = (string) $request->header('X-S2S-Signature', '');
        $tolerance = (int) config('services.ecosystem_s2s.timestamp_tolerance_seconds', 300);

        if (! ctype_digit($timestamp) || abs(time() - (int) $timestamp) > $tolerance) {
            return response()->json(['message' => 'S2S request timestamp expired or invalid.'], 401);
        }

        $centralAuthUuid = trim((string) $request->header('X-Central-Auth-Uuid', ''));
        $normalizedPath = '/'.ltrim($request->path(), '/');
        $canonical = self::buildCanonicalString(
            timestamp: $timestamp,
            method: $request->method(),
            path: $normalizedPath,
            project: $project,
            centralAuthUuid: $centralAuthUuid,
        );

        $expectedSignature = hash_hmac('sha256', $canonical, $configuredSecret);
        if ($signature === '' || ! hash_equals($expectedSignature, $signature)) {
            return response()->json(['message' => 'Invalid S2S signature.'], 401);
        }

        $request->attributes->set('s2s_project', $project);

        if ($scope === 'user') {
            if ($centralAuthUuid === '') {
                return response()->json([
                    'message' => 'X-Central-Auth-Uuid header is required for user-scoped S2S requests.',
                    'sso_required' => true,
                ], 422);
            }

            $customer = Customer::query()
                ->where('central_auth_uuid', $centralAuthUuid)
                ->first();

            if (! $customer) {
                $headerEmail = trim((string) $request->header('X-Customer-Email', ''));
                $resolvedEmail = ($headerEmail !== '' && ! Customer::where('email', $headerEmail)->exists())
                    ? $headerEmail
                    : "{$centralAuthUuid}@s2s.htut.local";

                $customer = Customer::create([
                    'central_auth_uuid' => $centralAuthUuid,
                    'name' => trim((string) $request->header('X-Customer-Name', '')) ?: 'HTUT User',
                    'email' => $resolvedEmail,
                    'phone' => trim((string) $request->header('X-Customer-Phone', '')) ?: null,
                    'auth_provider' => 'htut_central',
                ]);
            }

            if ($customer->isBanned()) {
                return response()->json(['message' => 'Your account is suspended.'], 403);
            }

            $request->setUserResolver(fn () => $customer);
        }

        return $next($request);
    }

    public static function buildCanonicalString(
        string $timestamp,
        string $method,
        string $path,
        string $project,
        string $centralAuthUuid = '',
    ): string {
        return implode("\n", [
            $timestamp,
            strtoupper($method),
            '/'.ltrim($path, '/'),
            strtolower($project),
            $centralAuthUuid,
        ]);
    }
}
