<?php

namespace App\Enums;

enum Role: string
{
    case Admin = 'admin';
    case Worker = 'worker';
    case Client = 'client';
}
