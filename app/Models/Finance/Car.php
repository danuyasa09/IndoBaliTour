<?php

namespace App\Models\Finance;

class Car extends \App\Models\Car
{
    public function __construct(array $attributes = [])
    {
        $this->mergeFillable(['price']);
        $this->mergeCasts(['price' => 'decimal:2']);

        parent::__construct($attributes);
    }

    protected static function financeOnly(): bool
    {
        return true;
    }
}
