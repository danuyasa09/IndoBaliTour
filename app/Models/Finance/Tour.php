<?php

namespace App\Models\Finance;

class Tour extends \App\Models\Tour
{
    protected static function financeOnly(): bool
    {
        return true;
    }
}
