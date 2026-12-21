<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Bagian;
use App\Models\DesktopApiToken;
use App\Models\Dokumen;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

final class DesktopApiV1OperatorTest extends TestCase
{
    use RefreshDatabase;

    private function makeOperator(array $overrides = []): User
    {
        return User::create(array_merge([
            'name' => 'Operator Test',
            'username' => 'operator_test',
            'email' => 'operator@test.local',
            'password' => Hash::make('secret1234'),
            'role' => 'operator',
        ], $overrides));
    }

    private function issueToken(User $user): string
    {
        return DesktopApiToken::issue($user, 'Test PC', ['desktop:operator'])['plain_text_token'];
    }

    public function test_health_endpoint_is_public(): void
    {
        $this->getJson('/api/v1/health')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('api_version', '1.0');
    }

    public function test_login_issues_token_for_operator_and_rejects_non_operator(): void
    {
        $this->makeOperator();
        User::create([
            'name' => 'Verifikasi User',
            'username' => 'verif_user',
            'email' => 'verif@test.local',
            'password' => Hash::make('secret1234'),
            'role' => 'team_verifikasi',
        ]);

        // Wrong password
        $this->postJson('/api/v1/auth/login', [
            'username' => 'operator_test',
            'password' => 'wrongpass',
        ])->assertStatus(422)->assertJsonPath('code', 'INVALID_CREDENTIALS');

        // Non-operator blocked with 403
        $this->postJson('/api/v1/auth/login', [
            'username' => 'verif_user',
            'password' => 'secret1234',
        ])->assertStatus(403)->assertJsonPath('code', 'FORBIDDEN_ROLE');

        // Operator succeeds
        $res = $this->postJson('/api/v1/auth/login', [
            'username' => 'operator_test',
            'password' => 'secret1234',
            'device_name' => 'Windows Test',
        ])->assertOk()->assertJsonPath('requires_2fa', false);

        $token = $res->json('token');
        $this->assertNotEmpty($token);

        // Authenticated /me works
        $this->withToken($token)
            ->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('user.username', 'operator_test');

        // Logout revokes token
        $this->withToken($token)->postJson('/api/v1/auth/logout')->assertOk();
        $this->withToken($token)->getJson('/api/v1/auth/me')->assertStatus(401);
    }

    public function test_login_with_2fa_challenge_and_totp_verification(): void
    {
        $google2fa = new Google2FA();
        $secret = $google2fa->generateSecretKey();

        $this->makeOperator([
            'two_factor_enabled' => true,
            'two_factor_secret' => encrypt($secret),
            'two_factor_confirmed_at' => now(),
            'two_factor_recovery_codes' => encrypt(json_encode(['RECOVERY01', 'RECOVERY02'])),
        ]);

        $loginRes = $this->postJson('/api/v1/auth/login', [
            'username' => 'operator_test',
            'password' => 'secret1234',
        ])->assertOk()->assertJsonPath('requires_2fa', true);

        $challenge = $loginRes->json('challenge_token');
        $validCode = $google2fa->getCurrentOtp($secret);

        $verifyRes = $this->postJson('/api/v1/auth/2fa/verify', [
            'challenge_token' => $challenge,
            'code' => $validCode,
        ])->assertOk();

        $this->assertNotEmpty($verifyRes->json('token'));
    }

    public function test_operator_crud_inline_update_safe_url_and_delete_guard(): void
    {
        $operator = $this->makeOperator();
        $token = $this->issueToken($operator);

        Bagian::create(['kode' => 'SKH', 'nama' => 'Sekretariat & Hukum', 'is_active' => true]);

        // Create draft document
        $created = $this->withToken($token)
            ->postJson('/api/v1/operator/documents', [
                'uraian_spp' => 'Pembayaran Kontrak A',
                'bagian' => 'SKH',
            ])
            ->assertStatus(201)
            ->assertJsonPath('success', true);

        $docId = (int) $created->json('id');
        $this->assertGreaterThan(0, $docId);

        // Inline update nilai_rupiah + dibayar_kepada
        $this->withToken($token)
            ->patchJson("/api/v1/operator/documents/{$docId}", [
                'field' => 'nilai_rupiah',
                'value' => '15.500.000',
            ])
            ->assertOk()
            ->assertJsonPath('row.nilai_rupiah', '15500000.00');

        $this->withToken($token)
            ->patchJson("/api/v1/operator/documents/{$docId}", [
                'field' => 'dibayar_kepada',
                'value' => 'PT Maju Jaya',
            ])
            ->assertOk();

        // Paginated index & search returns created document
        $this->withToken($token)
            ->getJson('/api/v1/operator/documents?search=PT+Maju+Jaya')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $docId);

        // Reject javascript: XSS link
        $this->withToken($token)
            ->patchJson("/api/v1/operator/documents/{$docId}", [
                'field' => 'link',
                'value' => 'javascript:alert(1)',
            ])
            ->assertStatus(422);

        // Paid document cannot be deleted
        $paidDoc = Dokumen::create([
            'nomor_agenda' => '999_2026',
            'bulan' => 'Desember',
            'tahun' => 2026,
            'status' => 'completed',
            'status_pembayaran' => 'sudah_dibayar',
            'created_by' => 'operator',
            'current_handler' => 'pembayaran',
        ]);
        $this->withToken($token)
            ->deleteJson("/api/v1/operator/documents/{$paidDoc->id}")
            ->assertStatus(403);

        // Draft document can be deleted
        $this->withToken($token)
            ->deleteJson("/api/v1/operator/documents/{$docId}")
            ->assertOk();

        $this->assertDatabaseMissing('dokumens', ['id' => $docId]);
    }

    public function test_column_preferences_rekapan_analytics_and_json_csv_import(): void
    {
        $operator = $this->makeOperator();
        $token = $this->issueToken($operator);

        Bagian::create(['kode' => 'SKH', 'nama' => 'Sekretariat', 'is_active' => true]);

        // Save column preferences
        $this->withToken($token)
            ->putJson('/api/v1/operator/preferences/columns', [
                'columns' => ['nomor_agenda', 'nomor_spp', 'uraian_spp', 'nilai_rupiah'],
                'frozen_left' => ['nomor_agenda'],
                'frozen_right' => [],
            ])
            ->assertOk()
            ->assertJsonPath('frozen.left.0', 'nomor_agenda');

        // Validate & Execute JSON CSV import
        $rows = [
            ['nomor_agenda' => '7001_2026', 'nomor_spp' => 'SPP-001', 'uraian_spp' => 'Uraian 1', 'nilai_rupiah' => '2500000', 'bagian' => 'SKH'],
            ['nomor_agenda' => '7002_2026', 'nomor_spp' => 'SPP-002', 'uraian_spp' => 'Uraian 2', 'nilai_rupiah' => '3500000', 'bagian' => 'SKH'],
        ];

        $this->withToken($token)
            ->postJson('/api/v1/operator/import/validate', ['rows' => $rows])
            ->assertOk()
            ->assertJsonPath('summary.valid_rows', 2);

        $this->withToken($token)
            ->postJson('/api/v1/operator/import/execute', ['rows' => $rows])
            ->assertStatus(201)
            ->assertJsonPath('imported_count', 2);

        // Rekapan & Analytics return accurate non-zero counts
        $this->withToken($token)
            ->getJson('/api/v1/operator/rekapan')
            ->assertOk()
            ->assertJsonPath('statistics.total', 2)
            ->assertJsonPath('statistics.by_status.draft', 2);

        $this->withToken($token)
            ->getJson('/api/v1/operator/analytics?year=2026')
            ->assertOk()
            ->assertJsonPath('summary.total_documents', 2);

        // Export data returns clean rows
        $this->withToken($token)
            ->getJson('/api/v1/operator/export-data')
            ->assertOk()
            ->assertJsonPath('total_rows', 2);

        // Sync batch & active-ids endpoints for Local-First SQLite engine
        $syncRes = $this->withToken($token)
            ->getJson('/api/v1/operator/documents/sync?cursor_id=0&limit=50')
            ->assertOk()
            ->assertJsonPath('count', 2)
            ->assertJsonPath('has_more', false);

        $this->assertNotEmpty($syncRes->json('server_time'));

        $this->withToken($token)
            ->getJson('/api/v1/operator/documents/active-ids')
            ->assertOk()
            ->assertJsonPath('total', 2);

        // Dashboard returns monthly breakdown per bagian and no longer includes recent_documents
        Dokumen::create([
            'nomor_agenda' => '7003_2026',
            'bulan' => 'Januari',
            'tahun' => 2026,
            'bagian' => 'DPM',
            'nilai_rupiah' => 1500000,
            'status' => 'draft',
            'created_by' => 'operator',
            'current_handler' => 'operator',
        ]);
        Dokumen::create([
            'nomor_agenda' => '7004_2026',
            'bulan' => 'Januari',
            'tahun' => 2026,
            'bagian' => 'SKH',
            'nilai_rupiah' => 2500000,
            'status' => 'draft',
            'created_by' => 'operator',
            'current_handler' => 'operator',
        ]);
        Dokumen::create([
            'nomor_agenda' => '7005_2026',
            'bulan' => 'Januari',
            'tahun' => 2026,
            'bagian' => 'SKH',
            'nilai_rupiah' => 1000000,
            'status' => 'draft',
            'created_by' => 'operator',
            'current_handler' => 'operator',
        ]);

        $dashRes = $this->withToken($token)
            ->getJson('/api/v1/operator/dashboard?year=2026')
            ->assertOk()
            ->assertJsonPath('year', 2026)
            ->assertJsonPath('monthly.0.bulan', 'Januari')
            ->assertJsonPath('monthly.0.jumlah', 3)
            ->assertJsonPath('monthly.0.by_bagian.0.bagian', 'SKH')
            ->assertJsonPath('monthly.0.by_bagian.0.jumlah', 2)
            ->assertJsonPath('monthly.0.by_bagian.1.bagian', 'DPM')
            ->assertJsonPath('monthly.0.by_bagian.1.jumlah', 1)
            ->assertJsonMissingPath('recent_documents');

        $this->assertCount(12, $dashRes->json('monthly'));
    }

    public function test_profile_requires_password_for_email_change(): void
    {
        $operator = $this->makeOperator();
        $token = $this->issueToken($operator);

        // Changing email without password rejected
        $this->withToken($token)
            ->putJson('/api/v1/profile', [
                'name' => 'Operator Updated',
                'username' => 'operator_test',
                'email' => 'new_email@test.local',
            ])
            ->assertStatus(422);

        // Changing name only succeeds without password
        $this->withToken($token)
            ->putJson('/api/v1/profile', [
                'name' => 'Operator Updated',
                'username' => 'operator_test',
                'email' => 'operator@test.local',
                'phone_number' => '081234567890',
            ])
            ->assertOk()
            ->assertJsonPath('profile.name', 'Operator Updated');
    }
}
