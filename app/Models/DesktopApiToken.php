<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

final class DesktopApiToken extends Model
{
    protected $table = 'desktop_api_tokens';

    protected $fillable = [
        'user_id',
        'name',
        'token_hash',
        'abilities',
        'last_used_at',
        'expires_at',
    ];

    protected $hidden = [
        'token_hash',
    ];

    protected function casts(): array
    {
        return [
            'abilities' => 'array',
            'last_used_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Issue a new cryptographically random API token (plaintext returned once, only SHA-256 stored).
     *
     * @param  list<string>  $abilities
     * @return array{plain_text_token: string, token: self}
     */
    public static function issue(
        User $user,
        string $deviceName = 'Agenda Desktop',
        array $abilities = ['desktop:operator'],
        int $ttlDays = 30
    ): array {
        $secret = Str::random(48);
        $hash = hash('sha256', $secret);

        $record = self::create([
            'user_id' => $user->id,
            'name' => mb_substr(trim($deviceName) ?: 'Agenda Desktop', 0, 120),
            'token_hash' => $hash,
            'abilities' => array_values(array_unique($abilities)),
            'last_used_at' => now(),
            'expires_at' => now()->addDays($ttlDays),
        ]);

        return [
            'plain_text_token' => $record->id . '|' . $secret,
            'token' => $record,
        ];
    }

    /**
     * Lookup a valid, unexpired token from an incoming Bearer token string.
     */
    public static function findValid(string $plainTextToken): ?self
    {
        $plainTextToken = trim($plainTextToken);
        if ($plainTextToken === '') {
            return null;
        }

        if (str_contains($plainTextToken, '|')) {
            [$idPart, $secret] = explode('|', $plainTextToken, 2);
            if (!ctype_digit($idPart) || $secret === '') {
                return null;
            }
            $record = self::with('user')->find((int) $idPart);
            if (!$record || !hash_equals($record->token_hash, hash('sha256', $secret))) {
                return null;
            }
        } else {
            $record = self::with('user')
                ->where('token_hash', hash('sha256', $plainTextToken))
                ->first();
            if (!$record) {
                return null;
            }
        }

        if ($record->expires_at !== null && $record->expires_at->isPast()) {
            return null;
        }

        return $record;
    }

    public function hasAbility(string $ability): bool
    {
        $abilities = $this->abilities ?? [];
        return in_array('*', $abilities, true) || in_array($ability, $abilities, true);
    }
}
