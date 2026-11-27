<?php

namespace App\Models\Finance;

class Funactivity extends \App\Models\Funactivity
{
    protected static function financeOnly(): bool
    {
        return true;
    }
}
