<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\Location;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AssetController extends Controller
{
    public function index()
    {
        $assets = Asset::with(['category', 'location'])
            ->orderBy('asset_code')
            ->paginate(12);

        return view('assets.index', compact('assets'));
    }

    public function create()
    {
        $categories = AssetCategory::orderBy('name')->get();
        $locations = Location::orderBy('floor')->orderBy('room')->get();
        $floors = $locations->pluck('floor')->unique()->sort()->values();
        $selectedFloor = null;

        return view('assets.create', compact('categories', 'locations', 'floors', 'selectedFloor'));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        $asset = Asset::create($data);

        // Tampilkan QR unik aset yang baru dibuat agar dapat langsung dicetak.
        return redirect()
            ->route('asset-qr-codes.show', $asset)
            ->with('success', 'Aset berhasil ditambahkan. QR Code unik aset telah dibuat otomatis.');
    }

    public function edit(Asset $asset)
    {
        $categories = AssetCategory::orderBy('name')->get();
        $locations = Location::orderBy('floor')->orderBy('room')->get();
        $floors = $locations->pluck('floor')->unique()->sort()->values();
        $selectedFloor = $asset->location?->floor;

        return view('assets.edit', compact('asset', 'categories', 'locations', 'floors', 'selectedFloor'));
    }

    public function update(Request $request, Asset $asset)
    {
        $asset->update($this->validated($request, $asset));

        return redirect()
            ->route('assets.index')
            ->with('success', 'Data aset berhasil diperbarui.');
    }

    public function destroy(Asset $asset)
    {
        if ($asset->damageReports()->exists()) {
            return back()->with(
                'error',
                'Aset sudah memiliki riwayat laporan dan tidak dapat dihapus.'
            );
        }

        $asset->delete();

        return back()->with('success', 'Aset berhasil dihapus.');
    }

    private function validated(
        Request $request,
        ?Asset $asset = null
    ): array {
        $data = $request->validate([
            'asset_code' => [
                'required',
                'string',
                'max:60',
                Rule::unique('assets', 'asset_code')->ignore($asset?->id),
            ],
            'name' => ['required', 'string', 'max:150'],
            'condition' => [
                'required',
                Rule::in(['Baik', 'Perlu Perbaikan', 'Rusak']),
            ],
            'category_id' => [
                'required',
                'exists:asset_categories,id',
            ],
            'floor' => ['required', 'integer', 'between:1,3'],
            'location_id' => ['required', 'exists:locations,id'],
            'purchase_date' => ['nullable', 'date'],
            'purchase_price' => [
                'required',
                'numeric',
                'min:0',
                'max:999999999999.99',
            ],
        ]);

        // Pastikan ruangan yang dipilih memang berada pada lantai terpilih.
        $locationMatchesFloor = Location::whereKey($data['location_id'])
            ->where('floor', $data['floor'])
            ->exists();

        if (! $locationMatchesFloor) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'location_id' => 'Ruangan yang dipilih tidak berada pada lantai tersebut. Silakan pilih ulang lantai dan ruangan.',
            ]);
        }

        // Lantai hanya dipakai untuk validasi form; aset tetap menyimpan location_id.
        unset($data['floor']);

        return $data;
    }
}
