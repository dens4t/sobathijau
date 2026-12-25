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
            ->where('externalNote', 'like', '%Peta Online Limbah dan Sampah%')
            ->update(['externalNote' => 'Permohonan pengujian sampel dilanjutkan melalui POLIS (Pontianak Laboratory Information System). Anda akan diarahkan ke polis.pontianak.go.id untuk mengisi formulir pengujian secara resmi.']);
    }

    public function down(): void
    {
        // Pertahankan koreksi nama layanan.
    }
};
