<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('artikel_edukasi', function (Blueprint $table) {
            $table->id();
            // Pembuat artikel. Dikosongkan (bukan dihapus) bila akunnya dihapus agar artikel tetap ada.
            $table->foreignId('id_user')->nullable()->constrained('users')->nullOnDelete();
            $table->string('judul', 150);
            $table->string('kategori', 40);
            $table->string('ringkasan', 255)->nullable();
            $table->text('isi');
            $table->enum('status', ['draft', 'dipublikasikan'])->default('draft');
            $table->dateTime('tanggal_publikasi')->nullable();
            $table->unsignedInteger('jumlah_dibaca')->default(0);
            $table->timestamps();

            $table->index(['status', 'tanggal_publikasi']);
            $table->index('kategori');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('artikel_edukasi');
    }
};
