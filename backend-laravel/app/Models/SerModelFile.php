<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SerModelFile extends Model
{
    protected $guarded = ['id'];

    public function serModel(): BelongsTo
    {
        return $this->belongsTo(SerModel::class);
    }
}
