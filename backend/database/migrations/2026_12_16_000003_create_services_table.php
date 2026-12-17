<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('services', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('category_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->string('reference', 20)->unique();
            $table->string('name', 100);
            $table->string('slug', 120)->unique();
            $table->text('description')->nullable();
            $table->rawColumn('price', 'integer constraint services_price_positive check (price > 0)');
            $table->rawColumn('duration_min', 'smallint constraint services_duration_allowed check (duration_min in (30, 60, 90, 120))');
            $table->string('image_path')->nullable();
            $table->string('video_path')->nullable();
            $table->boolean('active')->default(true);
            $table->foreignUuid('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['category_id', 'active'], 'services_category_active_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('services');
    }
};
