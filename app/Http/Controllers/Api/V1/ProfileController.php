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
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use PragmaRX\Google2FA\Google2FA;

final class ProfileController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $pendingReset = TwoFactorResetRequest::where('requester_id', $user->id)
            ->where('status', 'pending')
            ->latest()
            ->first();

        return response()->json([
            'success' => true,
            'profile' => [
                'id' => $user->id,
                'name' => $user->name,
                'username' => $user->username,
                'email' => $user->email,
                'phone_number' => $user->phone_number,
                'role' => Role::normalize((string) ($user->role ?? 'operator')),
                'role_label' => 'Operator',
                'profile_photo_url' => $user->profile_photo_url,
                'two_factor_enabled' => $user->hasTwoFactorEnabled(),
                'two_factor_confirmed_at' => $user->two_factor_confirmed_at?->toIso8601String(),
                'has_pending_2fa_reset' => $pendingReset !== null,
            ],
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:100', Rule::unique('users', 'username')->ignore($user->id)],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone_number' => ['nullable', 'string', 'max:25'],
            'current_password' => ['nullable', 'string'],
        ]);

        // Security fix: require password confirmation whenever username or email changes!
        $sensitiveChange = $validated['username'] !== $user->username || $validated['email'] !== $user->email;
        if ($sensitiveChange) {
            if (empty($validated['current_password']) || !Hash::check($validated['current_password'], $user->password)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Password saat ini wajib diisi dengan benar untuk mengubah username atau email.',
                ], 422);
            }
        }

        $user->name = trim($validated['name']);
        $user->username = trim($validated['username']);
        $user->email = trim($validated['email']);
        $user->phone_number = trim((string) ($validated['phone_number'] ?? '')) ?: null;
        $user->save();

        return response()->json([
            'success' => true,
            'message' => 'Profil berhasil diperbarui.',
            'profile' => [
                'id' => $user->id,
                'name' => $user->name,
                'username' => $user->username,
                'email' => $user->email,
                'phone_number' => $user->phone_number,
                'role' => Role::normalize((string) ($user->role ?? 'operator')),
                'role_label' => 'Operator',
                'profile_photo_url' => $user->profile_photo_url,
                'two_factor_enabled' => $user->hasTwoFactorEnabled(),
            ],
        ]);
    }

    public function updatePassword(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'current_password.required' => 'Password saat ini wajib diisi.',
            'password.min' => 'Password baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password baru tidak cocok.',
        ]);

        if (!Hash::check($validated['current_password'], $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Password saat ini salah.',
            ], 422);
        }

        $user->password = $validated['password'];
        $user->save();

        // Revoke all other desktop tokens for security, keeping current device active
        /** @var DesktopApiToken|null $currentToken */
        $currentToken = $request->attributes->get('desktop_api_token');
        DesktopApiToken::where('user_id', $user->id)
            ->when($currentToken, static fn ($q) => $q->where('id', '!=', $currentToken->id))
            ->delete();

        return response()->json([
            'success' => true,
            'message' => 'Password berhasil diperbarui. Sesi perangkat lain telah dikeluarkan.',
        ]);
    }

    public function uploadPhoto(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $request->validate([
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        if ($user->profile_photo_path && Storage::disk('public')->exists($user->profile_photo_path)) {
            Storage::disk('public')->delete($user->profile_photo_path);
        }

        $path = $request->file('photo')->store('profile-photos', 'public');
        $user->profile_photo_path = $path;
        $user->save();

        return response()->json([
            'success' => true,
            'message' => 'Foto profil berhasil diperbarui.',
            'profile_photo_url' => $user->profile_photo_url,
        ]);
    }

    public function deletePhoto(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($user->profile_photo_path && Storage::disk('public')->exists($user->profile_photo_path)) {
            Storage::disk('public')->delete($user->profile_photo_path);
        }

        $user->profile_photo_path = null;
        $user->save();

        return response()->json([
            'success' => true,
            'message' => 'Foto profil dihapus.',
            'profile_photo_url' => null,
        ]);
    }

    public function setupTwoFactor(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($user->hasTwoFactorEnabled()) {
            return response()->json([
                'success' => false,
                'message' => '2FA sudah aktif pada akun ini.',
            ], 422);
        }

        $google2fa = new Google2FA();
        $secretKey = null;

        if ($user->two_factor_secret) {
            try {
                $secretKey = decrypt((string) $user->two_factor_secret);
            } catch (DecryptException) {
                $secretKey = null;
            }
        }

        if (!$secretKey) {
            $secretKey = $google2fa->generateSecretKey();
            $user->two_factor_secret = encrypt($secretKey);
            $user->save();
        }

        $otpauthUrl = $google2fa->getQRCodeUrl(
            config('app.name', 'Agenda Online PTPN'),
            $user->email,
            $secretKey
        );

        return response()->json([
            'success' => true,
            'secret_key' => $secretKey,
            'otpauth_url' => $otpauthUrl,
        ]);
    }

    public function enableTwoFactor(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'code' => ['required', 'string', 'size:6', 'regex:/^[0-9]{6}$/'],
        ]);

        if ($user->hasTwoFactorEnabled()) {
            return response()->json(['success' => false, 'message' => '2FA sudah aktif.'], 422);
        }

        if (!$user->two_factor_secret) {
            return response()->json(['success' => false, 'message' => 'Secret 2FA belum dibuat. Ulangi setup 2FA.'], 422);
        }

        try {
            $secretKey = decrypt((string) $user->two_factor_secret);
        } catch (DecryptException) {
            return response()->json(['success' => false, 'message' => 'Secret 2FA rusak. Ulangi setup 2FA.'], 422);
        }

        $google2fa = new Google2FA();
        if (!$google2fa->verifyKey($secretKey, $validated['code'], 2)) {
            return response()->json(['success' => false, 'message' => 'Kode verifikasi 2FA tidak valid.'], 422);
        }

        $recoveryCodes = collect(range(1, 8))
            ->map(static fn (): string => strtoupper(Str::random(10)))
            ->all();

        $user->two_factor_enabled = true;
        $user->two_factor_confirmed_at = now();
        $user->two_factor_recovery_codes = encrypt(json_encode($recoveryCodes));
        $user->save();

        return response()->json([
            'success' => true,
            'message' => '2FA berhasil diaktifkan! Simpan recovery codes berikut di tempat aman.',
            'recovery_codes' => $recoveryCodes,
        ]);
    }

    public function disableTwoFactor(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'password' => ['required', 'string'],
        ]);

        if (!Hash::check($validated['password'], $user->password)) {
            return response()->json(['success' => false, 'message' => 'Password salah.'], 422);
        }

        $user->two_factor_enabled = false;
        $user->two_factor_secret = null;
        $user->two_factor_confirmed_at = null;
        $user->two_factor_recovery_codes = null;
        if (Schema::hasColumn('users', 'two_factor_last_used_timestep')) {
            $user->two_factor_last_used_timestep = null;
        }
        $user->save();

        return response()->json([
            'success' => true,
            'message' => '2FA berhasil dinonaktifkan.',
        ]);
    }

    public function regenerateRecoveryCodes(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'password' => ['required', 'string'],
        ]);

        if (!Hash::check($validated['password'], $user->password)) {
            return response()->json(['success' => false, 'message' => 'Password salah.'], 422);
        }

        if (!$user->hasTwoFactorEnabled()) {
            return response()->json(['success' => false, 'message' => '2FA belum aktif.'], 422);
        }

        $recoveryCodes = collect(range(1, 8))
            ->map(static fn (): string => strtoupper(Str::random(10)))
            ->all();

        $user->two_factor_recovery_codes = encrypt(json_encode($recoveryCodes));
        $user->save();

        return response()->json([
            'success' => true,
            'message' => 'Recovery codes baru berhasil dibuat.',
            'recovery_codes' => $recoveryCodes,
        ]);
    }
}
