<?php

namespace App\Models\Finance;

class Airport extends \App\Models\Airport
{
    protected static function financeOnly(): bool
    {
        return true;
    }
}
