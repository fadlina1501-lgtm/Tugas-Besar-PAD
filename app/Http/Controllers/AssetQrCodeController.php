<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AssetQrCodeController extends Controller
{
    /**
     * Show printable QR codes for every registered asset.
     * The QR is generated from the asset's permanent scan URL, so newly
     * created assets automatically receive a QR without storing an image.
     */
    public function index(): View
    {
        $assets = Asset::with(['category', 'location'])
            ->orderBy('asset_code')
            ->get()
            ->map(fn (Asset $asset): array => $this->qrData($asset));

        return view('assets.qr-codes.index', compact('assets'));
    }

    /** Show one asset QR code for individual printing. */
    public function show(Asset $asset): View
    {
        $asset->load(['category', 'location']);
        $qrAsset = $this->qrData($asset);

        return view('assets.qr-codes.show', compact('qrAsset'));
    }

    /**
     * Continue from a scanned asset QR.
     * Guests are redirected to login by the auth middleware; after login,
     * Laravel restores this intended URL and the facility user reaches the
     * report form with the exact asset preselected.
     */
    public function enter(Asset $asset): RedirectResponse
    {
        if (auth()->user()->role !== 'pengguna') {
            return redirect()
                ->route('dashboard')
                ->with('info', 'QR pelaporan aset ditujukan untuk Pengguna Fasilitas.');
        }

        return redirect()->route('reports.create', [
            'qr_asset_id' => $asset->id,
        ]);
    }

    /** @return array{asset: Asset, scan_url: string, image_url: string} */
    private function qrData(Asset $asset): array
    {
        $scanUrl = route('asset-qr-codes.enter', $asset);

        return [
            'asset' => $asset,
            'scan_url' => $scanUrl,
            'image_url' => 'https://api.qrserver.com/v1/create-qr-code/?size=480x480&qzone=4&format=png&data='
                .rawurlencode($scanUrl),
        ];
    }
}
