<?php

namespace App\Models;

use App\Models\BatchEvaluation;
use App\Models\SerModelFile;
use App\Models\SinglePrediction;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SerModel extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'class_labels' => 'array',
        'is_active' => 'boolean',
    ];

    public function files(): HasMany
    {
        return $this->hasMany(SerModelFile::class)->orderBy('fold_number');
    }

    public function singlePredictions(): HasMany
    {
        return $this->hasMany(SinglePrediction::class);
    }

    public function batchEvaluations(): HasMany
    {
        return $this->hasMany(BatchEvaluation::class);
    }
}
