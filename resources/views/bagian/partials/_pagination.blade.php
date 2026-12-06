<nav class="bagian-pagination" aria-label="Navigasi halaman dokumen">
  <p class="bagian-pagination-summary">
    {{ number_format($paginator->firstItem(), 0, ',', '.') }}–{{ number_format($paginator->lastItem(), 0, ',', '.') }} dari {{ number_format($paginator->total(), 0, ',', '.') }} dokumen
  </p>
  <div class="bagian-pagination-controls">
    @if($paginator->onFirstPage())
      <span class="bagian-control" aria-disabled="true" aria-label="Halaman sebelumnya">‹ <span>Sebelumnya</span></span>
    @else
      <a class="bagian-control" rel="prev" aria-label="Halaman sebelumnya" href="{{ $paginator->previousPageUrl() }}#bagianDaftarTable">‹ <span>Sebelumnya</span></a>
    @endif
    <form class="bagian-page-jump" method="GET" action="{{ route('bagian.documents.index') }}#bagianDaftarTable" data-page-jump data-last-page="{{ $paginator->lastPage() }}">
      @foreach(\Illuminate\Support\Arr::dot(request()->except('page')) as $key => $value)
        @php
          $segments = explode('.', $key);
          $field = array_shift($segments);
          foreach ($segments as $segment) { $field .= '[' . $segment . ']'; }
        @endphp
        <input type="hidden" name="{{ $field }}" value="{{ $value }}">
      @endforeach
      <label for="bagianPageNumber" class="bagian-page-label">Halaman</label>
      <input id="bagianPageNumber" name="page" type="number" inputmode="numeric" required min="1" max="{{ $paginator->lastPage() }}" value="{{ $paginator->currentPage() }}" aria-label="Nomor halaman" aria-describedby="bagianPageError">
      <span class="bagian-page-total">/ {{ number_format($paginator->lastPage(), 0, ',', '.') }}</span>
      <button type="submit" class="bagian-control" aria-label="Buka halaman">Buka</button>
    </form>
    @if($paginator->hasMorePages())
      <a class="bagian-control" rel="next" aria-label="Halaman berikutnya" href="{{ $paginator->nextPageUrl() }}#bagianDaftarTable"><span>Berikutnya</span> ›</a>
    @else
      <span class="bagian-control" aria-disabled="true" aria-label="Halaman berikutnya"><span>Berikutnya</span> ›</span>
    @endif
  </div>
  <p id="bagianPageError" class="bagian-page-error" role="alert" hidden></p>
</nav>
