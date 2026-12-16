@extends('layouts.app')
@section('title', 'QR Code Ruangan')
@section('page-title', 'QR Code Ruangan')

@section('content')
<div class="page-intro qr-page-intro">
    <div>
        <h2>QR Code setiap ruangan</h2>
        <p class="muted">Cetak dan tempel QR Code di setiap ruangan Gedung B Cacuk. Pengguna cukup memindai QR untuk membuka formulir laporan kerusakan.</p>
    </div>
    <div class="qr-page-actions">
        <button type="button" class="btn btn-outline" id="print-floor-qr">Cetak lantai terpilih</button>
        <button type="button" class="btn btn-primary" id="print-all-qr">Cetak semua QR Code</button>
    </div>
</div>

<div class="panel qr-toolbar">
    <div class="field qr-floor-filter">
        <label for="qr-floor-filter">Filter lantai</label>
        <select id="qr-floor-filter">
            <option value="all">Semua lantai</option>
            @foreach($floors as $floor)
                <option value="{{ $floor }}">Lantai {{ $floor }}</option>
            @endforeach
        </select>
    </div>
    <div class="qr-summary">
        <strong>{{ $qrRooms->count() }} QR Code</strong>
        <span>· 13 ruangan per lantai</span>
    </div>
</div>

@if($qrRooms->isEmpty())
    <div class="panel empty-state">
        <div class="empty-icon">▦</div>
        <h3>Data ruangan belum tersedia</h3>
        <p>Pastikan migration data ruangan sudah dijalankan pada database ini.</p>
    </div>
@else
    <div class="qr-code-grid" id="qr-code-grid">
        @foreach($qrRooms as $item)
            @php($location = $item['location'])
            <article class="panel qr-code-card" data-floor="{{ $location->floor }}">
                <div class="qr-code-card-heading">
                    <div>
                        <span class="qr-building-label">GEDUNG B CACUK</span>
                        <h3>{{ $location->room }}</h3>
                        <p>Lantai {{ $location->floor }}</p>
                    </div>
                    <span class="qr-number">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                </div>

                <div class="qr-image-wrap">
                    <img
                        src="{{ $item['image_url'] }}"
                        alt="QR Code untuk ruangan {{ $location->room }}"
                        width="220"
                        height="220"
                        loading="eager"
                        referrerpolicy="no-referrer"
                    >
                </div>

                <p class="qr-instruction">Pindai untuk melaporkan kerusakan fasilitas</p>
                <div class="qr-room-meta">
                    <span>{{ $location->assets_count > 0 ? $location->assets_count.' aset terdaftar' : 'Belum ada aset' }}</span>
                    <span>QR {{ $location->room }}</span>
                </div>
            </article>
        @endforeach
    </div>
@endif

<div class="qr-print-note">
    <strong>Petunjuk penggunaan:</strong>
    <span>Tempel QR Code di area yang mudah terlihat. Setelah dipindai, pengguna yang belum login akan diarahkan ke halaman login. Sesudah login sebagai Pengguna Fasilitas, formulir laporan terbuka dengan ruangan terisi otomatis.</span>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const floorFilter = document.getElementById('qr-floor-filter');
    const cards = Array.from(document.querySelectorAll('.qr-code-card'));
    const printAllButton = document.getElementById('print-all-qr');
    const printFloorButton = document.getElementById('print-floor-qr');

    function applyFloorFilter() {
        const selectedFloor = floorFilter?.value || 'all';
        cards.forEach((card) => {
            card.hidden = selectedFloor !== 'all' && card.dataset.floor !== selectedFloor;
        });
    }

    floorFilter?.addEventListener('change', applyFloorFilter);
    printAllButton?.addEventListener('click', () => {
        if (floorFilter) floorFilter.value = 'all';
        applyFloorFilter();
        window.print();
    });
    printFloorButton?.addEventListener('click', () => {
        applyFloorFilter();
        window.print();
    });
})();
</script>
@endpush
