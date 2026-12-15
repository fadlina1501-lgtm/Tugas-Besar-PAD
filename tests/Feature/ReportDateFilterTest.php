<?php

use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\DamageReport;
use App\Models\Location;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->sarpras = User::factory()->create(['role' => 'sarpras']);
    $this->reporter = User::factory()->create(['role' => 'pengguna']);
    $this->otherReporter = User::factory()->create(['role' => 'pengguna']);

    $category = AssetCategory::create(['name' => 'Peralatan']);
    $location = Location::create([
        'building' => 'Gedung B Cacuk',
        'floor' => 1,
        'room' => 'B102',
    ]);

    $this->asset = Asset::create([
        'asset_code' => 'AC-B102-01',
        'name' => 'AC Ruang B102',
        'condition' => 'Baik',
        'category_id' => $category->id,
        'location_id' => $location->id,
    ]);
});

it('filters reports for one selected day and includes the whole day', function () {
    foreach ([
        ['DR-BEFORE', '2026-12-08 23:59:59'],
        ['DR-START', '2026-12-09 00:00:00'],
        ['DR-END', '2026-12-09 23:59:59'],
        ['DR-AFTER', '2026-12-10 00:00:00'],
    ] as [$number, $reportedAt]) {
        DamageReport::create([
            'report_number' => $number,
            'reporter_id' => $this->reporter->id,
            'asset_id' => $this->asset->id,
            'description' => 'Laporan pengujian filter tanggal.',
            'reported_at' => $reportedAt,
            'status' => 'Submitted',
        ]);
    }

    $this->actingAs($this->sarpras)
        ->get(route('reports.index', [
            'start_date' => '2026-12-09',
            'end_date' => '2026-12-09',
        ]))
        ->assertOk()
        ->assertSee('DR-START')
        ->assertSee('DR-END')
        ->assertDontSee('DR-BEFORE')
        ->assertDontSee('DR-AFTER');
});

it('keeps the facility user limited to their own reports when filtering', function () {
    foreach ([
        ['DR-OWN', $this->reporter->id],
        ['DR-OTHER', $this->otherReporter->id],
    ] as [$number, $reporterId]) {
        DamageReport::create([
            'report_number' => $number,
            'reporter_id' => $reporterId,
            'asset_id' => $this->asset->id,
            'description' => 'Laporan pengujian hak akses.',
            'reported_at' => '2026-12-09 12:00:00',
            'status' => 'Submitted',
        ]);
    }

    $this->actingAs($this->reporter)
        ->get(route('reports.index', [
            'start_date' => '2026-12-09',
            'end_date' => '2026-12-09',
        ]))
        ->assertOk()
        ->assertSee('DR-OWN')
        ->assertDontSee('DR-OTHER');
});

it('rejects a date range where the end date is earlier than the start date', function () {
    $this->actingAs($this->sarpras)
        ->get(route('reports.index', [
            'start_date' => '2026-12-10',
            'end_date' => '2026-12-09',
        ]))
        ->assertRedirect()
        ->assertSessionHasErrors('end_date');
});

it('requires both dates when only one side of the range is provided', function () {
    $this->actingAs($this->sarpras)
        ->get(route('reports.index', ['start_date' => '2026-12-09']))
        ->assertRedirect()
        ->assertSessionHasErrors('end_date');
});
