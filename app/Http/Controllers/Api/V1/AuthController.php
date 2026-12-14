<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Auth\ForgotPasswordRequest;
use App\Http\Requests\Api\V1\Auth\LoginRequest;
use App\Http\Requests\Api\V1\Auth\RegisterRequest;
use App\Http\Requests\Api\V1\Auth\ResendOtpRequest;
use App\Http\Requests\Api\V1\Auth\ResendVerificationRequest;
use App\Http\Requests\Api\V1\Auth\ResetPasswordRequest;
use App\Http\Requests\Api\V1\Auth\SendOtpRequest;
use App\Http\Requests\Api\V1\Auth\SocialLoginRequest;
use App\Http\Requests\Api\V1\Auth\VerifyEmailRequest;
use App\Http\Requests\Api\V1\Auth\VerifyOtpRequest;
use App\Http\Requests\Api\V1\Auth\VerifyPhoneRequest;
use App\Jobs\SendPasswordResetToken;
use App\Jobs\SendVerificationEmail;
use App\Models\SocialAccount;
use App\Models\User;
use App\Services\KairosAfrikaSmsService;
use Firebase\JWT\JWK;
use Firebase\JWT\JWT;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function __construct(
        protected KairosAfrikaSmsService $smsService
    ) {}

    /**
     * Register a new user.
     */
    public function register(RegisterRequest $request): JsonResponse
    {
        $user = User::create([
            'name' => $request->name,
            'email' => strtolower($request->email),
            'phone' => $request->phone,
            'password' => $request->password,
            'role' => $request->role,
            'date_of_birth' => $request->date_of_birth,
            'gender' => $request->gender,
        ]);

        // Send OTP to phone number for verification
        $otpResult = $this->smsService->sendOtp($user->phone);

        // Send email verification notification via queue
        dispatch(new SendVerificationEmail($user));

        $token = $user->createToken('mobile-app')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Account created successfully. Please verify your phone number with the OTP sent to you.',
            'data' => [
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'phone' => $user->phone,
                    'role' => $user->role,
                    'phone_verified_at' => $user->phone_verified_at,
                    'created_at' => $user->created_at,
                ],
                'token' => $token,
                'token_type' => 'Bearer',
                'otp_sent' => (bool) ($otpResult['success'] ?? false),
                'transaction_id' => $otpResult['data']['transactionId'] ?? null,
            ],
        ], 201);
    }

    /**
     * Verify phone number with OTP.
     */
    public function verifyPhone(VerifyPhoneRequest $request): JsonResponse
    {
        $user = User::where('phone', $request->phone)->first();

        if (! $user) {
            return response()->json([
                'success' => false,
                'message' => 'User not found',
            ], 404);
        }

        if ($user->phone_verified_at !== null) {
            return response()->json([
                'success' => false,
                'message' => 'Phone number already verified',
            ], 400);
        }

        // Validate OTP with Kairos Afrika
        $validationResult = $this->smsService->validateOtp($request->code, $request->phone);

        if (! $validationResult['success']) {
            return response()->json([
                'success' => false,
                'message' => $validationResult['message'],
            ], 400);
        }

        // Mark phone as verified
        $user->phone_verified_at = now();
        $user->save();

        return response()->json([
            'success' => true,
            'message' => 'Phone number verified successfully',
            'data' => [
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'phone' => $user->phone,
                    'phone_verified_at' => $user->phone_verified_at,
                ],
            ],
        ]);
    }

    /**
     * Send OTP to any phone number (for signup wizard pre-registration verification).
     */
    public function sendOtp(SendOtpRequest $request): JsonResponse
    {
        $otpResult = $this->smsService->sendOtp($request->phone);

        if (! $otpResult['success']) {
            return response()->json([
                'success' => false,
                'message' => $otpResult['message'],
            ], 500);
        }

        return response()->json([
            'success' => true,
            'message' => 'Verification code sent successfully',
            'data' => [
                'transaction_id' => $otpResult['data']['transactionId'] ?? null,
            ],
        ]);
    }

    /**
     * Verify OTP code for any phone (pre-registration, no account required).
     */
    public function verifyOtp(VerifyOtpRequest $request): JsonResponse
    {
        $validationResult = $this->smsService->validateOtp($request->code, $request->phone);

        if (! $validationResult['success']) {
            return response()->json([
                'success' => false,
                'message' => $validationResult['message'],
            ], 400);
        }

        // If user already exists (post-registration), mark phone as verified
        $user = User::where('phone', $request->phone)->first();
        if ($user && $user->phone_verified_at === null) {
            $user->phone_verified_at = now();
            $user->save();
        }

        return response()->json([
            'success' => true,
            'message' => 'Phone number verified successfully',
        ]);
    }

    /**
     * Resend OTP for phone verification.
     */
    public function resendOtp(ResendOtpRequest $request): JsonResponse
    {
        $user = User::where('phone', $request->phone)->first();

        if (! $user) {
            return response()->json([
                'success' => false,
                'message' => 'User not found',
            ], 404);
        }

        if ($user->phone_verified_at !== null) {
            return response()->json([
                'success' => false,
                'message' => 'Phone number already verified',
            ], 400);
        }

        $otpResult = $this->smsService->sendOtp($user->phone);

        if (! $otpResult['success']) {
            return response()->json([
                'success' => false,
                'message' => $otpResult['message'],
            ], 500);
        }

        return response()->json([
            'success' => true,
            'message' => 'Verification code sent successfully',
            'data' => [
                'transaction_id' => $otpResult['data']['transactionId'] ?? null,
            ],
        ]);
    }

    /**
     * Login user.
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $user = User::whereRaw('LOWER(email) = ?', [strtolower($request->email)])->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Invalid credentials'],
            ]);
        }

        $token = $user->createToken('mobile-app')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Login successful',
            'data' => [
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'phone' => $user->phone,
                    'role' => $user->role,
                    'phone_verified_at' => $user->phone_verified_at,
                ],
                'token' => $token,
                'token_type' => 'Bearer',
            ],
        ]);
    }

    /**
     * Authenticate a user via a social provider (Google, Apple, etc.).
     *
     * Verifies the provider's ID token, finds or creates a user,
     * and returns a Sanctum token.
     */
    public function socialLogin(SocialLoginRequest $request): JsonResponse
    {
        $providerData = match ($request->provider) {
            'google' => $this->verifyGoogleToken($request->id_token),
            'facebook' => $this->verifyFacebookToken($request->id_token),
            'apple' => $this->verifyAppleToken($request->id_token),
            default => null,
        };

        if (! $providerData) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid or expired token',
            ], 401);
        }

        $isNewUser = false;

        // Look up by provider_id in social_accounts first
        $socialAccount = SocialAccount::where('provider', $request->provider)
            ->where('provider_id', $providerData['provider_id'])
            ->first();

        if ($socialAccount) {
            $user = $socialAccount->user;

            // Update avatar if changed
            if ($providerData['avatar'] && $providerData['avatar'] !== $socialAccount->avatar_url) {
                $socialAccount->update(['avatar_url' => $providerData['avatar']]);
            }
        } else {
            $email = $providerData['email'] ?? null;
            $email = is_string($email) && $email !== '' ? $email : null;

            // Apple drops the email claim after the first authorization. A
            // missing email can only sign in a social account we already stored.
            $user = $email !== null
                ? User::where('email', $email)->first()
                : null;

            if ($user) {
                $user->socialAccounts()->create([
                    'provider' => $request->provider,
                    'provider_id' => $providerData['provider_id'],
                    'provider_email' => $email,
                    'avatar_url' => $providerData['avatar'],
                ]);
            } elseif ($email === null) {
                Log::warning('Social login rejected: token has no email for a new account', [
                    'provider' => $request->provider,
                ]);

                return response()->json([
                    'success' => false,
                    'message' => 'Invalid or expired token',
                ], 401);
            } else {
                $user = User::create([
                    'name' => $providerData['name'],
                    'email' => $email,
                    'password' => Str::random(32),
                    'avatar' => $providerData['avatar'],
                    'role' => $request->input('role', 'customer'),
                ]);

                // Mark email as verified (not mass-assignable for security)
                $user->forceFill(['email_verified_at' => now()])->save();

                $user->socialAccounts()->create([
                    'provider' => $request->provider,
                    'provider_id' => $providerData['provider_id'],
                    'provider_email' => $email,
                    'avatar_url' => $providerData['avatar'],
                ]);

                $isNewUser = true;
            }
        }

        $token = $user->createToken('mobile-app')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Login successful',
            'data' => [
                'token_type' => 'Bearer',
                'token' => $token,
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'phone' => $user->phone,
                    'avatar' => $user->avatar,
                    'role' => $user->role,
                    'email_verified_at' => $user->email_verified_at,
                    'phone_verified_at' => $user->phone_verified_at,
                    'is_new_user' => $isNewUser,
                ],
            ],
        ]);
    }

    /**
     * Verify a Google ID token via Google's tokeninfo endpoint.
     *
     * @return array{provider_id: string, email: string, name: string, avatar: string|null}|null
     */
    private function verifyGoogleToken(string $idToken): ?array
    {
        try {
            $response = Http::get('https://oauth2.googleapis.com/tokeninfo', [
                'id_token' => $idToken,
            ]);

            if ($response->failed()) {
                return null;
            }

            $payload = $response->json();

            // Fail closed when GOOGLE_CLIENT_ID is missing — without it we cannot
            // verify the token was issued for our app, so any Google token would
            // otherwise be accepted.
            $clientId = config('services.google.client_id');
            if (empty($clientId)) {
                Log::error('Google social login rejected: services.google.client_id is not configured');

                return null;
            }

            if (($payload['aud'] ?? null) !== $clientId) {
                Log::warning('Google token audience mismatch', [
                    'expected' => $clientId,
                    'got' => $payload['aud'] ?? 'missing',
                ]);

                return null;
            }

            // Reject tokens not issued by Google. Google sets iss to one of these
            // two literal values; anything else means the token is not from Google.
            $allowedIssuers = ['accounts.google.com', 'https://accounts.google.com'];
            if (! in_array($payload['iss'] ?? null, $allowedIssuers, true)) {
                Log::warning('Google token issuer mismatch', [
                    'got' => $payload['iss'] ?? 'missing',
                ]);

                return null;
            }

            // Reject tokens where Google has not verified the email address.
            // A Google Workspace admin can set a primary email to any value
            // without proving ownership; only email_verified=true means Google
            // itself vouches for the email-to-account binding.
            if (filter_var($payload['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN) !== true) {
                Log::warning('Google token rejected: email_verified is not true', [
                    'email' => $payload['email'] ?? 'missing',
                ]);

                return null;
            }

            // Ensure we have the required fields
            if (empty($payload['sub']) || empty($payload['email'])) {
                return null;
            }

            return [
                'provider_id' => $payload['sub'],
                'email' => $payload['email'],
                'name' => $payload['name'] ?? $payload['email'],
                'avatar' => $payload['picture'] ?? null,
            ];
        } catch (\Exception $e) {
            Log::error('Google token verification failed', ['error' => $e->getMessage()]);

            return null;
        }
    }

    /**
     * Verify a Facebook user-access-token via Facebook's debug_token + /me endpoints.
     *
     * Returns a normalized payload matching verifyGoogleToken's contract on success,
     * or null on any failure (invalid token, network error, missing email, missing config).
     *
     * @return array{provider_id: string, email: string, name: string, avatar: string|null}|null
     */
    private function verifyFacebookToken(string $accessToken): ?array
    {
        $appId = config('services.facebook.app_id');
        $appSecret = config('services.facebook.app_secret');

        // Fail closed when either credential is missing — without both, we cannot
        // call debug_token, so any FB token would otherwise be accepted.
        if (empty($appId) || empty($appSecret)) {
            Log::error('Facebook social login rejected: services.facebook.app_id or app_secret is not configured');

            return null;
        }

        try {
            // Step A: validate the user token via debug_token, authenticated as our app.
            $debugResponse = Http::get('https://graph.facebook.com/debug_token', [
                'input_token' => $accessToken,
                'access_token' => "{$appId}|{$appSecret}",
            ]);

            if ($debugResponse->failed()) {
                Log::error('Facebook debug_token request failed', [
                    'status' => $debugResponse->status(),
                ]);

                return null;
            }

            $debugData = $debugResponse->json('data') ?? [];

            if (($debugData['is_valid'] ?? false) !== true) {
                Log::warning('Facebook token rejected: is_valid is not true', [
                    'is_valid' => $debugData['is_valid'] ?? 'missing',
                ]);

                return null;
            }

            if (($debugData['app_id'] ?? null) !== $appId) {
                Log::warning('Facebook token rejected: app_id mismatch', [
                    'expected' => $appId,
                    'got' => $debugData['app_id'] ?? 'missing',
                ]);

                return null;
            }

            // Facebook returns expires_at: 0 for never-expiring tokens.
            // Only reject if expires_at is set, non-zero, and in the past.
            $expiresAt = $debugData['expires_at'] ?? 0;
            if ($expiresAt !== 0 && $expiresAt < time()) {
                Log::warning('Facebook token rejected: expired', [
                    'expires_at' => $expiresAt,
                    'now' => time(),
                ]);

                return null;
            }

            // Step B: fetch the user profile (id, name, email, picture).
            $meResponse = Http::get('https://graph.facebook.com/me', [
                'fields' => 'id,name,email,picture.type(large)',
                'access_token' => $accessToken,
            ]);

            if ($meResponse->failed()) {
                Log::error('Facebook /me request failed', [
                    'status' => $meResponse->status(),
                ]);

                return null;
            }

            $payload = $meResponse->json();

            // No-email gate (Q1 hard-reject): Facebook can return a profile without
            // email if the user declined the email permission. Reject closed to
            // preserve the codebase invariant that users.email is non-null.
            $email = $payload['email'] ?? null;
            if (empty($email)) {
                Log::warning('Facebook token rejected: no email returned (user denied permission)', [
                    'fb_user_id' => $payload['id'] ?? 'missing',
                ]);

                return null;
            }

            return [
                'provider_id' => (string) $payload['id'],
                'email' => $email,
                'name' => $payload['name'] ?? 'Facebook User',
                'avatar' => $payload['picture']['data']['url'] ?? null,
            ];
        } catch (\Exception $e) {
            Log::error('Facebook token verification failed', ['error' => $e->getMessage()]);

            return null;
        }
    }

    /**
     * Verify an Apple identity token against Apple's public keys.
     *
     * shortcut: no nonce check, the shipped iOS app does not send one. Require a nonce once the app hashes and sends it.
     *
     * @return array{provider_id: string, email: string|null, name: string, avatar: null}|null
     */
    private function verifyAppleToken(string $idToken): ?array
    {
        $clientId = config('services.apple.client_id');
        if (! is_string($clientId) || $clientId === '') {
            Log::error('Apple social login rejected: services.apple.client_id is not configured');

            return null;
        }

        try {
            $response = Http::timeout(5)
                ->withOptions(['allow_redirects' => false])
                ->get('https://appleid.apple.com/auth/keys');

            if ($response->failed()) {
                Log::error('Apple JWKS request failed', ['status' => $response->status()]);

                return null;
            }

            $jwks = $response->json();
            if (! is_array($jwks) || empty($jwks['keys']) || ! is_array($jwks['keys'])) {
                Log::error('Apple JWKS response was not a key set');

                return null;
            }

            $payload = JWT::decode($idToken, JWK::parseKeySet($jwks, 'RS256'));

            if (($payload->iss ?? null) !== 'https://appleid.apple.com') {
                Log::warning('Apple token issuer mismatch', [
                    'got' => $payload->iss ?? 'missing',
                ]);

                return null;
            }

            $aud = $payload->aud ?? null;
            $audiences = is_array($aud) ? $aud : [$aud];
            if (! in_array($clientId, $audiences, true)) {
                Log::warning('Apple token audience mismatch', [
                    'expected' => $clientId,
                    'got' => is_string($aud) ? $aud : 'missing',
                ]);

                return null;
            }

            $sub = $payload->sub ?? null;
            if (! is_string($sub) || $sub === '') {
                return null;
            }

            $email = isset($payload->email) && is_string($payload->email) && $payload->email !== ''
                ? $payload->email
                : null;

            if ($email !== null) {
                if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    return null;
                }

                $verified = $payload->email_verified ?? false;
                if ($verified !== true && $verified !== 'true') {
                    Log::warning('Apple token rejected: email_verified is not true');

                    return null;
                }
            }

            return [
                'provider_id' => $sub,
                'email' => $email,
                'name' => $this->nameFromAppleEmail($email),
                'avatar' => null,
            ];
        } catch (\Exception $e) {
            Log::error('Apple token verification failed', ['error' => $e->getMessage()]);

            return null;
        }
    }

    private function nameFromAppleEmail(?string $email): string
    {
        if ($email === null || str_ends_with(strtolower($email), '@privaterelay.appleid.com')) {
            return 'Apple User';
        }

        $local = strstr($email, '@', true);

        return is_string($local) && $local !== '' ? $local : 'Apple User';
    }

    /**
     * Logout user (revoke current token).
     */
    public function logout(): JsonResponse
    {
        auth()->user()->currentAccessToken()->delete();

        return response()->json([
            'success' => true,
            'message' => 'Logged out successfully',
        ]);
    }

    /**
     * Get all user tokens.
     */
    public function tokens(): JsonResponse
    {
        $tokens = auth()->user()->tokens->map(function ($token) {
            return [
                'id' => $token->id,
                'name' => $token->name,
                'last_used_at' => $token->last_used_at,
                'created_at' => $token->created_at,
            ];
        });

        return response()->json([
            'success' => true,
            'data' => ['tokens' => $tokens],
        ]);
    }

    /**
     * Revoke a specific token.
     */
    public function revokeToken(int $id): JsonResponse
    {
        $deleted = auth()->user()->tokens()->where('id', $id)->delete();

        if (! $deleted) {
            return response()->json([
                'success' => false,
                'message' => 'Token not found',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Token revoked successfully',
        ]);
    }

    /**
     * Revoke all user tokens.
     */
    public function revokeAllTokens(): JsonResponse
    {
        auth()->user()->tokens()->delete();

        return response()->json([
            'success' => true,
            'message' => 'All tokens revoked successfully',
        ]);
    }

    /**
     * Send password reset link.
     */
    public function forgotPassword(ForgotPasswordRequest $request): JsonResponse
    {
        $user = User::whereRaw('LOWER(email) = ?', [strtolower($request->email)])->first();

        if (! $user) {
            return response()->json([
                'success' => false,
                'message' => 'User not found',
            ], 404);
        }

        // Dispatch password reset token job to queue
        dispatch(new SendPasswordResetToken($user, $request->email));

        return response()->json([
            'success' => true,
            'message' => 'Password reset code sent to your email',
        ]);
    }

    /**
     * Reset password.
     */
    public function resetPassword(ResetPasswordRequest $request): JsonResponse
    {
        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function ($user, $password) {
                $user->forceFill([
                    'password' => $password,
                    'remember_token' => Str::random(60),
                ])->save();
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return response()->json([
                'success' => true,
                'message' => 'Password reset successfully',
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'Invalid or expired token',
        ], 400);
    }

    /**
     * Verify email using signed URL.
     *
     * Returns a branded HTML page that auto-redirects to the mobile app
     * via deep link (surprisemoi://email-verified).
     */
    public function verifyEmail(VerifyEmailRequest $request): Response
    {
        $user = User::findOrFail($request->route('id'));
        $deepLink = config('deep_links.scheme').'://email-verified';

        if (! hash_equals((string) $request->route('hash'), sha1($user->getEmailForVerification()))) {
            return response()->view('auth.email-verified', [
                'success' => false,
                'title' => 'Invalid Link',
                'message' => 'This verification link is invalid or has expired. Please request a new one from the app.',
                'deepLink' => null,
            ], 403);
        }

        if ($user->hasVerifiedEmail()) {
            return response()->view('auth.email-verified', [
                'success' => true,
                'title' => 'Already Verified',
                'message' => 'Your email address has already been verified. You can continue using the app.',
                'deepLink' => $deepLink,
            ]);
        }

        if ($user->markEmailAsVerified()) {
            event(new Verified($user));
        }

        return response()->view('auth.email-verified', [
            'success' => true,
            'title' => 'Email Verified!',
            'message' => 'Your email address has been verified successfully. You can now enjoy the full Surprise moi experience.',
            'deepLink' => $deepLink,
        ]);
    }

    /**
     * Resend email verification code.
     */
    public function resendVerification(ResendVerificationRequest $request): JsonResponse
    {
        $user = User::whereRaw('LOWER(email) = ?', [strtolower($request->email)])->first();

        if (! $user) {
            return response()->json([
                'success' => false,
                'message' => 'User not found',
            ], 404);
        }

        if ($user->hasVerifiedEmail()) {
            return response()->json([
                'success' => false,
                'message' => 'Email already verified',
            ], 400);
        }

        // Send email verification notification via queue
        dispatch(new SendVerificationEmail($user));

        return response()->json([
            'success' => true,
            'message' => 'Verification email sent successfully',
        ]);
    }
}
