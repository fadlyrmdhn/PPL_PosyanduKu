<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('pemantauan_perkembangan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_balita')->constrained('balita')->cascadeOnDelete();
            $table->date('tanggal_kunjungan');
            $table->unsignedSmallInteger('usia_bulan');
            $table->enum('motorik', ['sesuai', 'meragukan', 'perlu_rujukan']);
            $table->enum('bahasa', ['sesuai', 'meragukan', 'perlu_rujukan']);
            $table->enum('sosial', ['sesuai', 'meragukan', 'perlu_rujukan']);
            $table->string('interpretasi');
            $table->text('catatan')->nullable();
            $table->foreignId('id_user')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pemantauan_perkembangan');
    }
};

