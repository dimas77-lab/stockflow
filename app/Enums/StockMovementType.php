<?php

namespace App\Enums;

enum StockMovementType: string
{
    case In = 'in';
    case Reserve = 'reserve';
    case Release = 'release';
    case Fulfil = 'fulfil';
    case Adjustment = 'adjustment';
}
