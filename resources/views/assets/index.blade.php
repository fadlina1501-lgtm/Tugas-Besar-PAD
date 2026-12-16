@extends('layouts.app')
@section('title', 'Data Aset')
@section('page-title', 'Data Aset')

@section('content')
<div class="page-intro">
    <div>
        <h2>Inventaris fasilitas</h2>
        <p class="muted">Kelola aset, kategori, lokasi, dan kondisi fasilitas kampus.</p>
    </div>
    @if(in_array(auth()->user()->role, ['sarpras', 'manajemen']))
        <a href="{{ route('assets.create') }}" class="btn btn-primary">＋ Tambah aset</a>
    @endif
</div>

<div class="panel">
    <div class="panel-heading">
        <div>
            <h3>Daftar aset</h3>
            <p>{{ $assets->total() }} aset tercatat pada sistem. Setiap aset memiliki QR Code unik.</p>
        </div>
        <a href="{{ route('asset-qr-codes.index') }}" class="btn btn-outline btn-sm">Lihat semua QR</a>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Kode aset</th>
                    <th>Nama aset</th>
                    <th>Kategori</th>
                    <th>Lokasi</th>
                    <th>Kondisi</th>
                    <th>Harga beli</th>
                    <th>Biaya maintenance</th>
                    <th>Life-Cycle Cost</th>
                    <th>QR Code</th>
                    @if(in_array(auth()->user()->role, ['sarpras', 'manajemen']))<th>Aksi</th>@endif
                </tr>
            </thead>
            <tbody>
                @forelse($assets as $asset)
                    <tr>
                        <td><strong>{{ $asset->asset_code }}</strong></td>
                        <td>{{ $asset->name }}<small>{{ $asset->purchase_date ? 'Dibeli '.$asset->purchase_date->format('d M Y') : 'Tanggal pembelian belum diisi' }}</small></td>
                        <td>{{ $asset->category->name }}</td>
                        <td>{{ $asset->location->label }}</td>
                        <td><span class="badge {{ $asset->condition==='Baik'?'badge-green':($asset->condition==='Rusak'?'badge-red':'badge-amber') }}">{{ $asset->condition }}</span></td>
                        <td>Rp {{ number_format((float)$asset->purchase_price,0,',','.') }}</td>
                        <td>Rp {{ number_format($asset->total_maintenance_cost,0,',','.') }}</td>
                        <td><strong>Rp {{ number_format($asset->life_cycle_cost,0,',','.') }}</strong><small>{{ $asset->failure_count }} laporan tervalidasi</small></td>
                        <td><a class="btn btn-outline btn-sm" href="{{ route('asset-qr-codes.show', $asset) }}">Lihat / Cetak QR</a></td>
                        @if(in_array(auth()->user()->role, ['sarpras', 'manajemen']))
                            <td>
                                <div class="action-row">
                                    <a class="btn btn-outline btn-sm" href="{{ route('assets.edit', $asset) }}">Edit</a>
                                    <form method="POST" action="{{ route('assets.destroy', $asset) }}" onsubmit="return confirm('Hapus aset ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-danger-quiet btn-sm" type="submit">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr><td colspan="{{ in_array(auth()->user()->role, ['sarpras', 'manajemen']) ? 10 : 9 }}" class="empty-cell">Belum ada data aset. QR Code akan tersedia otomatis setelah aset ditambahkan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination-wrap">{{ $assets->links() }}</div>
</div>
@endsection
