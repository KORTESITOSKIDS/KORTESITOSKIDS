<?php

namespace App\Enums;

enum WhatsAppReplyStatus: string
{
    case Pending = 'pending';
    case Sending = 'sending';
    case Sent = 'sent';
    case Discarded = 'discarded';
    case Failed = 'failed';
    case DeliveryUnknown = 'delivery_unknown';
}
