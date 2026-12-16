@extends('layouts.app')
@section('title', 'QR Code '.$qrAsset['asset']->asset_code)
@section('page-title', 'QR Code Aset')

@section('content')
@php($asset = $qrAsset['asset'])
<div class="page-intro screen-only">
    <div>
        <h2>QR Code aset {{ $asset->asset_code }}</h2>
        <p class="muted">Cetak QR ini dan tempelkan pada unit aset yang sesuai.</p>
    </div>
    <div class="asset-qr-page-actions">
        <a href="{{ route('asset-qr-codes.index') }}" class="btn btn-outline">Kembali</a>
        <button type="button" class="btn btn-primary" onclick="window.print()">Cetak QR ini</button>
    </div>
</div>

<div class="asset-qr-single-wrap">
    <article class="panel asset-qr-card asset-qr-single-card">
        <div class="asset-qr-card-heading">
            <div>
                <span class="asset-qr-building">CAMPUS FACILITY · GEDUNG B CACUK</span>
                <h3>{{ $asset->asset_code }}</h3>
                <p>{{ $asset->name }}</p>
            </div>
            <span class="asset-qr-tag">QR ASET</span>
        </div>
        <div class="asset-qr-image-wrap asset-qr-single-image">
            <img src="{{ $qrAsset['image_url'] }}" alt="QR Code aset {{ $asset->asset_code }}">
        </div>
        <div class="asset-qr-details">
            <div><span>Kategori</span><strong>{{ $asset->category->name === 'Air Conditioner' ? 'AC' : $asset->category->name }}</strong></div>
            <div><span>Lokasi</span><strong>{{ $asset->location->label }}</strong></div>
            <div><span>Kondisi</span><strong>{{ $asset->condition }}</strong></div>
        </div>
        <p class="asset-qr-scan-instruction">Pindai QR untuk melaporkan kerusakan aset ini.</p>
    </article>
</div>
@endsection
