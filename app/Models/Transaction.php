<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Attributes\Fillable;

#[Fillable([
    'transaction_number', 'transaction_date', 'fiscal_year_id', 'business_unit_id',
    'transaction_category_id', 'type', 'amount', 'proof_number',
    'recipient_payer_name', 'description', 'note', 'creator_id', 'status'
])]
class Transaction extends Model
{
    public function fiscalYear(): BelongsTo
    {
        return $this->belongsTo(FiscalYear::class);
    }

    public function businessUnit(): BelongsTo
    {
        return $this->belongsTo(BusinessUnit::class);
    }

    public function transactionCategory(): BelongsTo
    {
        return $this->belongsTo(TransactionCategory::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creator_id');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(TransactionAttachment::class);
    }

    public function sourceCorrection(): HasOne
    {
        return $this->hasOne(CorrectionRelation::class, 'source_transaction_id');
    }

    public function reversingCorrection(): HasOne
    {
        return $this->hasOne(CorrectionRelation::class, 'reversing_transaction_id');
    }

    public function replacementCorrection(): HasOne
    {
        return $this->hasOne(CorrectionRelation::class, 'replacement_transaction_id');
    }
}
