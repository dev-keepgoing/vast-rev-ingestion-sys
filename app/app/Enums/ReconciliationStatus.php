<?php

namespace App\Enums;

enum ReconciliationStatus: string
{
    case Matched = 'matched';
    case Discrepancy = 'discrepancy';
}
