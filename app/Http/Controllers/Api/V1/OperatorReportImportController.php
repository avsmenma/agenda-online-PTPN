<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Bagian;
use App\Models\Dokumen;
use App\Models\DokumenStatus;
use App\Support\DocumentRowCache;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

final class OperatorReportImportController extends Controller
{
    private const BULAN_INDONESIA = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];

    public function rekapan(Request $request): JsonResponse
    {
        $baseQuery = Dokumen::query()->whereRaw('LOWER(created_by) = ?', ['operator']);

        $selectedBagian = trim((string) $request->input('bagian', ''));
        if ($selectedBagian !== '' && Bagian::active()->where('kode', $selectedBagian)->exists()) {
            $baseQuery->where('bagian', $selectedBagian);
        }

        if ($request->filled('year') && is_numeric($request->input('year'))) {
            $baseQuery->where('tahun', (int) $request->input('year'));
        }

        if ($request->filled('search') && trim((string) $request->input('search')) !== '') {
            $search = trim((string) $request->input('search'));
            $baseQuery->where(static function ($q) use ($search): void {
                $q->where('nomor_agenda', 'like', "%{$search}%")
                    ->orWhere('nomor_spp', 'like', "%{$search}%")
                    ->orWhere('uraian_spp', 'like', "%{$search}%")
                    ->orWhere('nama_pengirim', 'like', "%{$search}%");
            });
        }

        // Fixed clone bug (unlike legacy DokumenRekapanController!)
        $total = (clone $baseQuery)->count();
        $totalNilai = (float) ((clone $baseQuery)->sum('nilai_rupiah') ?? 0);
        $byStatus = [
            'draft' => (clone $baseQuery)->whereIn('status', ['draft', 'belum dikirim', 'belum_dikirim'])->count(),
            'sedang_diproses' => (clone $baseQuery)->whereIn('status', ['sedang diproses', 'sent_to_team_verifikasi', 'sent_to_perpajakan', 'sent_to_akutansi', 'sent_to_pembayaran'])->count(),
            'returned' => (clone $baseQuery)->whereIn('status', ['returned_to_operator', 'returned_to_bidang', 'returned_to_department'])->count(),
            'sudah_dibayar' => (clone $baseQuery)->where(static function ($q): void {
                $q->where('status_pembayaran', 'sudah_dibayar')->orWhereNotNull('tanggal_dibayar');
            })->count(),
        ];

        // Per-bagian aggregate in a single GROUP BY query (no N+1 loop!)
        $bagianNames = Bagian::active()->ordered()->pluck('nama', 'kode')->all();
        $grouped = (clone $baseQuery)
            ->select('bagian', DB::raw('COUNT(*) as total'), DB::raw('COALESCE(SUM(nilai_rupiah), 0) as total_nilai'))
            ->groupBy('bagian')
            ->get()
            ->keyBy('bagian');

        $bagianStats = [];
        foreach ($bagianNames as $kode => $nama) {
            $row = $grouped->get($kode);
            $bagianStats[] = [
                'kode' => $kode,
                'nama' => $nama,
                'total' => $row ? (int) $row->total : 0,
                'total_nilai' => $row ? (float) $row->total_nilai : 0.0,
            ];
        }

        $perPage = max(10, min(100, (int) $request->integer('per_page', 25)));
        $paginator = (clone $baseQuery)
            ->with(['dokumenPos', 'dokumenPrs', 'dibayarKepadas'])
            ->orderByDesc('tanggal_masuk')
            ->orderByDesc('id')
            ->paginate($perPage);

        $items = $paginator->getCollection()->map(static fn (Dokumen $d): array => [
            'id' => $d->id,
            'nomor_agenda' => $d->nomor_agenda,
            'nomor_spp' => $d->nomor_spp,
            'tanggal_masuk' => $d->tanggal_masuk?->format('d-m-Y'),
            'uraian_spp' => $d->uraian_spp,
            'bagian' => $d->bagian,
            'nama_pengirim' => $d->nama_pengirim,
            'dibayar_kepada' => $d->dibayarKepadas->pluck('nama_penerima')->implode(', ') ?: $d->dibayar_kepada,
            'nilai_rupiah' => (float) ($d->nilai_rupiah ?? 0),
            'status' => $d->status,
            'status_pembayaran' => $d->status_pembayaran,
            'current_handler' => $d->current_handler,
            'tahun' => $d->tahun,
        ])->values()->all();

        return response()->json([
            'success' => true,
            'statistics' => [
                'total' => $total,
                'total_nilai_rupiah' => $totalNilai,
                'by_status' => $byStatus,
                'by_bagian' => $bagianStats,
            ],
            'data' => $items,
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    public function analytics(Request $request): JsonResponse
    {
        $year = $request->filled('year') && is_numeric($request->input('year'))
            ? (int) $request->input('year')
            : (int) date('Y');

        $base = Dokumen::query()
            ->whereRaw('LOWER(created_by) = ?', ['operator'])
            ->where('tahun', $year);

        $totalDocs = (clone $base)->count();
        $totalNilai = (float) ((clone $base)->sum('nilai_rupiah') ?? 0);
        $paidDocs = (clone $base)->where(static function ($q): void {
            $q->where('status_pembayaran', 'sudah_dibayar')->orWhereNotNull('tanggal_dibayar');
        })->count();
        $paidNilai = (float) ((clone $base)->where(static function ($q): void {
            $q->where('status_pembayaran', 'sudah_dibayar')->orWhereNotNull('tanggal_dibayar');
        })->sum('nilai_rupiah') ?? 0);

        // Monthly trend (12 months)
        $monthlyRaw = (clone $base)
            ->select('bulan', DB::raw('COUNT(*) as jumlah'), DB::raw('COALESCE(SUM(nilai_rupiah), 0) as nilai'))
            ->groupBy('bulan')
            ->get()
            ->keyBy(static fn ($r): string => strtolower((string) $r->bulan));

        $monthly = [];
        foreach (self::BULAN_INDONESIA as $num => $label) {
            $key = strtolower($label);
            $altKey = match ($num) {
                5 => 'may',
                7 => 'july',
                default => null,
            };
            $row = $monthlyRaw->get($key);
            $altRow = $altKey ? $monthlyRaw->get($altKey) : null;

            $monthly[] = [
                'bulan' => $label,
                'short' => mb_substr($label, 0, 3),
                'jumlah' => ($row ? (int) $row->jumlah : 0) + ($altRow ? (int) $altRow->jumlah : 0),
                'nilai' => ($row ? (float) $row->nilai : 0.0) + ($altRow ? (float) $altRow->nilai : 0.0),
            ];
        }

        // Distribution by current_handler
        $handlerRaw = (clone $base)
            ->select('current_handler', DB::raw('COUNT(*) as jumlah'))
            ->groupBy('current_handler')
            ->get();

        $byHandler = $handlerRaw->map(static fn ($r): array => [
            'handler' => $r->current_handler ?: 'operator',
            'jumlah' => (int) $r->jumlah,
        ])->values()->all();

        // Top bagian by document count & value
        $byBagian = (clone $base)
            ->select('bagian', DB::raw('COUNT(*) as jumlah'), DB::raw('COALESCE(SUM(nilai_rupiah), 0) as nilai'))
            ->whereNotNull('bagian')
            ->where('bagian', '!=', '')
            ->groupBy('bagian')
            ->orderByDesc('jumlah')
            ->limit(12)
            ->get()
            ->map(static fn ($r): array => [
                'bagian' => (string) $r->bagian,
                'jumlah' => (int) $r->jumlah,
                'nilai' => (float) $r->nilai,
            ])->values()->all();

        // Top vendors
        $topVendors = (clone $base)
            ->select('dibayar_kepada', DB::raw('COUNT(*) as jumlah'), DB::raw('COALESCE(SUM(nilai_rupiah), 0) as nilai'))
            ->whereNotNull('dibayar_kepada')
            ->where('dibayar_kepada', '!=', '')
            ->groupBy('dibayar_kepada')
            ->orderByDesc('nilai')
            ->limit(8)
            ->get()
            ->map(static fn ($r): array => [
                'vendor' => (string) $r->dibayar_kepada,
                'jumlah' => (int) $r->jumlah,
                'nilai' => (float) $r->nilai,
            ])->values()->all();

        $availableYears = Dokumen::whereNotNull('tahun')
            ->distinct()->orderByDesc('tahun')->pluck('tahun')
            ->filter(static fn ($y): bool => is_numeric($y) && (int) $y > 2000)
            ->map(static fn ($y): int => (int) $y)
            ->values()->all();

        return response()->json([
            'success' => true,
            'year' => $year,
            'available_years' => $availableYears,
            'summary' => [
                'total_documents' => $totalDocs,
                'total_nilai_rupiah' => $totalNilai,
                'paid_documents' => $paidDocs,
                'paid_nilai_rupiah' => $paidNilai,
                'completion_rate' => $totalDocs > 0 ? round(($paidDocs / $totalDocs) * 100, 1) : 0.0,
            ],
            'monthly' => $monthly,
            'by_handler' => $byHandler,
            'by_bagian' => $byBagian,
            'top_vendors' => $topVendors,
        ]);
    }

    /**
     * Validate rows parsed locally by Rust CSV engine (eliminates server-side path traversal!).
     */
    public function validateImport(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'rows' => ['required', 'array', 'min:1', 'max:2000'],
            'rows.*' => ['array'],
        ]);

        $year = (int) date('Y');
        $incomingAgendas = [];
        foreach ($validated['rows'] as $row) {
            $ag = $this->normalizeImportAgenda($row['nomor_agenda'] ?? null, $year);
            if ($ag !== null) {
                $incomingAgendas[] = $ag;
            }
        }

        $existingAgendas = !empty($incomingAgendas)
            ? array_flip(Dokumen::whereIn('nomor_agenda', array_unique($incomingAgendas))->pluck('nomor_agenda')->all())
            : [];

        $validCount = 0;
        $duplicateCount = 0;
        $invalidCount = 0;
        $seenInBatch = [];
        $details = [];

        foreach ($validated['rows'] as $idx => $row) {
            $rowNumber = $idx + 1;
            $errors = [];

            $agenda = $this->normalizeImportAgenda($row['nomor_agenda'] ?? null, $year);
            if ($agenda === null) {
                $errors[] = 'Nomor agenda kosong.';
            } elseif (isset($existingAgendas[$agenda])) {
                $errors[] = "Nomor agenda {$agenda} sudah ada di database.";
                $duplicateCount++;
            } elseif (isset($seenInBatch[$agenda])) {
                $errors[] = "Nomor agenda {$agenda} duplikat di dalam file CSV.";
                $duplicateCount++;
            } else {
                $seenInBatch[$agenda] = true;
            }

            if (empty($errors)) {
                $validCount++;
            } else {
                $invalidCount++;
            }

            if (count($details) < 100) {
                $details[] = [
                    'row_number' => $rowNumber,
                    'nomor_agenda' => $agenda ?? '',
                    'nomor_spp' => trim((string) ($row['nomor_spp'] ?? '')),
                    'uraian_spp' => trim((string) ($row['uraian_spp'] ?? '')),
                    'nilai_rupiah' => $this->parseNumeric($row['nilai_rupiah'] ?? null),
                    'bagian' => trim((string) ($row['bagian'] ?? '')),
                    'valid' => empty($errors),
                    'errors' => $errors,
                ];
            }
        }

        return response()->json([
            'success' => true,
            'summary' => [
                'total_rows' => count($validated['rows']),
                'valid_rows' => $validCount,
                'duplicate_rows' => $duplicateCount,
                'invalid_rows' => $invalidCount,
            ],
            'preview' => $details,
        ]);
    }

    /**
     * Import validated JSON rows parsed by Rust CSV engine.
     */
    public function executeImport(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'rows' => ['required', 'array', 'min:1', 'max:2000'],
            'rows.*' => ['array'],
            'skip_duplicates' => ['nullable', 'boolean'],
        ]);

        $skipDuplicates = (bool) ($validated['skip_duplicates'] ?? true);
        $year = (int) date('Y');
        $batchId = 'DESK-' . date('YmdHis') . '-' . Str::upper(Str::random(4));
        $now = Carbon::now();

        $incomingAgendas = [];
        foreach ($validated['rows'] as $row) {
            $ag = $this->normalizeImportAgenda($row['nomor_agenda'] ?? null, $year);
            if ($ag !== null) {
                $incomingAgendas[] = $ag;
            }
        }

        $existingAgendas = !empty($incomingAgendas)
            ? array_flip(Dokumen::whereIn('nomor_agenda', array_unique($incomingAgendas))->pluck('nomor_agenda')->all())
            : [];

        $imported = 0;
        $skipped = 0;
        $errors = [];
        $seen = [];

        try {
            DB::transaction(function () use (
                $validated, $skipDuplicates, $year, $batchId, $now,
                &$existingAgendas, &$imported, &$skipped, &$errors, &$seen
            ): void {
                foreach ($validated['rows'] as $idx => $row) {
                    $rowNum = $idx + 1;
                    $agenda = $this->normalizeImportAgenda($row['nomor_agenda'] ?? null, $year);

                    if ($agenda === null) {
                        $skipped++;
                        $errors[] = "Baris {$rowNum}: nomor agenda kosong.";
                        continue;
                    }

                    if (isset($existingAgendas[$agenda]) || isset($seen[$agenda])) {
                        if ($skipDuplicates) {
                            $skipped++;
                            continue;
                        }
                        throw new \RuntimeException("Baris {$rowNum}: nomor agenda {$agenda} duplikat.");
                    }

                    $seen[$agenda] = true;
                    $tglSpp = $this->parseDate($row['tanggal_spp'] ?? null);
                    $tglBayar = $this->parseDate($row['tanggal_dibayar'] ?? null);
                    $isPaid = $tglBayar !== null || str_contains(strtoupper((string) ($row['status_pembayaran'] ?? '')), 'SUDAH');

                    Dokumen::create([
                        'nomor_agenda' => $agenda,
                        'nomor_spp' => $this->nullIfEmpty($row['nomor_spp'] ?? null),
                        'tanggal_spp' => $tglSpp,
                        'uraian_spp' => $this->nullIfEmpty($row['uraian_spp'] ?? null),
                        'nilai_rupiah' => $this->parseNumeric($row['nilai_rupiah'] ?? null),
                        'bagian' => $this->nullIfEmpty($row['bagian'] ?? null),
                        'kategori' => $this->nullIfEmpty($row['kategori'] ?? null),
                        'jenis_dokumen' => $this->nullIfEmpty($row['jenis_dokumen'] ?? null),
                        'jenis_sub_pekerjaan' => $this->nullIfEmpty($row['jenis_sub_pekerjaan'] ?? null),
                        'jenis_pembayaran' => $this->nullIfEmpty($row['jenis_pembayaran'] ?? null),
                        'dibayar_kepada' => $this->nullIfEmpty($row['dibayar_kepada'] ?? null),
                        'nama_pengirim' => $this->nullIfEmpty($row['nama_pengirim'] ?? null),
                        'kebun' => $this->nullIfEmpty($row['kebun'] ?? null),
                        'no_berita_acara' => $this->nullIfEmpty($row['no_berita_acara'] ?? null),
                        'no_spk' => $this->nullIfEmpty($row['no_spk'] ?? null),
                        'nomor_miro' => $this->nullIfEmpty($row['nomor_miro'] ?? null),
                        'keterangan' => $this->nullIfEmpty($row['keterangan'] ?? null),
                        'bulan' => $tglSpp ? self::BULAN_INDONESIA[$tglSpp->month] : self::BULAN_INDONESIA[$now->month],
                        'tahun' => $tglSpp ? $tglSpp->year : $year,
                        'tanggal_masuk' => $now,
                        'status' => 'draft',
                        'status_pembayaran' => $isPaid ? 'sudah_dibayar' : null,
                        'tanggal_dibayar' => $tglBayar?->format('Y-m-d'),
                        'created_by' => 'operator',
                        'current_handler' => 'operator',
                        'imported_from_csv' => true,
                        'csv_import_batch_id' => $batchId,
                        'csv_imported_at' => $now,
                    ]);

                    $imported++;
                }
            });

            DocumentRowCache::naikkanVersi();
        } catch (\Throwable $e) {
            Log::error('Desktop API CSV import failed: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Import gagal: ' . $e->getMessage(),
            ], 422);
        }

        return response()->json([
            'success' => true,
            'batch_id' => $batchId,
            'imported_count' => $imported,
            'skipped_count' => $skipped,
            'errors' => array_slice($errors, 0, 50),
            'message' => "Import selesai: {$imported} dokumen berhasil ditambahkan ({$skipped} dilewati).",
        ], 201);
    }

    private function normalizeImportAgenda(mixed $raw, int $defaultYear): ?string
    {
        $val = trim((string) ($raw ?? ''));
        if ($val === '') {
            return null;
        }
        if (ctype_digit($val)) {
            return $val . '_' . $defaultYear;
        }
        return $val;
    }

    private function nullIfEmpty(mixed $raw): ?string
    {
        $val = trim((string) ($raw ?? ''));
        return $val === '' ? null : $val;
    }

    private function parseNumeric(mixed $raw): ?float
    {
        if ($raw === null || $raw === '') {
            return null;
        }
        if (is_int($raw) || is_float($raw)) {
            return $raw > 0 ? (float) $raw : null;
        }
        $clean = preg_replace('/[^0-9]/', '', (string) $raw);
        return ($clean !== '' && (float) $clean > 0) ? (float) $clean : null;
    }

    private function parseDate(mixed $raw): ?Carbon
    {
        $val = trim((string) ($raw ?? ''));
        if ($val === '' || $val === '-') {
            return null;
        }
        try {
            return Carbon::parse($val);
        } catch (\Throwable) {
            return null;
        }
    }
}
