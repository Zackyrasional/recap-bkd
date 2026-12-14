<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('recap_batches', function (Blueprint $table) {
            $table->json('columns')->nullable()->after('tanggal_ttd');
            $table->json('detected_columns')->nullable()->after('columns');
        });

        Schema::table('recap_rows', function (Blueprint $table) {
            $table->json('data')->nullable()->after('keterangan');
        });
    }

    public function down(): void
    {
        Schema::table('recap_batches', function (Blueprint $table) {
            $table->dropColumn(['columns', 'detected_columns']);
        });

        Schema::table('recap_rows', function (Blueprint $table) {
            $table->dropColumn('data');
        });
    }
};