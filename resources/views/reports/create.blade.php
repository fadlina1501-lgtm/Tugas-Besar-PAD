@extends('layouts.app')
@section('title', 'Buat Laporan Kerusakan')
@section('page-title', 'Buat Laporan Kerusakan')

@section('content')
<div class="page-intro">
    <div>
        <h2>Laporkan masalah fasilitas</h2>
        <p class="muted">Pilih jenis aset, lalu tentukan lantai dan ruangan tempat aset tersebut berada.</p>
    </div>
</div>

@if($qrLocation)
    <div class="qr-report-notice">
        <span class="qr-report-notice-icon">QR</span>
        <div>
            <strong>Lokasi berhasil dideteksi dari QR Code</strong>
            <p>Gedung B Cacuk · Lantai {{ $qrLocation->floor }} · {{ $qrLocation->room }}</p>
            <small>Lokasi sudah terisi otomatis. Pilih jenis aset yang mengalami kerusakan untuk melanjutkan.</small>
        </div>
    </div>
@endif

<div class="panel form-panel">
    <form method="POST" action="{{ route('reports.store') }}" id="damage-report-form">
        @csrf
        <div class="report-location-grid">
            <div class="field">
                <label for="category_id">1. Jenis aset *</label>
                <select name="category_id" id="category_id" required>
                    <option value="">Pilih jenis aset</option>
                    @foreach($categories as $category)
                        <option value="{{ $category->id }}" @selected((string) old('category_id', $selectedCategoryId ?? '') === (string) $category->id)>
                            {{ $category->name === 'Air Conditioner' ? 'AC' : $category->name }}
                        </option>
                    @endforeach
                </select>
                <small>Pilih kategori seperti AC, LCD Projector, atau Lighting.</small>
                @if($qrLocation && $categories->isEmpty())
                    <small class="qr-no-asset-warning">Belum ada aset terdaftar di ruangan ini. Hubungi Sarpras untuk menambahkan aset sebelum membuat laporan.</small>
                @endif
            </div>

            <div class="field">
                <label for="floor_filter">2. Lantai *</label>
                <select @if(!$qrLocation) name="floor" @endif id="floor_filter" required disabled>
                    <option value="">Pilih jenis aset terlebih dahulu</option>
                    @foreach($floors as $floor)
                        <option value="{{ $floor }}" @selected((string) old('floor', $selectedFloor ?? '') === (string) $floor)>Lantai {{ $floor }}</option>
                    @endforeach
                </select>
                @if($qrLocation)
                    <input type="hidden" name="floor" value="{{ $qrLocation->floor }}">
                    <small>Lantai terisi otomatis dari QR Code.</small>
                @else
                    <small>Pilih lantai tempat aset berada.</small>
                @endif
            </div>

            <div class="field">
                <label for="location_id">3. Ruangan *</label>
                <select @if(!$qrLocation) name="location_id" @endif id="location_id" required disabled>
                    <option value="">Pilih lantai terlebih dahulu</option>
                    @foreach($locations as $location)
                        <option
                            value="{{ $location->id }}"
                            data-floor="{{ $location->floor }}"
                            @selected((string) old('location_id', $selectedLocationId ?? '') === (string) $location->id)
                        >{{ $location->room }}</option>
                    @endforeach
                </select>
                @if($qrLocation)
                    <input type="hidden" name="location_id" value="{{ $qrLocation->id }}">
                    <small id="room-help">Ruangan terisi otomatis dari QR Code.</small>
                @else
                    <small id="room-help">Ruangan akan disesuaikan dengan jenis aset dan lantai.</small>
                @endif
            </div>
        </div>

        <input type="hidden" name="asset_id" id="asset_id" value="{{ old('asset_id', '') }}">

        <div class="field span-2" id="asset-unit-field" hidden style="margin-top:17px">
            <label for="asset-unit-select">Pilih unit aset *</label>
            <select id="asset-unit-select">
                <option value="">Pilih unit aset</option>
            </select>
            <small>Terdapat lebih dari satu aset dengan jenis yang sama di ruangan ini. Pilih unit yang bermasalah.</small>
        </div>

        <div class="field span-2" style="margin-top:17px">
            <small id="asset-match" role="status" aria-live="polite">Pilih jenis aset, lantai, dan ruangan untuk menentukan aset yang akan dilaporkan.</small>
        </div>

        {{-- Data aset dipakai untuk mencocokkan jenis aset dan lokasi tanpa menampilkan kode inventaris pada pilihan awal. --}}
        <select id="asset-records-data" hidden aria-hidden="true" tabindex="-1">
            @foreach($assets as $asset)
                <option
                    value="{{ $asset->id }}"
                    data-category="{{ $asset->category_id }}"
                    data-location="{{ $asset->location_id }}"
                    data-floor="{{ $asset->location->floor }}"
                    data-room="{{ $asset->location->room }}"
                    data-code="{{ $asset->asset_code }}"
                    data-name="{{ $asset->name }}"
                ></option>
            @endforeach
        </select>

        <div class="field span-2" style="margin-top:17px">
            <label for="description">4. Deskripsi kerusakan *</label>
            <textarea name="description" id="description" rows="6" minlength="10" maxlength="3000" placeholder="Contoh: AC menyala tetapi tidak mengeluarkan udara dingin sejak pukul 09.00..." required>{{ old('description') }}</textarea>
            <small>Minimal 10 karakter. Sertakan gejala dan waktu ditemukan bila diketahui.</small>
        </div>

        <div class="form-actions">
            <a href="{{ route('reports.index') }}" class="btn btn-outline">Batal</a>
            <button class="btn btn-primary" type="submit" id="submit-report" disabled>Kirim laporan →</button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const form = document.getElementById('damage-report-form');
    const categorySelect = document.getElementById('category_id');
    const floorSelect = document.getElementById('floor_filter');
    const roomSelect = document.getElementById('location_id');
    const assetIdInput = document.getElementById('asset_id');
    const assetRecordsSelect = document.getElementById('asset-records-data');
    const assetUnitField = document.getElementById('asset-unit-field');
    const assetUnitSelect = document.getElementById('asset-unit-select');
    const assetMatch = document.getElementById('asset-match');
    const roomHelp = document.getElementById('room-help');
    const submitButton = document.getElementById('submit-report');
    if (!form || !categorySelect || !floorSelect || !roomSelect || !assetRecordsSelect) return;

    const roomOptions = Array.from(roomSelect.querySelectorAll('option[data-floor]'));
    const assetRecords = Array.from(assetRecordsSelect.querySelectorAll('option')).map((option) => ({
        id: option.value,
        categoryId: option.dataset.category,
        locationId: option.dataset.location,
        floor: option.dataset.floor,
        room: option.dataset.room,
        code: option.dataset.code,
        name: option.dataset.name,
    }));

    const initialCategoryId = @json((string) old('category_id', $selectedCategoryId ?? ''));
    const initialFloor = @json((string) old('floor', $selectedFloor ?? ''));
    const initialRoomId = @json((string) old('location_id', $selectedLocationId ?? ''));
    const initialAssetId = @json((string) old('asset_id', ''));
    const qrLocationId = @json($qrLocation ? (string) $qrLocation->id : '');
    const qrFloor = @json($qrLocation ? (string) $qrLocation->floor : '');
    const isQrEntry = qrLocationId !== '';

    function resetAssetChoice() {
        assetIdInput.value = '';
        assetUnitSelect.innerHTML = '<option value="">Pilih unit aset</option>';
        assetUnitField.hidden = true;
        submitButton.disabled = true;
    }

    function matchingAssets() {
        return assetRecords.filter((asset) =>
            asset.categoryId === categorySelect.value &&
            asset.locationId === roomSelect.value &&
            asset.floor === floorSelect.value
        );
    }

    function updateAssetChoice(preferredAssetId = '') {
        resetAssetChoice();

        if (!categorySelect.value || !floorSelect.value || !roomSelect.value) {
            assetMatch.textContent = 'Pilih jenis aset, lantai, dan ruangan untuk menentukan aset yang akan dilaporkan.';
            assetMatch.style.color = '';
            return;
        }

        const matches = matchingAssets();
        if (matches.length === 0) {
            assetMatch.textContent = 'Belum ada aset dengan jenis tersebut yang terdaftar pada ruangan ini. Hubungi Sarpras untuk memperbarui data aset.';
            assetMatch.style.color = '#b54745';
            return;
        }

        if (matches.length === 1) {
            const asset = matches[0];
            assetIdInput.value = asset.id;
            assetMatch.textContent = `Aset teridentifikasi: ${asset.name} (${asset.code}). Laporan akan dicatat untuk aset ini.`;
            assetMatch.style.color = '#21845f';
            submitButton.disabled = false;
            return;
        }

        assetUnitField.hidden = false;
        matches.forEach((asset) => {
            const option = document.createElement('option');
            option.value = asset.id;
            option.textContent = `${asset.code} — ${asset.name}`;
            assetUnitSelect.appendChild(option);
        });

        const preferredExists = matches.some((asset) => asset.id === preferredAssetId);
        if (preferredExists) assetUnitSelect.value = preferredAssetId;
        syncUnitSelection();
    }

    function syncUnitSelection() {
        assetIdInput.value = assetUnitSelect.value || '';
        if (assetUnitSelect.value) {
            const selectedAsset = assetRecords.find((asset) => asset.id === assetUnitSelect.value);
            assetMatch.textContent = selectedAsset
                ? `Aset terpilih: ${selectedAsset.name} (${selectedAsset.code}).`
                : 'Unit aset berhasil dipilih.';
            assetMatch.style.color = '#21845f';
            submitButton.disabled = false;
        } else {
            assetMatch.textContent = 'Pilih salah satu unit aset untuk melanjutkan laporan.';
            assetMatch.style.color = '';
            submitButton.disabled = true;
        }
    }

    function updateRooms(preferredRoomId = '', preferredAssetId = '') {
        const categoryId = categorySelect.value;
        const floor = floorSelect.value;

        // Pada alur QR, lantai dan ruangan tetap terkunci sesuai lokasi hasil pemindaian.
        if (isQrEntry && !categoryId) {
            roomOptions.forEach((option) => {
                const isScannedRoom = option.value === qrLocationId;
                option.hidden = !isScannedRoom;
                option.disabled = !isScannedRoom;
            });
            floorSelect.value = qrFloor;
            roomSelect.value = qrLocationId;
            floorSelect.disabled = true;
            roomSelect.disabled = true;
            roomHelp.textContent = `Lokasi QR terdeteksi: lantai ${qrFloor}, ${roomOptions.find((option) => option.value === qrLocationId)?.textContent || 'ruangan'}.`;
            updateAssetChoice(preferredAssetId);
            return;
        }

        const availableLocationIds = new Set(
            assetRecords
                .filter((asset) => asset.categoryId === categoryId && asset.floor === floor)
                .map((asset) => asset.locationId)
        );

        let visibleCount = 0;
        roomOptions.forEach((option) => {
            const visible = Boolean(categoryId && floor && option.dataset.floor === floor && availableLocationIds.has(option.value));
            option.hidden = !visible;
            option.disabled = !visible;
            if (visible) visibleCount++;
        });

        roomSelect.disabled = !categoryId || !floor || visibleCount === 0;
        const preferredRoomIsValid = preferredRoomId && roomOptions.some((option) =>
            option.value === preferredRoomId &&
            option.dataset.floor === floor &&
            availableLocationIds.has(option.value)
        );

        if (preferredRoomIsValid) {
            roomSelect.value = preferredRoomId;
        } else if (!roomOptions.some((option) => option.value === roomSelect.value && !option.disabled)) {
            roomSelect.value = '';
        }

        const placeholder = roomSelect.querySelector('option:not([data-floor])');
        if (placeholder) {
            if (!categoryId) placeholder.textContent = 'Pilih jenis aset terlebih dahulu';
            else if (!floor) placeholder.textContent = 'Pilih lantai terlebih dahulu';
            else if (visibleCount === 0) placeholder.textContent = 'Belum ada aset jenis ini di lantai tersebut';
            else placeholder.textContent = 'Pilih ruangan';
        }

        roomHelp.textContent = !categoryId
            ? 'Pilih jenis aset terlebih dahulu.'
            : !floor
                ? 'Pilih lantai untuk melihat ruangan yang memiliki aset tersebut.'
                : visibleCount
                    ? `${visibleCount} ruangan memiliki aset dari jenis yang dipilih di lantai ${floor}.`
                    : `Belum ada aset dari jenis ini yang terdaftar di lantai ${floor}.`;

        updateAssetChoice(preferredAssetId);
        if (isQrEntry) {
            floorSelect.value = qrFloor;
            roomSelect.value = qrLocationId;
            floorSelect.disabled = true;
            roomSelect.disabled = true;
        }
    }

    categorySelect.addEventListener('change', () => {
        if (isQrEntry) {
            floorSelect.value = qrFloor;
            roomSelect.value = qrLocationId;
            updateRooms(qrLocationId);
            return;
        }

        floorSelect.value = '';
        floorSelect.disabled = !categorySelect.value;
        roomSelect.value = '';
        updateRooms();
    });

    floorSelect.addEventListener('change', () => {
        roomSelect.value = '';
        updateRooms();
    });

    roomSelect.addEventListener('change', () => updateAssetChoice());
    assetUnitSelect.addEventListener('change', syncUnitSelection);

    if (isQrEntry) {
        floorSelect.value = qrFloor;
        roomSelect.value = qrLocationId;
        floorSelect.disabled = true;
        roomSelect.disabled = true;
        if (initialCategoryId) categorySelect.value = initialCategoryId;
        updateRooms(qrLocationId, initialAssetId);
    } else if (initialCategoryId) {
        categorySelect.value = initialCategoryId;
        floorSelect.disabled = false;
        floorSelect.value = initialFloor;
        updateRooms(initialRoomId, initialAssetId);
    } else {
        floorSelect.disabled = true;
        updateRooms();
    }

    form.addEventListener('submit', (event) => {
        if (!assetIdInput.value) {
            event.preventDefault();
            assetMatch.textContent = 'Lengkapi jenis aset, lantai, dan ruangan, lalu pilih unit aset bila diminta.';
            assetMatch.style.color = '#b54745';
        }
    });
})();
</script>
@endpush
