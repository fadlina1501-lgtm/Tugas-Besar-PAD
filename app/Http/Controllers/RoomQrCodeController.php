<?php

namespace App\Http\Controllers;

use App\Models\Location;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class RoomQrCodeController extends Controller
{
    /** Display printable QR codes for all registered rooms. */
    public function index(): View
    {
        $locations = Location::withCount('assets')
            ->orderBy('floor')
            ->orderBy('room')
            ->get();

        $qrRooms = $locations->map(function (Location $location): array {
            $scanUrl = route('room-qr-codes.enter', $location);

            return [
                'location' => $location,
                'scan_url' => $scanUrl,
                // QR payload contains only the public room-entry URL, never user or asset data.
                'image_url' => 'https://api.qrserver.com/v1/create-qr-code/?size=400x400&qzone=4&format=svg&data='
                    .rawurlencode($scanUrl),
            ];
        });

        $floors = $locations->pluck('floor')->unique()->sort()->values();

        return view('room-qr-codes.index', compact('qrRooms', 'floors'));
    }

    /**
     * After authentication, continue to the damage report form with the
     * scanned room preselected. The auth middleware preserves this URL
     * as the intended destination for guests.
     */
    public function enter(Location $location): RedirectResponse
    {
        return redirect()->route('reports.create', [
            'qr_location_id' => $location->id,
        ]);
    }
}
