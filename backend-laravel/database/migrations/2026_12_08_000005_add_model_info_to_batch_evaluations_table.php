<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('batch_evaluations', function (Blueprint $table) {
            $table->foreignId('ser_model_id')
                ->nullable()
                ->after('id')
                ->constrained('ser_models')
                ->nullOnDelete();
            $table->string('model_name_snapshot')
                ->nullable()
                ->after('ser_model_id');
        });
    }

    public function down(): void
    {
        Schema::table('batch_evaluations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('ser_model_id');
            $table->dropColumn('model_name_snapshot');
        });
    }
};
