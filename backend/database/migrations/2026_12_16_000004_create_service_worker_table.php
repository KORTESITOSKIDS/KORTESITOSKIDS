<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_worker', function (Blueprint $table) {
            $table->foreignUuid('service_id')->constrained('services')->cascadeOnDelete();
            $table->foreignUuid('worker_id')->index('service_worker_worker_idx')->constrained('workers')->cascadeOnDelete();
            $table->foreignUuid('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('updated_at');
            $table->primary(['service_id', 'worker_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_worker');
    }
};
