<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Attributes\Fillable;

#[Fillable(['year', 'status', 'reopened_reason', 'closed_at'])]
class FiscalYear extends Model
{
    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function balanceEntries(): HasMany
    {
        return $this->hasMany(BalanceEntry::class);
    }
}
