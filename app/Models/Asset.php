<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Attributes\Fillable;

#[Fillable([
    'code', 'name', 'asset_group', 'business_unit_id', 'acquisition_date',
    'acquisition_value', 'quantity', 'unit', 'condition', 'description', 'status',
    'capital_transaction_id', 'expense_transaction_id'
])]
class Asset extends Model
{
    public function businessUnit(): BelongsTo
    {
        return $this->belongsTo(BusinessUnit::class);
    }

    public function capitalTransaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class, 'capital_transaction_id');
    }

    public function expenseTransaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class, 'expense_transaction_id');
    }
}
