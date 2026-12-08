<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\ForgotPasswordRequest;
use App\Http\Requests\Api\LoginRequest;
use App\Http\Requests\Api\RegisterRequest;
use App\Http\Requests\Api\ResetPasswordRequest;
use App\Http\Requests\Api\SendVerificationEmailRequest;
use App\Models\Customer;
use App\Services\CentralAuthPointService;
use App\Notifications\CustomerResetPassword;
use App\Notifications\VerifyEmail;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CustomerAuthController extends Controller
{
    /**
     * Register a new customer.
     *
     * Creates a new customer account with points managed via Central Auth.
     * Returns a Bearer token for subsequent API calls.
     *
     * @response 201 {"customer": {"id": 1, "name": "John", "email": "john@example.com", "points": 10}, "token": "1|abc..."}
     */
    public function register(RegisterRequest $request): JsonResponse
    {
        $customer = Customer::create([
            'name' => $request->string('name')->toString(),
            'email' => $request->string('email')->toString(),
            'password' => $request->string('password')->toString(),
        ])->refresh(); // load DB defaults (customer_type)

        $token = $customer->createToken('mobile')->plainTextToken;

        return response()->json([
            'customer' => $customer,
            'token' => $token,
        ], 201);
    }

    /**
     * Log in an existing customer.
     *
     * Returns a Bearer token for subsequent API calls.
     * Updates last_active_at timestamp.
     *
     * @response 200 {"customer": {"id": 1, "name": "John", "points": 50}, "token": "2|xyz..."}
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $customer = Customer::where('email', $request->string('email'))->first();

        if (! $customer || ! Hash::check($request->string('password'), $customer->password)) {
            throw ValidationException::withMessages([
                'email' => ['These credentials do not match our records.'],
            ]);
        }

        $customer->update(['last_active_at' => now()]);

        $token = $customer->createToken('mobile')->plainTextToken;
        $hasPassword = $customer->resolveHasPassword();
        $customer->setAttribute('has_password', $hasPassword);

        return response()->json([
            'customer' => $customer,
            'has_password' => $hasPassword,
            'token' => $token,
        ]);
    }

    /**
     * Log out the current customer.
     *
     * Revokes the current Bearer token. The token will no longer work.
     *
     * @response 200 {"message": "Logged out."}
     */
    public function logout(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user instanceof Customer) {
            $user->currentAccessToken()->delete();
        }

        return response()->json(['message' => 'Logged out.']);
    }

    /**
     * Get the authenticated customer's profile.
     *
     * Returns customer info including points, type, and generation count.
     *
     * @response 200 {"customer": {"id": 1, "name": "John", "email": "john@example.com", "points": 50, "customer_type": "free"}}
     */
    public function me(Request $request): JsonResponse
    {
        /** @var Customer $customer */
        $customer = $request->user();
        $hasPassword = false;
        if ($customer) {
            $customer->syncProjectExpiry();
            $customer->refresh();
            $hasPassword = $customer->resolveHasPassword();
            $customer->setAttribute('has_password', $hasPassword);
        }

        return response()->json([
            'customer' => $customer,
            'has_password' => $hasPassword,
        ]);
    }

    /**
     * Set initial HTUT Ecosystem password for accounts without a password yet (e.g. Google/Apple/OTP login).
     */
    public function setPassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'password.min' => 'Password must be at least 8 characters.',
            'password.confirmed' => 'Password confirmation does not match.',
        ]);

        /** @var Customer $customer */
        $customer = $request->user();
        $uuid = CentralAuthPointService::ensureCentralAuthUuid($customer);

        if (! $uuid) {
            return response()->json([
                'success' => false,
                'message' => 'Your account is not linked to HTUT Ecosystem yet.',
            ], 422);
        }

        $result = CentralAuthPointService::setPassword(
            $uuid,
            (string) $validated['password'],
            (string) $request->input('password_confirmation', $validated['password'])
        );

        if (! $result['success']) {
            $payload = [
                'success' => false,
                'message' => $result['message'],
            ];
            if (! empty($result['errors'])) {
                $payload['errors'] = $result['errors'];
            }

            return response()->json($payload, $result['status']);
        }

        $customer->refresh();
        $customer->setAttribute('has_password', true);

        return response()->json([
            'success' => true,
            'message' => $result['message'],
            'has_password' => true,
            'customer' => $customer,
        ]);
    }

    /**
     * Change existing HTUT Ecosystem password after verifying the current password.
     */
    public function changePassword(Request $request): JsonResponse
    {
        if (! $request->has('current_password') && $request->has('old_password')) {
            $request->merge(['current_password' => $request->input('old_password')]);
        }
        if (! $request->has('new_password') && $request->has('password')) {
            $request->merge(['new_password' => $request->input('password')]);
        }
        if (! $request->has('new_password_confirmation') && $request->has('password_confirmation')) {
            $request->merge(['new_password_confirmation' => $request->input('password_confirmation')]);
        }

        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'new_password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'current_password.required' => 'Current password is required.',
            'new_password.min' => 'New password must be at least 8 characters.',
            'new_password.confirmed' => 'New password confirmation does not match.',
        ]);

        /** @var Customer $customer */
        $customer = $request->user();
        $uuid = CentralAuthPointService::ensureCentralAuthUuid($customer);

        if (! $uuid) {
            return response()->json([
                'success' => false,
                'message' => 'Your account is not linked to HTUT Ecosystem yet.',
            ], 422);
        }

        $result = CentralAuthPointService::changePassword(
            $uuid,
            (string) $validated['current_password'],
            (string) $validated['new_password'],
            (string) $request->input('new_password_confirmation', $validated['new_password'])
        );

        if (! $result['success']) {
            $payload = [
                'success' => false,
                'message' => $result['message'],
            ];
            if (! empty($result['code'])) {
                $payload['code'] = $result['code'];
            }
            if (! empty($result['errors'])) {
                $payload['errors'] = $result['errors'];
            }

            return response()->json($payload, $result['status']);
        }

        $customer->refresh();
        $customer->setAttribute('has_password', true);

        return response()->json([
            'success' => true,
            'message' => $result['message'],
            'has_password' => true,
            'customer' => $customer,
        ]);
    }

    /**
     * Upload and update customer's avatar directly to DigitalOcean Spaces.
     *
     * @response 200 {"message": "Profile picture updated successfully.", "avatar": "https://...", "customer": {...}}
     */
    public function updateAvatar(Request $request): JsonResponse
    {
        $request->validate([
            'avatar' => ['required', 'image', 'mimes:jpeg,png,jpg,webp,gif', 'max:5120'], // max 5MB
        ]);

        /** @var Customer $customer */
        $customer = $request->user();

        $file = $request->file('avatar');
        $extension = $file->getClientOriginalExtension() ?: 'jpg';
        $filename = Str::uuid().'.'.$extension;

        // Store directly to DigitalOcean Spaces
        $path = $file->storeAs('avatars', $filename, 'spaces');

        if ($path === false) {
            return response()->json([
                'message' => 'Failed to upload profile picture to cloud storage.',
            ], 500);
        }

        $avatarUrl = Storage::disk('spaces')->url($path);

        $customer->update([
            'avatar' => $avatarUrl,
        ]);
        $customer->refresh();

        return response()->json([
            'message' => 'Profile picture updated successfully.',
            'avatar' => $avatarUrl,
            'customer' => $customer,
        ]);
    }

    /**
     * Send an email verification notification to a customer by email.
     *
     * Always returns success to prevent email enumeration.
     * Throttled to 3 requests per minute.
     *
     * @response 200 {"message": "If an account with that email exists and is unverified, a verification link has been sent."}
     */
    public function sendVerificationEmail(SendVerificationEmailRequest $request): JsonResponse
    {
        $customer = Customer::where('email', $request->string('email'))->first();

        if ($customer && ! $customer->hasVerifiedEmail()) {
            $customer->notify(new VerifyEmail);
        }

        return response()->json([
            'message' => 'If an account with that email exists and is unverified, a verification link has been sent.',
        ]);
    }

    /**
     * Verify the customer's email address using a signed URL.
     *
     * The frontend app opens the signed URL from the email, extracts the
     * parameters, and calls this endpoint to complete verification.
     *
     * @response 200 {"message": "Email verified successfully."}
     * @response 400 {"message": "Invalid verification link."}
     */
    public function verifyEmail(Request $request, int $id, string $hash): JsonResponse
    {
        if (! $request->hasValidSignature()) {
            return response()->json([
                'message' => 'Invalid or expired verification link.',
            ], 400);
        }

        $customer = Customer::findOrFail($id);

        if (sha1($customer->email) !== $hash) {
            return response()->json([
                'message' => 'Invalid verification link.',
            ], 400);
        }

        if ($customer->hasVerifiedEmail()) {
            return response()->json([
                'message' => 'Email is already verified.',
            ]);
        }

        $customer->markEmailAsVerified();

        return response()->json([
            'message' => 'Email verified successfully.',
        ]);
    }

    /**
     * Send a password reset link to the customer's email.
     *
     * Always returns a success response to prevent email enumeration.
     *
     * @response 200 {"message": "If an account with that email exists, a password reset link has been sent."}
     */
    public function forgotPassword(ForgotPasswordRequest $request): JsonResponse
    {
        $status = Password::broker('customers')->sendResetLink(
            $request->only('email'),
            function (Customer $user, string $token) {
                $user->notify(new CustomerResetPassword($token));
            }
        );

        return response()->json([
            'message' => trans($status),
        ]);
    }

    /**
     * Reset the customer's password using a valid token.
     *
     * @response 200 {"message": "Password has been reset successfully."}
     * @response 400 {"message": "...", "errors": {"email": [...]}}
     */
    public function resetPassword(ResetPasswordRequest $request): JsonResponse
    {
        $status = Password::broker('customers')->reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (Customer $user, string $password) {
                $user->forceFill([
                    'password' => $password,
                ])->save();
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return response()->json([
                'message' => 'Password has been reset successfully.',
            ]);
        }

        return response()->json([
            'message' => trans($status),
        ], 400);
    }
}
