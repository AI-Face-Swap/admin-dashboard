<?php

namespace App\Http\Middleware;

use App\Models\Customer;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Authenticate internal Server-to-Server (S2S) requests from ecosystem backends
 * (e.g. BalloneStar) on behalf of a Central Auth customer.
 *
 * Verifies the shared S2S secret, resolves or provisions the local Customer record
 * by `central_auth_uuid` (falling back to email/phone before creating), and binds
 * it to `$request->user()` so existing controllers and middleware work unchanged.
 */
class AuthenticateS2SCustomer
{
    public function handle(Request $request, Closure $next): Response
    {
        $configuredSecrets = array_values(array_filter([
            (string) config('services.internal_s2s.secret', ''),
            (string) config('services.htut_central_auth.project_secret', ''),
            (string) config('services.htut_central_auth.api_key', ''),
        ], fn (string $v) => $v !== ''));

        $providedSecret = (string) (
            $request->header('X-Service-Secret')
            ?: $request->header('X-Project-Secret')
            ?: $request->header('X-Api-Key')
            ?: ''
        );

        $authorized = false;
        if ($providedSecret !== '' && ! empty($configuredSecrets)) {
            foreach ($configuredSecrets as $secret) {
                if (hash_equals($secret, $providedSecret)) {
                    $authorized = true;
                    break;
                }
            }
        }

        if (! $authorized) {
            return response()->json([
                'message' => 'Unauthorized S2S request.',
            ], 401);
        }

        $uuid = trim((string) (
            $request->header('X-Central-Auth-Uuid')
            ?: $request->input('central_auth_uuid')
            ?: ''
        ));

        if ($uuid === '') {
            return response()->json([
                'code' => 'SSO_REQUIRED',
                'message' => 'Missing central_auth_uuid.',
            ], 422);
        }

        $name = trim((string) ($request->header('X-Customer-Name') ?: $request->input('customer_name') ?: 'HTUT User'));
        $email = trim((string) ($request->header('X-Customer-Email') ?: $request->input('customer_email') ?: ''));
        $phone = trim((string) ($request->header('X-Customer-Phone') ?: $request->input('customer_phone') ?: ''));

        $customer = $this->resolveOrCreateCustomer($uuid, $name, $email, $phone);

        $request->setUserResolver(static fn () => $customer);

        return $next($request);
    }

    private function resolveOrCreateCustomer(string $uuid, string $name, string $email, string $phone): Customer
    {
        // 1. Match by central_auth_uuid
        $customer = Customer::where('central_auth_uuid', $uuid)->first();
        if ($customer) {
            return $customer;
        }

        // 2. Match by email if provided
        if ($email !== '') {
            $customer = Customer::where('email', $email)->first();
            if ($customer) {
                $customer->update(['central_auth_uuid' => $uuid]);

                return $customer;
            }
        }

        // 3. Match by phone if provided
        if ($phone !== '') {
            $customer = Customer::where('phone', $phone)->first();
            if ($customer) {
                $customer->update(['central_auth_uuid' => $uuid]);

                return $customer;
            }
        }

        // 4. Provision new local Customer linked to Central Auth UUID
        $resolvedEmail = $email !== '' ? $email : "sso_{$uuid}@htut.local";

        return Customer::create([
            'central_auth_uuid' => $uuid,
            'name' => $name !== '' ? $name : 'HTUT User',
            'email' => $resolvedEmail,
            'phone' => $phone !== '' ? $phone : null,
            'auth_provider' => 'htut_central_auth',
            'customer_type' => Customer::TYPE_FREE,
            'last_active_at' => now(),
        ]);
    }
}
