<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

trait SeparatesFinancePrograms
{
    protected static function bootSeparatesFinancePrograms(): void
    {
        static::addGlobalScope('program_source', function (Builder $query) {
            // Finance can use both the website catalog and its own manual programs.
            // Website models must never expose finance-owned programs.
            if (!static::financeOnly()) {
                $query->where($query->getModel()->qualifyColumn('is_finance'), false);
            }
        });

        static::creating(function (Model $program) {
            // The model, not browser input, determines which system owns the program.
            $program->is_finance = static::financeOnly();
        });
    }

    protected static function financeOnly(): bool
    {
        return false;
    }
}
