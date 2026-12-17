<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\DesktopApiToken;
use App\Support\Role;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

final class AuthenticateDesktopToken
{
    /**
     * Authenticate incoming Desktop API Bearer token and optionally enforce role scope.
     */
    public function handle(Request $request, Closure $next, ?string $requiredRole = null): Response
    {
        $bearer = $request->bearerToken();
        if (!$bearer) {
            return response()->json([
                'success' => false,
                'code' => 'UNAUTHENTICATED',
                'message' => 'Token autentikasi tidak ditemukan. Silakan login kembali.',
            ], 401);
        }

        $tokenRecord = DesktopApiToken::findValid($bearer);
        if (!$tokenRecord || !$tokenRecord->user) {
            return response()->json([
                'success' => false,
                'code' => 'INVALID_TOKEN',
                'message' => 'Sesi token tidak valid atau sudah kedaluwarsa. Silakan login kembali.',
            ], 401);
        }

        $user = $tokenRecord->user;

        if ($requiredRole !== null) {
            $normalizedUserRole = Role::normalize((string) ($user->role ?? ''));
            $normalizedRequired = Role::normalize($requiredRole);

            if ($normalizedUserRole !== $normalizedRequired || !$tokenRecord->hasAbility("desktop:{$normalizedRequired}")) {
                return response()->json([
                    'success' => false,
                    'code' => 'FORBIDDEN_ROLE',
                    'message' => 'Akses ditolak. Akun Anda tidak memiliki izin untuk modul ini.',
                ], 403);
            }
        }

        // Bind authenticated user & token for controllers, helpers, and observers
        Auth::setUser($user);
        $request->setUserResolver(static fn () => $user);
        $request->attributes->set('desktop_api_token', $tokenRecord);

        // Throttle last_used_at writes (at most once every 5 minutes) to keep VPS DB light
        if ($tokenRecord->last_used_at === null || $tokenRecord->last_used_at->lt(now()->subMinutes(5))) {
            $tokenRecord->forceFill(['last_used_at' => now()])->saveQuietly();
        }

        return $next($request);
    }
}
