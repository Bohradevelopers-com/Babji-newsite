<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('categories')
            ->whereRaw('UPPER(TRIM(name)) in (?, ?, ?)', ['ZZ S', 'ZZS', 'TEST'])
            ->update(['is_active' => false, 'updated_at' => now()]);
    }

    public function down(): void
    {
        // Intentionally empty — junk categories stay inactive.
    }
};
