<?php

namespace App\Enums;

enum TeamMemberStatus: string
{
    case ACTIVE = 'ACTIVE';
    case LEFT = 'LEFT';
    case REMOVED = 'REMOVED';
}
