<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recap_rows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('recap_batch_id')->constrained('recap_batches')->cascadeOnDelete();
            $table->string('nama')->nullable();
            $table->string('nip', 30)->nullable();
            $table->string('pangkat_golongan')->nullable();
            $table->string('jabatan')->nullable();
            $table->string('unit_kerja')->nullable();
            $table->string('nomor_sk')->nullable();
            $table->string('tmt')->nullable();
            $table->text('keterangan')->nullable();
            $table->string('source_file')->nullable();
            $table->string('status', 10)->default('ok'); // ok | warning | error | manual
            $table->text('warning')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recap_rows');
    }
};