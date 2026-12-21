<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Helpers\ActivityLogHelper;
use App\Http\Controllers\Controller;
use App\Http\Controllers\DocumentHandlerController;
use App\Models\Bagian;
use App\Models\DibayarKepada;
use App\Models\DocumentTracking;
use App\Models\Dokumen;
use App\Models\DokumenPO;
use App\Models\DokumenStatus;
use App\Models\ItemSubKriteria;
use App\Models\JenisPembayaran;
use App\Models\KategoriKriteria;
use App\Models\SubKriteria;
use App\Models\User;
use App\Support\ColumnCustomization;
use App\Support\DocumentRow;
use App\Support\DocumentRowCache;
use App\Support\FrozenColumnLayout;
use App\Support\HandlerOptions;
use App\Support\OperatorDocumentRow;
use App\Support\SafeUrl;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

final class OperatorDocumentController extends Controller
{
    private const BULAN_INDONESIA = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];

    private const EDITABLE_FIELDS = [
        'nomor_agenda', 'nomor_spp', 'tanggal_spp', 'uraian_spp', 'nilai_rupiah',
        'kategori', 'jenis_dokumen', 'jenis_sub_pekerjaan', 'jenis_pembayaran',
        'kebun', 'bagian', 'nama_pengirim', 'dibayar_kepada', 'nomor_po',
        'no_berita_acara', 'tanggal_berita_acara',
        'no_spk', 'tanggal_spk', 'tanggal_berakhir_spk',
        'nomor_miro', 'tanggal_miro', 'no_faktur', 'tanggal_faktur',
        'tanggal_paraf', 'pemaraf', 'bulan', 'tahun',
        'tanggal_selesai_diproses', 'keterangan', 'kepala_sub_bagian',
        'jenis_pph', 'dpp_pph', 'ppn_terhutang', 'tanggal_selesai_verifikasi_pajak',
        'npwp', 'link_dokumen_pajak', 'link',
    ];

    public function meta(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $availableColumns = config('document_columns.base', []);

        $defaultColumns = array_values(
            array_filter(array_keys($availableColumns), static fn (string $c): bool => $c !== 'nomor_mirror')
        );

        $prefs = $user->table_columns_preferences ?? [];
        $savedCols = $prefs['documents']['columns'] ?? null;
        if (!is_array($savedCols) || empty($savedCols)) {
            $selectedColumns = $defaultColumns;
        } else {
            $selectedColumns = array_values(array_filter(
                $savedCols,
                static fn ($c): bool => is_string($c) && array_key_exists($c, $availableColumns)
            ));
            if (empty($selectedColumns)) {
                $selectedColumns = $defaultColumns;
            }
        }

        $savedFrozen = $prefs['documents']['frozen'] ?? ['left' => [], 'right' => []];
        $frozen = FrozenColumnLayout::normalize(
            is_array($savedFrozen['left'] ?? null) ? $savedFrozen['left'] : [],
            is_array($savedFrozen['right'] ?? null) ? $savedFrozen['right'] : [],
            $selectedColumns,
            $availableColumns
        );
        $renderColumns = FrozenColumnLayout::renderOrder($selectedColumns, $frozen['left'], $frozen['right']);

        $bagians = Bagian::active()->ordered()->get(['kode', 'nama'])->map(static fn (Bagian $b): array => [
            'kode' => $b->kode,
            'nama' => $b->nama,
        ])->values()->all();

        $kategoriList = [];
        $subList = [];
        $itemList = [];
        $jenisList = [];
        try {
            $kategoriList = KategoriKriteria::where('tipe', 'Keluar')
                ->orderBy('nama_kriteria')
                ->get(['id_kategori_kriteria', 'nama_kriteria'])
                ->map(static fn ($k): array => ['id' => $k->id_kategori_kriteria, 'nama' => $k->nama_kriteria])
                ->values()->all();

            $subList = SubKriteria::orderBy('nama_sub_kriteria')
                ->get(['id_sub_kriteria', 'id_kategori_kriteria', 'nama_sub_kriteria'])
                ->map(static fn ($s): array => [
                    'id' => $s->id_sub_kriteria,
                    'kategori_id' => $s->id_kategori_kriteria,
                    'nama' => $s->nama_sub_kriteria,
                ])->values()->all();

            $itemList = ItemSubKriteria::orderBy('nama_item_sub_kriteria')
                ->get(['id_item_sub_kriteria', 'id_sub_kriteria', 'nama_item_sub_kriteria'])
                ->map(static fn ($i): array => [
                    'id' => $i->id_item_sub_kriteria,
                    'sub_id' => $i->id_sub_kriteria,
                    'nama' => $i->nama_item_sub_kriteria,
                ])->values()->all();

            $jenisList = JenisPembayaran::orderBy('nama_jenis_pembayaran')
                ->pluck('nama_jenis_pembayaran')
                ->filter()
                ->values()->all();
        } catch (\Throwable $e) {
            Log::warning('Desktop API meta fallback for cash_bank lookup: ' . $e->getMessage());
            $kategoriList = Dokumen::whereNotNull('kategori')->where('kategori', '!=', '')
                ->distinct()->orderBy('kategori')->pluck('kategori')
                ->map(static fn ($v, $i): array => ['id' => $i + 1, 'nama' => $v])->values()->all();
            $jenisList = Dokumen::whereNotNull('jenis_pembayaran')->where('jenis_pembayaran', '!=', '')
                ->distinct()->orderBy('jenis_pembayaran')->pluck('jenis_pembayaran')->values()->all();
        }

        $years = Dokumen::whereNotNull('tahun')
            ->distinct()
            ->orderByDesc('tahun')
            ->pluck('tahun')
            ->filter(static fn ($y): bool => is_numeric($y) && (int) $y > 2000)
            ->map(static fn ($y): int => (int) $y)
            ->values()
            ->all();

        $currentYear = (int) date('Y');
        if (!in_array($currentYear, $years, true)) {
            array_unshift($years, $currentYear);
        }

        return response()->json([
            'success' => true,
            'available_columns' => $availableColumns,
            'selected_columns' => $selectedColumns,
            'render_columns' => $renderColumns,
            'frozen' => $frozen,
            'bulan_list' => array_values(self::BULAN_INDONESIA),
            'years' => $years,
            'bagians' => $bagians,
            'lookups' => [
                'kategori' => $kategoriList,
                'sub_kriteria' => $subList,
                'item_sub_kriteria' => $itemList,
                'jenis_pembayaran' => $jenisList,
            ],
        ]);
    }

    public function dashboard(Request $request): JsonResponse
    {
        $base = $this->baseOperatorQuery();

        $total = (clone $base)->count();
        $belumDikirim = (clone $base)
            ->whereDoesntHave('roleStatuses', static fn ($q) => $q->where('role_code', 'team_verifikasi'))
            ->whereIn('status', ['draft', 'belum dikirim', 'belum_dikirim'])
            ->count();

        $menungguApproval = (clone $base)
            ->whereHas('roleStatuses', static fn ($q) => $q
                ->where('role_code', 'team_verifikasi')
                ->where('status', DokumenStatus::STATUS_PENDING))
            ->count();

        $dikembalikan = (clone $base)
            ->where(static function ($q): void {
                $q->where('status', 'returned_to_operator')
                    ->orWhereHas('roleStatuses', static fn ($sub) => $sub
                        ->where('role_code', 'team_verifikasi')
                        ->where('status', DokumenStatus::STATUS_REJECTED));
            })
            ->count();

        $sudahDibayar = (clone $base)
            ->where(static function ($q): void {
                $q->where('status_pembayaran', 'sudah_dibayar')
                    ->orWhereNotNull('tanggal_dibayar');
            })
            ->count();

        $terkirim = max(0, $total - $belumDikirim - $menungguApproval - $dikembalikan);
        $totalNilai = (float) ((clone $base)->sum('nilai_rupiah') ?? 0);

        $bulanIni = (clone $base)
            ->where('tahun', (int) date('Y'))
            ->where('bulan', self::BULAN_INDONESIA[(int) date('n')])
            ->count();

        $year = $request->filled('year') && is_numeric($request->input('year'))
            ? (int) $request->input('year')
            : (int) date('Y');

        $availableYears = (clone $base)
            ->whereNotNull('tahun')
            ->distinct()
            ->orderByDesc('tahun')
            ->pluck('tahun')
            ->filter(static fn ($y): bool => is_numeric($y) && (int) $y > 2000)
            ->map(static fn ($y): int => (int) $y)
            ->values()
            ->all();

        $monthlyBagianRaw = (clone $base)
            ->where('tahun', $year)
            ->select(
                'bulan',
                'bagian',
                DB::raw('COUNT(*) as jumlah'),
                DB::raw('COALESCE(SUM(nilai_rupiah), 0) as nilai')
            )
            ->groupBy('bulan', 'bagian')
            ->get();

        // Group counts & nilai per canonical Indonesian month + per bagian
        $monthBuckets = [];
        foreach (self::BULAN_INDONESIA as $num => $label) {
            $monthBuckets[$num] = [
                'bulan' => $label,
                'short' => mb_substr($label, 0, 3),
                'jumlah' => 0,
                'nilai' => 0.0,
                'bagian_map' => [],
            ];
        }

        $monthLookup = [];
        foreach (self::BULAN_INDONESIA as $num => $label) {
            $monthLookup[strtolower($label)] = $num;
        }
        $monthLookup['may'] = 5;
        $monthLookup['july'] = 7;
        $monthLookup['august'] = 8;
        $monthLookup['october'] = 10;
        $monthLookup['december'] = 12;

        foreach ($monthlyBagianRaw as $row) {
            $bulanKey = strtolower(trim((string) ($row->bulan ?? '')));
            if (!isset($monthLookup[$bulanKey])) {
                continue;
            }
            $mNum = $monthLookup[$bulanKey];
            $count = (int) $row->jumlah;
            $nilai = (float) $row->nilai;
            $bagianLabel = trim((string) ($row->bagian ?? ''));
            if ($bagianLabel === '') {
                $bagianLabel = 'Tanpa Bagian';
            }

            $monthBuckets[$mNum]['jumlah'] += $count;
            $monthBuckets[$mNum]['nilai'] += $nilai;

            if (!isset($monthBuckets[$mNum]['bagian_map'][$bagianLabel])) {
                $monthBuckets[$mNum]['bagian_map'][$bagianLabel] = ['jumlah' => 0, 'nilai' => 0.0];
            }
            $monthBuckets[$mNum]['bagian_map'][$bagianLabel]['jumlah'] += $count;
            $monthBuckets[$mNum]['bagian_map'][$bagianLabel]['nilai'] += $nilai;
        }

        $monthly = [];
        foreach ($monthBuckets as $bucket) {
            $byBagian = [];
            foreach ($bucket['bagian_map'] as $bagianName => $agg) {
                $byBagian[] = [
                    'bagian' => $bagianName,
                    'jumlah' => $agg['jumlah'],
                    'nilai' => $agg['nilai'],
                ];
            }
            usort($byBagian, static fn (array $a, array $b): int => $b['jumlah'] <=> $a['jumlah']);

            $monthly[] = [
                'bulan' => $bucket['bulan'],
                'short' => $bucket['short'],
                'jumlah' => $bucket['jumlah'],
                'nilai' => $bucket['nilai'],
                'by_bagian' => $byBagian,
            ];
        }

        return response()->json([
            'success' => true,
            'year' => $year,
            'available_years' => $availableYears,
            'kpi' => [
                'total' => $total,
                'belum_dikirim' => $belumDikirim,
                'menunggu_approval' => $menungguApproval,
                'dikembalikan' => $dikembalikan,
                'terkirim' => $terkirim,
                'sudah_dibayar' => $sudahDibayar,
                'bulan_ini' => $bulanIni,
                'total_nilai_rupiah' => $totalNilai,
            ],
            'monthly' => $monthly,
        ]);
    }

    public function index(Request $request): JsonResponse
    {
        $perPage = max(10, min(200, (int) $request->integer('per_page', 50)));
        $query = $this->buildFilteredQuery($request);
        $paginator = $query->paginate($perPage);

        $bagianMap = HandlerOptions::bagianMap();
        $rows = DocumentRowCache::petakan(
            $paginator->getCollection(),
            'desktop_op_v1',
            static fn (Dokumen $d): array => OperatorDocumentRow::fromDokumen(
                $d,
                HandlerOptions::forDokumen($d->bagian, $bagianMap, 'operator', DocumentRow::handlerTampilanMentah($d)),
                'operator'
            )
        );

        return response()->json([
            'success' => true,
            'data' => $rows,
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'from' => $paginator->firstItem(),
                'to' => $paginator->lastItem(),
            ],
        ]);
    }

    /**
     * Lightweight batch/delta sync endpoint for Rust SQLite Local-First engine.
     * - Initial sync: ?cursor_id=0&limit=500 (streams in cursor order id ASC, low RAM on 1 GB VPS)
     * - Delta sync:   ?since=2026-12-21T16:00:00Z&cursor_id=0&limit=500
     */
    public function sync(Request $request): JsonResponse
    {
        $limit = max(50, min(500, (int) $request->integer('limit', 400)));
        $cursorId = max(0, (int) $request->integer('cursor_id', 0));
        $sinceRaw = trim((string) $request->input('since', ''));
        $serverTime = now()->toIso8601String();

        $query = $this->baseOperatorQuery()
            ->with(['dokumenPos', 'dibayarKepadas', 'roleStatuses', 'roleData']);

        if ($sinceRaw !== '') {
            try {
                // 5-second safety overlap to never miss concurrent updates within same second
                $since = Carbon::parse($sinceRaw)->subSeconds(5);
                $query->where('updated_at', '>=', $since);
            } catch (\Throwable) {
                return response()->json([
                    'success' => false,
                    'message' => 'Format parameter since tidak valid.',
                ], 422);
            }
        }

        $totalMatching = $cursorId === 0 ? (clone $query)->count() : null;

        if ($cursorId > 0) {
            $query->where('id', '>', $cursorId);
        }

        $docs = $query->orderBy('id', 'asc')->limit($limit + 1)->get();
        $hasMore = $docs->count() > $limit;
        if ($hasMore) {
            $docs = $docs->slice(0, $limit)->values();
        }

        $bagianMap = HandlerOptions::bagianMap();
        // Bypass server-side database DocumentRowCache during bulk desktop sync:
        // desktop clients persist rows in local SQLite, so writing 10k rows into
        // MySQL's cache table is redundant and slows initial sync significantly.
        $rows = $docs->map(static fn (Dokumen $d): array => array_merge(
            OperatorDocumentRow::fromDokumen(
                $d,
                HandlerOptions::forDokumen($d->bagian, $bagianMap, 'operator', DocumentRow::handlerTampilanMentah($d)),
                'operator'
            ),
            ['updated_at' => $d->updated_at?->toIso8601String()]
        ))->values()->all();

        $lastDoc = $docs->last();

        return response()->json([
            'success' => true,
            'rows' => $rows,
            'count' => count($rows),
            'total_matching' => $totalMatching,
            'next_cursor' => $hasMore && $lastDoc ? (int) $lastDoc->id : null,
            'has_more' => $hasMore,
            'server_time' => $serverTime,
        ]);
    }

    /**
     * Lightweight list of all active Operator document IDs for local SQLite delete reconciliation.
     */
    public function activeIds(): JsonResponse
    {
        $ids = $this->baseOperatorQuery()
            ->orderBy('id', 'asc')
            ->pluck('id')
            ->map(static fn ($id): int => (int) $id)
            ->values()
            ->all();

        return response()->json([
            'success' => true,
            'ids' => $ids,
            'total' => count($ids),
            'server_time' => now()->toIso8601String(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $manualAgenda = trim((string) $request->input('nomor_agenda', ''));
        if ($manualAgenda === '') {
            $request->merge(['nomor_agenda' => $this->generateNextNomorAgenda()]);
        }

        $validated = $request->validate([
            'nomor_agenda' => ['required', 'string', 'max:255', 'unique:dokumens,nomor_agenda'],
            'nomor_spp' => ['nullable', 'string', 'max:255'],
            'uraian_spp' => ['nullable', 'string', 'max:2000'],
            'nilai_rupiah' => ['nullable', 'numeric', 'min:0'],
            'bagian' => ['nullable', 'string', 'max:50'],
            'kategori' => ['nullable', 'string', 'max:255'],
            'jenis_dokumen' => ['nullable', 'string', 'max:255'],
            'jenis_sub_pekerjaan' => ['nullable', 'string', 'max:255'],
            'jenis_pembayaran' => ['nullable', 'string', 'max:255'],
            'nama_pengirim' => ['nullable', 'string', 'max:255'],
        ], [
            'nomor_agenda.required' => 'Nomor agenda wajib diisi.',
            'nomor_agenda.unique' => 'Nomor agenda sudah digunakan.',
        ]);

        $now = Carbon::now();

        $dokumen = DB::transaction(function () use ($validated, $now): Dokumen {
            return Dokumen::create([
                'nomor_agenda' => $validated['nomor_agenda'],
                'nomor_spp' => $validated['nomor_spp'] ?? null,
                'uraian_spp' => $validated['uraian_spp'] ?? null,
                'nilai_rupiah' => $validated['nilai_rupiah'] ?? null,
                'bagian' => $validated['bagian'] ?? null,
                'kategori' => $validated['kategori'] ?? null,
                'jenis_dokumen' => $validated['jenis_dokumen'] ?? null,
                'jenis_sub_pekerjaan' => $validated['jenis_sub_pekerjaan'] ?? null,
                'jenis_pembayaran' => $validated['jenis_pembayaran'] ?? null,
                'nama_pengirim' => $validated['nama_pengirim'] ?? null,
                'bulan' => self::BULAN_INDONESIA[$now->month],
                'tahun' => $now->year,
                'tanggal_masuk' => $now,
                'status' => 'draft',
                'created_by' => 'operator',
                'current_handler' => 'operator',
            ]);
        });

        try {
            ActivityLogHelper::logCreated($dokumen);
        } catch (\Throwable $e) {
            Log::warning('Desktop API create activity log failed: ' . $e->getMessage());
        }

        $dokumen->load(['roleStatuses', 'roleData', 'dibayarKepadas', 'dokumenPos']);
        $bagianMap = HandlerOptions::bagianMap();

        return response()->json([
            'success' => true,
            'message' => 'Dokumen draft baru berhasil dibuat.',
            'id' => $dokumen->id,
            'row' => OperatorDocumentRow::fromDokumen(
                $dokumen,
                HandlerOptions::forDokumen($dokumen->bagian, $bagianMap, 'operator', DocumentRow::handlerTampilanMentah($dokumen)),
                'operator'
            ),
        ], 201);
    }

    public function updateField(Request $request, Dokumen $dokumen): JsonResponse
    {
        $validated = $request->validate([
            'field' => ['required', 'string', 'max:100'],
            'value' => ['nullable'],
        ]);

        $field = $validated['field'];
        $value = $validated['value'] ?? null;

        if (!in_array($field, self::EDITABLE_FIELDS, true)) {
            return response()->json([
                'success' => false,
                'message' => "Kolom '{$field}' tidak dapat diedit oleh Operator.",
            ], 422);
        }

        // Enforce Operator editability (not paid, handled by operator & editable status)
        $isPaid = $dokumen->status_pembayaran === 'sudah_dibayar' || !empty($dokumen->tanggal_dibayar);
        $handlerLower = strtolower((string) ($dokumen->current_handler ?? ''));
        $statusLower = strtolower((string) ($dokumen->status ?? ''));

        if ($isPaid || $handlerLower !== 'operator') {
            return response()->json([
                'success' => false,
                'message' => 'Dokumen sudah berpindah tahap atau sudah dibayar sehingga tidak dapat diedit oleh Operator.',
            ], 403);
        }

        if ($field === 'nomor_agenda') {
            $trimmedAgenda = trim((string) $value);
            if ($trimmedAgenda === '') {
                return response()->json(['success' => false, 'message' => 'Nomor agenda tidak boleh kosong.'], 422);
            }
            $exists = Dokumen::where('nomor_agenda', $trimmedAgenda)->where('id', '!=', $dokumen->id)->exists();
            if ($exists) {
                return response()->json(['success' => false, 'message' => 'Nomor agenda sudah digunakan.'], 422);
            }
        }

        try {
            DB::transaction(function () use ($dokumen, $field, $value): void {
                if ($field === 'dibayar_kepada') {
                    $dokumen->dibayarKepadas()->delete();
                    $normalized = preg_replace('/[\r\n]+/', ',', (string) ($value ?? ''));
                    $names = array_values(array_filter(array_map('trim', explode(',', (string) $normalized))));
                    foreach ($names as $nama) {
                        DibayarKepada::create(['dokumen_id' => $dokumen->id, 'nama_penerima' => $nama]);
                    }
                    $dokumen->dibayar_kepada = !empty($names) ? implode(', ', $names) : null;
                    $dokumen->save();
                    return;
                }

                if ($field === 'nomor_po') {
                    $dokumen->dokumenPos()->delete();
                    $normalized = preg_replace('/[\r\n]+/', ',', (string) ($value ?? ''));
                    $pos = array_values(array_filter(array_map('trim', explode(',', (string) $normalized))));
                    foreach ($pos as $poNum) {
                        DokumenPO::create(['dokumen_id' => $dokumen->id, 'nomor_po' => $poNum]);
                    }
                    if (Schema::hasColumn('dokumens', 'NO_PO')) {
                        $dokumen->NO_PO = !empty($pos) ? implode(', ', $pos) : null;
                    }
                    $dokumen->save();
                    return;
                }

                $saveValue = $value;
                if (in_array($field, ['nilai_rupiah', 'dpp_pph', 'ppn_terhutang'], true)) {
                    $cleaned = preg_replace('/[^0-9]/', '', (string) ($value ?? ''));
                    $saveValue = ($cleaned !== '' && (float) $cleaned > 0) ? (float) $cleaned : null;
                } elseif ($field === 'tanggal_spp') {
                    if (!empty($value)) {
                        $tgl = Carbon::parse((string) $value);
                        $dokumen->bulan = self::BULAN_INDONESIA[$tgl->month];
                        $dokumen->tahun = $tgl->year;
                        $saveValue = $tgl->format('Y-m-d');
                    } else {
                        $saveValue = null;
                    }
                } elseif (in_array($field, [
                    'tanggal_berita_acara', 'tanggal_spk', 'tanggal_berakhir_spk',
                    'tanggal_faktur', 'tanggal_paraf', 'tanggal_miro',
                    'tanggal_selesai_verifikasi_pajak', 'tanggal_selesai_diproses',
                ], true)) {
                    $saveValue = !empty($value) ? Carbon::parse((string) $value)->format('Y-m-d') : null;
                } elseif (in_array($field, ['link', 'link_dokumen_pajak'], true)) {
                    $saveValue = SafeUrl::sanitizeForStorage($value !== null ? (string) $value : null);
                } elseif ($field === 'tahun') {
                    $saveValue = ($value !== null && $value !== '') ? (int) $value : null;
                } else {
                    $trimmed = trim((string) ($value ?? ''));
                    $saveValue = $trimmed === '' ? null : $trimmed;
                }

                $dokumen->{$field} = $saveValue;
                $dokumen->save();
            });
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        } catch (\Throwable $e) {
            Log::error('Desktop API updateField error: ' . $e->getMessage(), [
                'dokumen_id' => $dokumen->id,
                'field' => $field,
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Gagal menyimpan perubahan field.',
            ], 500);
        }

        $dokumen->refresh()->load(['roleStatuses', 'roleData', 'dibayarKepadas', 'dokumenPos']);
        $bagianMap = HandlerOptions::bagianMap();

        return response()->json([
            'success' => true,
            'message' => 'Perubahan tersimpan.',
            'row' => OperatorDocumentRow::fromDokumen(
                $dokumen,
                HandlerOptions::forDokumen($dokumen->bagian, $bagianMap, 'operator', DocumentRow::handlerTampilanMentah($dokumen)),
                'operator'
            ),
        ]);
    }

    public function destroy(Dokumen $dokumen): JsonResponse
    {
        $isPaid = $dokumen->status_pembayaran === 'sudah_dibayar' || !empty($dokumen->tanggal_dibayar);
        if ($isPaid) {
            return response()->json([
                'success' => false,
                'message' => 'Dokumen yang sudah dibayar tidak dapat dihapus.',
            ], 403);
        }

        $createdLower = strtolower((string) ($dokumen->created_by ?? ''));
        $handlerLower = strtolower((string) ($dokumen->current_handler ?? ''));
        if ($createdLower !== 'operator' && $handlerLower !== 'operator') {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki izin menghapus dokumen ini.',
            ], 403);
        }

        try {
            DB::transaction(function () use ($dokumen): void {
                DocumentTracking::where('document_id', $dokumen->id)->delete();
                $dokumen->dokumenPos()->delete();
                $dokumen->dokumenPrs()->delete();
                $dokumen->dibayarKepadas()->delete();
                $dokumen->roleData()->delete();
                $dokumen->roleStatuses()->delete();
                $dokumen->activityLogs()->delete();
                $dokumen->delete();
            });
        } catch (\Throwable $e) {
            Log::error('Desktop API destroy dokumen error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat menghapus dokumen.',
            ], 500);
        }

        return response()->json([
            'success' => true,
            'message' => 'Dokumen berhasil dihapus.',
        ]);
    }

    public function updateHandler(Request $request, Dokumen $dokumen): JsonResponse
    {
        // Delegate directly to canonical DocumentHandlerController (single source of truth!)
        /** @var DocumentHandlerController $handlerController */
        $handlerController = app(DocumentHandlerController::class);
        $response = $handlerController->update($request, $dokumen);

        if ($response->getStatusCode() >= 200 && $response->getStatusCode() < 300) {
            $dokumen->refresh()->load(['roleStatuses', 'roleData', 'dibayarKepadas', 'dokumenPos']);
            $bagianMap = HandlerOptions::bagianMap();
            $payload = $response->getData(true);
            $payload['row'] = OperatorDocumentRow::fromDokumen(
                $dokumen,
                HandlerOptions::forDokumen($dokumen->bagian, $bagianMap, 'operator', DocumentRow::handlerTampilanMentah($dokumen)),
                'operator'
            );
            return response()->json($payload, $response->getStatusCode());
        }

        return $response;
    }

    public function bulkSendToVerifikasi(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'document_ids' => ['required', 'array', 'min:1', 'max:200'],
            'document_ids.*' => ['integer', 'exists:dokumens,id'],
        ]);

        /** @var DocumentHandlerController $handlerController */
        $handlerController = app(DocumentHandlerController::class);

        $sent = 0;
        $skipped = [];

        foreach ($validated['document_ids'] as $id) {
            $dokumen = Dokumen::find($id);
            if (!$dokumen) {
                continue;
            }

            $subRequest = Request::create('/api/v1/operator/documents/' . $id . '/handler', 'PATCH', [
                'target_handler' => 'team_verifikasi',
            ]);
            $subRequest->setUserResolver(static fn () => $request->user());

            $res = $handlerController->update($subRequest, $dokumen);
            if ($res->getStatusCode() >= 200 && $res->getStatusCode() < 300) {
                $sent++;
            } else {
                $data = $res->getData(true);
                $skipped[] = [
                    'id' => $dokumen->id,
                    'nomor_agenda' => $dokumen->nomor_agenda,
                    'reason' => $data['message'] ?? 'Tidak dapat dikirim.',
                ];
            }
        }

        return response()->json([
            'success' => true,
            'sent_count' => $sent,
            'skipped_count' => count($skipped),
            'skipped' => $skipped,
            'message' => "{$sent} dokumen berhasil dikirim ke Team Verifikasi.",
        ]);
    }

    public function saveColumnPreferences(Request $request): JsonResponse
    {
        $availableColumns = config('document_columns.base', []);

        $validated = $request->validate([
            'columns' => ['required', 'array', 'min:1'],
            'columns.*' => ['string'],
            'frozen_left' => ['nullable', 'array'],
            'frozen_left.*' => ['string'],
            'frozen_right' => ['nullable', 'array'],
            'frozen_right.*' => ['string'],
        ]);

        $validColumns = array_values(array_unique(array_filter(
            $validated['columns'],
            static fn (string $c): bool => array_key_exists($c, $availableColumns)
        )));

        if (empty($validColumns)) {
            return response()->json([
                'success' => false,
                'message' => 'Pilih minimal satu kolom yang valid.',
            ], 422);
        }

        $frozen = FrozenColumnLayout::normalize(
            $validated['frozen_left'] ?? [],
            $validated['frozen_right'] ?? [],
            $validColumns,
            $availableColumns
        );
        $renderColumns = FrozenColumnLayout::renderOrder($validColumns, $frozen['left'], $frozen['right']);

        /** @var User $user */
        $user = $request->user();
        $prefs = $user->table_columns_preferences ?? [];
        $prefs['documents'] = [
            'columns' => $validColumns,
            'frozen' => $frozen,
        ];
        $user->table_columns_preferences = $prefs;
        $user->save();

        return response()->json([
            'success' => true,
            'message' => 'Pengaturan kolom & kolom beku tersimpan.',
            'selected_columns' => $validColumns,
            'render_columns' => $renderColumns,
            'frozen' => $frozen,
        ]);
    }

    public function exportData(Request $request): JsonResponse
    {
        $availableColumns = config('document_columns.base', []);
        $requestedCols = $request->input('columns');
        if (is_string($requestedCols)) {
            $requestedCols = array_filter(array_map('trim', explode(',', $requestedCols)));
        }

        if (is_array($requestedCols) && !empty($requestedCols)) {
            $cols = array_values(array_filter(
                $requestedCols,
                static fn ($c): bool => is_string($c) && array_key_exists($c, $availableColumns)
            ));
        } else {
            /** @var User $user */
            $user = $request->user();
            $saved = $user->table_columns_preferences['documents']['columns'] ?? null;
            $cols = is_array($saved) && !empty($saved)
                ? array_values(array_filter($saved, static fn ($c): bool => is_string($c) && array_key_exists($c, $availableColumns)))
                : array_values(array_filter(array_keys($availableColumns), static fn (string $c): bool => $c !== 'nomor_mirror'));
        }

        $docs = $this->buildFilteredQuery($request)->limit(5000)->get();
        $bagianMap = HandlerOptions::bagianMap();

        $rows = $docs->map(static fn (Dokumen $d): array => OperatorDocumentRow::fromDokumen(
            $d,
            HandlerOptions::forDokumen($d->bagian, $bagianMap, 'operator', DocumentRow::handlerTampilanMentah($d)),
            'operator'
        ))->values()->all();

        $columnDefs = array_map(static fn (string $k): array => [
            'key' => $k,
            'label' => $availableColumns[$k] ?? $k,
        ], $cols);

        return response()->json([
            'success' => true,
            'title' => 'Daftar Dokumen Operator',
            'generated_at' => now()->format('d-m-Y H:i'),
            'columns' => $columnDefs,
            'rows' => $rows,
            'total_rows' => count($rows),
        ]);
    }

    private function baseOperatorQuery(): Builder
    {
        return Dokumen::query()->where(static function (Builder $q): void {
            $q->whereRaw('LOWER(created_by) = ?', ['operator'])
                ->orWhereRaw('LOWER(current_handler) = ?', ['operator'])
                ->orWhereHas('roleStatuses', static fn (Builder $sub) => $sub->where('role_code', 'operator'));
        });
    }

    private function buildFilteredQuery(Request $request): Builder
    {
        $query = $this->baseOperatorQuery()
            ->with(['dokumenPos', 'dibayarKepadas', 'roleStatuses', 'roleData']);

        // Search — FIXED precedence: orWhereHas is INSIDE the search closure!
        if ($request->filled('search') && trim((string) $request->input('search')) !== '') {
            $search = trim((string) $request->input('search'));
            $query->where(static function (Builder $q) use ($search): void {
                $q->where('nomor_agenda', 'like', "%{$search}%")
                    ->orWhere('nomor_spp', 'like', "%{$search}%")
                    ->orWhere('uraian_spp', 'like', "%{$search}%")
                    ->orWhere('nama_pengirim', 'like', "%{$search}%")
                    ->orWhere('bagian', 'like', "%{$search}%")
                    ->orWhere('kategori', 'like', "%{$search}%")
                    ->orWhere('jenis_dokumen', 'like', "%{$search}%")
                    ->orWhere('no_berita_acara', 'like', "%{$search}%")
                    ->orWhere('no_spk', 'like', "%{$search}%")
                    ->orWhere('nomor_miro', 'like', "%{$search}%")
                    ->orWhere('dibayar_kepada', 'like', "%{$search}%")
                    ->orWhereHas('dibayarKepadas', static fn (Builder $sub) => $sub->where('nama_penerima', 'like', "%{$search}%"));

                $numeric = preg_replace('/[^0-9]/', '', $search);
                if (is_numeric($numeric) && (int) $numeric > 0) {
                    $q->orWhereRaw('CAST(nilai_rupiah AS CHAR) LIKE ?', ["%{$numeric}%"]);
                }
            });
        }

        if ($request->filled('year') && is_numeric($request->input('year'))) {
            $query->where('tahun', (int) $request->input('year'));
        }

        if ($request->filled('bagian')) {
            $query->where('bagian', trim((string) $request->input('bagian')));
        }

        if ($request->filled('status_filter')) {
            match ((string) $request->input('status_filter')) {
                'belum_dikirim' => $query
                    ->whereDoesntHave('roleStatuses', static fn ($q) => $q->where('role_code', 'team_verifikasi'))
                    ->whereIn('status', ['draft', 'belum dikirim', 'belum_dikirim']),
                'menunggu_approval' => $query->whereHas('roleStatuses', static fn ($q) => $q
                    ->where('role_code', 'team_verifikasi')
                    ->where('status', DokumenStatus::STATUS_PENDING)),
                'dikembalikan' => $query->where(static function ($q): void {
                    $q->where('status', 'returned_to_operator')
                        ->orWhereHas('roleStatuses', static fn ($sub) => $sub
                            ->where('role_code', 'team_verifikasi')
                            ->where('status', DokumenStatus::STATUS_REJECTED));
                }),
                'terkirim' => $query->where(static function ($q): void {
                    $q->whereHas('roleStatuses', static fn ($sub) => $sub
                        ->where('role_code', 'team_verifikasi')
                        ->where('status', DokumenStatus::STATUS_APPROVED))
                        ->orWhere('status_pembayaran', 'sudah_dibayar')
                        ->orWhereNotIn('current_handler', ['operator', 'Operator']);
                }),
                default => null,
            };
        }

        $sortColumn = (string) $request->input('sort', 'id');
        $sortOrder = strtolower((string) $request->input('order', 'desc')) === 'asc' ? 'asc' : 'desc';

        $allowedSort = [
            'id', 'nomor_agenda', 'nomor_spp', 'tanggal_masuk', 'nilai_rupiah', 'tanggal_spp',
            'uraian_spp', 'kategori', 'kebun', 'jenis_dokumen', 'jenis_sub_pekerjaan',
            'jenis_pembayaran', 'nama_pengirim', 'dibayar_kepada', 'no_berita_acara',
            'tanggal_berita_acara', 'no_spk', 'tanggal_spk', 'tanggal_berakhir_spk', 'status',
            'bagian', 'tahun', 'updated_at',
        ];

        if ($sortColumn === 'nomor_agenda' && DB::getDriverName() === 'mysql') {
            $query->orderByRaw("CASE
                WHEN nomor_agenda REGEXP '^[0-9]+(_[0-9]+)?\$' THEN CAST(SUBSTRING_INDEX(nomor_agenda, '_', 1) AS UNSIGNED)
                WHEN nomor_agenda REGEXP '^[0-9]+' THEN CAST(nomor_agenda AS UNSIGNED)
                ELSE 0
            END {$sortOrder}")->orderBy('nomor_agenda', $sortOrder);
        } elseif (in_array($sortColumn, $allowedSort, true)) {
            $query->orderBy($sortColumn, $sortOrder)->orderByDesc('id');
        } else {
            $query->orderByDesc('id');
        }

        return $query;
    }

    private function generateNextNomorAgenda(): string
    {
        $year = (int) date('Y');
        $agendas = Dokumen::where('nomor_agenda', 'like', "%_{$year}")
            ->pluck('nomor_agenda');

        $max = 0;
        foreach ($agendas as $agenda) {
            if (preg_match('/^(\d+)_' . $year . '$/', (string) $agenda, $m)) {
                $num = (int) $m[1];
                if ($num > $max) {
                    $max = $num;
                }
            }
        }

        return ($max + 1) . '_' . $year;
    }
}
