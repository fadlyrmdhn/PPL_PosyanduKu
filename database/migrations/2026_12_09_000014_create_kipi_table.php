<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kipi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_balita')->constrained('balita')->cascadeOnDelete();
            $table->foreignId('id_imunisasi')->constrained('imunisasi')->restrictOnDelete();
            $table->string('jenis_reaksi', 150);
            $table->enum('tingkat_keparahan', ['ringan', 'sedang', 'berat']);
            $table->date('tanggal_kejadian');
            $table->text('tindak_lanjut');
            $table->foreignId('id_user')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kipi');
    }
};
