<?php

namespace App\Models;

use App\Models\BatchEvaluationDetails;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BatchEvaluation extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'selected_folds' => 'array',
    ];

    public function details(): HasMany
    {
        return $this->hasMany(BatchEvaluationDetails::class);
    }

    // Helper untuk memfilter langsung file yang salah prediksi
    public function wrongPredictions()
    {
        return $this->hasMany(BatchEvaluationDetails::class)->where('is_correct', false);
    }
}
