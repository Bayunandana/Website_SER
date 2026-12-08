<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ser_model_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ser_model_id')
                ->constrained('ser_models')
                ->onDelete('cascade');
            $table->unsignedInteger('fold_number');
            $table->string('original_filename');
            $table->string('file_path');
            $table->unsignedBigInteger('file_size')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ser_model_files');
    }
};
