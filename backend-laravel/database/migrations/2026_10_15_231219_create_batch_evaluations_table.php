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
        Schema::create('batch_evaluations', function (Blueprint $table) {
            $table->id();
            $table->integer('total_files')->default(0);
            $table->integer('correct_predictions')->default(0);
            $table->integer('incorrect_predictions')->default(0);
            $table->integer('failed_predictions')->default(0);
            $table->decimal('accuracy', 5, 2)->default(0.00); // Contoh: 98.50%
            $table->decimal('macro_precision', 5, 2)->default(0.00);
            $table->decimal('macro_recall', 5, 2)->default(0.00);
            $table->decimal('macro_f1', 5, 2)->default(0.00);
            $table->json('selected_folds'); // Menyimpan array fold, misal: [1, 2, 3]
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('batch_evaluations');
    }
};
