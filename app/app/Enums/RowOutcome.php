<?php

namespace App\Enums;

enum RowOutcome: string
{
    case Imported = 'imported';
    case Updated  = 'updated';
    case Skipped  = 'skipped';
}
