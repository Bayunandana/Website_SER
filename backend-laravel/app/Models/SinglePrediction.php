<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SinglePrediction extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'selected_folds' => 'array',
        'probabilities' => 'array',
    ];

    public function serModel(): BelongsTo
    {
        return $this->belongsTo(SerModel::class);
    }
}
