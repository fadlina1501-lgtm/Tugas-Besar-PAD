<?php

use App\Models\Location;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

test('a guest scanning a room QR is sent to login first', function () {
    $location = Location::query()->where('floor', 1)->firstOrFail();

    $this->get(route('room-qr-codes.enter', $location))
        ->assertRedirect(route('login'));
});

test('a logged in facility user is sent to the report form for the scanned room', function () {
    $location = Location::query()->where('floor', 2)->firstOrFail();
    $user = User::factory()->create(['role' => 'pengguna']);

    $this->actingAs($user)
        ->get(route('room-qr-codes.enter', $location))
        ->assertRedirect(route('reports.create', ['qr_location_id' => $location->id]));
});

test('sarpras can open the printable room QR code page', function () {
    $user = User::factory()->create(['role' => 'sarpras']);

    $this->actingAs($user)
        ->get(route('room-qr-codes.index'))
        ->assertOk()
        ->assertSee('QR Code setiap ruangan')
        ->assertSee('KU2.01.01')
        ->assertSee('api.qrserver.com');
});


test('a QR scan destination is restored after a facility user logs in', function () {
    $location = Location::query()->where('floor', 3)->firstOrFail();
    $user = User::factory()->create([
        'role' => 'pengguna',
        'password' => Hash::make('qr-login-password'),
    ]);

    $this->get(route('room-qr-codes.enter', $location))
        ->assertRedirect(route('login'));

    $this->post(route('login.submit'), [
        'email' => $user->email,
        'password' => 'qr-login-password',
    ])->assertRedirect(route('room-qr-codes.enter', $location));

    $this->get(route('room-qr-codes.enter', $location))
        ->assertRedirect(route('reports.create', ['qr_location_id' => $location->id]));

    $this->get(route('reports.create', ['qr_location_id' => $location->id]))
        ->assertOk()
        ->assertSee('Lokasi berhasil dideteksi dari QR Code')
        ->assertSee($location->room);
});
