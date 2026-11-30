<?php

namespace App\Enums;

enum UserRole: string
{
    case STUDENT = 'student';
    case LECTURER = 'lecturer';
    case ADMIN = 'admin';
}
