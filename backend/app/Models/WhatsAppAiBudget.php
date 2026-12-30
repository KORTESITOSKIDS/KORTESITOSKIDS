<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WhatsAppAiBudget extends Model
{
    protected $table = 'whatsapp_ai_budgets';

    protected $primaryKey = 'month_start';

    protected $keyType = 'string';

    public $incrementing = false;

    public $timestamps = false;
}
