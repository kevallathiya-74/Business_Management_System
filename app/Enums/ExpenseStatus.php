<?php

namespace App\Enums;

enum ExpenseStatus: string
{
    case RECORDED = 'recorded';
    case CANCELLED = 'cancelled';
}
