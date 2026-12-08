<?php

namespace App\Models;

use App\Models\BatchEvaluationDetails;
use App\Models\SerModel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BatchEvaluation extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'selected_folds' => 'array',
    ];

    public function serModel(): BelongsTo
    {
        return $this->belongsTo(SerModel::class);
    }

    public function details(): HasMany
    {
        return $this->hasMany(BatchEvaluationDetails::class);
    }

    // Helper untuk memfilter langsung file yang salah prediksi
    public function wrongPredictions(): HasMany
    {
        return $this->hasMany(BatchEvaluationDetails::class)->where('is_correct', false);
    }
}
