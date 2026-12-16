<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\DamageReport;
use App\Models\MaintenanceTicket;
use App\Models\Location;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DamageReportController extends Controller
{
    public function index(Request $request)
    {
        // Kedua tanggal boleh sama agar pengguna dapat memfilter satu hari tertentu.
        $filters = $request->validate([
            'start_date' => ['nullable', 'date_format:Y-m-d', 'required_with:end_date'],
            'end_date' => ['nullable', 'date_format:Y-m-d', 'required_with:start_date', 'after_or_equal:start_date'],
        ], [
            'start_date.required_with' => 'Tanggal mulai wajib diisi jika tanggal akhir dipilih.',
            'end_date.required_with' => 'Tanggal akhir wajib diisi jika tanggal mulai dipilih.',
            'start_date.date_format' => 'Format tanggal mulai tidak valid.',
            'end_date.date_format' => 'Format tanggal akhir tidak valid.',
            'end_date.after_or_equal' => 'Tanggal akhir harus sama dengan atau setelah tanggal mulai.',
        ]);

        $user = $request->user();

        $reports = DamageReport::with(['asset.category', 'asset.location', 'reporter', 'verifier', 'ticket.workOrder'])
            // Pengguna Fasilitas hanya dapat memfilter laporan miliknya sendiri.
            ->when($user->role === 'pengguna', fn ($query) => $query->where('reporter_id', $user->id))
            // whereDate menjaga seluruh jam dalam tanggal awal dan akhir tetap terhitung.
            ->when($filters['start_date'] ?? null, fn ($query, $date) => $query->whereDate('reported_at', '>=', $date))
            ->when($filters['end_date'] ?? null, fn ($query, $date) => $query->whereDate('reported_at', '<=', $date))
            ->latest('reported_at')
            ->paginate(12)
            ->withQueryString();

        return view('reports.index', compact('reports'));
    }

    public function create(Request $request)
    {
        // A scanned asset QR preselects one exact asset and its stored location.
        $qrAsset = $request->filled('qr_asset_id')
            ? Asset::with(['category', 'location'])->findOrFail($request->integer('qr_asset_id'))
            : null;

        $categories = AssetCategory::query()
            ->whereHas('assets', function ($query) use ($qrAsset) {
                if ($qrAsset) {
                    $query->whereKey($qrAsset->id);
                }
            })
            ->orderBy('name')
            ->get();

        $assetsQuery = Asset::with('location')->orderBy('asset_code');
        $locationsQuery = Location::orderBy('floor')->orderBy('room');

        if ($qrAsset) {
            $assetsQuery->whereKey($qrAsset->id);
            $locationsQuery->whereKey($qrAsset->location_id);
        }

        $assets = $assetsQuery->get();
        $locations = $locationsQuery->get();
        $floors = $locations->pluck('floor')->unique()->values();
        $selectedLocationId = $qrAsset?->location_id ?? $request->query('location_id');
        $selectedFloor = $qrAsset?->location?->floor
            ?? $request->query('floor')
            ?? ($selectedLocationId
                ? $locations->firstWhere('id', (int) $selectedLocationId)?->floor
                : null);
        $selectedCategoryId = $qrAsset?->category_id ?? $request->query('category_id');

        return view('reports.create', compact(
            'categories',
            'assets',
            'locations',
            'floors',
            'selectedLocationId',
            'selectedFloor',
            'selectedCategoryId',
            'qrAsset'
        ));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'category_id' => ['required', 'exists:asset_categories,id'],
            'asset_id' => ['required', 'exists:assets,id'],
            'qr_asset_id' => ['nullable', 'integer', 'exists:assets,id'],
            'floor' => ['required', 'integer', 'between:1,3'],
            'location_id' => ['required', 'exists:locations,id'],
            'description' => ['required', 'string', 'min:10', 'max:3000'],
        ]);

        // Pastikan aset, lantai, dan ruangan saling sesuai sebelum laporan dibuat.
        $locationMatchesFloor = Location::whereKey($data['location_id'])
            ->where('floor', $data['floor'])
            ->exists();
        abort_unless($locationMatchesFloor, 422, 'Ruangan yang dipilih tidak berada pada lantai tersebut.');

        abort_unless(
            Asset::whereKey($data['asset_id'])
                ->where('category_id', $data['category_id'])
                ->where('location_id', $data['location_id'])
                ->exists(),
            422,
            'Jenis aset yang dipilih tidak sesuai dengan aset pada ruangan tersebut. Periksa kembali jenis aset, lantai, dan ruangan.'
        );

        // If the report originated from an asset QR, prevent changing the target asset.
        if (! empty($data['qr_asset_id'] ?? null)) {
            abort_unless(
                (int) $data['qr_asset_id'] === (int) $data['asset_id'],
                422,
                'Aset laporan harus sesuai dengan QR Code yang dipindai.'
            );
        }

        DB::transaction(function () use ($data) {
            $reportedAt = now();
            $report = DamageReport::create([
                'report_number' => 'DR-'.$reportedAt->format('Ymd').'-'.Str::upper(Str::random(5)),
                'reporter_id' => auth()->id(),
                'asset_id' => $data['asset_id'],
                'description' => $data['description'],
                'reported_at' => $reportedAt,
                'status' => 'Submitted',
            ]);

            // Workflow final: each report immediately receives a ticket awaiting verification.
            MaintenanceTicket::create([
                'ticket_number' => 'TCK-'.$reportedAt->format('ymd').'-'.Str::upper(Str::random(5)),
                'damage_report_id' => $report->id,
                'status' => 'Pending Verification',
                'opened_at' => $reportedAt,
                'sla_deadline' => $reportedAt->copy()->addHours(24),
            ]);
        });

        return redirect()->route('reports.index')->with('success', 'Laporan dan tiket maintenance berhasil dibuat. Tiket menunggu verifikasi Sarpras.');
    }

    public function verify(Request $request, DamageReport $report)
    {
        abort_unless(in_array($report->status, ['Submitted', 'Revised'], true), 422, 'Hanya laporan baru atau laporan revisi yang dapat diverifikasi.');
        $data = $request->validate([
            'decision' => ['required', 'in:verified,revision'],
            'verification_note' => ['nullable', 'string', 'max:1500'],
        ]);

        DB::transaction(function () use ($report, $data) {
            $verified = $data['decision'] === 'verified';
            $report->update([
                'status' => $verified ? 'Verified' : 'Need Revision',
                'verified_by' => auth()->id(),
                'verification_note' => $data['verification_note'] ?? null,
            ]);
            // Null-safe for older reports that existed before tickets were automatic.
            $ticket = $report->ticket()->first();
            if ($ticket) {
                $ticket->update(['status' => $verified ? 'Open' : 'Pending Verification']);
            }
        });

        return back()->with('success', $data['decision'] === 'verified'
            ? 'Laporan diverifikasi. Tiket masuk antrean Sarpras untuk pembuatan work order.'
            : 'Laporan dikembalikan kepada pelapor untuk revisi.');
    }

    public function revise(Request $request, DamageReport $report)
    {
        abort_unless($report->reporter_id === auth()->id(), 403);
        abort_unless($report->status === 'Need Revision', 403, 'Laporan belum membutuhkan revisi.');
        $data = $request->validate(['description' => ['required', 'string', 'min:10', 'max:3000']]);

        DB::transaction(function () use ($report, $data) {
            $report->update([
                'description' => $data['description'],
                'status' => 'Revised',
                'verification_note' => null,
                'verified_by' => null,
            ]);
            $report->ticket()->update(['status' => 'Pending Verification']);
        });

        return back()->with('success', 'Laporan revisi berhasil dikirim kembali untuk diverifikasi Sarpras.');
    }
}
