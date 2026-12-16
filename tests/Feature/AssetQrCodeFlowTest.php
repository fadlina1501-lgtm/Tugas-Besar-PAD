<?php

use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\DamageReport;
use App\Models\Location;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

function makeQrTestAsset(): Asset
{
    $category = AssetCategory::create(['name' => 'Air Conditioner']);
    $location = Location::firstOrCreate([
        'building' => 'Gedung B Cacuk',
        'floor' => 2,
        'room' => 'KU2.02.01',
    ]);

    return Asset::create([
        'asset_code' => 'AC-QR-201-01',
        'name' => 'AC Ruang KU2.02.01',
        'condition' => 'Baik',
        'category_id' => $category->id,
        'location_id' => $location->id,
        'purchase_price' => 6500000,
    ]);
}

test('all authenticated roles can view and print asset QR codes', function () {
    $asset = makeQrTestAsset();

    foreach (['pengguna', 'sarpras', 'teknisi', 'manajemen'] as $role) {
        $user = User::factory()->create(['role' => $role]);

        $this->actingAs($user)
            ->get(route('asset-qr-codes.index'))
            ->assertOk()
            ->assertSee('QR Code setiap aset')
            ->assertSee($asset->asset_code)
            ->assertSee('api.qrserver.com')
            ->assertSee('%2Fscan-asset%2F'.$asset->id);

        $this->get(route('asset-qr-codes.show', $asset))
            ->assertOk()
            ->assertSee($asset->asset_code)
            ->assertSee('Cetak QR ini');
    }
});

test('a guest scanning an asset QR is sent to login', function () {
    $asset = makeQrTestAsset();

    $this->get(route('asset-qr-codes.enter', $asset))
        ->assertRedirect(route('login'));
});

test('a facility user is redirected to the report form for the scanned asset', function () {
    $asset = makeQrTestAsset();
    $user = User::factory()->create(['role' => 'pengguna']);

    $this->actingAs($user)
        ->get(route('asset-qr-codes.enter', $asset))
        ->assertRedirect(route('reports.create', ['qr_asset_id' => $asset->id]));

    $this->get(route('reports.create', ['qr_asset_id' => $asset->id]))
        ->assertOk()
        ->assertSee('ASET TERDETEKSI DARI QR CODE')
        ->assertSee($asset->asset_code)
        ->assertSee('KU2.02.01');
});

test('asset QR login destination is restored after facility user logs in', function () {
    $asset = makeQrTestAsset();
    $user = User::factory()->create([
        'role' => 'pengguna',
        'password' => Hash::make('qr-login-password'),
    ]);

    $this->get(route('asset-qr-codes.enter', $asset))
        ->assertRedirect(route('login'));

    $this->post(route('login.submit'), [
        'email' => $user->email,
        'password' => 'qr-login-password',
    ])->assertRedirect(route('asset-qr-codes.enter', $asset));

    $this->get(route('asset-qr-codes.enter', $asset))
        ->assertRedirect(route('reports.create', ['qr_asset_id' => $asset->id]));

    $this->get(route('reports.create', ['qr_asset_id' => $asset->id]))
        ->assertOk()
        ->assertSee($asset->asset_code);
});

test('a QR report is recorded against the exact scanned asset', function () {
    $asset = makeQrTestAsset();
    $user = User::factory()->create(['role' => 'pengguna']);

    $this->actingAs($user)
        ->post(route('reports.store'), [
            'category_id' => $asset->category_id,
            'asset_id' => $asset->id,
            'qr_asset_id' => $asset->id,
            'floor' => $asset->location->floor,
            'location_id' => $asset->location_id,
            'description' => 'AC mengeluarkan suara berisik dan tidak terasa dingin sejak pagi.',
        ])
        ->assertRedirect(route('reports.index'));

    $this->assertDatabaseHas('damage_reports', [
        'reporter_id' => $user->id,
        'asset_id' => $asset->id,
    ]);
});

test('scanning an asset QR as a non-facility role returns the user to dashboard', function () {
    $asset = makeQrTestAsset();
    $sarpras = User::factory()->create(['role' => 'sarpras']);

    $this->actingAs($sarpras)
        ->get(route('asset-qr-codes.enter', $asset))
        ->assertRedirect(route('dashboard'))
        ->assertSessionHas('info');
});

test('adding an asset immediately opens its generated QR code', function () {
    $category = AssetCategory::create(['name' => 'LCD Projector']);
    $location = Location::firstOrCreate([
        'building' => 'Gedung B Cacuk',
        'floor' => 1,
        'room' => 'KU2.01.05',
    ]);
    $sarpras = User::factory()->create(['role' => 'sarpras']);

    $response = $this->actingAs($sarpras)->post(route('assets.store'), [
        'asset_code' => 'LCD-QR-105-01',
        'name' => 'LCD Projector KU2.01.05',
        'condition' => 'Baik',
        'category_id' => $category->id,
        'floor' => 1,
        'location_id' => $location->id,
        'purchase_date' => '2026-12-16',
        'purchase_price' => 5500000,
    ]);

    $asset = Asset::where('asset_code', 'LCD-QR-105-01')->firstOrFail();
    $response->assertRedirect(route('asset-qr-codes.show', $asset));
});
