@extends('layouts.app')
@section('title', 'Laporan Kerusakan')
@section('page-title', 'Laporan Kerusakan')
@section('content')
<div class="page-intro"><div><h2>{{ auth()->user()->role==='pengguna' ? 'Laporan saya' : 'Monitoring laporan' }}</h2><p class="muted">Lacak laporan dan tiket maintenance dari pengiriman, verifikasi Sarpras, hingga penyelesaian perbaikan.</p></div>@if(auth()->user()->role==='pengguna')<a href="{{ route('reports.create') }}" class="btn btn-primary">＋ Laporan baru</a>@endif</div>

<div class="panel report-filter-panel">
    <form method="GET" action="{{ route('reports.index') }}" class="report-filter-form">
        <div class="report-filter-copy">
            <h3>Filter tanggal laporan</h3>
            <p class="muted">Pilih tanggal mulai dan akhir. Untuk satu hari, gunakan tanggal yang sama pada kedua kolom.</p>
        </div>

        <div class="report-filter-fields">
            <div class="field">
                <label for="start_date">Dari tanggal</label>
                <input
                    type="date"
                    id="start_date"
                    name="start_date"
                    value="{{ request('start_date') }}"
                    max="{{ request('end_date') }}"
                >
            </div>

            <div class="field">
                <label for="end_date">Sampai tanggal</label>
                <input
                    type="date"
                    id="end_date"
                    name="end_date"
                    value="{{ request('end_date') }}"
                    min="{{ request('start_date') }}"
                >
            </div>
        </div>

        <div class="report-filter-actions">
            <button type="submit" class="btn btn-primary">⌕ Terapkan filter</button>
            <a href="{{ route('reports.index') }}" class="btn btn-outline">Reset</a>
        </div>
    </form>
</div>
@forelse($reports as $report)
<div class="panel report-card"><div class="report-card-head"><div><span class="panel-tag">{{ $report->report_number }}</span><h3>{{ $report->asset->name }} <span class="muted inline-muted">· {{ $report->asset->asset_code }}</span></h3><p class="muted">{{ $report->reported_at->format('d M Y, H:i') }} · {{ $report->asset->location->label }}</p></div><span class="badge {{ $report->status==='Verified'?'badge-green':($report->status==='Need Revision'?'badge-amber':($report->status==='Rejected'?'badge-red':'badge-blue')) }}">{{ $report->status }}</span></div>
<div class="report-description">{{ $report->description }}</div>
<div class="report-meta"><span>Dilaporkan oleh <strong>{{ $report->reporter->name }}</strong></span>@if($report->verifier)<span>Ditinjau oleh <strong>{{ $report->verifier->name }}</strong></span>@endif</div>
@if($report->verification_note)<div class="note-box"><strong>Catatan Sarpras</strong><p>{{ $report->verification_note }}</p></div>@endif
@if(auth()->user()->role==='sarpras' && in_array($report->status,['Submitted','Revised']))
<form method="POST" action="{{ route('reports.verify',$report) }}" class="review-form">@csrf<div class="field"><label>Catatan verifikasi (opsional)</label><input name="verification_note" placeholder="Catatan untuk pelapor atau teknisi"></div><div class="action-row"><button class="btn btn-primary btn-sm" name="decision" value="verified">✓ Verifikasi</button><button class="btn btn-outline btn-sm" name="decision" value="revision">Minta revisi</button></div></form>
@endif
@if(auth()->user()->role==='sarpras' && $report->status==='Verified' && !$report->ticket)
<form method="POST" action="{{ route('reports.ticket',$report) }}" class="inline-action-form">@csrf<button type="submit" class="btn btn-primary btn-sm">Buat tiket maintenance →</button></form>
@endif
@if(auth()->user()->role==='pengguna' && $report->reporter_id===auth()->id() && $report->status==='Need Revision')
<form method="POST" action="{{ route('reports.revise',$report) }}" class="revise-form">@csrf @method('PUT')<div class="field"><label>Perbaiki deskripsi laporan</label><textarea name="description" rows="3" required>{{ old('description',$report->description) }}</textarea></div><button class="btn btn-primary btn-sm" type="submit">Kirim revisi</button></form>
@endif
@if($report->ticket)<div class="ticket-ref"><span>Ticket {{ $report->ticket->ticket_number }}</span><span class="badge {{ $report->ticket->status==='Completed'?'badge-green':'badge-blue' }}">{{ $report->ticket->status }}</span>@if($report->ticket->workOrder)<span>WO {{ $report->ticket->workOrder->work_order_number }}</span>@endif</div>@endif
</div>
@empty<div class="panel empty-state"><div class="empty-icon">◉</div><h3>{{ request()->filled('start_date') && request()->filled('end_date') ? 'Tidak ada laporan pada rentang tanggal ini' : 'Belum ada laporan kerusakan' }}</h3><p class="muted">{{ request()->filled('start_date') && request()->filled('end_date') ? 'Coba ubah tanggal mulai atau tanggal akhir untuk melihat laporan lainnya.' : 'Laporan yang kamu buat atau yang masuk ke sistem akan muncul di sini.' }}</p>@if(auth()->user()->role==='pengguna')<a class="btn btn-primary" href="{{ route('reports.create') }}">Buat laporan pertama</a>@endif</div>@endforelse
<div class="pagination-wrap">{{ $reports->links() }}</div>
@endsection
