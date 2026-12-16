<?php

namespace App\Enums;

enum DispatchBatchStatus: string
{
    case Draft = 'draft';
    case Zoned = 'zoned';
    case Locked = 'locked';
    case InProgress = 'in_progress';
    case Completed = 'completed';
}
