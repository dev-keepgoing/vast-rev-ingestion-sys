<?php

namespace App\Enums;

enum ImportStatus: string
{
    case Imported = 'imported';
    case Updated = 'updated';
    case Skipped = 'skipped';
    case Failed = 'failed';
}
