<?php

namespace App\Enums;

enum WhatsAppMessageAuthor: string
{
    case Customer = 'customer';
    case Bot = 'bot';
    case Staff = 'staff';
}
