<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('single_predictions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ser_model_id')
                ->nullable()
                ->constrained('ser_models')
                ->nullOnDelete();
            $table->string('model_name_snapshot');
            $table->json('selected_folds');
            $table->string('mode');
            $table->string('audio_filename');
            $table->string('audio_path')->nullable();
            $table->string('predicted_emotion');
            $table->decimal('confidence', 5, 2);
            $table->json('probabilities');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('single_predictions');
    }
};
