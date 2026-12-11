
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jawaban_siswas', function (Blueprint $table) {
            $table->id();

            $table->foreignId('hasil_ujian_id')
                ->constrained('hasil_ujians')
                ->cascadeOnDelete();

            $table->foreignId('soal_id')
                ->constrained('soals')
                ->cascadeOnDelete();

            $table->foreignId('pilihan_jawaban_id')
                ->nullable()
                ->constrained('pilihan_jawabans')
                ->nullOnDelete();

            $table->text('jawaban_teks')->nullable();
            $table->boolean('is_benar')->nullable();
            $table->decimal('skor', 5, 2)->default(0);

            $table->timestamps();

            $table->unique(['hasil_ujian_id', 'soal_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jawaban_siswas');
    }
};
