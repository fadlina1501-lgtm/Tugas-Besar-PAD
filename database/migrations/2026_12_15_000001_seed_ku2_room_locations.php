<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();
        $rooms = [];

        for ($floor = 1; $floor <= 3; $floor++) {
            for ($roomNumber = 1; $roomNumber <= 13; $roomNumber++) {
                $rooms[] = [
                    'building' => 'Gedung B Cacuk',
                    'floor' => $floor,
                    'room' => sprintf('KU2.%02d.%02d', $floor, $roomNumber),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        DB::table('locations')->insertOrIgnore($rooms);
    }

    public function down(): void
    {
        // Jangan hapus data lokasi secara otomatis karena mungkin sudah dipakai aset.
    }
};
