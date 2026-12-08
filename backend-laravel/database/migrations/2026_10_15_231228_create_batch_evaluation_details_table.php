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
        Schema::create('batch_evaluation_details', function (Blueprint $table) {
            $table->id();
            // Relasi ke tabel batch_evaluations (jika sesi dihapus, detail ikut terhapus)
            $table->foreignId('batch_evaluation_id')
                  ->constrained('batch_evaluations')
                  ->onDelete('cascade');

            $table->string('filename');
            $table->string('true_label');      // Label asli berdasarkan nama folder (misal: Happy, Angry)
            $table->string('predicted_label')->nullable(); // Label tebakan AI
            $table->boolean('is_correct')->nullable();     // True (Benar) / False (Salah)
            $table->decimal('confidence_score', 5, 2)->nullable(); // Skor keyakinan (%)
            $table->json('probabilities')->nullable();     // Distribusi probabilitas semua kelas emosi
            $table->text('error_message')->nullable();     // Log error jika file gagal diproses
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('batch_evaluation_details');
    }
};
