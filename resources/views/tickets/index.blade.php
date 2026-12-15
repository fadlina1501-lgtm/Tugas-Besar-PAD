@extends('layouts.app')

@section('title', 'Tiket Maintenance')
@section('page-title', 'Tiket Maintenance')

@section('content')
<div class="page-intro">
    <div>
        <h2>Daftar tiket pemeliharaan</h2>
        <p class="muted">Tiket dibuat otomatis saat laporan dikirim. Gunakan filter untuk memisahkan laporan yang belum dan sudah disetujui Sarpras.</p>
    </div>
    <span class="panel-tag">SLA DEFAULT · 24 JAM</span>
</div>

<div class="panel ticket-filter-panel">
    <div class="ticket-filter-heading">
        <div>
            <h3>Filter persetujuan laporan</h3>
            <p class="muted">Status persetujuan mengikuti hasil verifikasi pada laporan kerusakan.</p>
        </div>
        <div class="ticket-filter-actions">
            <a href="{{ route('tickets.index') }}" class="btn {{ $approvalStatus === 'all' ? 'btn-primary' : 'btn-outline' }}">
                Semua <span class="filter-count">{{ $approvalCounts['all'] }}</span>
            </a>
            <a href="{{ route('tickets.index', ['approval_status' => 'pending']) }}" class="btn {{ $approvalStatus === 'pending' ? 'btn-primary' : 'btn-outline' }}">
                Belum di-ACC <span class="filter-count">{{ $approvalCounts['pending'] }}</span>
            </a>
            <a href="{{ route('tickets.index', ['approval_status' => 'approved']) }}" class="btn {{ $approvalStatus === 'approved' ? 'btn-primary' : 'btn-outline' }}">
                Sudah di-ACC <span class="filter-count">{{ $approvalCounts['approved'] }}</span>
            </a>
        </div>
    </div>
</div>

<div class="panel">
    <div class="panel-heading">
        <div>
            <h3>Ticket queue</h3>
            <p>{{ $tickets->total() }} tiket ditampilkan</p>
        </div>
        <span class="panel-tag">
            @if($approvalStatus === 'pending') BELUM DI-ACC
            @elseif($approvalStatus === 'approved') SUDAH DI-ACC
            @else SEMUA TIKET
            @endif
        </span>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr><th>Tiket / SLA</th><th>Laporan &amp; aset</th><th>Status</th><th>Work order / tindakan</th></tr>
            </thead>
            <tbody>
                @forelse($tickets as $ticket)
                    <tr>
                        <td>
                            <strong>{{ $ticket->ticket_number }}</strong>
                            <small>Dibuat {{ $ticket->opened_at->format('d M Y, H:i') }}</small>
                            <small>Deadline: {{ $ticket->sla_deadline->format('d M Y, H:i') }}</small>
                            @if($ticket->is_sla_breached)<span class="badge badge-red">SLA BREACH</span>@endif
                        </td>
                        <td>
                            <strong>{{ $ticket->damageReport->asset->name }}</strong>
                            <small>{{ $ticket->damageReport->report_number }} · {{ $ticket->damageReport->asset->asset_code }}</small>
                            <small>{{ $ticket->damageReport->asset->location->label }}</small>
                            <small>Pelapor: {{ $ticket->damageReport->reporter->name }}</small>
                        </td>
                        <td>
                            <span class="badge {{ $ticket->damageReport->status === 'Verified' ? 'badge-green' : 'badge-amber' }}">
                                {{ $ticket->damageReport->status === 'Verified' ? 'Sudah di-ACC' : 'Belum di-ACC' }}
                            </span>
                            <small>Status tiket: {{ $ticket->status }}</small>
                            @if($ticket->is_sla_breached)<small><span class="badge badge-red">SLA BREACH</span></small>@endif
                        </td>
                        <td>
                            @if($ticket->workOrder)
                                <strong>{{ $ticket->workOrder->work_order_number }}</strong>
                                <small>{{ $ticket->workOrder->maintenanceType->name }} · {{ $ticket->workOrder->technician->name }}</small>
                                <small>Status: {{ $ticket->workOrder->status }}</small>
                            @elseif($ticket->status === 'Open' && auth()->user()->role === 'sarpras')
                                <details class="inline-details">
                                    <summary class="btn btn-primary btn-sm">＋ Buat work order</summary>
                                    <form class="compact-form" method="POST" action="{{ route('tickets.work-orders.store', $ticket) }}">
                                        @csrf
                                        <div class="field">
                                            <label>Jenis maintenance</label>
                                            <select name="maintenance_type_id" required>
                                                @foreach($types as $type)
                                                    <option value="{{ $type->id }}">{{ $type->name }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="field">
                                            <label>Teknisi yang ditugaskan</label>
                                            <select name="technician_id" required>
                                                @foreach($technicians as $tech)
                                                    <option value="{{ $tech->id }}">{{ $tech->name }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="field">
                                            <label>Instruksi untuk teknisi (opsional)</label>
                                            <textarea name="notes" rows="2" placeholder="Jelaskan pekerjaan yang perlu diperiksa"></textarea>
                                        </div>
                                        <p class="muted small-text">Biaya tenaga kerja dan komponen yang digunakan akan dicatat oleh teknisi setelah pekerjaan dimulai.</p>
                                        <button class="btn btn-primary btn-sm" type="submit">Teruskan work order</button>
                                    </form>
                                </details>
                            @else
                                <span class="muted">
                                    @if($ticket->status === 'Pending Verification')
                                        Menunggu verifikasi laporan
                                    @elseif($ticket->status === 'Completed')
                                        Selesai
                                    @elseif($ticket->status === 'Assigned')
                                        Menunggu teknisi memulai pekerjaan
                                    @else
                                        Belum ada work order
                                    @endif
                                </span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="empty-cell">Tidak ada tiket pada kategori persetujuan ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination-wrap">{{ $tickets->links() }}</div>
</div>
@endsection
