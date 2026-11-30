<?php

namespace App\Enums;

enum TeamStatus: string
{
    case OPEN = 'OPEN';
    case FULL = 'FULL';
    case CLOSED = 'CLOSED';
    case COMPLETED = 'COMPLETED';
}
