@extends('layouts.app')
@section('title', 'QR Code Aset')
@section('page-title', 'QR Code Aset')

@section('content')
<div class="page-intro asset-qr-page-intro">
    <div>
        <h2>QR Code setiap aset</h2>
        <p class="muted">Setiap aset memiliki QR Code unik. Pengguna dapat memindai QR untuk membuka formulir laporan kerusakan khusus aset tersebut.</p>
    </div>
    <div class="asset-qr-page-actions screen-only">
        <button type="button" class="btn btn-primary" id="print-all-asset-qrs">Cetak semua QR Code</button>
    </div>
</div>

<div class="panel asset-qr-toolbar screen-only">
    <div class="asset-qr-toolbar-grid">
        <div class="field">
            <label for="asset-qr-search">Cari aset</label>
            <input id="asset-qr-search" type="search" placeholder="Kode, nama, kategori, atau ruangan...">
        </div>
        <div class="field">
            <label for="asset-qr-category">Kategori aset</label>
            <select id="asset-qr-category">
                <option value="">Semua kategori</option>
                @foreach($assets->pluck('asset.category.name')->filter()->unique()->sort() as $categoryName)
                    <option value="{{ $categoryName }}">{{ $categoryName === 'Air Conditioner' ? 'AC' : $categoryName }}</option>
                @endforeach
            </select>
        </div>
    </div>
    <p class="muted asset-qr-count"><strong id="asset-qr-visible-count">{{ $assets->count() }}</strong> dari {{ $assets->count() }} aset</p>
</div>

@if($assets->isEmpty())
    <div class="panel empty-state">
        <h3>Belum ada aset terdaftar</h3>
        <p class="muted">QR Code akan tersedia otomatis setelah Sarpras menambahkan aset ke inventaris.</p>
    </div>
@else
    <div class="asset-qr-grid" id="asset-qr-grid">
        @foreach($assets as $qrData)
            @php($asset = $qrData['asset'])
            <article
                class="panel asset-qr-card"
                data-search="{{ strtolower($asset->asset_code.' '.$asset->name.' '.$asset->category->name.' '.$asset->location->label) }}"
                data-category="{{ $asset->category->name }}"
            >
                <div class="asset-qr-card-heading">
                    <div>
                        <span class="asset-qr-building">GEDUNG B CACUK · ASSET IDENTIFICATION</span>
                        <h3>{{ $asset->asset_code }}</h3>
                        <p>{{ $asset->name }}</p>
                    </div>
                    <span class="asset-qr-tag">QR ASET</span>
                </div>
                <div class="asset-qr-image-wrap">
                    <img src="{{ $qrData['image_url'] }}" alt="QR Code aset {{ $asset->asset_code }}">
                </div>
                <div class="asset-qr-details">
                    <div><span>Kategori</span><strong>{{ $asset->category->name === 'Air Conditioner' ? 'AC' : $asset->category->name }}</strong></div>
                    <div><span>Lokasi</span><strong>{{ $asset->location->label }}</strong></div>
                    <div><span>Kondisi</span><strong>{{ $asset->condition }}</strong></div>
                </div>
                <div class="asset-qr-card-actions screen-only">
                    <a class="btn btn-outline btn-sm" href="{{ route('asset-qr-codes.show', $asset) }}">Cetak QR ini</a>
                </div>
            </article>
        @endforeach
    </div>
    <div class="panel empty-state asset-qr-no-results" id="asset-qr-no-results" hidden>
        <h3>Aset tidak ditemukan</h3>
        <p class="muted">Coba gunakan kata kunci atau kategori lain.</p>
    </div>
@endif

<div class="asset-qr-print-note screen-only">
    <strong>Informasi:</strong> QR Code dibuat otomatis dari identitas unik setiap aset. Saat dipindai, Pengguna Fasilitas akan diminta login terlebih dahulu, lalu diarahkan ke formulir pelaporan untuk aset yang dipindai.
</div>
@endsection

@push('scripts')
<script>
(() => {
    const searchInput = document.getElementById('asset-qr-search');
    const categorySelect = document.getElementById('asset-qr-category');
    const cards = Array.from(document.querySelectorAll('.asset-qr-card'));
    const visibleCount = document.getElementById('asset-qr-visible-count');
    const noResults = document.getElementById('asset-qr-no-results');
    const printAllButton = document.getElementById('print-all-asset-qrs');

    if (!searchInput || !categorySelect) return;

    function filterAssets() {
        const keyword = searchInput.value.trim().toLowerCase();
        const category = categorySelect.value;
        let count = 0;

        cards.forEach((card) => {
            const matchesKeyword = !keyword || card.dataset.search.includes(keyword);
            const matchesCategory = !category || card.dataset.category === category;
            const visible = matchesKeyword && matchesCategory;
            card.hidden = !visible;
            if (visible) count++;
        });

        if (visibleCount) visibleCount.textContent = count;
        if (noResults) noResults.hidden = count !== 0;
    }

    searchInput.addEventListener('input', filterAssets);
    categorySelect.addEventListener('change', filterAssets);
    printAllButton?.addEventListener('click', () => {
        searchInput.value = '';
        categorySelect.value = '';
        filterAssets();
        window.print();
    });
})();
</script>
@endpush
