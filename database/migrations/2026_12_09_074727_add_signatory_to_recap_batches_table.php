<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('recap_batches', function (Blueprint $table) {
            $table->string('ttd_tempat')->nullable()->after('detected_columns');
            $table->string('ttd_jabatan')->nullable()->after('ttd_tempat');
            $table->string('ttd_nama')->nullable()->after('ttd_jabatan');
            $table->string('ttd_pangkat')->nullable()->after('ttd_nama');
            $table->string('ttd_nip', 30)->nullable()->after('ttd_pangkat');
        });
    }

    public function down(): void
    {
        Schema::table('recap_batches', function (Blueprint $table) {
            $table->dropColumn(['ttd_tempat', 'ttd_jabatan', 'ttd_nama', 'ttd_pangkat', 'ttd_nip']);
        });
    }
};