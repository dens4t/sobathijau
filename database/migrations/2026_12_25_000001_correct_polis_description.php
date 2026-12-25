<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('services')
            ->where('id', 'lab-air')
            ->where('externalUrl', 'https://polis.pontianak.go.id/')
            ->where('externalNote', 'Permohonan pengujian sampel dilayani melalui portal Pengelolaan Limbah dan ... — POLIS (Peta Online Limbah dan Sampah) Kota Pontianak. Anda akan diarahkan ke polis.pontianak.go.id untuk mengisi formulir permohonan pengujian secara resmi.')
            ->update(['externalNote' => 'Permohonan pengujian sampel dilanjutkan melalui POLIS (Pontianak Laboratory Information System). Anda akan diarahkan ke polis.pontianak.go.id untuk mengisi formulir pengujian secara resmi.']);
    }

    public function down(): void
    {
        // Pertahankan koreksi nama layanan.
    }
};
