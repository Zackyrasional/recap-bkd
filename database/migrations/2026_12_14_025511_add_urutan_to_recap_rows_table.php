<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('recap_rows', function (Blueprint $table) {
            $table->unsignedInteger('urutan')->default(0)->after('recap_batch_id');
            $table->index(['recap_batch_id', 'urutan']);
        });

        // Baris lama: pertahankan urutan upload (id naik = urutan awal)
        DB::table('recap_rows')->update(['urutan' => DB::raw('id')]);
    }

    public function down(): void
    {
        Schema::table('recap_rows', function (Blueprint $table) {
            $table->dropIndex(['recap_batch_id', 'urutan']);
            $table->dropColumn('urutan');
        });
    }
};