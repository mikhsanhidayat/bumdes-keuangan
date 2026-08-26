<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Attributes\Fillable;

#[Fillable(['source_transaction_id', 'reversing_transaction_id', 'replacement_transaction_id', 'reason'])]
class CorrectionRelation extends Model
{
    public function sourceTransaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class, 'source_transaction_id');
    }

    public function reversingTransaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class, 'reversing_transaction_id');
    }

    public function replacementTransaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class, 'replacement_transaction_id');
    }
}
