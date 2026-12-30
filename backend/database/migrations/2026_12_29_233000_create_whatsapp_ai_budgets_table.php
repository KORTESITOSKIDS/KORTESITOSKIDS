<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('whatsapp_ai_budgets', function (Blueprint $table): void {
            $table->date('month_start')->primary();
            $table->rawColumn('spent_microusd', 'bigint not null default 0 check (spent_microusd >= 0)');
            $table->rawColumn('reserved_microusd', 'bigint not null default 0 check (reserved_microusd >= 0)');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('whatsapp_ai_budgets');
    }
};
