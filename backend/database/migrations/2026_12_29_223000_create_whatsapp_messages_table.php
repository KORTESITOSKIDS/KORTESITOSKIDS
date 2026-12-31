<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('whatsapp_messages', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('conversation_id')->constrained('whatsapp_conversations')->restrictOnDelete();
            $table->uuid('reply_to_message_id')->nullable();
            $table->enum('author_type', ['customer', 'bot', 'staff']);
            $table->string('meta_message_id', 255)->nullable()->unique();
            $table->text('body')->nullable();
            $table->integer('mode_version')->nullable();
            $table->enum('reply_status', ['pending', 'sending', 'sent', 'discarded', 'failed', 'delivery_unknown'])->nullable();
            $table->timestamp('send_started_at')->nullable();
            $table->timestamp('meta_occurred_at')->nullable();
            $table->timestamp('created_at');
            $table->timestamp('updated_at');
            $table->index('conversation_id');
            $table->index(['conversation_id', 'created_at']);
        });

        Schema::table('whatsapp_messages', function (Blueprint $table): void {
            $table->foreign('reply_to_message_id')->references('id')->on('whatsapp_messages')->restrictOnDelete();
        });

        DB::statement(<<<'SQL'
            CREATE UNIQUE INDEX whatsapp_messages_bot_reply_unique
            ON whatsapp_messages (reply_to_message_id)
            WHERE author_type = 'bot' AND reply_to_message_id IS NOT NULL
            SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('whatsapp_messages');
    }
};
