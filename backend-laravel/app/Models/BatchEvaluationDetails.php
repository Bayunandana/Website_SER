<?php

namespace App\Models;

use App\Models\BatchEvaluation;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BatchEvaluationDetails extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'probabilities' => 'array',
        'is_correct' => 'boolean',
    ];

    public function batchEvaluation(): BelongsTo
    {
        return $this->belongsTo(BatchEvaluation::class);
    }
}
