<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('submissions')
            ->where('serviceId', 'magang')
            ->whereIn('id', [
                'SH-MG-2026-001',
                'SH-MG-2026-002',
                'SH-MG-2026-003',
                'SH-MG-2026-004',
            ])
            ->delete();
    }

    public function down(): void
    {
        // Data contoh sengaja tidak dipulihkan.
    }
};
