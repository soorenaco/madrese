<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * مقطع تحصیلی (بالاترین سطح هیرارشی): ابتدایی، متوسطه اول، متوسطه دوم، هنرستان.
 * requires_field: برای مقاطعی که رشته دارند (متوسطه دوم / هنرستان) true است.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('educational_levels', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('title', 100);
            $table->string('code', 60)->unique();
            $table->boolean('requires_field')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->enum('status', ['active', 'archived'])->default('active');
            $table->timestamps();

            $table->index(['status', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('educational_levels');
    }
};
