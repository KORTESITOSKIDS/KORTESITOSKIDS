<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE TABLE whatsapp_conversations (
                id UUID NOT NULL PRIMARY KEY,
                business_phone_number_id VARCHAR(32) NOT NULL,
                customer_bsuid VARCHAR(132),
                customer_wa_id VARCHAR(32),
                mode VARCHAR(16) NOT NULL DEFAULT 'automatic',
                mode_version INTEGER NOT NULL DEFAULT 1,
                mode_changed_at TIMESTAMP NOT NULL,
                last_control_event_at TIMESTAMP,
                created_at TIMESTAMP NOT NULL,
                updated_at TIMESTAMP NOT NULL,
                CONSTRAINT whatsapp_conversations_mode_check
                    CHECK (mode IN ('automatic', 'manual')),
                CONSTRAINT whatsapp_conversations_customer_identifier_check
                    CHECK (customer_bsuid IS NOT NULL OR customer_wa_id IS NOT NULL),
                CONSTRAINT whatsapp_conversations_business_bsuid_unique
                    UNIQUE (business_phone_number_id, customer_bsuid),
                CONSTRAINT whatsapp_conversations_business_wa_id_unique
                    UNIQUE (business_phone_number_id, customer_wa_id)
            )
            SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('whatsapp_conversations');
    }
};
