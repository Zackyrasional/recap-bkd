<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recap_templates', function (Blueprint $table) {
            $table->id();
            $table->string('nama_template')->unique();
            $table->string('judul_default')->nullable();
            $table->json('columns');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recap_templates');
    }
};