<?php

namespace App\Models\Finance;

class HotelTransfer extends \App\Models\HotelTransfer
{
    protected static function financeOnly(): bool
    {
        return true;
    }
}
