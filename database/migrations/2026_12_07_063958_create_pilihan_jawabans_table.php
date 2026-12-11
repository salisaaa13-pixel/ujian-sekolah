
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pilihan_jawabans', function (Blueprint $table) {
            $table->id();

            $table->foreignId('soal_id')
                ->constrained('soals')
                ->cascadeOnDelete();

            $table->string('label', 5);
            $table->text('isi_jawaban');
            $table->boolean('is_benar')->default(false);
            $table->unsignedInteger('urutan')->default(1);

            $table->timestamps();

            $table->unique(['soal_id', 'label']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pilihan_jawabans');
    }
};
