<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pemeriksaan_kehamilan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_ibu_hamil')->constrained('ibu_hamil')->cascadeOnDelete();
            $table->date('tanggal_periksa');
            $table->unsignedTinyInteger('usia_kandungan');
            $table->decimal('berat_badan', 5, 2);
            $table->string('tekanan_darah', 10);
            $table->text('keluhan')->nullable();
            $table->foreignId('id_user')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index(['id_ibu_hamil', 'tanggal_periksa']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pemeriksaan_kehamilan');
    }
};
