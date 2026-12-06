<?php

namespace Tests\Feature;

use App\Models\Dokumen;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class BagianPaginationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $pdo = DB::connection()->getPdo();
        if ($pdo->getAttribute(\PDO::ATTR_DRIVER_NAME) === 'sqlite') {
            $pdo->sqliteCreateFunction('substring_index', fn ($text, $separator, $count) =>
                implode($separator, array_slice(explode($separator, (string) $text), 0, (int) $count)));
        }
        $this->actingAs(User::factory()->create(['role' => 'bagian_skh', 'bagian_code' => 'SKH']));
        for ($i = 1; $i <= 31; $i++) {
            Dokumen::create([
                'nomor_agenda' => $i . '_2026', 'bulan' => 'Desember', 'tahun' => 2026,
                'tanggal_masuk' => '2026-12-01', 'status' => 'sedang diproses',
                'created_by' => 'operator', 'current_handler' => 'team_verifikasi',
                'bagian' => $i === 31 ? 'SDM' : 'SKH', 'dibayar_kepada' => 'Vendor Uji',
            ]);
        }
    }

    public function test_page_size_persists_and_filtered_navigation_keeps_role_isolation(): void
    {
        $first = $this->get('/bagian/documents')->assertOk()->viewData('dokumens');
        $this->assertSame(25, $first->perPage());
        $this->assertSame(30, $first->total());
        $this->get('/bagian/documents?per_page=10')->assertOk();
        $response = $this->get('/bagian/documents?vendor=Vendor%20Uji&page=2')->assertOk();
        $page = $response->viewData('dokumens');
        $this->assertSame(10, $page->perPage());
        $this->assertSame(2, $page->currentPage());
        $this->assertSame(11, $page->firstItem());
        $this->assertSame(['SKH'], $page->getCollection()->pluck('bagian')->unique()->values()->all());
        $this->assertStringContainsString('vendor=Vendor%20Uji', $page->nextPageUrl());
        $html = $response->getContent();
        $this->assertStringContainsString('value="10" selected', $html);
        $this->assertSame(1, substr_count($html, 'class="bagian-pagination-summary"'));
    }

    public function test_invalid_and_out_of_range_pagination_has_safe_recovery(): void
    {
        $page = $this->get('/bagian/documents?per_page[]=bad&page=-1')->assertOk()->viewData('dokumens');
        $this->assertSame(25, $page->perPage());
        $this->assertSame(1, $page->currentPage());
        $response = $this->get('/bagian/documents?page=999&vendor=Vendor%20Uji')->assertRedirect();
        $this->assertStringContainsString('page=2', $response->headers->get('Location'));
        $this->assertStringContainsString('vendor=Vendor%20Uji', $response->headers->get('Location'));
        $response = $this->get('/bagian/documents?search=tidak-ada')->assertOk();
        $this->assertSame(0, $response->viewData('dokumens')->total());
        $response->assertSee('Tidak ada dokumen yang cocok')->assertSee('Reset filter');
    }

    public function test_all_preference_survives_a_new_request(): void
    {
        $this->get('/bagian/documents?per_page=all')->assertOk();
        $page = $this->get('/bagian/documents')->assertOk()->viewData('dokumens');
        $this->assertSame(999999, $page->perPage());
        $this->assertSame(30, $page->count());
    }
}
