<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('laporan_bulanan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_unit')->constrained('unit_posyandu', 'id') ->restrictOnDelete();
            $table->unsignedTinyInteger('bulan');
            $table->unsignedSmallInteger('tahun');
            $table->unsignedInteger('jumlah_balita_hadir');
            $table->unsignedInteger('jumlah_balita_ditimbang');
            $table->text('catatan')->nullable();
            $table->foreignId('id_user')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->unique(['id_unit', 'bulan', 'tahun'],'laporan_bulanan_unit_bulan_tahun_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('laporan_bulanan');
    }
};
