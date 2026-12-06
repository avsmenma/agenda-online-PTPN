@extends('layouts/app')
@push('styles')
  <link rel="stylesheet" href="{{ \App\Support\Asset::versioned('css/bagian-documents.css') }}">
@endpush
@push('scripts')
  <script src="{{ \App\Support\Asset::versioned('js/bagian-documents.js') }}" defer></script>
@endpush
@section('content')

  <style>
    h2 {
      background: linear-gradient(135deg, #0D3B6E 0%, #1a5ca6 100%);
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
      background-clip: text;
    }

    /* Dark mode override for h2 */
    .dark h2 {
      background: none !important;
      -webkit-background-clip: unset !important;
      -webkit-text-fill-color: #ffffff !important;
      background-clip: unset !important;
      color: #ffffff !important;
    }

    .dark h2 i {
      color: #ffffff !important;
    }


    .search-box {
      background: #ffffff;
      padding: 20px;
      border-radius: 12px;
      margin-bottom: 20px;
      box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
      border: 1px solid #e9ecef;
    }

    .search-filter-form {
      display: flex;
      align-items: center;
      gap: 12px;
      flex-wrap: wrap;
    }

    .search-input-group {
      flex: 1;
      min-width: 250px;
    }

    .search-box .input-group-text {
      background: white;
      border: 1px solid #dee2e6;
      border-right: none;
      border-radius: 8px 0 0 8px;
      padding: 10px 14px;
    }

    .search-box .form-control {
      border: 1px solid #dee2e6;
      border-left: none;
      border-radius: 0 8px 8px 0;
      padding: 10px 14px;
      font-size: 14px;
      transition: all 0.3s ease;
    }

    .search-box .form-control:focus {
      outline: none;
      border-color: #0D3B6E;
      box-shadow: 0 0 0 3px rgba(13, 59, 110, 0.12);
    }

    /* SEMUA dropdown filter memakai gaya yang sama. .btn-month-select dulu
       TIDAK terdaftar di sini sehingga jatuh ke gaya bawaan browser dan
       tampak berbeda sendiri di antara tetangganya — diperbaiki 2026-08-13.
       Menambah dropdown filter baru? Daftarkan kelasnya di KEDUA blok
       (dasar + :hover), atau ia akan bernasib sama. */
    .btn-year-select,
    .btn-month-select,
    .btn-status-select,
    .btn-vendor-select,
    .btn-subkriteria-select {
      padding: 10px 16px;
      background: white;
      color: #495057;
      border: 1px solid #dee2e6;
      border-radius: 8px;
      cursor: pointer;
      font-size: 14px;
      font-weight: 500;
      transition: all 0.3s ease;
      display: inline-flex;
      align-items: center;
      min-height: 44px;
    }

    .btn-year-select:hover,
    .btn-month-select:hover,
    .btn-status-select:hover,
    .btn-vendor-select:hover,
    .btn-subkriteria-select:hover {
      border-color: #0D3B6E;
      background: #f8f9fa;
    }

    /* Dark Mode Filter & Search */
    .dark .search-box {
      background: #1e293b !important;
      border-color: #334155 !important;
    }
    .dark .search-box .input-group-text {
      background: #334155 !important;
      border-color: #475569 !important;
      color: #94a3b8 !important;
    }
    .dark .search-box .form-control {
      background: #334155 !important;
      border-color: #475569 !important;
      color: #f1f5f9 !important;
    }
    .dark .search-box .form-control::placeholder {
      color: #94a3b8 !important;
    }
    .dark .btn-year-select,
    .dark .btn-month-select,
    .dark .btn-status-select,
    .dark .btn-vendor-select,
    .dark .btn-subkriteria-select {
      background: #1e293b !important;
      color: #e2e8f0 !important;
      border-color: #334155 !important;
    }
    .dark .btn-year-select:hover,
    .dark .btn-month-select:hover,
    .dark .btn-status-select:hover,
    .dark .btn-vendor-select:hover,
    .dark .btn-subkriteria-select:hover {
      background: #334155 !important;
      border-color: #475569 !important;
    }

    /* Nama vendor di produksi bisa sangat panjang (mis. "221300096842 RS PTPN
       Danau Salak"). Tanpa batas, <select> melebar mengikuti opsi TERPANJANG
       dan mendorong dropdown lain ke baris berikutnya — toolbar filter jadi
       berantakan (terlihat saat QA desktop 2026-08-13). Teks yang terpotong
       tetap terbaca penuh saat dropdown dibuka. Batas ini TIDAK berlaku di
       ponsel: di sana semua kontrol memang melebar penuh satu per baris. */
    .btn-subkriteria-select {
      max-width: 260px;
    }

    /* ===== Searchable Vendor Combobox ===== */
    .bagian-vendor-combo {
      position: relative;
      display: inline-block;
      max-width: 240px;
      min-width: 170px;
    }

    .bagian-vendor-control {
      display: flex;
      align-items: center;
      background: white;
      border: 1px solid #dee2e6;
      border-radius: 8px;
      min-height: 44px;
      height: 44px;
      padding: 0 12px 0 14px;
      cursor: text;
      transition: all 0.2s ease;
      position: relative;
      box-sizing: border-box;
    }

    .bagian-vendor-control:hover {
      border-color: #0D3B6E;
      background: #f8f9fa;
    }

    .bagian-vendor-combo.is-focused .bagian-vendor-control {
      border-color: #0D3B6E;
      box-shadow: 0 0 0 3px rgba(13, 59, 110, 0.15);
      background: #fff;
    }

    .bagian-vendor-input {
      border: none !important;
      outline: none !important;
      background: transparent !important;
      font-size: 14px !important;
      font-weight: 500;
      color: #495057 !important;
      padding: 0 !important;
      margin: 0 !important;
      width: 100% !important;
      min-height: auto !important;
      height: 100% !important;
      text-overflow: ellipsis;
      white-space: nowrap;
      overflow: hidden;
      box-shadow: none !important;
    }

    .bagian-vendor-input::placeholder {
      color: #6c757d;
      font-weight: 500;
    }

    .bagian-vendor-clear {
      border: none;
      background: transparent;
      color: #adb5bd;
      font-size: 18px;
      line-height: 1;
      cursor: pointer;
      padding: 0 4px;
      margin-right: 4px;
      display: none;
      align-items: center;
      justify-content: center;
      transition: color 0.15s ease;
    }

    .bagian-vendor-clear:hover {
      color: #dc3545;
    }

    .bagian-vendor-combo.has-value .bagian-vendor-clear {
      display: inline-flex;
    }

    .bagian-vendor-chevron {
      font-size: 11px;
      color: #6c757d;
      pointer-events: none;
      transition: transform 0.2s ease;
      margin-left: 2px;
      flex-shrink: 0;
    }

    .bagian-vendor-combo.is-open .bagian-vendor-chevron {
      transform: rotate(180deg);
    }

    .bagian-vendor-menu {
      position: absolute;
      top: calc(100% + 4px);
      left: 0;
      min-width: 260px;
      max-width: 380px;
      width: max-content;
      max-height: 280px;
      overflow-y: auto;
      background: #ffffff;
      border: 1px solid #dee2e6;
      border-radius: 8px;
      box-shadow: 0 10px 25px rgba(0, 0, 0, 0.12);
      z-index: 1050;
      padding: 4px;
    }

    .bagian-vendor-opt {
      padding: 8px 12px;
      border-radius: 6px;
      font-size: 13px;
      font-weight: 500;
      color: #374151;
      cursor: pointer;
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
      transition: background 0.15s ease, color 0.15s ease;
    }

    .bagian-vendor-opt:hover,
    .bagian-vendor-opt.is-active {
      background: #e9f0f8;
      color: #0D3B6E;
      font-weight: 600;
    }

    .bagian-vendor-empty {
      padding: 10px 12px;
      font-size: 13px;
      color: #6c757d;
      text-align: center;
    }

    .bagian-vendor-hint {
      padding: 6px 12px;
      font-size: 11px;
      color: #0D3B6E;
      text-align: center;
      background: #f4f8fc;
      border-top: 1px solid #e2e8f0;
      border-radius: 0 0 6px 6px;
      font-weight: 500;
    }

    /* Dark mode support */
    .dark .bagian-vendor-control {
      background: #1e293b;
      border-color: #334155;
      color: #f1f5f9;
    }
    .dark .bagian-vendor-control:hover {
      background: #334155;
      border-color: #475569;
    }
    .dark .bagian-vendor-input {
      color: #f1f5f9 !important;
    }
    .dark .bagian-vendor-input::placeholder {
      color: #94a3b8;
    }
    .dark .bagian-vendor-menu {
      background: #1e293b;
      border-color: #334155;
      box-shadow: 0 10px 25px rgba(0, 0, 0, 0.4);
    }
    .dark .bagian-vendor-opt {
      color: #cbd5e1;
    }
    .dark .bagian-vendor-opt:hover,
    .dark .bagian-vendor-opt.is-active {
      background: #0f172a;
      color: #a3e635;
    }
    .dark .bagian-vendor-empty {
      color: #94a3b8;
    }
    .dark .bagian-vendor-hint {
      background: #0f172a;
      color: #a3e635;
      border-top-color: #334155;
    }

    @media (max-width: 768px) {
      .bagian-vendor-combo {
        width: 100% !important;
        max-width: none !important;
      }
      .bagian-vendor-menu {
        max-width: 100% !important;
        width: 100% !important;
      }
    }

    .btn-filter {
      padding: 10px 20px;
      background: linear-gradient(135deg, #0D3B6E 0%, #154c8a 100%);
      color: white;
      border: none;
      border-radius: 8px;
      cursor: pointer;
      font-size: 14px;
      font-weight: 600;
      transition: all 0.3s ease;
      box-shadow: 0 2px 6px rgba(13, 59, 110, 0.2);
      min-height: 44px;
    }

    .btn-filter:hover {
      transform: translateY(-1px);
    }



    .btn-modal {
      padding: 10px 24px;
      border: none;
      border-radius: 8px;
      font-size: 14px;
      font-weight: 600;
      cursor: pointer;
      transition: all 0.2s ease;
    }

    .btn-cancel {
      background: #6c757d;
      color: white;
    }

    .btn-cancel:hover {
      background: #5a6268;
    }

    .btn-save {
      background: #28a745;
      color: white;
    }

    .btn-save:hover {
      background: #218838;
      box-shadow: 0 4px 12px rgba(8, 62, 64, 0.3);
    }

    .table-container {
      background: white;
      border-radius: 16px;
      box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
      overflow: hidden;
    }

    .table-wrapper {
      overflow-x: auto;
    }

    .data-table {
      width: 100%;
      border-collapse: separate;
      border-spacing: 0;
    }

    /* ── Tata letak lebar kolom (pengganti penataan dari partial global
       compact-document-ui yang DULU ikut menata tabel ini lewat id bersama;
       kini tabel Bagian terisolasi, jadi diatur sendiri di sini).
       Tabel selebar isi → kolom tak berdesakan + gulir horizontal. ── */
    #bagianDaftarTable .data-table {
      width: max-content;
      min-width: 100%;
    }
    #bagianDaftarTable .data-table th,
    #bagianDaftarTable .data-table td {
      white-space: nowrap;
    }
    /* Teks panjang boleh membungkus dalam lebar terbatas. */
    #bagianDaftarTable .data-table th.col-uraian_spp,
    #bagianDaftarTable .data-table td.col-uraian_spp {
      white-space: normal;
      min-width: 300px;
      max-width: 380px;
    }
    #bagianDaftarTable .data-table th.col-dibayar_kepada,
    #bagianDaftarTable .data-table td.col-dibayar_kepada {
      white-space: normal;
      min-width: 170px;
      max-width: 240px;
    }
    #bagianDaftarTable .data-table th.col-nomor_agenda,
    #bagianDaftarTable .data-table td.col-nomor_agenda {
      min-width: 150px;
    }
    #bagianDaftarTable .data-table th.col-nilai_rupiah,
    #bagianDaftarTable .data-table td.col-nilai_rupiah {
      min-width: 150px;
    }
    #bagianDaftarTable .data-table th.col-tanggal_masuk,
    #bagianDaftarTable .data-table td.col-tanggal_masuk {
      min-width: 150px;
    }
    #bagianDaftarTable .data-table th.col-umur_dokumen,
    #bagianDaftarTable .data-table td.col-umur_dokumen {
      min-width: 185px;
    }
    #bagianDaftarTable .data-table th.col-pengurus,
    #bagianDaftarTable .data-table td.col-pengurus {
      min-width: 160px;
    }

    /* Header tabel solid #0D3B6E */
    .data-table thead {
      background: #0D3B6E;
    }

    .data-table th {
      padding: 16px 12px;
      color: white;
      font-size: 13px;
      font-weight: 600;
      text-align: center;
      vertical-align: middle;
      letter-spacing: 0.5px;
      white-space: nowrap;
      border-right: 1px solid rgba(255, 255, 255, 0.15);
      background-color: #0D3B6E;
    }

    .data-table th:last-child {
      border-right: none;
    }

    .data-table td {
      padding: 14px 12px;
      vertical-align: middle;
      border-bottom: 1px solid rgba(8, 62, 64, 0.05);
      border-right: 1px solid #e9ecef;
      font-size: 13px;
      text-align: center;
    }

    .data-table td:last-child {
      border-right: none;
    }

    .data-table tbody tr {
      transition: all 0.3s ease;
      cursor: default;
    }

    .data-table tbody tr:hover {
      background: linear-gradient(90deg, rgba(13, 59, 110, 0.05) 0%, transparent 100%);
    }

    /* Kolom beku Bagian (tema #0D3B6E).
       KIRI : No + Nomor SPP.  KANAN : Status Pembayaran (kolom paling kanan,
       tunggal — tak ada kolom beku tambahan). Lebar dikunci agar header & body
       sejajar dan offset sticky presisi. */
    #bagianDaftarTable .data-table th.col-no,
    #bagianDaftarTable .data-table td.col-no {
      position: -webkit-sticky !important;
      position: sticky !important;
      left: 0 !important;
      width: 64px;
      min-width: 64px;
      max-width: 64px;
      white-space: nowrap;
      z-index: 5;
    }
    #bagianDaftarTable .data-table th.col-nomor_spp,
    #bagianDaftarTable .data-table td.col-nomor_spp {
      position: -webkit-sticky !important;
      position: sticky !important;
      left: 64px !important; /* selebar kolom No */
      width: 250px;
      min-width: 250px;
      max-width: 250px;
      z-index: 5;
      box-shadow: 6px 0 8px -6px rgba(0, 0, 0, 0.25);
    }
    #bagianDaftarTable .data-table th.col-status_pembayaran,
    #bagianDaftarTable .data-table td.col-status_pembayaran {
      position: -webkit-sticky !important;
      position: sticky !important;
      right: 0 !important;
      width: 185px;
      min-width: 185px;
      max-width: 185px;
      z-index: 5;
      box-shadow: -6px 0 8px -6px rgba(0, 0, 0, 0.25);
    }

    /* Latar opaque agar isi kolom lain tak tembus saat scroll horizontal */
    #bagianDaftarTable .data-table tbody td.col-no,
    #bagianDaftarTable .data-table tbody td.col-nomor_spp,
    #bagianDaftarTable .data-table tbody td.col-status_pembayaran {
      background: #ffffff;
    }
    #bagianDaftarTable .data-table thead th.col-no,
    #bagianDaftarTable .data-table thead th.col-nomor_spp,
    #bagianDaftarTable .data-table thead th.col-status_pembayaran {
      background: #0D3B6E; /* samakan dengan thead #0D3B6E */
      z-index: 6;          /* header di atas sel body yang beku */
    }
    /* Paksa header kiri ikut beku (spesifisitas thead th.col- + !important agar
       tak kalah dari aturan lain). Cell-nya sudah beku; ini khusus header-nya. */
    #bagianDaftarTable .data-table thead th.col-no {
      position: -webkit-sticky !important;
      position: sticky !important;
      left: 0 !important;
      z-index: 7 !important;
    }
    #bagianDaftarTable .data-table thead th.col-nomor_spp {
      position: -webkit-sticky !important;
      position: sticky !important;
      left: 64px !important;
      z-index: 7 !important;
    }
    #bagianDaftarTable .data-table tbody tr:hover td.col-no,
    #bagianDaftarTable .data-table tbody tr:hover td.col-nomor_spp,
    #bagianDaftarTable .data-table tbody tr:hover td.col-status_pembayaran {
      background: #f0f4f9;
    }

    /* Dark Mode Table & Sticky Columns */
    .dark .table-container {
      background: #1e293b !important;
      border: 1px solid #334155 !important;
      box-shadow: 0 4px 20px rgba(0, 0, 0, 0.3) !important;
    }
    .dark .data-table {
      background: #1e293b !important;
    }
    .dark .data-table td {
      background: #1e293b;
      color: #e2e8f0 !important;
      border-bottom: 1px solid #334155 !important;
      border-right: 1px solid #334155 !important;
    }
    .dark .data-table tbody tr:hover td {
      background: #283548 !important;
    }
    .dark #bagianDaftarTable .data-table tbody td.col-no,
    .dark #bagianDaftarTable .data-table tbody td.col-nomor_spp,
    .dark #bagianDaftarTable .data-table tbody td.col-status_pembayaran {
      background: #1e293b !important;
      color: #e2e8f0 !important;
      border-bottom: 1px solid #334155 !important;
      border-right: 1px solid #334155 !important;
    }
    .dark #bagianDaftarTable .data-table tbody tr:hover td.col-no,
    .dark #bagianDaftarTable .data-table tbody tr:hover td.col-nomor_spp,
    .dark #bagianDaftarTable .data-table tbody tr:hover td.col-status_pembayaran {
      background: #283548 !important;
    }

    /* Responsivitas Layar Lipat & Tablet (≤ 1150px):
       Lepaskan freeze pada seluruh kolom (No, SPP, Status) agar tabel menggulir
       alami tanpa tumpang-tindih teks atau celah sempit di tengah. */
    @media (max-width: 1150px) {
      #bagianDaftarTable .data-table th.col-no,
      #bagianDaftarTable .data-table td.col-no,
      #bagianDaftarTable .data-table thead th.col-no,
      #bagianDaftarTable .data-table th.col-nomor_spp,
      #bagianDaftarTable .data-table td.col-nomor_spp,
      #bagianDaftarTable .data-table thead th.col-nomor_spp,
      #bagianDaftarTable .data-table th.col-status_pembayaran,
      #bagianDaftarTable .data-table td.col-status_pembayaran,
      #bagianDaftarTable .data-table thead th.col-status_pembayaran {
        position: static !important;
        left: auto !important;
        right: auto !important;
        box-shadow: none !important;
        z-index: auto !important;
        max-width: none !important;
      }
      #bagianDaftarTable .data-table th.col-nomor_spp,
      #bagianDaftarTable .data-table td.col-nomor_spp {
        min-width: 240px !important;
        white-space: nowrap !important;
      }
    }

    /* Header Toolbar Atas Tabel + View Switcher (Tabel vs Kartu) */
    .bagian-table-top-toolbar {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 12px;
      flex-wrap: wrap;
      margin-bottom: 12px;
    }
    .bagian-table-top-toolbar .perpage-top-bar {
      margin-bottom: 0 !important;
      flex: 1 1 auto;
    }
    .bagian-view-switcher {
      display: inline-flex;
      background: #f1f5f9;
      border: 1px solid #e2e8f0;
      border-radius: 9px;
      padding: 3px;
      gap: 3px;
    }
    .dark .bagian-view-switcher {
      background: #1e293b;
      border-color: #334155;
    }
    .btn-view-mode {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      border: none;
      background: transparent;
      padding: 6px 12px;
      border-radius: 7px;
      font-size: 12.5px;
      font-weight: 600;
      color: #64748b;
      cursor: pointer;
      transition: all 0.18s ease;
    }
    .dark .btn-view-mode {
      color: #94a3b8;
    }
    .btn-view-mode.active {
      background: #ffffff;
      color: #0D3B6E;
      box-shadow: 0 1px 4px rgba(0, 0, 0, 0.08);
    }
    .dark .btn-view-mode.active {
      background: #0f172a;
      color: #38bdf8;
    }
    .btn-view-mode:hover:not(.active) {
      color: #0D3B6E;
    }

    /* Kontrol Tampilan Tabel vs Kartu saat Mode Aktif */
    #bagianDaftarTable.mode-cards-active .table-wrapper {
      display: none !important;
    }
    #bagianDaftarTable.mode-cards-active .mob-cards {
      display: grid !important;
      grid-template-columns: repeat(auto-fill, minmax(min(100%, 320px), 1fr)) !important;
      gap: 12px !important;
      margin-bottom: 16px;
    }
    #bagianDaftarTable.mode-table-active .mob-cards {
      display: none !important;
    }
    #bagianDaftarTable.mode-table-active .table-wrapper {
      display: block !important;
    }

    .badge-status {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      padding: 8px 14px;
      border-radius: 20px;
      font-size: 11px;
      font-weight: 600;
      white-space: nowrap;
    }

    .badge-draft {
      background: linear-gradient(135deg, #6c757d 0%, #868e96 100%);
      color: white;
    }

    .badge-terkirim {
      background: linear-gradient(135deg, #28a745 0%, #34c759 100%);
      color: white;
    }

    .badge-selesai {
      background: linear-gradient(135deg, #17a2b8 0%, #20c997 100%);
      color: white;
    }

    /* Action Buttons - Horizontal Layout */
    .action-buttons {
      display: flex;
      gap: 6px;
      justify-content: center;
      align-items: center;
      flex-wrap: nowrap;
    }

    .btn-action {
      width: 36px;
      height: 36px;
      padding: 0;
      border: none;
      border-radius: 8px;
      cursor: pointer;
      font-size: 14px;
      box-shadow: 0 2px 6px rgba(0, 0, 0, 0.1);
      transition: all 0.2s ease;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      text-decoration: none;
    }

    .btn-action:hover {
      transform: translateY(-2px);
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
    }

    .btn-edit {
      background: #0D3B6E;
      color: white;
    }

    .btn-edit:hover {
      background: #0a2d54;
      color: white;
    }

    .btn-send {
      background: #0D3B6E;
      color: white;
    }

    .btn-send:hover {
      background: #0a2d54;
      color: white;
    }

    .btn-delete {
      background: #dc3545;
      color: white;
    }

    .btn-delete:hover {
      background: #c82333;
      color: white;
    }

    .btn-create {
      padding: 12px 24px;
      background: linear-gradient(135deg, #0D3B6E 0%, #154c8a 100%);
      color: white;
      border: none;
      border-radius: 10px;
      font-size: 15px;
      font-weight: 600;
      cursor: pointer;
      transition: all 0.3s ease;
      box-shadow: 0 4px 12px rgba(13, 59, 110, 0.25);
      text-decoration: none;
      display: inline-flex;
      align-items: center;
      gap: 8px;
    }

    .btn-create:hover {
      transform: translateY(-2px);
      box-shadow: 0 6px 20px rgba(8, 62, 64, 0.35);
      color: white;
    }

    .pagination-container {
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding: 16px 20px;
      border-top: 1px solid #e9ecef;
      flex-wrap: wrap;
      gap: 16px;
    }

    .per-page-select {
      display: flex;
      align-items: center;
      gap: 10px;
    }

    .per-page-select label {
      font-size: 14px;
      color: #495057;
    }

    .per-page-select select {
      padding: 6px 12px;
      border: 1px solid #dee2e6;
      border-radius: 6px;
      font-size: 14px;
    }

    .empty-state {
      text-align: center;
      padding: 60px 20px;
    }

    .empty-state i {
      font-size: 80px;
      color: #dee2e6;
      margin-bottom: 20px;
    }

    .empty-state h4 {
      color: #6c757d;
      margin-bottom: 10px;
    }

    .empty-state p {
      color: #adb5bd;
      margin-bottom: 20px;
    }


.detail-item {
      background: #f8f9fa;
      padding: 14px;
      border-radius: 10px;
      border-left: 4px solid #0D3B6E;
    }

    .detail-item.full-width {
      grid-column: span 2;
    }

    .detail-label {
      font-size: 11px;
      font-weight: 700;
      color: #6c757d;
      text-transform: uppercase;
      letter-spacing: 0.5px;
      margin-bottom: 4px;
    }

    .detail-value {
      font-size: 14px;
      font-weight: 600;
      color: #212529;
    }

    .detail-value.highlight {
      color: #212529;
      font-size: 18px;
    }

    .modal-footer-custom {
      padding: 16px 24px;
      border-top: 1px solid #e9ecef;
      display: flex;
      justify-content: flex-end;
      gap: 10px;
    }

    @media (max-width: 768px) {
      .detail-grid {
        grid-template-columns: 1fr;
      }

      .detail-item.full-width {
        grid-column: span 1;
      }

      .action-buttons {
        flex-wrap: wrap;
      }
    }

    /* Document Age Badge */
    .document-age-badge {
      display: flex;
      flex-direction: column;
      gap: 6px;
      padding: 10px 14px;
      border-radius: 12px;
      min-width: 160px;
    }

    .document-age-badge.active {
      background: linear-gradient(135deg, #d4edda 0%, #c8e6c9 100%);
      border-left: 4px solid #28a745;
    }

    .document-age-badge.completed {
      background: linear-gradient(135deg, #e9ecef 0%, #dee2e6 100%);
      border-left: 4px solid #6c757d;
    }

    .age-date {
      display: flex;
      align-items: center;
      gap: 8px;
      font-size: 12px;
      font-weight: 600;
    }

    .document-age-badge.active .age-date {
      color: #155724;
    }

    .document-age-badge.completed .age-date {
      color: #495057;
    }

    .age-dot {
      width: 10px;
      height: 10px;
      border-radius: 50%;
      animation: pulse 2s infinite;
    }

    .document-age-badge.active .age-dot {
      background: #28a745;
      box-shadow: 0 0 8px rgba(40, 167, 69, 0.5);
    }

    .document-age-badge.completed .age-dot {
      background: #6c757d;
      animation: none;
    }

    .age-duration {
      display: flex;
      align-items: center;
      gap: 6px;
      font-size: 12px;
      font-weight: 500;
    }

    .document-age-badge.active .age-duration {
      color: #155724;
    }

    .document-age-badge.completed .age-duration {
      color: #6c757d;
    }

    @keyframes pulse {

      0%,
      100% {
        opacity: 1;
      }

      50% {
        opacity: 0.5;
      }
    }

    /* Payment Status Badge */
    .payment-status-badge {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      padding: 8px 14px;
      border-radius: 20px;
      font-size: 12px;
      font-weight: 600;
      white-space: nowrap;
    }

    .payment-status-badge.belum-dibayar {
      background: linear-gradient(135deg, #fff3cd 0%, #ffe0b2 100%);
      color: #856404;
      border: 1px solid #ffc107;
    }

    .payment-status-badge.siap-dibayar {
      background: linear-gradient(135deg, #cce5ff 0%, #b3d4fc 100%);
      color: #004085;
      border: 1px solid #007bff;
    }

    .payment-status-badge.sudah-dibayar {
      background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%);
      color: #155724;
      border: 1px solid #28a745;
    }

    /* Document Status Badge */
    .badge-status {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      padding: 8px 16px;
      border-radius: 20px;
      font-size: 12px;
      font-weight: 600;
      white-space: nowrap;
    }

    /* Belum Dikirim - Grey with shimmer animation */
    .badge-status.badge-draft {
      background: linear-gradient(135deg, #6c757d 0%, #495057 100%);
      color: white;
      position: relative;
      overflow: hidden;
    }

    .badge-status.badge-draft::before {
      content: '';
      position: absolute;
      top: 0;
      left: -100%;
      width: 100%;
      height: 100%;
      background: linear-gradient(90deg,
          transparent,
          rgba(255, 255, 255, 0.3),
          transparent);
      animation: shimmer 2s infinite;
    }

    @keyframes shimmer {
      0% {
        left: -100%;
      }

      100% {
        left: 100%;
      }
    }

    /* Terkirim - Premium dark green with auto shimmer animation */
    .badge-status.badge-success,
    .badge-status.badge-terkirim {
      background: linear-gradient(135deg, #083E40 0%, #0a5f52 100%);
      color: white;
      box-shadow: 0 2px 8px rgba(8, 62, 64, 0.3);
      position: relative;
      overflow: hidden;
      transition: all 0.3s ease;
    }

    .badge-status.badge-success::before,
    .badge-status.badge-terkirim::before {
      content: '';
      position: absolute;
      top: 0;
      left: -100%;
      width: 100%;
      height: 100%;
      background: linear-gradient(90deg,
          transparent,
          rgba(255, 255, 255, 0.4),
          transparent);
      animation: shimmer-terkirim 2.5s infinite;
    }

    .badge-status.badge-success:hover,
    .badge-status.badge-terkirim:hover {
      transform: translateY(-2px);
      box-shadow: 0 4px 15px rgba(8, 62, 64, 0.4);
      background: linear-gradient(135deg, #0a5f52 0%, #0c7066 100%);
    }

    @keyframes shimmer-terkirim {
      0% {
        left: -100%;
      }

      50% {
        left: 100%;
      }

      100% {
        left: 100%;
      }
    }

    /* Dikembalikan - Orange/Amber with shimmer */
    .badge-status.badge-dikembalikan {
      background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
      color: white;
      box-shadow: 0 2px 8px rgba(245, 158, 11, 0.3);
      position: relative;
      overflow: hidden;
      transition: all 0.3s ease;
    }

    .badge-status.badge-dikembalikan::before {
      content: '';
      position: absolute;
      top: 0;
      left: -100%;
      width: 100%;
      height: 100%;
      background: linear-gradient(90deg,
          transparent,
          rgba(255, 255, 255, 0.4),
          transparent);
      animation: shimmer-dikembalikan 2.5s infinite;
    }

    .badge-status.badge-dikembalikan:hover {
      transform: translateY(-2px);
      box-shadow: 0 4px 15px rgba(245, 158, 11, 0.4);
      background: linear-gradient(135deg, #d97706 0%, #b45309 100%);
    }

    @keyframes shimmer-dikembalikan {
      0% {
        left: -100%;
      }

      50% {
        left: 100%;
      }

      100% {
        left: 100%;
      }
    }

    /* Dark mode overrides for dikembalikan badge */
    .dark .badge-status.badge-dikembalikan {
      background: linear-gradient(135deg, #fbbf24 0%, #f59e0b 100%);
      color: #1a1a1a;
      box-shadow: 0 2px 8px rgba(251, 191, 36, 0.4);
    }

    .dark .badge-status.badge-dikembalikan:hover {
      box-shadow: 0 4px 15px rgba(251, 191, 36, 0.5);
      background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
      color: white;
    }

    /* Refresh Button */
    .btn-refresh {
      padding: 10px 20px;
      background: linear-gradient(135deg, #17a2b8 0%, #138496 100%);
      color: white;
      border: none;
      border-radius: 8px;
      cursor: pointer;
      font-size: 14px;
      font-weight: 600;
      transition: all 0.3s ease;
      box-shadow: 0 2px 6px rgba(23, 162, 184, 0.3);
      min-height: 44px;
      display: inline-flex;
      align-items: center;
      gap: 8px;
    }

    .btn-refresh:hover {
      transform: translateY(-1px);
      box-shadow: 0 4px 12px rgba(23, 162, 184, 0.4);
      background: linear-gradient(135deg, #138496 0%, #117a8b 100%);
    }

    .btn-refresh:active {
      transform: translateY(0);
    }

    .btn-refresh.loading {
      opacity: 0.8;
      cursor: wait;
    }

    .btn-refresh.loading i {
      animation: spin 1s linear infinite;
    }

    @keyframes spin {
      from {
        transform: rotate(0deg);
      }

      to {
        transform: rotate(360deg);
      }
    }

    .refresh-toast {
      position: fixed;
      top: 20px;
      right: 20px;
      padding: 12px 20px;
      border-radius: 10px;
      color: white;
      font-size: 14px;
      font-weight: 500;
      z-index: 99999;
      display: flex;
      align-items: center;
      gap: 8px;
      box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
      animation: slideInRight 0.3s ease, fadeOut 0.3s ease 2.5s forwards;
    }

    .refresh-toast.success {
      background: linear-gradient(135deg, #28a745, #218838);
    }

    .refresh-toast.error {
      background: linear-gradient(135deg, #dc3545, #c82333);
    }

    @keyframes slideInRight {
      from {
        transform: translateX(100%);
        opacity: 0;
      }

      to {
        transform: translateX(0);
        opacity: 1;
      }
    }

    @keyframes fadeOut {
      to {
        opacity: 0;
        transform: translateY(-10px);
      }
    }

    .dark .btn-refresh {
      background: linear-gradient(135deg, #138496 0%, #0d6d7e 100%);
      box-shadow: 0 2px 6px rgba(19, 132, 150, 0.4);
    }

    .dark .btn-refresh:hover {
      background: linear-gradient(135deg, #17a2b8 0%, #138496 100%);
    }

    /* Panel notifikasi pengembalian — kelas ber-scope, tanpa !important
       (aturan 4: jangan tambah perang spesifisitas baru). */
    .notif-pengembalian {
      background: #fffbeb;
      border: 1px solid #fde68a;
      border-left: 4px solid #b45309;
      border-radius: 12px;
      padding: 1rem 1.25rem;
      margin-bottom: 1.25rem;
    }

    .notif-pengembalian__head {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 1rem;
      flex-wrap: wrap;
      margin-bottom: .75rem;
    }

    .notif-pengembalian__judul {
      font-weight: 700;
      color: #92400e;
      display: flex;
      align-items: center;
      gap: .5rem;
    }

    .notif-pengembalian__tandai {
      background: #fff;
      border: 1px solid #d1d5db;
      border-radius: 8px;
      padding: .35rem .75rem;
      font-size: .82rem;
      font-weight: 600;
      color: #5a6a7b;
      cursor: pointer;
    }

    .notif-pengembalian__tandai:hover {
      background: #f4f7fb;
    }

    .notif-pengembalian__daftar {
      list-style: none;
      margin: 0;
      padding: 0;
      display: grid;
      gap: .6rem;
    }

    .notif-pengembalian__daftar li {
      background: #fff;
      border: 1px solid #fde68a;
      border-radius: 8px;
      padding: .6rem .75rem;
    }

    .notif-pengembalian__alasan {
      color: #374151;
      font-size: .9rem;
      margin: .15rem 0 .2rem;
      white-space: normal;
      word-wrap: break-word;
    }

    /* ===== Perjalanan dokumen (kolom Pengurus Dokumen) ===== */
    .dj-cell {
      display: inline-flex;
      flex-direction: column;
      align-items: flex-start;
      gap: 4px;
      padding: 4px 6px;
      border: 1px solid transparent;
      border-radius: 8px;
      background: none;
      cursor: pointer;
      font: inherit;
      text-align: left;
    }

    .dj-cell:hover,
    .dj-cell:focus-visible {
      background: #f4f7fb;
      border-color: #e2e8f0;
    }

    .dj-track {
      display: inline-flex;
      align-items: center;
      gap: 4px;
    }

    .dj-node {
      width: 8px;
      height: 8px;
      border-radius: 50%;
      background: #fff;
      border: 1.5px solid #cbd5e1;
      flex: 0 0 auto;
    }

    .dj-node--selesai          { background: #10b981; border-color: #10b981; }
    .dj-node--sekarang         { background: #0ea5e9; border-color: #0ea5e9; box-shadow: 0 0 0 3px rgba(14, 165, 233, .18); }
    .dj-node--dilewati         { background: #e2e8f0; border-color: #e2e8f0; }
    .dj-node--belum            { background: #fff; border-color: #cbd5e1; }
    .dj-node--perlu_diperbaiki { background: #f59e0b; border-color: #f59e0b; box-shadow: 0 0 0 3px rgba(245, 158, 11, .22); }
    /* Lingkaran berongga: sudah dikirim, belum diterima tahap tujuan — bukan "sudah sampai". */
    .dj-node--menunggu_diterima { background: #fff; border-color: #0ea5e9; }

    .dj-label {
      font-size: 11px;
      font-weight: 600;
      color: #475569;
      white-space: nowrap;
    }

    .dj-cell--action .dj-label { color: #b45309; }

    /* Uraian SPP di dalam modal perjalanan. Ditampilkan penuh (tanpa dipotong):
       uraian inilah informasi yang tak muat di kartu ponsel, jadi memotongnya
       kembali menimbulkan masalah yang sama. Modal yang menggulir bila panjang. */
    .dj-uraian {
      margin-bottom: 1rem;
      padding-bottom: 0.875rem;
      border-bottom: 1px solid #e2e8f0;
    }

    .dj-uraian__label {
      font-size: 11px;
      font-weight: 700;
      letter-spacing: .06em;
      text-transform: uppercase;
      color: #94a3b8;
      margin-bottom: 0.35rem;
    }

    .dj-uraian__teks {
      margin: 0;
      font-size: 14px;
      line-height: 1.55;
      color: #1f2937;
      /* Uraian bisa memuat token panjang tanpa spasi (nomor kontrak/referensi) —
         tanpa ini teksnya meluber keluar modal di layar sempit. */
      overflow-wrap: anywhere;
    }

    .dark .dj-uraian { border-bottom-color: #334155; }
    .dark .dj-uraian__teks { color: #e2e8f0; }

    .dj-list {
      list-style: none;
      margin: 0;
      padding: 0;
    }

    .dj-list li {
      display: flex;
      align-items: center;
      gap: 10px;
      padding: 9px 0;
      border-bottom: 1px solid #f1f5f9;
    }

    .dj-list li:last-child { border-bottom: none; }

    .dj-list .dj-nama {
      flex: 1;
      font-size: 13px;
      font-weight: 600;
      color: #1f2937;
    }

    .dj-list .dj-ket {
      font-size: 11px;
      font-weight: 600;
      letter-spacing: .04em;
      text-transform: uppercase;
      color: #64748b;
    }

    .dj-list li.is-sekarang .dj-nama { color: #0369a1; }
    .dj-list li.is-sekarang .dj-ket  { color: #0369a1; }
    .dj-list li.is-menunggu_diterima .dj-nama { color: #0369a1; }
    .dj-list li.is-menunggu_diterima .dj-ket  { color: #0369a1; }
    .dj-list li.is-perlu_diperbaiki .dj-nama { color: #b45309; }
    .dj-list li.is-perlu_diperbaiki .dj-ket  { color: #b45309; }
    .dj-list li.is-dilewati .dj-nama { color: #94a3b8; }

    /* Dark Mode: Perjalanan Dokumen */
    .dark .dj-cell:hover,
    .dark .dj-cell:focus-visible {
      background: #334155 !important;
      border-color: #475569 !important;
    }
    .dark .dj-label {
      color: #94a3b8 !important;
    }
    .dark .dj-cell--action .dj-label {
      color: #fbbf24 !important;
    }
    .dark .dj-list li {
      border-bottom-color: #334155 !important;
    }
    .dark .dj-list .dj-nama {
      color: #f1f5f9 !important;
    }
    .dark .dj-list .dj-ket {
      color: #94a3b8 !important;
    }
    .dark .dj-list li.is-sekarang .dj-nama,
    .dark .dj-list li.is-sekarang .dj-ket,
    .dark .dj-list li.is-menunggu_diterima .dj-nama,
    .dark .dj-list li.is-menunggu_diterima .dj-ket {
      color: #38bdf8 !important;
    }
    .dark .dj-list li.is-perlu_diperbaiki .dj-nama,
    .dark .dj-list li.is-perlu_diperbaiki .dj-ket {
      color: #fbbf24 !important;
    }

    /* Dark Mode: Document Agenda & Rupiah Numbers */
    .doc-agenda-num {
      color: #1e293b;
    }
    .doc-nilai-num {
      color: #0f172a;
    }
    .dark .doc-agenda-num {
      color: #f1f5f9 !important;
    }
    .dark .doc-nilai-num {
      color: #34d399 !important;
    }

    /* Dark Mode: Notifikasi Pengembalian */
    .dark .notif-pengembalian {
      background: #451a03 !important;
      border-color: #78350f !important;
    }
    .dark .notif-pengembalian__judul {
      color: #fde68a !important;
    }
    .dark .notif-pengembalian__tandai {
      background: #78350f !important;
      border-color: #92400e !important;
      color: #fef3c7 !important;
    }
    .dark .notif-pengembalian__daftar li {
      background: #291505 !important;
      border-color: #78350f !important;
      color: #fef3c7 !important;
    }
    .dark .notif-pengembalian__alasan {
      color: #fde68a !important;
    }

    /* Dark Mode: Modals */
    .dark .modal-content-custom {
      background: #1e293b !important;
      color: #f1f5f9 !important;
    }
    .dark .modal-tabs {
      background: #0f172a !important;
      border-bottom-color: #334155 !important;
    }
    .dark .tab-btn {
      color: #94a3b8 !important;
    }
    .dark .tab-btn:hover {
      background: rgba(255, 255, 255, 0.05) !important;
      color: #f1f5f9 !important;
    }
    .dark .tab-btn.active {
      background: #0D3B6E !important;
      color: white !important;
    }
    .dark .stat-card {
      background: #0f172a !important;
      border-color: #334155 !important;
    }
    .dark .stat-label {
      color: #94a3b8 !important;
    }
    .dark .stat-value {
      color: #f1f5f9 !important;
    }
    .dark .section-header {
      border-bottom-color: #334155 !important;
    }
    .dark .section-header h5 {
      color: #f1f5f9 !important;
    }
    .dark .info-card {
      background: #0f172a !important;
      border-left-color: #38bdf8 !important;
    }
    .dark .info-label {
      color: #94a3b8 !important;
    }
    .dark .info-value {
      color: #f1f5f9 !important;
    }
    .dark .info-value.mono {
      background: #334155 !important;
      color: #f1f5f9 !important;
    }
    .dark .uraian-box {
      background: #0f172a !important;
      border-color: #334155 !important;
      color: #cbd5e1 !important;
    }
    .dark .vendor-card {
      background: #0f172a !important;
      border-color: #334155 !important;
    }
    .dark .vendor-name {
      color: #f1f5f9 !important;
    }
    .dark .vendor-detail {
      color: #94a3b8 !important;
    }
    .dark .modal-footer-custom {
      background: #0f172a !important;
      border-top-color: #334155 !important;
    }
    .dark .confirm-modal {
      background: #1e293b !important;
      color: #f1f5f9 !important;
      border: 1px solid #334155 !important;
    }
    .dark .confirm-title {
      color: #f1f5f9 !important;
    }
    .dark .confirm-message {
      color: #94a3b8 !important;
    }
    .dark .btn-confirm-cancel {
      background: #334155 !important;
      color: #cbd5e1 !important;
      border: 1px solid #475569 !important;
    }
    .dark .btn-confirm-cancel:hover {
      background: #475569 !important;
      color: #f1f5f9 !important;
    }
    .dark .success-modal {
      background: #1e293b !important;
      color: #f1f5f9 !important;
      border: 1px solid #334155 !important;
    }
    .dark .success-title {
      color: #f1f5f9 !important;
    }
    .dark .success-message {
      color: #94a3b8 !important;
    }
    .dark #rejectionDetailModal .modal-content {
      background: #1e293b !important;
      color: #f1f5f9 !important;
    }
    .dark #rejectionDetailModal .card {
      background: #0f172a !important;
      color: #f1f5f9 !important;
      border: 1px solid #334155 !important;
    }
    .dark #rejectionDetailModal .card:last-child {
      background: linear-gradient(135deg, #450a0a 0%, #2a0808 100%) !important;
      border-left: 4px solid #ef4444 !important;
    }
    .dark #rejectionDetailModal .card-title {
      color: #60a5fa !important;
    }
    .dark #rejectionDetailModal .card:last-child .card-title {
      color: #fca5a5 !important;
    }
    .dark #perjalananModal .modal-content {
      background: #1e293b !important;
      color: #f1f5f9 !important;
      border: 1px solid #334155 !important;
    }
    .dark #perjalananModal .modal-header {
      border-bottom-color: #334155 !important;
    }
    .dark #perjalananModal .modal-title {
      color: #f1f5f9 !important;
    }
    .dark #perjalananModal .btn-close {
      filter: invert(1) grayscale(100%) brightness(200%);
    }

    /* Dark Mode: Pagination & Empty State */
    .dark .pagination-container {
      border-top-color: #334155 !important;
    }
    .dark .per-page-select label {
      color: #cbd5e1 !important;
    }
    .dark .per-page-select select {
      background: #1e293b !important;
      color: #f1f5f9 !important;
      border-color: #475569 !important;
    }
  </style>

  <div class="container-fluid py-4 bagian-documents-page">
    {{-- Kartu Informasi (partial bersama _infoCards — gaya kartu keuangan) --}}
    @php
      $status = request('status');
      $queryWithoutStatus = request()->except(['status', 'page']);
      $subNilai = match($status) {
        'belum_dibayar' => 'nilai belum dibayar',
        'sudah_dibayar' => 'nilai sudah dibayar',
        default         => 'total nilai dokumen',
      };

      $cards = [
        [
          'label'  => 'Total Dokumen ' . $bagianCode,
          'value'  => $totalDokumen,
          'sub'    => 'seluruh dokumen bagian',
          'icon'   => '<svg viewBox="0 0 24 24" fill="none" stroke="#2563eb" stroke-width="2"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14,2 14,8 20,8"/></svg>',
          'iconBg' => '#f0f4ff',
          'href'   => route('bagian.documents.index', $queryWithoutStatus),
          'active' => empty($status),
        ],
        [
          'label'      => 'Belum Dibayar',
          'value'      => $totalBelumDibayar,
          'sub'        => 'menunggu pembayaran',
          'icon'       => '<svg viewBox="0 0 24 24" fill="none" stroke="#f59e0b" stroke-width="2"><circle cx="12" cy="12" r="9"/><polyline points="12 7 12 12 15 14"/></svg>',
          'iconBg'     => '#fffbeb',
          'valueColor' => '#f59e0b',
          'href'       => route('bagian.documents.index', array_merge($queryWithoutStatus, ['status' => 'belum_dibayar'])),
          'active'     => $status === 'belum_dibayar',
        ],
        [
          'label'      => 'Sudah Dibayar',
          'value'      => $totalSudahDibayar,
          'sub'        => 'telah dibayar',
          'icon'       => '<svg viewBox="0 0 24 24" fill="none" stroke="#10b981" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg>',
          'iconBg'     => '#ecfdf5',
          'valueColor' => '#10b981',
          'href'       => route('bagian.documents.index', array_merge($queryWithoutStatus, ['status' => 'sudah_dibayar'])),
          'active'     => $status === 'sudah_dibayar',
        ],
        [
          'label'        => 'Nilai Dokumen',
          'value'        => $totalNilaiDokumen ?? $totalNilaiFiltered ?? 0,
          'displayValue' => 'Rp ' . number_format($totalNilaiDokumen ?? $totalNilaiFiltered ?? 0, 0, ',', '.'),
          'sub'          => $subNilai,
          'icon'         => '<svg viewBox="0 0 24 24" fill="none" stroke="#8b5cf6" stroke-width="2"><rect x="2" y="6" width="20" height="12" rx="2"/><circle cx="12" cy="12" r="2"/><path d="M6 12h.01M18 12h.01"/></svg>',
          'iconBg'       => '#f5f3ff',
          'valueColor'   => '#8b5cf6',
          'href'         => null,
          'active'       => false,
        ],
      ];
    @endphp
    @include('partials._infoCards', ['cards' => $cards])

    {{-- Panel notifikasi pengembalian (in-app). Tampil HANYA bila ada yang belum
         dibaca, jadi halaman tetap bersih di hari biasa. Bagian cuma punya satu
         halaman, sehingga panel di sini setara lonceng global bagi mereka. --}}
    @if(isset($notifPengembalian) && $notifPengembalian->isNotEmpty())
      <div class="notif-pengembalian">
        <div class="notif-pengembalian__head">
          <span class="notif-pengembalian__judul">
            <i class="fa-solid fa-bell"></i>
            {{ $notifPengembalian->count() }} dokumen dikembalikan &amp; perlu diperbaiki
          </span>
          <form action="{{ route('bagian.notifikasi.tandai-dibaca') }}" method="POST" class="m-0">
            @csrf
            <button type="submit" class="notif-pengembalian__tandai">
              <i class="fa-solid fa-check"></i> Tandai sudah dibaca
            </button>
          </form>
        </div>
        <ul class="notif-pengembalian__daftar">
          @foreach($notifPengembalian as $notif)
            @php $d = $notif->data; @endphp
            <li>
              <strong>{{ $d['nomor_agenda'] ?? '-' }}</strong>
              @if(!empty($d['nomor_spp']))
                <span class="text-muted">(SPP {{ $d['nomor_spp'] }})</span>
              @endif
              <div class="notif-pengembalian__alasan">{{ $d['alasan'] ?? '-' }}</div>
              <small class="text-muted">
                {{ $notif->created_at?->format('d/m/Y H:i') }}
              </small>
            </li>
          @endforeach
        </ul>
      </div>
    @endif

    {{-- Tombol bulat mengambang pembuka filter — HANYA tampil di ponsel
         (disembunyikan atribut hidden, dinyalakan public/css/mobile.css di dalam
         @media). Di desktop filter tetap tampil apa adanya di halaman. --}}
    <button type="button" class="filter-fab" data-filter-toggle hidden
            aria-label="Buka filter & pencarian" aria-expanded="false">
      <i class="fa-solid fa-sliders"></i>
    </button>
    <div class="filter-scrim" data-filter-scrim hidden></div>

    @php
      $activeFilterCount = collect(['tahun', 'bulan', 'status', 'vendor', 'sub_kriteria'])
          ->filter(fn ($key) => request()->filled($key))->count();
    @endphp
    <div class="bagian-mobile-tools">
      <form action="{{ route('bagian.documents.index') }}#bagianDaftarTable" method="GET" class="bagian-mobile-search" role="search">
        @foreach(['tahun', 'bulan', 'status', 'vendor', 'sub_kriteria'] as $filterKey)
          @if(request()->filled($filterKey))
            <input type="hidden" name="{{ $filterKey }}" value="{{ request($filterKey) }}">
          @endif
        @endforeach
        <input type="search" name="search" aria-label="Cari dokumen" placeholder="Cari agenda, SPP, atau uraian" value="{{ request('search') }}">
        <button type="submit" aria-label="Cari dokumen"><i class="fa-solid fa-search" aria-hidden="true"></i></button>
      </form>
      <button type="button" class="bagian-control" data-filter-toggle aria-expanded="false">
        <i class="fa-solid fa-sliders" aria-hidden="true"></i> Filter
        @if($activeFilterCount) ({{ $activeFilterCount }}) @endif
      </button>
    </div>

    <!-- Search & Filter -->
    {{-- Di ponsel blok ini BERUBAH JADI POPUP lewat CSS (position: fixed), bukan
         disalin: dua form dengan nama field sama akan saling bertabrakan saat
         submit. Satu form, satu sumber — desktop merendernya di tempat. --}}
    <div class="search-box">
      {{-- Kepala popup: hanya tampil di ponsel, sama seperti tombol di atas. --}}
      <div class="filter-pop__head" hidden>
        <span class="filter-pop__judul">Filter Dokumen</span>
        <button type="button" class="filter-pop__tutup" data-filter-toggle aria-label="Tutup filter">
          <i class="fa-solid fa-xmark"></i>
        </button>
      </div>
      <form action="{{ route('bagian.documents.index') }}#bagianDaftarTable" method="GET" class="search-filter-form">
        <div class="search-input-group">
          <div class="input-group">
            <span class="input-group-text">
              <i class="fa-solid fa-search text-muted"></i>
            </span>
            <input type="text" name="search" class="form-control" placeholder="Cari nomor agenda, SPP, atau uraian..."
              value="{{ request('search') }}" aria-label="Cari nomor agenda, SPP, atau uraian">
          </div>
        </div>

        <select name="tahun" class="btn-year-select" onChange="this.form.submit()">
          <option value="">Semua Tahun</option>
          @php
            $currentYear = date('Y');
            for ($y = $currentYear; $y >= $currentYear - 5; $y--) {
              $selected = request('tahun') == $y ? 'selected' : '';
              echo "<option value=\"{$y}\" {$selected}>{$y}</option>";
            }
          @endphp
        </select>

        <select name="bulan" class="btn-month-select" onChange="this.form.submit()">
          <option value="">Semua Bulan</option>
          @foreach(['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'] as $b)
            <option value="{{ $b }}" {{ request('bulan') == $b ? 'selected' : '' }}>{{ $b }}</option>
          @endforeach
          </select>

        <select name="status" class="btn-status-select" onChange="this.form.submit()">
          <option value="">Semua Status</option>
          <option value="belum_dibayar" {{ request('status') == 'belum_dibayar' ? 'selected' : '' }}>Belum Dibayar</option>
          <option value="sudah_dibayar" {{ request('status') == 'sudah_dibayar' ? 'selected' : '' }}>Sudah Dibayar</option>
        </select>

        {{-- Vendor Searchable Combobox: pencarian instan, terpotong elipsis, rapi seperti dropdown lain --}}
        <div class="bagian-vendor-combo {{ request('vendor') ? 'has-value' : '' }}" id="bagianVendorCombo" data-vendor-combo>
          <input type="hidden" name="vendor" value="{{ request('vendor', '') }}" id="bagianVendorValue" data-vendor-value>
          <div class="bagian-vendor-control">
            <input type="text" class="bagian-vendor-input" id="bagianVendorDisplay"
              placeholder="Semua Vendor" autocomplete="off"
              value="{{ request('vendor', '') }}" data-vendor-display aria-label="Cari vendor" title="{{ request('vendor', 'Semua Vendor') }}">
            <button type="button" class="bagian-vendor-clear" data-vendor-clear aria-label="Reset vendor" title="Reset">&times;</button>
            <i class="fa-solid fa-chevron-down bagian-vendor-chevron"></i>
          </div>
          <div class="bagian-vendor-menu" data-vendor-menu hidden></div>
        </div>

        {{-- Item Sub Kriteria = kolom `jenis_sub_pekerjaan`. Dropdown SENGAJA
             disembunyikan bila bagian ini belum punya satu pun nilai: per
             2026-08-13 baru 3 dokumen se-database yang mengisinya, dan dropdown
             berisi hanya "Semua" tampak seperti kontrol rusak. Ia muncul sendiri
             begitu datanya terisi — nol perubahan kode yang diperlukan. --}}
        @if($subKriteriaList->isNotEmpty())
          <select name="sub_kriteria" class="btn-subkriteria-select" onChange="this.form.submit()">
            <option value="">Semua Item Sub Kriteria</option>
            @foreach($subKriteriaList as $sub)
              <option value="{{ $sub }}" {{ request('sub_kriteria') === $sub ? 'selected' : '' }}>
                {{ $sub }}
              </option>
            @endforeach
          </select>
        @endif
        
        {{-- Tombol Terapkan: HANYA tampil di ponsel (lihat mobile.css). Di sana
             auto-submit ketiga dropdown dimatikan supaya popup tidak menutup
             sendiri tiap satu filter dipilih — user memilih tahun+bulan+status
             sekaligus lalu menerapkannya dengan satu kali muat ulang.
             type="submit" polos: form GET yang sama, nol JS untuk mengirim. --}}
        <button type="submit" class="filter-pop__terapkan" hidden>
          <i class="fa-solid fa-check"></i> Terapkan
        </button>
      </form>
    </div>

    <script>
      // Popup filter ponsel. TIDAK dibungkus DOMContentLoaded dan tidak
      // bergantung urutan render: skrip ini berada tepat di bawah markup yang
      // disasarnya, jadi elemennya pasti sudah ada. (Pelajaran 2026-08-13:
      // handler yang menunggu DOMContentLoaded atau menyasar markup yang belum
      // dirender gagal SENYAP tanpa satu pun error di konsol.)
      (function () {
        const kueriPonsel = window.matchMedia('(max-width: 768px)');
        const kotak  = document.querySelector('.search-box');
        const scrim  = document.querySelector('[data-filter-scrim]');
        if (!kotak || !scrim) return;

        function setBuka(buka) {
          document.documentElement.classList.toggle('filter-pop-open', buka);
          document.querySelectorAll('[data-filter-toggle]').forEach(function (t) {
            t.setAttribute('aria-expanded', buka ? 'true' : 'false');
          });
        }

        document.addEventListener('click', function (event) {
          if (event.target.closest('[data-filter-toggle]')) {
            setBuka(!document.documentElement.classList.contains('filter-pop-open'));
          } else if (event.target.closest('[data-filter-scrim]')) {
            setBuka(false);
          }
        });

        document.addEventListener('keydown', function (event) {
          if (event.key === 'Escape') setBuka(false);
        });

        // Auto-submit ketiga dropdown dimatikan HANYA di ponsel: di popup ia
        // membuat halaman dimuat ulang (dan popup tertutup) tiap satu filter
        // dipilih. Atribut onchange aslinya dipindah ke data-onchange supaya
        // bisa DIPULIHKAN persis bila layar melebar ke desktop — bukan dibuang.
        const selectFilter = kotak.querySelectorAll('select[onchange]');

        function terapkanModeSubmit() {
          const ponsel = kueriPonsel.matches;
          kotak.querySelectorAll('select[onchange], select[data-onchange]').forEach(function (s) {
            if (ponsel && s.hasAttribute('onchange')) {
              s.setAttribute('data-onchange', s.getAttribute('onchange'));
              s.removeAttribute('onchange');
              s.onchange = null;
            } else if (!ponsel && s.hasAttribute('data-onchange')) {
              
              s.setAttribute('onchange', s.getAttribute('data-onchange'));
              s.removeAttribute('data-onchange');
            }
          });
          if (!ponsel) setBuka(false); // popup tak boleh tertinggal terbuka di desktop
        }

        if (selectFilter.length) terapkanModeSubmit();
        kueriPonsel.addEventListener('change', terapkanModeSubmit);
      })();

      // Script Searchable Combobox Vendor Bagian
      (function () {
        const combo = document.querySelector('[data-vendor-combo]');
        if (!combo) return;

        const input = combo.querySelector('[data-vendor-display]');
        const hidden = combo.querySelector('[data-vendor-value]');
        const clearBtn = combo.querySelector('[data-vendor-clear]');
        const menu = combo.querySelector('[data-vendor-menu]');
        const form = combo.closest('form');
        const kueriPonsel = window.matchMedia('(max-width: 768px)');

        const vendors = @json($vendorList);
        const MAX_DISPLAY = 50;

        function syncHasValue() {
          const val = (hidden.value || '').trim();
          combo.classList.toggle('has-value', val !== '');
          if (val) {
            input.setAttribute('title', val);
          } else {
            input.removeAttribute('title');
          }
        }

        function renderMenu(query) {
          const q = (query || '').trim().toLowerCase();
          const matches = q
            ? vendors.filter(function (v) { return String(v).toLowerCase().includes(q); })
            : vendors;
          const shown = matches.slice(0, MAX_DISPLAY);

          let html = '<div class="bagian-vendor-opt" data-value="">Semua Vendor</div>';
          html += shown.map(function (v) {
            const esc = String(v).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
            const isSelected = (hidden.value === v) ? ' is-active' : '';
            return '<div class="bagian-vendor-opt' + isSelected + '" data-value="' + esc + '" title="' + esc + '">' + esc + '</div>';
          }).join('');

          if (q && shown.length === 0) {
            html += '<div class="bagian-vendor-empty">Vendor tidak ditemukan</div>';
          } else if (matches.length > shown.length) {
            html += '<div class="bagian-vendor-hint">+' + (matches.length - shown.length) + ' vendor lain, ketik untuk mempersempit</div>';
          }
          menu.innerHTML = html;
        }

        function openMenu() {
          combo.classList.add('is-open', 'is-focused');
          renderMenu(input.value === hidden.value ? '' : input.value);
          menu.hidden = false;
        }

        function closeMenu() {
          combo.classList.remove('is-open', 'is-focused');
          menu.hidden = true;
          input.value = hidden.value;
        }

        function selectVendor(val) {
          hidden.value = val;
          input.value = val;
          syncHasValue();
          closeMenu();

          // Auto-submit di mode desktop
          if (!kueriPonsel.matches && form) {
            form.submit();
          }
        }

        input.addEventListener('focus', openMenu);
        input.addEventListener('input', function () {
          if (menu.hidden) {
            combo.classList.add('is-open', 'is-focused');
            menu.hidden = false;
          }
          renderMenu(input.value);
        });

        menu.addEventListener('mousedown', function (e) {
          const opt = e.target.closest('.bagian-vendor-opt');
          if (!opt) return;
          e.preventDefault();
          selectVendor(opt.getAttribute('data-value') || '');
        });

        clearBtn.addEventListener('click', function (e) {
          e.preventDefault();
          e.stopPropagation();
          selectVendor('');
        });

        document.addEventListener('click', function (e) {
          if (!combo.contains(e.target)) {
            closeMenu();
          }
        });

        input.addEventListener('keydown', function (e) {
          if (e.key === 'Escape') {
            closeMenu();
            input.blur();
          } else if (e.key === 'Enter') {
            e.preventDefault();
            const firstOpt = menu.querySelector('.bagian-vendor-opt');
            if (!menu.hidden && firstOpt) {
              selectVendor(firstOpt.getAttribute('data-value') || '');
            } else if (form && !kueriPonsel.matches) {
              form.submit();
            }
          }
        });

        syncHasValue();
      })();
    </script>

    @if($isFiltered)
      <div class="bagian-filter-summary">
        <span>{{ number_format($dokumens->total(), 0, ',', '.') }} dokumen sesuai filter aktif</span>
        <a href="{{ route('bagian.documents.index') }}#bagianDaftarTable">Reset filter</a>
      </div>
    @endif
    <!-- Document Table -->
    <div class="table-container" id="bagianDaftarTable" tabindex="-1" aria-label="Daftar dokumen">
      @if($dokumens->count() > 0)
        <!-- Per-page dropdown at the top + View Switcher -->
        <div class="bagian-table-top-toolbar">
          <div class="bagian-page-size">
            <label for="bagianPageSize">Dokumen per halaman</label>
            <select id="bagianPageSize" class="bagian-control" onchange="changePerPage(this.value)">
              @foreach([10, 25, 50, 100] as $size)
                <option value="{{ $size }}" @selected($dokumens->perPage() === $size)>{{ $size }}</option>
              @endforeach
              <option value="all" @selected($dokumens->perPage() === 999999)>Semua</option>
            </select>
          </div>
          <div class="bagian-view-switcher" role="group" aria-label="Mode Tampilan Dokumen">
            <button type="button" class="btn-view-mode active" data-view="table" title="Tampilan Tabel">
              <i class="fa-solid fa-table-list"></i> <span class="view-mode-label">Tabel</span>
            </button>
            <button type="button" class="btn-view-mode" data-view="cards" title="Tampilan Kartu">
              <i class="fa-solid fa-grip-vertical"></i> <span class="view-mode-label">Kartu</span>
            </button>
          </div>
        </div>
        <div class="table-wrapper">
          <table class="data-table">
            <thead>
              <tr>
                <th class="col-no">No</th>
                @foreach($selectedColumns as $col)
                  <th class="col-{{ $col }}">{{ $availableColumns[$col] ?? $col }}</th>
                @endforeach
                <th class="col-pengurus">Pengurus Dokumen</th>
                <th class="col-status_pembayaran">Status Pembayaran</th>
              </tr>
            </thead>
            <tbody>
              @foreach($dokumens as $index => $doc)
              <tr>
                        <td class="col-no">{{ $dokumens->firstItem() + $index }}</td>
                        @foreach($selectedColumns as $col)
                          <td class="col-{{ $col }}">
                            @if($col == 'nomor_agenda')
                              <strong class="doc-agenda-num">{{ $doc->nomor_agenda }}</strong>
                              <br>
                              <small class="text-muted">{{ $doc->bulan ?? '' }} {{ $doc->tahun ?? '' }}</small>
                            @elseif($col == 'nomor_spp')
                              {{ $doc->nomor_spp }}
                            @elseif($col == 'dibayar_kepada')
                              {{ $doc->dibayar_kepada ?: ($doc->dibayarKepadas->pluck('nama_penerima')->join(', ') ?: '-') }}
                            @elseif($col == 'tanggal_masuk')
                              {{ $doc->tanggal_masuk ? $doc->tanggal_masuk->format('d-m-Y H:i') : '-' }}
                            @elseif($col == 'nilai_rupiah')
                              <strong class="doc-nilai-num">Rp. {{ number_format($doc->nilai_rupiah, 0, ',', '.') }}</strong>
                            @elseif($col == 'pengembalian')
                              {{-- Kolom sempit khusus pengembalian. Badge + modal alasan dulu
                                   berada di cabang $col == 'status' yang TIDAK PERNAH bisa tampil
                                   ('status' tak ada di daftar kolom Bagian); cabang itu sudah
                                   dihapus (commit c839666) dan di sinilah penggantinya.

                                   Sel HANYA memuat badge. Tanggal & jam pengembalian sengaja
                                   TIDAK ditulis di sini: modal sudah menampilkannya dengan format
                                   yang sama (#rejectionTanggal <- rejected_at dari
                                   BagianDokumenController::getReturnDetail). Menuliskannya dua
                                   kali hanya menambah tinggi baris. --}}
                              @if(strtolower($doc->status ?? '') === 'returned_to_bidang')
                                <span class="badge-status badge-dikembalikan"
                                  style="cursor: pointer;"
                                  title="Klik untuk melihat alasan pengembalian"
                                  onclick="event.stopPropagation(); showRejectionModal({{ $doc->id }})">
                                  <i class="fa-solid fa-undo"></i>
                                  <span>Dikembalikan,
                                    <span style="text-decoration: underline; font-weight: 700;">Alasan</span>
                                  </span>
                                </span>
                              @else
                                <span class="text-muted">-</span>
                              @endif
                            @elseif($col == 'uraian_spp')
                              <details class="bagian-description">
                                <summary><span>{{ $doc->uraian_spp ?? '-' }}</span><span class="bagian-description-hint">Uraian lengkap</span></summary>
                                <p>{{ $doc->uraian_spp ?? '-' }}</p>
                              </details>
                            @elseif($col == 'tanggal_spp')
                              {{ $doc->tanggal_spp ? $doc->tanggal_spp->format('d-m-Y') : '-' }}
                            @elseif($col == 'kebun')
                              {{ $doc->kebun ?? '-' }}
                            @elseif($col == 'nama_pengirim')
                              {{ $doc->nama_pengirim ?? '-' }}
                            @elseif($col == 'jenis_pembayaran')
                              {{ $doc->jenis_pembayaran ?? '-' }}
                            @elseif($col == 'umur_dokumen')
                              @php
                                // Determine if document is paid
                                $isPaid = $doc->status_pembayaran === 'sudah_dibayar' || !empty($doc->tanggal_dibayar);

                                // Titik awal = TANGGAL MASUK (bukan created_at/waktu import).
                                // Fallback ke created_at bila tanggal_masuk kosong.
                                $startRaw  = $doc->tanggal_masuk ?: $doc->created_at;
                                $startDate = $startRaw ? \Carbon\Carbon::parse($startRaw) : null;
                                $endDate   = $isPaid && $doc->tanggal_dibayar ? \Carbon\Carbon::parse($doc->tanggal_dibayar) : now();

                                // Hanya hitung bila titik awal ada & tak janggal (akhir >= awal).
                                if ($startDate && $endDate->greaterThanOrEqualTo($startDate)) {
                                  $diff = $startDate->diff($endDate);
                                  $days = $diff->days;
                                  $hours = $diff->h;
                                  $minutes = $diff->i;

                                  $durationParts = [];
                                  if ($days > 0)
                                    $durationParts[] = $days . ' hari';
                                  if ($hours > 0)
                                    $durationParts[] = $hours . ' jam';
                                  if ($minutes > 0 || empty($durationParts))
                                    $durationParts[] = $minutes . ' menit';
                                  $durationText = implode(' ', $durationParts);
                                } else {
                                  $durationText = '-';
                                }
                              @endphp
                              <div class="document-age-badge {{ $isPaid ? 'completed' : 'active' }}">
                                <div class="age-duration">
                                  <i class="fa-solid fa-clock"></i>
                                  {{ $durationText }}
                                </div>
                              </div>
                            @elseif($col == 'status_pembayaran')
                              @php
                                // Determine payment status based on document position
                                // Check if already paid
                                $isPaid = $doc->status_pembayaran === 'sudah_dibayar' || !empty($doc->tanggal_dibayar);

                                // Check if in pembayaran role using current_handler
                                $currentHandlerLower = strtolower($doc->current_handler ?? '');
                                $isInPembayaran = str_contains($currentHandlerLower, 'pembayaran');

                                // Determine payment status change date
                                $statusChangeDate = null;

                                if ($isPaid) {
                                  $paymentStatusClass = 'sudah-dibayar';
                                  $paymentStatusText = 'Sudah Dibayar';
                                  $paymentStatusIcon = 'fa-check-circle';
                                  // Use tanggal_dibayar for paid status
                                  $statusChangeDate = $doc->tanggal_dibayar;
                                } elseif ($isInPembayaran) {
                                  $paymentStatusClass = 'siap-dibayar';
                                  $paymentStatusText = 'Siap Dibayar';
                                  $paymentStatusIcon = 'fa-money-bill-wave';
                                  // Get pembayaran role data for received_at date
                                  $pembayaranRoleData = $doc->getDataForRole('pembayaran');
                                  $statusChangeDate = $pembayaranRoleData?->received_at;
                                } else {
                                  $paymentStatusClass = 'belum-dibayar';
                                  $paymentStatusText = 'Belum Siap Dibayar';
                                  $paymentStatusIcon = 'fa-clock';
                                  // Use sent_at or created_at for initial status
                                  $statusChangeDate = $doc->sent_at ?? $doc->created_at;
                                }
                              @endphp
                              <div class="payment-status-container"
                                style="display: flex; flex-direction: column; align-items: center; gap: 4px;">
                                <span class="payment-status-badge {{ $paymentStatusClass }}">
                                  <i class="fa-solid {{ $paymentStatusIcon }}"></i>
                                  {{ $paymentStatusText }}
                                </span>
                                @if($statusChangeDate)
                                  <small style="font-size: 10px; color: #6c757d; text-align: center;">
                                    {{ \Carbon\Carbon::parse($statusChangeDate)->format('d M Y, H:i') }}
                                  </small>
                                @endif
                              </div>
                            @elseif($col == 'tanggal_paraf')
                              {{ $doc->tanggal_paraf ? $doc->tanggal_paraf->format('d/m/Y H:i') : '-' }}
                            @elseif($col == 'pemaraf')
                              @if($doc->pemaraf)
                                <span
                                  style="display:inline-flex;align-items:center;gap:4px;padding:4px 10px;background:linear-gradient(135deg,#22c55e 0%,#16a34a 100%);color:white;border-radius:6px;font-size:11px;font-weight:600;white-space:nowrap;">
                                  <i class="fa-solid fa-check-circle"></i>
                                  {{ $doc->pemaraf }}
                                </span>
                              @else
                                -
                              @endif
                            @elseif($col == 'tanggal_selesai_diproses')
                              {{ $doc->tanggal_selesai_diproses ? $doc->tanggal_selesai_diproses->format('d/m/Y H:i') : '-' }}
                            @elseif($col == 'kepala_sub_bagian')
                              {{ $doc->kepala_sub_bagian ?? '-' }}
                            @elseif($col == 'status_dokumen_custom')
                              @if($doc->status_dokumen_csv)
                                <span
                                  class="badge-status {{ $doc->status_dokumen_csv == 'Selesai Dibayar' ? 'badge-selesai' : ($doc->status_dokumen_csv == 'Dikembalikan' ? 'badge-dikembalikan' : 'badge-proses') }}"
                                  style="font-size: 10px; padding: 4px 8px;">
                                  {{ $doc->status_dokumen_csv }}
                                </span>
                              @else
                                -
                              @endif
                            @elseif($col == 'tanggal_dibayar')
                              {{ $doc->tanggal_dibayar ? \Carbon\Carbon::parse($doc->tanggal_dibayar)->format('d/m/Y') : '-' }}
                            @elseif($col == 'npwp')
                              {{ $doc->npwp ?? '-' }}
                            @elseif($col == 'link_dokumen_pajak')
                              @php $safeLink = \App\Support\SafeUrl::external($doc->link_dokumen_pajak); @endphp
                              @if($safeLink)
                                <a href="{{ $safeLink }}" target="_blank" rel="noopener noreferrer"
                                  class="ie-link-anchor" onclick="event.stopPropagation();"
                                  title="{{ $safeLink }}">
                                  <i class="fa-solid fa-link fa-sm"></i> Link Pajak
                                </a>
                              @else
                                -
                              @endif
                            @else
                              -
                            @endif
                          </td>
                        @endforeach
                        <td class="col-pengurus" onclick="event.stopPropagation()">
                          {{-- Bagian view-only: perjalanan ditampilkan read-only.
                               Rinciannya di modal (Task 4) yang membaca data-perjalanan —
                               tanpa endpoint baru, datanya sudah ada di halaman. --}}
                          @php $jalan = $perjalanan[$doc->id] ?? null; @endphp
                          @if($jalan)
                            <button type="button"
                                    class="dj-cell {{ $jalan['needs_action'] ? 'dj-cell--action' : '' }}"
                                    title="Klik untuk melihat perjalanan dokumen"
                                    data-perjalanan="{{ json_encode($jalan) }}"
                                    {{-- Dipasang juga di desktop: modalnya SATU dan dipakai
                                         bersama kartu ponsel. Tanpa atribut ini, pengguna
                                         desktop membuka modal yang sama dan bagian Uraian
                                         SPP-nya kosong. --}}
                                    data-uraian="{{ $doc->uraian_spp }}"
                                    onclick="event.stopPropagation(); tampilkanPerjalanan(this)">
                              <span class="dj-track">
                                @foreach($jalan['stages'] as $i => $tahap)
                                  {{-- Simpul Bagian hanya ditampilkan di sel saat dokumen
                                       dikembalikan; selebihnya ia inert dan hanya menambah derau. --}}
                                  @if($i > 0 || $jalan['needs_action'])
                                    <span class="dj-node dj-node--{{ $tahap['state'] }}"></span>
                                  @endif
                                @endforeach
                              </span>
                              <span class="dj-label">{{ $jalan['current_label'] }}</span>
                            </button>
                          @else
                            <span class="text-muted">-</span>
                          @endif
                        </td>
                        <td class="col-status_pembayaran">
                          @php
                            // Aturan 3-state dipusatkan di App\Support\StatusPembayaranBagian agar
                            // kartu mobile (_kartuDokumenMobile) membaca aturan yang sama.
                            $status = \App\Support\StatusPembayaranBagian::untuk($doc);
                          @endphp
                          <div class="payment-status-container"
                            style="display: flex; flex-direction: column; align-items: center; gap: 4px;">
                            <span class="payment-status-badge {{ $status['kelas'] }}">
                              <i class="fa-solid {{ $status['ikon'] }}"></i>
                              {{ $status['teks'] }}
                            </span>
                            @if($status['tanggal'])
                              <small style="font-size: 10px; color: #6c757d; text-align: center;">
                                {{ \Carbon\Carbon::parse($status['tanggal'])->format('d M Y, H:i') }}
                              </small>
                            @endif
                          </div>
                        </td>
                      </tr>
              @endforeach
            </tbody>
          </table>
        </div>

        {{-- Kartu dokumen untuk ponsel — tampil hanya di ≤768px, menggantikan
             tabel yang butuh gulir horizontal 1943px. --}}
        @include('bagian.partials._kartuDokumenMobile')

        @include('bagian.partials._pagination', ['paginator' => $dokumens])
      @else
        <div class="empty-state">
          <i class="fa-solid fa-folder-open"></i>
          <h4>{{ $isFiltered ? 'Tidak ada dokumen yang cocok' : 'Belum ada dokumen' }}</h4>
          <p>{{ $isFiltered ? 'Coba kata pencarian lain atau reset filter untuk melihat seluruh dokumen.' : 'Belum ada dokumen untuk Bagian ini di keuangan.' }}</p>
          @if($isFiltered)
            <a class="bagian-control" href="{{ route('bagian.documents.index') }}#bagianDaftarTable">Reset filter</a>
          @endif
        </div>
      @endif
    </div>
  </div>

    <script>
      // Inisialisasi Mode Tampilan (Tabel vs Kartu) untuk Layar Lipat & Tablet
      (function initBagianViewMode() {
        const STORAGE_KEY = 'bagian_doc_view_mode';
        const container = document.getElementById('bagianDaftarTable');
        if (!container) return;

        const buttons = container.querySelectorAll('.btn-view-mode');
        if (!buttons.length) return;

        function getEffectiveMode() {
          try {
            const saved = localStorage.getItem(STORAGE_KEY);
            if (saved === 'cards' || saved === 'table') return saved;
          } catch (e) {}
          return window.innerWidth <= 768 ? 'cards' : 'table';
        }

        function applyViewMode(mode) {
          if (mode === 'cards') {
            container.classList.add('mode-cards-active');
            container.classList.remove('mode-table-active');
          } else {
            container.classList.add('mode-table-active');
            container.classList.remove('mode-cards-active');
          }

          buttons.forEach(function (btn) {
            const isActive = btn.getAttribute('data-view') === mode;
            btn.classList.toggle('active', isActive);
            btn.setAttribute('aria-pressed', isActive ? 'true' : 'false');
          });
        }

        buttons.forEach(function (btn) {
          btn.addEventListener('click', function () {
            const targetMode = this.getAttribute('data-view');
            if (!targetMode) return;
            try {
              localStorage.setItem(STORAGE_KEY, targetMode);
            } catch (e) {}
            applyViewMode(targetMode);
          });
        });

        applyViewMode(getEffectiveMode());
        window.matchMedia('(max-width: 768px)').addEventListener('change', function () {
          applyViewMode(getEffectiveMode());
        });
      })();
    </script>

  <!-- Delete Confirmation Modal -->
  <div id="deleteConfirmModal" class="confirm-modal-overlay">
    <div class="confirm-modal">
      <div class="confirm-icon delete-icon">
        <i class="fa-solid fa-trash-can"></i>
      </div>
      <h3 class="confirm-title">Hapus Dokumen?</h3>
      <p class="confirm-message">Apakah anda yakin ingin menghapus dokumen ini? Tindakan ini tidak dapat dibatalkan.</p>
      <div class="confirm-actions">
        <button type="button" class="btn-confirm-cancel" onclick="closeDeleteModal()">
          <i class="fa-solid fa-times"></i> Batal
        </button>
        <button type="button" class="btn-confirm-delete" id="confirmDeleteBtn">
          <i class="fa-solid fa-trash"></i> Ya, Hapus
        </button>
      </div>
    </div>
  </div>

  <!-- Send Confirmation Modal -->
  <div id="sendConfirmModal" class="confirm-modal-overlay">
    <div class="confirm-modal send-modal">
      <div class="confirm-icon send-icon">
        <i class="fa-solid fa-paper-plane"></i>
      </div>
      <h3 class="confirm-title">Kirim Dokumen?</h3>
      <p class="confirm-message">Apakah anda yakin dokumen ini dikirim ke Bidang Keuangan dan Akutansi?</p>
      <div class="confirm-actions">
        <button type="button" class="btn-confirm-cancel" onclick="closeSendModal()">
          <i class="fa-solid fa-times"></i> Batal
        </button>
        <button type="button" class="btn-confirm-send" id="confirmSendBtn">
          <i class="fa-solid fa-paper-plane"></i> Ya, Kirim
        </button>
      </div>
    </div>
  </div>

  <!-- Send Success Modal -->
  <div id="sendSuccessModal" class="success-modal-overlay">
    <div class="success-modal">
      <div class="success-icon-container">
        <div class="success-circle">
          <svg class="checkmark" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 52 52">
            <circle class="checkmark-circle" cx="26" cy="26" r="25" fill="none" />
            <path class="checkmark-check" fill="none" d="M14.1 27.2l7.1 7.2 16.7-16.8" />
          </svg>
        </div>
        <div class="confetti">
          <div class="confetti-piece"></div>
          <div class="confetti-piece"></div>
          <div class="confetti-piece"></div>
          <div class="confetti-piece"></div>
          <div class="confetti-piece"></div>
          <div class="confetti-piece"></div>
        </div>
      </div>
      <h2 class="success-title">Berhasil Terkirim!</h2>
      <div class="success-details">
        <div class="success-stat">
          <span class="stat-number">1</span>
          <span class="stat-label">Dokumen</span>
        </div>
        <div class="success-arrow">
          <i class="fa-solid fa-arrow-right"></i>
        </div>
        <div class="success-destination">
          <i class="fa-solid fa-inbox"></i>
          <span>Bidang Keuangan</span>
        </div>
      </div>
      <p class="success-message">
        <i class="fa-solid fa-info-circle"></i>
        Dokumen telah masuk ke <strong>inbox</strong> dan menunggu persetujuan
      </p>
      <button type="button" class="btn-success-close" onclick="closeSuccessAndReload()">
        <i class="fa-solid fa-check"></i> Mengerti
      </button>
    </div>
  </div>



  <style>
    /* Modern Modal Styles */
    .modal-content-custom {
      background: #ffffff;
      border-radius: 24px;
      max-width: 900px;
      width: 95%;
      max-height: 90vh;
      overflow: hidden;
      box-shadow: 0 25px 80px rgba(0, 0, 0, 0.3);
      display: flex;
      flex-direction: column;
    }

    .modal-header-custom {
      background: linear-gradient(135deg, #0D3B6E 0%, #154c8a 100%);
      color: white;
      padding: 24px 28px;
      display: flex;
      justify-content: space-between;
      align-items: center;
      border-radius: 24px 24px 0 0;
    }

    .header-content {
      display: flex;
      align-items: center;
      gap: 16px;
    }

    .header-icon {
      width: 56px;
      height: 56px;
      background: rgba(255, 255, 255, 0.15);
      border-radius: 16px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 24px;
    }

    .header-text h4 {
      margin: 0;
      font-size: 20px;
      font-weight: 700;
    }

    .doc-id {
      font-size: 14px;
      opacity: 0.85;
      font-weight: 500;
    }

    .header-actions {
      display: flex;
      align-items: center;
      gap: 16px;
    }

    .status-pill {
      background: rgba(255, 255, 255, 0.2);
      padding: 8px 16px;
      border-radius: 20px;
      font-size: 12px;
      font-weight: 600;
      text-transform: uppercase;
      letter-spacing: 0.5px;
    }

    .modal-close {
      background: rgba(255, 255, 255, 0.15);
      border: none;
      color: white;
      width: 40px;
      height: 40px;
      border-radius: 12px;
      cursor: pointer;
      font-size: 18px;
      display: flex;
      align-items: center;
      justify-content: center;
      transition: all 0.2s;
    }

    .modal-close:hover {
      background: rgba(255, 255, 255, 0.25);
      transform: scale(1.05);
    }

    /* Tabs */
    .modal-tabs {
      display: flex;
      background: #f8f9fa;
      padding: 12px 28px;
      gap: 8px;
      border-bottom: 1px solid #e9ecef;
    }

    .tab-btn {
      display: flex;
      align-items: center;
      gap: 8px;
      padding: 12px 20px;
      border: none;
      background: transparent;
      border-radius: 12px;
      cursor: pointer;
      font-size: 14px;
      font-weight: 600;
      color: #6c757d;
      transition: all 0.3s ease;
    }

    .tab-btn:hover {
      background: rgba(13, 59, 110, 0.08);
      color: #0D3B6E;
    }

    .tab-btn.active {
      background: #0D3B6E;
      color: white;
      box-shadow: 0 4px 15px rgba(13, 59, 110, 0.3);
    }

    .tab-btn i {
      font-size: 16px;
    }

    /* Modal Body */
    .modal-body-custom {
      padding: 28px;
      overflow-y: auto;
      flex: 1;
    }

    .tab-content {
      display: none;
    }

    .tab-content.active {
      display: block;
      animation: fadeIn 0.3s ease;
    }

    @keyframes fadeIn {
      from {
        opacity: 0;
        transform: translateY(10px);
      }

      to {
        opacity: 1;
        transform: translateY(0);
      }
    }

    /* Stats Row */
    .stats-row {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 16px;
      margin-bottom: 28px;
    }

    .stat-card {
      display: flex;
      align-items: center;
      gap: 16px;
      padding: 20px;
      border-radius: 16px;
      background: linear-gradient(135deg, #f8f9fa 0%, #fff 100%);
      border: 1px solid #e9ecef;
    }

    .stat-card.primary {
      background: linear-gradient(135deg, #e3f2fd 0%, #f8f9fa 100%);
      border-color: #bbdefb;
    }

    .stat-card.success {
      background: linear-gradient(135deg, #e8f5e9 0%, #f8f9fa 100%);
      border-color: #c8e6c9;
    }

    .stat-card.info {
      background: linear-gradient(135deg, #fff3e0 0%, #f8f9fa 100%);
      border-color: #ffe0b2;
    }

    .stat-icon {
      width: 48px;
      height: 48px;
      border-radius: 12px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 20px;
    }

    .stat-card.primary .stat-icon {
      background: #1976d2;
      color: white;
    }

    .stat-card.success .stat-icon {
      background: #388e3c;
      color: white;
    }

    .stat-card.info .stat-icon {
      background: #f57c00;
      color: white;
    }

    .stat-info {
      display: flex;
      flex-direction: column;
    }

    .stat-label {
      font-size: 12px;
      color: #6c757d;
      text-transform: uppercase;
      font-weight: 600;
      letter-spacing: 0.5px;
    }

    .stat-value {
      font-size: 16px;
      font-weight: 700;
      color: #212529;
    }

    /* Detail Sections */
    .detail-section {
      margin-bottom: 24px;
    }

    .section-header {
      display: flex;
      align-items: center;
      gap: 10px;
      margin-bottom: 16px;
      padding-bottom: 10px;
      border-bottom: 2px solid #e9ecef;
    }

    .section-header i {
      width: 32px;
      height: 32px;
      background: #0D3B6E;
      color: white;
      border-radius: 8px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 14px;
    }

    .section-header h5 {
      margin: 0;
      font-size: 16px;
      font-weight: 700;
      color: #212529;
    }

    .section-grid {
      display: grid;
      grid-template-columns: repeat(2, 1fr);
      gap: 12px;
    }

    .section-grid.cols-3 {
      grid-template-columns: repeat(3, 1fr);
    }

    .section-grid.cols-2 {
      grid-template-columns: repeat(2, 1fr);
    }

    .info-card {
      background: #f8f9fa;
      padding: 16px;
      border-radius: 12px;
      border-left: 4px solid #0D3B6E;
    }

    .info-card.highlight {
      background: linear-gradient(135deg, #e8f5e9 0%, #f8f9fa 100%);
      border-left-color: #28a745;
    }

    .info-label {
      display: block;
      font-size: 11px;
      font-weight: 700;
      color: #6c757d;
      text-transform: uppercase;
      letter-spacing: 0.5px;
      margin-bottom: 6px;
    }

    .info-value {
      display: block;
      font-size: 14px;
      font-weight: 600;
      color: #212529;
    }

    .info-value.mono {
      font-family: 'Consolas', 'Monaco', monospace;
      background: #e9ecef;
      padding: 4px 8px;
      border-radius: 6px;
      display: inline-block;
    }

    .info-value.tag {
      background: #0D3B6E;
      color: white;
      padding: 4px 12px;
      border-radius: 20px;
      font-size: 12px;
    }

    .info-value.status-badge {
      display: inline-block;
      padding: 6px 14px;
      border-radius: 20px;
      font-size: 12px;
      background: linear-gradient(135deg, #28a745 0%, #34c759 100%);
      color: white;
    }

    /* Uraian Box */
    .uraian-box {
      background: linear-gradient(135deg, #f8f9fa 0%, #fff 100%);
      border: 1px solid #e9ecef;
      border-radius: 12px;
      padding: 20px;
      font-size: 14px;
      line-height: 1.7;
      color: #495057;
      min-height: 80px;
    }

    /* Money Display */
    .money-display {
      background: linear-gradient(135deg, #0D3B6E 0%, #154c8a 100%);
      border-radius: 16px;
      padding: 28px;
      text-align: center;
      color: white;
    }

    .money-amount {
      font-size: 32px;
      font-weight: 700;
      margin-bottom: 8px;
    }

    .money-words {
      font-size: 14px;
      opacity: 0.9;
      font-style: italic;
    }

    /* Vendor Card */
    .vendor-card {
      display: flex;
      align-items: center;
      gap: 20px;
      background: #f8f9fa;
      border-radius: 16px;
      padding: 24px;
      border: 1px solid #e9ecef;
    }

    .vendor-icon {
      width: 60px;
      height: 60px;
      background: linear-gradient(135deg, #0D3B6E 0%, #154c8a 100%);
      border-radius: 16px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 24px;
      color: white;
    }

    .vendor-info {
      display: flex;
      flex-direction: column;
    }

    .vendor-label {
      font-size: 12px;
      color: #6c757d;
      text-transform: uppercase;
      font-weight: 600;
      margin-bottom: 4px;
    }

    .vendor-name {
      font-size: 18px;
      font-weight: 700;
      color: #212529;
    }

    /* Footer */
    .modal-footer-custom {
      padding: 20px 28px;
      border-top: 1px solid #e9ecef;
      display: flex;
      justify-content: flex-end;
      background: #f8f9fa;
    }

    .btn-footer {
      display: flex;
      align-items: center;
      gap: 8px;
      padding: 12px 24px;
      border: none;
      border-radius: 12px;
      cursor: pointer;
      font-size: 14px;
      font-weight: 600;
      transition: all 0.3s ease;
    }

    .btn-footer.secondary {
      background: #6c757d;
      color: white;
    }

    .btn-footer.secondary:hover {
      background: #5a6268;
      transform: translateY(-2px);
    }

    /* Responsive */
    @media (max-width: 768px) {
      .stats-row {
        grid-template-columns: 1fr;
      }

      .section-grid,
      .section-grid.cols-2,
      .section-grid.cols-3 {
        grid-template-columns: 1fr;
      }

      .modal-tabs {
        overflow-x: auto;
        padding: 12px 16px;
      }

      .tab-btn span {
        display: none;
      }

      .header-content {
        flex-direction: column;
        align-items: flex-start;
        gap: 8px;
      }

      .modal-header-custom {
        flex-direction: column;
        gap: 16px;
        align-items: flex-start;
      }

      .stat-card {
        flex-direction: column;
        text-align: center;
      }
    }

    /* Confirmation Modal Styles */
    .confirm-modal-overlay {
      position: fixed;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background: rgba(0, 0, 0, 0.6);
      backdrop-filter: blur(4px);
      display: none;
      align-items: center;
      justify-content: center;
      z-index: 10000;
      opacity: 0;
      transition: opacity 0.3s ease;
    }

    .confirm-modal-overlay.show {
      display: flex;
      opacity: 1;
    }

    .confirm-modal {
      background: white;
      border-radius: 16px;
      padding: 32px;
      text-align: center;
      max-width: 400px;
      width: 90%;
      box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
      animation: modalSlideIn 0.3s ease;
    }

    @keyframes modalSlideIn {
      from {
        transform: scale(0.9) translateY(-20px);
        opacity: 0;
      }

      to {
        transform: scale(1) translateY(0);
        opacity: 1;
      }
    }

    .confirm-icon {
      width: 64px;
      height: 64px;
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      margin: 0 auto 20px;
      font-size: 28px;
    }

    .delete-icon {
      background: linear-gradient(135deg, #fce4ec 0%, #ffcdd2 100%);
      color: #e53935;
    }

    .send-icon {
      background: linear-gradient(135deg, #e3f2fd 0%, #bbdefb 100%);
      color: #1976d2;
    }

    .confirm-title {
      font-size: 22px;
      font-weight: 700;
      color: #1f2937;
      margin: 0 0 12px 0;
    }

    .confirm-message {
      font-size: 14px;
      color: #6b7280;
      margin: 0 0 24px 0;
      line-height: 1.5;
    }

    .confirm-actions {
      display: flex;
      gap: 12px;
      justify-content: center;
    }

    .btn-confirm-cancel {
      padding: 12px 24px;
      border: 1px solid #e5e7eb;
      background: white;
      color: #374151;
      border-radius: 10px;
      font-size: 14px;
      font-weight: 600;
      cursor: pointer;
      transition: all 0.2s;
      display: flex;
      align-items: center;
      gap: 8px;
    }

    .btn-confirm-cancel:hover {
      background: #f3f4f6;
      border-color: #d1d5db;
    }

    .btn-confirm-delete {
      padding: 12px 24px;
      background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
      color: white;
      border: none;
      border-radius: 10px;
      font-size: 14px;
      font-weight: 600;
      cursor: pointer;
      transition: all 0.2s;
      display: flex;
      align-items: center;
      gap: 8px;
      box-shadow: 0 4px 14px rgba(239, 68, 68, 0.3);
    }

    .btn-confirm-delete:hover {
      transform: translateY(-2px);
      box-shadow: 0 6px 20px rgba(239, 68, 68, 0.4);
    }

    .btn-confirm-send {
      padding: 12px 24px;
      background: linear-gradient(135deg, #0D3B6E 0%, #154c8a 100%);
      color: white;
      border: none;
      border-radius: 10px;
      font-size: 14px;
      font-weight: 600;
      cursor: pointer;
      transition: all 0.2s;
      display: flex;
      align-items: center;
      gap: 8px;
      box-shadow: 0 4px 14px rgba(13, 59, 110, 0.3);
    }

    .btn-confirm-send:hover {
      transform: translateY(-2px);
      box-shadow: 0 6px 20px rgba(13, 59, 110, 0.4);
    }

    /* Success Modal Styles */
    .success-modal-overlay {
      position: fixed;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background: rgba(0, 0, 0, 0.7);
      backdrop-filter: blur(4px);
      display: none;
      align-items: center;
      justify-content: center;
      z-index: 10000;
      opacity: 0;
      transition: opacity 0.3s ease;
    }

    .success-modal-overlay.show {
      display: flex;
      opacity: 1;
    }

    .success-modal {
      background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);
      border-radius: 20px;
      padding: 40px;
      text-align: center;
      max-width: 420px;
      width: 90%;
      box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
      animation: modalSlideIn 0.4s cubic-bezier(0.34, 1.56, 0.64, 1);
    }

    .success-icon-container {
      position: relative;
      margin-bottom: 24px;
    }

    .success-circle {
      width: 80px;
      height: 80px;
      margin: 0 auto;
    }

    .checkmark {
      width: 80px;
      height: 80px;
      border-radius: 50%;
      display: block;
      stroke-width: 2;
      stroke: #10b981;
      stroke-miterlimit: 10;
      box-shadow: inset 0px 0px 0px #10b981;
      animation: fill 0.4s ease-in-out 0.4s forwards, scale 0.3s ease-in-out 0.9s both;
    }

    .checkmark-circle {
      stroke-dasharray: 166;
      stroke-dashoffset: 166;
      stroke-width: 2;
      stroke-miterlimit: 10;
      stroke: #10b981;
      fill: none;
      animation: stroke 0.6s cubic-bezier(0.65, 0, 0.45, 1) forwards;
    }

    .checkmark-check {
      transform-origin: 50% 50%;
      stroke-dasharray: 48;
      stroke-dashoffset: 48;
      animation: stroke 0.3s cubic-bezier(0.65, 0, 0.45, 1) 0.8s forwards;
    }

    @keyframes stroke {
      100% {
        stroke-dashoffset: 0;
      }
    }

    @keyframes fill {
      100% {
        box-shadow: inset 0px 0px 0px 30px rgba(16, 185, 129, 0.1);
      }
    }

    @keyframes scale {

      0%,
      100% {
        transform: none;
      }

      50% {
        transform: scale3d(1.1, 1.1, 1);
      }
    }

    .confetti {
      position: absolute;
      top: 50%;
      left: 50%;
      transform: translate(-50%, -50%);
      pointer-events: none;
    }

    .confetti-piece {
      position: absolute;
      width: 10px;
      height: 10px;
      border-radius: 2px;
      animation: confetti-fall 1s ease-out forwards;
      opacity: 0;
    }

    .confetti-piece:nth-child(1) {
      background: #f59e0b;
      animation-delay: 0.2s;
      --tx: -60px;
      --ty: -40px;
      --rot: 180deg;
    }

    .confetti-piece:nth-child(2) {
      background: #10b981;
      animation-delay: 0.3s;
      --tx: 70px;
      --ty: -50px;
      --rot: -200deg;
    }

    .confetti-piece:nth-child(3) {
      background: #3b82f6;
      animation-delay: 0.4s;
      --tx: -50px;
      --ty: 60px;
      --rot: 150deg;
    }

    .confetti-piece:nth-child(4) {
      background: #ec4899;
      animation-delay: 0.5s;
      --tx: 60px;
      --ty: 50px;
      --rot: -180deg;
    }

    .confetti-piece:nth-child(5) {
      background: #8b5cf6;
      animation-delay: 0.6s;
      --tx: -30px;
      --ty: -60px;
      --rot: 220deg;
    }

    .confetti-piece:nth-child(6) {
      background: #ef4444;
      animation-delay: 0.7s;
      --tx: 40px;
      --ty: 70px;
      --rot: -150deg;
    }

    @keyframes confetti-fall {
      0% {
        opacity: 1;
        transform: translate(0, 0) rotate(0deg) scale(1);
      }

      100% {
        opacity: 0;
        transform: translate(var(--tx, 50px), var(--ty, 80px)) rotate(var(--rot, 360deg)) scale(0.5);
      }
    }

    .success-title {
      color: #10b981;
      font-size: 28px;
      font-weight: 700;
      margin: 0 0 24px 0;
    }

    .success-details {
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 20px;
      margin-bottom: 24px;
      padding: 20px;
      background: linear-gradient(135deg, #ecfdf5 0%, #d1fae5 100%);
      border-radius: 12px;
      border: 1px solid rgba(16, 185, 129, 0.2);
    }

    .success-stat {
      display: flex;
      flex-direction: column;
      align-items: center;
    }

    .stat-number {
      font-size: 36px;
      font-weight: 800;
      color: #059669;
      line-height: 1;
    }

    .stat-label {
      font-size: 13px;
      color: #6b7280;
      text-transform: uppercase;
      letter-spacing: 1px;
      margin-top: 4px;
    }

    .success-arrow {
      color: #10b981;
      font-size: 20px;
      animation: arrowPulse 1s ease-in-out infinite;
    }

    @keyframes arrowPulse {

      0%,
      100% {
        transform: translateX(0);
        opacity: 1;
      }

      50% {
        transform: translateX(5px);
        opacity: 0.7;
      }
    }

    .success-destination {
      display: flex;
      flex-direction: column;
      align-items: center;
      gap: 6px;
    }

    .success-destination i {
      font-size: 24px;
      color: #059669;
    }

    .success-destination span {
      font-size: 14px;
      font-weight: 600;
      color: #374151;
    }

    .success-message {
      color: #6b7280;
      font-size: 14px;
      margin: 0 0 28px 0;
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
    }

    .success-message i {
      color: #3b82f6;
    }

    .btn-success-close {
      background: linear-gradient(135deg, #10b981 0%, #059669 100%);
      color: white;
      border: none;
      padding: 14px 40px;
      font-size: 16px;
      font-weight: 600;
      border-radius: 12px;
      cursor: pointer;
      display: inline-flex;
      align-items: center;
      gap: 8px;
      transition: all 0.2s ease;
      box-shadow: 0 4px 14px rgba(16, 185, 129, 0.4);
    }

    .btn-success-close:hover {
      transform: translateY(-2px);
      box-shadow: 0 6px 20px rgba(16, 185, 129, 0.5);
    }
  </style>

  <script>
    function changePerPage(value) {
      const url = new URL(window.location.href);
      url.searchParams.set('per_page', value);
      url.searchParams.delete('page');
      url.hash = 'bagianDaftarTable';
      window.location.href = url.toString();
    }


    // Close modal on Escape key
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') {
        closeDeleteModal();
        closeSendModal();
      }
    });

    // ============ DELETE MODAL FUNCTIONS ============
    let deleteFormId = null;

    function showDeleteModal(docId) {
      deleteFormId = docId;
      document.getElementById('deleteConfirmModal').classList.add('show');
      document.body.style.overflow = 'hidden';
    }

    function closeDeleteModal() {
      document.getElementById('deleteConfirmModal').classList.remove('show');
      document.body.style.overflow = '';
      deleteFormId = null;
    }

    document.getElementById('confirmDeleteBtn').addEventListener('click', function () {
      if (deleteFormId) {
        document.getElementById('deleteForm-' + deleteFormId).submit();
      }
    });

    // Close on overlay click
    document.getElementById('deleteConfirmModal').addEventListener('click', function (e) {
      if (e.target === this) closeDeleteModal();
    });

    // ============ SEND MODAL FUNCTIONS ============
    let sendFormId = null;

    function showSendModal(docId) {
      sendFormId = docId;
      document.getElementById('sendConfirmModal').classList.add('show');
      document.body.style.overflow = 'hidden';
    }

    function closeSendModal() {
      document.getElementById('sendConfirmModal').classList.remove('show');
      document.body.style.overflow = '';
      sendFormId = null;
    }

    document.getElementById('confirmSendBtn').addEventListener('click', function () {
      if (sendFormId) {
        const form = document.getElementById('sendForm-' + sendFormId);
        const formData = new FormData(form);

        // Show loading state
        this.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Mengirim...';
        this.disabled = true;

        fetch(form.action, {
          method: 'POST',
          body: formData,
          headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json'
          }
        })
          .then(response => {
            if (!response.ok) {
              return response.json().then(data => {
                throw new Error(data.message || 'Gagal mengirim dokumen');
              });
            }
            return response.json();
          })
          .then(data => {
            closeSendModal();
            // Reset button
            this.innerHTML = '<i class="fa-solid fa-paper-plane"></i> Ya, Kirim';
            this.disabled = false;

            if (data.success) {
              // Update destination text dynamically based on server response
              const destinationEl = document.querySelector('#sendSuccessModal .success-destination span');
              if (destinationEl && data.destination) {
                destinationEl.textContent = data.destination;
              }

              // Show success modal
              document.getElementById('sendSuccessModal').classList.add('show');
              document.body.style.overflow = 'hidden';
            } else {
              alert(data.message || 'Gagal mengirim dokumen');
              window.location.reload();
            }
          })
          .catch(error => {
            console.error('Error:', error);
            closeSendModal();
            // Reset button
            this.innerHTML = '<i class="fa-solid fa-paper-plane"></i> Ya, Kirim';
            this.disabled = false;
            alert(error.message || 'Terjadi kesalahan saat mengirim dokumen');
            window.location.reload();
          });
      }
    });

    // Close on overlay click
    document.getElementById('sendConfirmModal').addEventListener('click', function (e) {
      if (e.target === this) closeSendModal();
    });

    // ============ SUCCESS MODAL FUNCTIONS ============
    function closeSuccessAndReload() {
      document.getElementById('sendSuccessModal').classList.remove('show');
      document.body.style.overflow = '';
      window.location.reload();
    }

    // Close on overlay click
    document.getElementById('sendSuccessModal').addEventListener('click', function (e) {
      if (e.target === this) closeSuccessAndReload();
    });

    function showRefreshToast(type, message) {
      // Remove existing toasts
      document.querySelectorAll('.refresh-toast').forEach(t => t.remove());

      const toast = document.createElement('div');
      toast.className = `refresh-toast ${type}`;
      toast.innerHTML = `<i class="fa-solid ${type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'}"></i> ${message}`;
      document.body.appendChild(toast);

      setTimeout(() => {
        if (toast.parentNode) toast.remove();
      }, 3000);
    }
  </script>

  {{-- Modal perjalanan dokumen. Diisi dari atribut data-perjalanan pada sel —
       TANPA panggilan AJAX, karena datanya sudah dirender bersama halaman. --}}
  <div class="modal fade" id="perjalananModal" tabindex="-1" aria-labelledby="perjalananModalLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content" style="border: none; border-radius: 16px;">
        <div class="modal-header" style="border-bottom: 1px solid #e2e8f0;">
          <h5 class="modal-title" id="perjalananModalLabel" style="font-size: 1.05rem; font-weight: 700; color: #1f2937;">
            <i class="fa-solid fa-route me-2" style="color: #0ea5e9;"></i>Perjalanan Dokumen
          </h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <div class="modal-body" style="padding: 1.25rem 1.5rem;">
          {{-- Uraian SPP: terlalu panjang untuk kartu ponsel, jadi ditampilkan
               di sini. Disembunyikan bila dokumen tak punya uraian (lihat
               tampilkanPerjalanan) — bukan menampilkan strip kosong. --}}
          <div id="perjalananUraian" class="dj-uraian" style="display: none;">
            <div class="dj-uraian__label">Uraian SPP</div>
            <p class="dj-uraian__teks" id="perjalananUraianTeks"></p>
          </div>
          <ul class="dj-list" id="perjalananList"></ul>
        </div>
      </div>
    </div>
  </div>

  <!-- Modal: Rejection Detail - Bagian -->
  <div class="modal fade" id="rejectionDetailModal" tabindex="-1" aria-labelledby="rejectionDetailModalLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
      <div class="modal-content" style="border-radius: 16px; overflow: hidden; box-shadow: 0 20px 60px rgba(0,0,0,0.3);">
        <div class="modal-header"
          style="background: linear-gradient(135deg, #dc3545 0%, #c82333 100%); color: white; border: none; padding: 1.5rem 2rem;">
          <h5 class="modal-title" id="rejectionDetailModalLabel" style="font-size: 1.25rem; font-weight: 600;">
            <i class="fa-solid fa-times-circle me-2"></i>Detail Penolakan Dokumen
          </h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"
            style="opacity: 0.9;"></button>
        </div>
        <div class="modal-body" style="padding: 2rem;">
          <div id="rejectionModalLoading" class="text-center py-4">
            <div class="spinner-border text-danger" role="status">
              <span class="visually-hidden">Loading...</span>
            </div>
            <p class="mt-3 text-muted">Memuat detail penolakan...</p>
          </div>
          <div id="rejectionModalContent" style="display: none;">
            <div class="card mb-4" style="border: none; box-shadow: 0 2px 8px rgba(0,0,0,0.08); border-radius: 12px;">
              <div class="card-body" style="padding: 1.5rem;">
                <h6 class="card-title mb-3"
                  style="color: #0D3B6E; font-weight: 600; font-size: 0.95rem; text-transform: uppercase; letter-spacing: 0.5px;">
                  <i class="fa-solid fa-file-lines me-2" style="color: #0D3B6E;"></i>Informasi Dokumen
                </h6>
                <div class="row g-3">
                  <div class="col-md-6">
                    <div class="mb-2">
                      <small class="text-muted text-uppercase fw-semibold" style="font-size:0.75rem;">Nomor Agenda</small>
                      <div class="fw-semibold" id="rejectionNomorAgenda">-</div>
                    </div>
                  </div>
                  <div class="col-md-6">
                    <div class="mb-2">
                      <small class="text-muted text-uppercase fw-semibold" style="font-size:0.75rem;">Nomor SPP</small>
                      <div class="fw-semibold" id="rejectionNomorSpp">-</div>
                    </div>
                  </div>
                  <div class="col-md-12">
                    <div class="mb-2">
                      <small class="text-muted text-uppercase fw-semibold" style="font-size:0.75rem;">Uraian SPP</small>
                      <div id="rejectionUraianSpp">-</div>
                    </div>
                  </div>
                  <div class="col-md-6">
                    <div class="mb-2">
                      <small class="text-muted text-uppercase fw-semibold" style="font-size:0.75rem;">Nilai Rupiah</small>
                      <div class="text-success fw-bold" id="rejectionNilaiRupiah">-</div>
                    </div>
                  </div>
                  <div class="col-md-6">
                    <div class="mb-2">
                      <small class="text-muted text-uppercase fw-semibold" style="font-size:0.75rem;">Tanggal Ditolak</small>
                      <div id="rejectionTanggal">-</div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
            <div class="card"
              style="border: none; box-shadow: 0 2px 8px rgba(0,0,0,0.08); border-radius: 12px; background: linear-gradient(135deg, #fff5f5 0%, #ffe5e5 100%); border-left: 4px solid #dc3545;">
              <div class="card-body" style="padding: 1.5rem;">
                <h6 class="card-title mb-3"
                  style="color: #dc3545; font-weight: 600; font-size: 0.95rem; text-transform: uppercase; letter-spacing: 0.5px;">
                  <i class="fa-solid fa-user-xmark me-2"></i>Informasi Penolakan
                </h6>
                <div class="mb-3">
                  <small class="text-muted text-uppercase fw-semibold" style="font-size:0.75rem;">Ditolak Oleh</small>
                  <div class="mt-1">
                    <span class="badge"
                      style="background: linear-gradient(135deg, #dc3545 0%, #c82333 100%); color: white; padding: 0.5rem 1rem; font-size: 0.875rem; border-radius: 8px;">
                      <i class="fa-solid fa-user-shield me-2"></i>
                      <span id="rejectionBy">-</span>
                    </span>
                  </div>
                </div>
                <div>
                  <small class="text-muted text-uppercase fw-semibold d-block mb-2" style="font-size:0.75rem;">Alasan Penolakan</small>
                  <div id="rejectionReason"
                    style="background: white; padding: 1.25rem; border-radius: 10px; border: 1px solid rgba(220, 53, 69, 0.2); min-height: 80px; line-height: 1.6; color: #333; white-space: pre-wrap; word-wrap: break-word;">
                    -
                  </div>
                </div>
              </div>
            </div>
          </div>
          <div id="rejectionModalError" style="display: none;" class="text-center py-4">
            <i class="fa-solid fa-exclamation-triangle" style="font-size: 48px; color: #dc3545; margin-bottom: 1rem;"></i>
            <p class="text-danger mb-0" id="rejectionErrorMessage">Gagal memuat detail penolakan</p>
          </div>
        </div>
        <div class="modal-footer border-0 justify-content-center" style="padding: 1.5rem 2rem; background: #f8f9fa;">
          <button type="button" class="btn btn-secondary px-4" data-bs-dismiss="modal"
            style="border-radius: 8px; font-weight: 500;">
            <i class="fa-solid fa-times me-2"></i>Tutup
          </button>
        </div>
      </div>
    </div>
  </div>

  <script>
    // Modal perjalanan dokumen — dibaca dari atribut data-perjalanan pada sel,
    // tanpa AJAX. Dipanggil dari onclick sel (Task 3).
    window.tampilkanPerjalanan = function(tombol) {
      const modalEl = document.getElementById('perjalananModal');
      const daftar  = document.getElementById('perjalananList');
      if (!modalEl || !daftar) return;

      let jalan;
      try {
        jalan = JSON.parse(tombol.getAttribute('data-perjalanan') || '{}');
      } catch (err) {
        return;
      }

      // Uraian SPP — dibaca dari atribut data-uraian pada elemen yang sama.
      // Dipasang BERSAMA data-perjalanan oleh sel tabel desktop maupun kartu
      // ponsel, karena keduanya memanggil fungsi ini. Disisipkan lewat
      // textContent, bukan innerHTML: isinya teks bebas dari database dan
      // tidak boleh diperlakukan sebagai HTML (alasan yang sama dengan label
      // nama bagian di bawah).
      const kotakUraian = document.getElementById('perjalananUraian');
      const teksUraian  = document.getElementById('perjalananUraianTeks');
      if (kotakUraian && teksUraian) {
        const uraian = (tombol.getAttribute('data-uraian') || '').trim();
        teksUraian.textContent = uraian;
        kotakUraian.style.display = uraian === '' ? 'none' : 'block';
      }

      const keterangan = {
        selesai:            'selesai',
        sekarang:           'sekarang',
        menunggu_diterima:  'menunggu diterima',
        dilewati:           'dilewati',
        belum:              'belum',
        perlu_diperbaiki:   'perlu diperbaiki',
      };

      // Simpul Bagian (stages[0]) disembunyikan kecuali dokumen sedang
      // dikembalikan (needs_action) — aturan yang SAMA dipakai sel tabel
      // (lihat kondisi "$i > 0 || $jalan['needs_action']" di kolom Pengurus Dokumen).
      // Tanpa penyaringan ini, dokumen normal menampilkan baris pertama
      // "Bagian (AKN) — BELUM" yang menyesatkan karena dokumennya justru
      // berasal dari Bagian tersebut.
      const tahapTampil = (jalan.stages || []).filter(function (tahap, i) {
        return i > 0 || jalan.needs_action;
      });

      daftar.innerHTML = tahapTampil.map(function (tahap) {
        return '<li class="is-' + tahap.state + '">' +
          '<span class="dj-node dj-node--' + tahap.state + '"></span>' +
          '<span class="dj-nama"></span>' +
          '<span class="dj-ket"></span>' +
        '</li>';
      }).join('');

      // Teks disisipkan lewat textContent, bukan innerHTML — label memuat nama bagian
      // dari database dan tidak boleh diperlakukan sebagai HTML.
      Array.from(daftar.children).forEach(function (li, i) {
        const tahap = tahapTampil[i];
        li.querySelector('.dj-nama').textContent = tahap.label;
        li.querySelector('.dj-ket').textContent  = keterangan[tahap.state] || tahap.state;
      });

      new bootstrap.Modal(modalEl).show();
    };

    window.showRejectionModal = function(dokumenId) {
      const modalEl = document.getElementById('rejectionDetailModal');
      if (!modalEl) return;
      const modal = new bootstrap.Modal(modalEl);
      const loadingEl = document.getElementById('rejectionModalLoading');
      const contentEl = document.getElementById('rejectionModalContent');
      const errorEl   = document.getElementById('rejectionModalError');
      loadingEl.style.display = 'block';
      contentEl.style.display = 'none';
      errorEl.style.display   = 'none';
      modal.show();
      fetch(`/api/bagian/documents/${dokumenId}/return-detail`, {
        method: 'GET',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
          'Accept': 'application/json'
        }
      })
      .then(r => { if (!r.ok) throw new Error(`HTTP ${r.status}`); return r.json(); })
      .then(data => {
        if (data.success) {
          document.getElementById('rejectionNomorAgenda').textContent = data.dokumen.nomor_agenda || '-';
          document.getElementById('rejectionNomorSpp').textContent    = data.dokumen.nomor_spp    || '-';
          document.getElementById('rejectionUraianSpp').textContent   = data.dokumen.uraian_spp   || '-';
          document.getElementById('rejectionNilaiRupiah').textContent = data.dokumen.nilai_rupiah  || '-';
          document.getElementById('rejectionTanggal').textContent     = data.rejected_at           || '-';
          document.getElementById('rejectionBy').textContent          = data.rejected_by           || 'Unknown';
          document.getElementById('rejectionReason').textContent      = data.rejection_reason      || 'Tidak ada alasan yang diberikan';
          loadingEl.style.display = 'none';
          contentEl.style.display = 'block';
        } else throw new Error(data.message || 'Gagal memuat data');
      })
      .catch(err => {
        loadingEl.style.display = 'none';
        errorEl.style.display   = 'block';
        document.getElementById('rejectionErrorMessage').textContent =
          'Gagal memuat detail: ' + (err.message || 'Terjadi kesalahan');
      });
    };
  </script>

{{-- Inline Edit Engine (Bagian) --}}
@php
  $ieKategoriList = [];
  $ieSubKriteriaList = [];
  $ieItemSubKriteriaList = [];
  $ieJenisPembayaranList = [];
  try {
    $ieKategoriList = \App\Models\KategoriKriteria::where('tipe', 'Keluar')->get(['id_kategori_kriteria as id', 'nama_kriteria'])->toArray();
    $ieSubKriteriaList = \App\Models\SubKriteria::all(['id_sub_kriteria as id', 'nama_sub_kriteria', 'id_kategori_kriteria'])->toArray();
    $ieItemSubKriteriaList = \App\Models\ItemSubKriteria::all(['id_item_sub_kriteria as id', 'nama_item_sub_kriteria', 'id_sub_kriteria'])->toArray();
    $ieJenisPembayaranList = \App\Models\JenisPembayaran::orderBy('nama_jenis_pembayaran')->get(['id_jenis_pembayaran', 'nama_jenis_pembayaran'])->toArray();
  } catch (\Exception $e) {}
@endphp
@include('partials._inlineEditEngine', [
  'ieKategoriList'        => $ieKategoriList,
  'ieSubKriteriaList'     => $ieSubKriteriaList,
  'ieItemSubKriteriaList' => $ieItemSubKriteriaList,
  'ieJenisPembayaranList' => $ieJenisPembayaranList,
])

{{-- Active Cell Navigation (Spreadsheet-style arrow key navigation) --}}
@include('partials._activeCellNav', ['tableSelector' => '.data-table'])

{{-- ===== FLOATING LABEL TOTAL NILAI FILTER =================================
     Muncul setelah user menerapkan filter: menampilkan total nilai rupiah
     dan jumlah dokumen dari hasil filter — tetap terlihat saat scroll. --}}
@if($isFiltered)
<div class="floating-total-wrap">
  <div class="floating-total-item">
    <i class="fa-solid fa-coins"></i>
    <span class="flt-value">Rp {{ number_format($totalNilaiFiltered, 0, ',', '.') }}</span>
  </div>
  <div class="floating-total-item">
    <i class="fa-solid fa-file-lines"></i>
    <span class="flt-value">{{ $dokumens->total() }} dokumen</span>
  </div>
</div>

<style>
.floating-total-wrap {
  display: none;
}

@media (max-width: 768px) {
  .floating-total-wrap {
    position: fixed;
    top: 64px;
    right: 24px;
    z-index: 9999;
    display: flex;
    flex-direction: column;
    gap: 6px;
    pointer-events: none;
  }
  .floating-total-item {
    pointer-events: auto;
    background: rgba(255,255,255,0.95);
    backdrop-filter: blur(8px);
    -webkit-backdrop-filter: blur(8px);
    border-radius: 10px;
    padding: 7px 13px;
    box-shadow: 0 3px 14px rgba(0,0,0,0.10);
    display: flex;
    align-items: center;
    gap: 7px;
    border: 1px solid rgba(0,0,0,0.05);
    font-size: 13px;
    font-weight: 600;
    color: #0D3B6E;
    transition: transform 0.15s ease, box-shadow 0.15s ease;
  }
  .floating-total-item:hover {
    transform: translateY(-1px);
    box-shadow: 0 5px 18px rgba(0,0,0,0.13);
  }
  .floating-total-item i {
    font-size: 14px;
    color: #0D3B6E;
    opacity: 0.75;
  }
  .flt-value {
    white-space: nowrap;
  }
  @supports not (backdrop-filter: blur(1px)) {
    .floating-total-item { background: rgba(255,255,255,0.98); }
  }
}
</style>
@endif

@endsection
