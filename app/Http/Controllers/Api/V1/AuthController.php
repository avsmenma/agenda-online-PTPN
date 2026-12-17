<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\DesktopApiToken;
use App\Models\TwoFactorResetRequest;
use App\Models\User;
use App\Support\Role;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;

final class AuthController extends Controller
{
    private const CHALLENGE_PREFIX = 'desktop_2fa_challenge:';
    private const CHALLENGE_TTL_MINUTES = 10;

    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'username' => ['required', 'string', 'max:150'],
            'password' => ['required', 'string', 'min:6'],
            'device_name' => ['nullable', 'string', 'max:120'],
        ], [
            'username.required' => 'Username atau email wajib diisi.',
            'password.required' => 'Password wajib diisi.',
        ]);

        $loginKey = Str::transliterate(Str::lower(trim($validated['username'])) . '|' . $request->ip());
        if (RateLimiter::tooManyAttempts('desktop-login:' . $loginKey, 5)) {
            $seconds = RateLimiter::availableIn('desktop-login:' . $loginKey);
            return response()->json([
                'success' => false,
                'code' => 'RATE_LIMITED',
                'message' => "Terlalu banyak percobaan login. Coba lagi dalam {$seconds} detik.",
            ], 429);
        }

        $identifier = trim($validated['username']);
        $user = User::where('username', $identifier)
            ->orWhere('email', $identifier)
            ->first();

        if (!$user || !Hash::check($validated['password'], $user->password)) {
            RateLimiter::hit('desktop-login:' . $loginKey, 300);
            return response()->json([
                'success' => false,
                'code' => 'INVALID_CREDENTIALS',
                'message' => 'Username/email atau password salah.',
            ], 422);
        }

        // Strict Operator-only server-side enforcement BEFORE issuing any challenge or token
        $normalizedRole = Role::normalize((string) ($user->role ?? ''));
        if ($normalizedRole !== 'operator') {
            RateLimiter::clear('desktop-login:' . $loginKey);
            return response()->json([
                'success' => false,
                'code' => 'FORBIDDEN_ROLE',
                'message' => 'Akses ditolak. Aplikasi Desktop ini khusus untuk akun role Operator.',
            ], 403);
        }

        RateLimiter::clear('desktop-login:' . $loginKey);

        $deviceName = trim((string) ($validated['device_name'] ?? 'Agenda Desktop Operator'));

        if ($user->hasTwoFactorEnabled()) {
            $challengeToken = Str::random(48);
            Cache::put(
                self::CHALLENGE_PREFIX . $challengeToken,
                [
                    'user_id' => $user->id,
                    'device_name' => $deviceName,
                ],
                now()->addMinutes(self::CHALLENGE_TTL_MINUTES)
            );

            $hasPendingReset = TwoFactorResetRequest::where('requester_id', $user->id)
                ->where('status', 'pending')
                ->exists();

            return response()->json([
                'success' => true,
                'requires_2fa' => true,
                'challenge_token' => $challengeToken,
                'has_pending_reset_request' => $hasPendingReset,
                'message' => 'Masukkan kode 6 digit dari aplikasi authenticator Anda.',
            ]);
        }

        $issued = DesktopApiToken::issue($user, $deviceName, ['desktop:operator']);

        return response()->json([
            'success' => true,
            'requires_2fa' => false,
            'token' => $issued['plain_text_token'],
            'expires_at' => $issued['token']->expires_at?->toIso8601String(),
            'user' => $this->serializeUser($user),
        ]);
    }

    public function verifyTwoFactor(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'challenge_token' => ['required', 'string', 'size:48'],
            'code' => ['required', 'string', 'size:6', 'regex:/^[0-9]{6}$/'],
        ], [
            'code.required' => 'Kode 2FA wajib diisi.',
            'code.size' => 'Kode 2FA harus 6 digit angka.',
            'code.regex' => 'Kode 2FA harus berupa 6 digit angka.',
        ]);

        $challengeKey = self::CHALLENGE_PREFIX . $validated['challenge_token'];
        $challenge = Cache::get($challengeKey);
        if (!is_array($challenge) || empty($challenge['user_id'])) {
            return response()->json([
                'success' => false,
                'code' => 'CHALLENGE_EXPIRED',
                'message' => 'Sesi verifikasi 2FA telah kedaluwarsa. Silakan login ulang.',
            ], 401);
        }

        /** @var User|null $user */
        $user = User::find((int) $challenge['user_id']);
        if (!$user || Role::normalize((string) ($user->role ?? '')) !== 'operator') {
            Cache::forget($challengeKey);
            return response()->json([
                'success' => false,
                'code' => 'FORBIDDEN_ROLE',
                'message' => 'Akun tidak valid atau bukan Operator.',
            ], 403);
        }

        $throttleKey = 'desktop-2fa:' . $user->id;
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            return response()->json([
                'success' => false,
                'code' => 'RATE_LIMITED',
                'message' => "Terlalu banyak percobaan kode 2FA. Coba lagi dalam {$seconds} detik.",
            ], 429);
        }

        try {
            $secretKey = decrypt((string) $user->two_factor_secret);
        } catch (DecryptException) {
            return response()->json([
                'success' => false,
                'code' => 'TWO_FACTOR_CORRUPT',
                'message' => 'Konfigurasi 2FA tidak dapat dibaca. Silakan ajukan reset 2FA.',
            ], 422);
        }

        $google2fa = new Google2FA();
        $hasTimestepCol = Schema::hasColumn('users', 'two_factor_last_used_timestep');

        if ($hasTimestepCol) {
            $timestamp = $google2fa->verifyKeyNewer(
                $secretKey,
                $validated['code'],
                $user->two_factor_last_used_timestep,
                1
            );
            $valid = $timestamp !== false;
        } else {
            $timestamp = false;
            $valid = (bool) $google2fa->verifyKey($secretKey, $validated['code'], 1);
        }

        if (!$valid) {
            RateLimiter::hit($throttleKey, 600);
            return response()->json([
                'success' => false,
                'code' => 'INVALID_2FA_CODE',
                'message' => 'Kode verifikasi 2FA tidak valid atau sudah pernah digunakan.',
            ], 422);
        }

        if ($hasTimestepCol && is_int($timestamp)) {
            $user->forceFill(['two_factor_last_used_timestep' => $timestamp])->saveQuietly();
        }

        RateLimiter::clear($throttleKey);
        Cache::forget($challengeKey);

        $issued = DesktopApiToken::issue(
            $user,
            (string) ($challenge['device_name'] ?? 'Agenda Desktop Operator'),
            ['desktop:operator']
        );

        return response()->json([
            'success' => true,
            'token' => $issued['plain_text_token'],
            'expires_at' => $issued['token']->expires_at?->toIso8601String(),
            'user' => $this->serializeUser($user),
        ]);
    }

    public function verifyRecoveryCode(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'challenge_token' => ['required', 'string', 'size:48'],
            'recovery_code' => ['required', 'string', 'min:8', 'max:20'],
        ]);

        $challengeKey = self::CHALLENGE_PREFIX . $validated['challenge_token'];
        $challenge = Cache::get($challengeKey);
        if (!is_array($challenge) || empty($challenge['user_id'])) {
            return response()->json([
                'success' => false,
                'code' => 'CHALLENGE_EXPIRED',
                'message' => 'Sesi verifikasi 2FA telah kedaluwarsa. Silakan login ulang.',
            ], 401);
        }

        /** @var User|null $user */
        $user = User::find((int) $challenge['user_id']);
        if (!$user || Role::normalize((string) ($user->role ?? '')) !== 'operator') {
            Cache::forget($challengeKey);
            return response()->json([
                'success' => false,
                'code' => 'FORBIDDEN_ROLE',
                'message' => 'Akun tidak valid.',
            ], 403);
        }

        $throttleKey = 'desktop-2fa:' . $user->id;
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            return response()->json([
                'success' => false,
                'code' => 'RATE_LIMITED',
                'message' => "Terlalu banyak percobaan. Coba lagi dalam {$seconds} detik.",
            ], 429);
        }

        try {
            $decoded = json_decode(decrypt((string) $user->two_factor_recovery_codes), true);
            $codes = is_array($decoded) ? $decoded : [];
        } catch (DecryptException) {
            $codes = [];
        }

        $inputCode = strtoupper(trim($validated['recovery_code']));
        $matchedIndex = null;
        foreach ($codes as $idx => $storedCode) {
            if (is_string($storedCode) && hash_equals(strtoupper($storedCode), $inputCode)) {
                $matchedIndex = $idx;
                break;
            }
        }

        if ($matchedIndex === null) {
            RateLimiter::hit($throttleKey, 600);
            return response()->json([
                'success' => false,
                'code' => 'INVALID_RECOVERY_CODE',
                'message' => 'Recovery code tidak valid atau sudah digunakan.',
            ], 422);
        }

        unset($codes[$matchedIndex]);
        $user->two_factor_recovery_codes = encrypt(json_encode(array_values($codes)));
        $user->save();

        RateLimiter::clear($throttleKey);
        Cache::forget($challengeKey);

        $issued = DesktopApiToken::issue(
            $user,
            (string) ($challenge['device_name'] ?? 'Agenda Desktop Operator'),
            ['desktop:operator']
        );

        return response()->json([
            'success' => true,
            'token' => $issued['plain_text_token'],
            'expires_at' => $issued['token']->expires_at?->toIso8601String(),
            'remaining_recovery_codes' => count($codes),
            'user' => $this->serializeUser($user),
        ]);
    }

    public function requestTwoFactorReset(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'challenge_token' => ['required', 'string', 'size:48'],
            'reason' => ['required', 'string', 'min:10', 'max:500'],
        ], [
            'reason.required' => 'Alasan pengajuan reset 2FA wajib diisi.',
            'reason.min' => 'Alasan pengajuan minimal 10 karakter.',
        ]);

        $challenge = Cache::get(self::CHALLENGE_PREFIX . $validated['challenge_token']);
        if (!is_array($challenge) || empty($challenge['user_id'])) {
            return response()->json([
                'success' => false,
                'message' => 'Sesi verifikasi 2FA telah kedaluwarsa. Silakan login ulang.',
            ], 401);
        }

        $user = User::find((int) $challenge['user_id']);
        if (!$user || !$user->hasTwoFactorEnabled()) {
            return response()->json([
                'success' => false,
                'message' => 'Akun ini tidak memiliki 2FA aktif.',
            ], 422);
        }

        $alreadyPending = TwoFactorResetRequest::where('requester_id', $user->id)
            ->where('status', 'pending')
            ->exists();

        if ($alreadyPending) {
            return response()->json([
                'success' => false,
                'message' => 'Anda sudah memiliki pengajuan reset 2FA yang sedang diproses Programmer.',
            ], 422);
        }

        TwoFactorResetRequest::create([
            'requester_id' => $user->id,
            'reason' => trim($validated['reason']),
            'status' => 'pending',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Pengajuan reset 2FA berhasil dikirim ke Programmer.',
        ], 201);
    }

    public function me(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return response()->json([
            'success' => true,
            'user' => $this->serializeUser($user),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        /** @var DesktopApiToken|null $token */
        $token = $request->attributes->get('desktop_api_token');
        $token?->delete();

        return response()->json([
            'success' => true,
            'message' => 'Berhasil keluar dari sesi desktop.',
        ]);
    }

    private function serializeUser(User $user): array
    {
        return [
            'id' => $user->id,
            'username' => $user->username,
            'name' => $user->name,
            'email' => $user->email,
            'phone_number' => $user->phone_number,
            'role' => Role::normalize((string) ($user->role ?? 'operator')),
            'role_label' => 'Operator',
            'profile_photo_url' => $user->profile_photo_url,
            'two_factor_enabled' => $user->hasTwoFactorEnabled(),
        ];
    }
}
