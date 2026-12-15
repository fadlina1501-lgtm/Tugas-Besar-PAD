<div class="form-grid">
    <div class="field">
        <label for="asset_code">Kode aset *</label>
        <input
            id="asset_code"
            name="asset_code"
            value="{{ old('asset_code', $asset->asset_code ?? '') }}"
            placeholder="AC-KU2.01.01-01"
            required
        >
    </div>

    <div class="field">
        <label for="name">Nama aset *</label>
        <input
            id="name"
            name="name"
            value="{{ old('name', $asset->name ?? '') }}"
            placeholder="AC Ruang KU2.01.01"
            required
        >
    </div>

    <div class="field">
        <label for="category_id">Kategori *</label>
        <select id="category_id" name="category_id" required>
            <option value="">Pilih kategori</option>
            @foreach ($categories as $category)
                <option
                    value="{{ $category->id }}"
                    @selected(old('category_id', $asset->category_id ?? '') == $category->id)
                >
                    {{ $category->name }}
                </option>
            @endforeach
        </select>
    </div>

    <div class="asset-location-grid span-2">
        <div class="field">
            <label for="asset_floor">Lantai *</label>
            <select id="asset_floor" name="floor" required>
                <option value="">Pilih lantai</option>
                @foreach ($floors as $floor)
                    <option
                        value="{{ $floor }}"
                        @selected((string) old('floor', $selectedFloor ?? '') === (string) $floor)
                    >
                        Lantai {{ $floor }}
                    </option>
                @endforeach
            </select>
            <small>Pilih lantai tempat aset berada.</small>
        </div>

        <div class="field">
            <label for="location_id">Ruangan *</label>
            <select id="location_id" name="location_id" required disabled>
                <option value="">Pilih lantai terlebih dahulu</option>
                @foreach ($locations as $location)
                    <option
                        value="{{ $location->id }}"
                        data-floor="{{ $location->floor }}"
                        @selected((string) old('location_id', $asset->location_id ?? '') === (string) $location->id)
                    >
                        {{ $location->room }}
                    </option>
                @endforeach
            </select>
            <small id="asset-room-help">Daftar ruangan akan menyesuaikan lantai yang dipilih.</small>
        </div>
    </div>

    <div class="field">
        <label for="condition">Kondisi *</label>
        <select id="condition" name="condition" required>
            @foreach (['Baik', 'Perlu Perbaikan', 'Rusak'] as $condition)
                <option
                    value="{{ $condition }}"
                    @selected(old('condition', $asset->condition ?? 'Baik') === $condition)
                >
                    {{ $condition }}
                </option>
            @endforeach
        </select>
    </div>

    <div class="field">
        <label for="purchase_date">Tanggal pembelian</label>
        <input
            id="purchase_date"
            type="date"
            name="purchase_date"
            value="{{ old(
                'purchase_date',
                isset($asset) && $asset->purchase_date
                    ? $asset->purchase_date->format('Y-m-d')
                    : ''
            ) }}"
        >
    </div>

    <div class="field">
        <label for="purchase_price">Harga pembelian (Rp) *</label>
        <input
            id="purchase_price"
            type="number"
            name="purchase_price"
            min="0"
            step="0.01"
            value="{{ old('purchase_price', $asset->purchase_price ?? 0) }}"
            required
        >
        <small>Digunakan sebagai komponen perhitungan Life-Cycle Cost.</small>
    </div>
</div>

<div class="form-actions">
    <a href="{{ route('assets.index') }}" class="btn btn-outline">Batal</a>
    <button class="btn btn-primary" type="submit">
        {{ isset($asset) ? 'Simpan perubahan' : 'Simpan aset' }} →
    </button>
</div>


@push('scripts')
<script>
(() => {
    const floorSelect = document.getElementById('asset_floor');
    const roomSelect = document.getElementById('location_id');
    const roomHelp = document.getElementById('asset-room-help');

    if (!floorSelect || !roomSelect || !roomHelp) return;

    const roomOptions = Array.from(roomSelect.querySelectorAll('option[data-floor]'));
    const initialFloor = @json((string) old('floor', $selectedFloor ?? ''));
    const initialLocationId = @json((string) old('location_id', $asset->location_id ?? ''));

    function updateRooms(preferredLocationId = '') {
        const floor = floorSelect.value;
        let visibleCount = 0;

        roomOptions.forEach((option) => {
            const visible = Boolean(floor && option.dataset.floor === floor);
            option.hidden = !visible;
            option.disabled = !visible;
            if (visible) visibleCount++;
        });

        roomSelect.disabled = !floor || visibleCount === 0;

        const preferredIsValid = preferredLocationId && roomOptions.some((option) =>
            option.value === preferredLocationId && option.dataset.floor === floor
        );

        if (preferredIsValid) {
            roomSelect.value = preferredLocationId;
        } else if (!roomOptions.some((option) =>
            option.value === roomSelect.value && option.dataset.floor === floor
        )) {
            roomSelect.value = '';
        }

        const placeholder = roomSelect.querySelector('option:not([data-floor])');
        if (placeholder) {
            placeholder.textContent = !floor
                ? 'Pilih lantai terlebih dahulu'
                : visibleCount
                    ? 'Pilih ruangan'
                    : 'Belum ada ruangan pada lantai ini';
        }

        roomHelp.textContent = !floor
            ? 'Pilih lantai untuk menampilkan daftar ruangan.'
            : `${visibleCount} ruangan tersedia pada lantai ${floor}.`;
    }

    floorSelect.addEventListener('change', () => {
        roomSelect.value = '';
        updateRooms();
    });

    if (initialFloor) floorSelect.value = initialFloor;
    updateRooms(initialLocationId);
})();
</script>
@endpush
