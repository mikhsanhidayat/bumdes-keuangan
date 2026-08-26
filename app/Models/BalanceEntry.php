<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Attributes\Fillable;

#[Fillable([
    'fiscal_year_id', 'as_of_date', 'inventory_value', 'other_non_cash_assets_value',
    'liabilities_value', 'initial_capital_value', 'additional_capital_value', 'retained_earnings_value'
])]
class BalanceEntry extends Model
{
    public function fiscalYear(): BelongsTo
    {
        return $this->belongsTo(FiscalYear::class);
    }
}
