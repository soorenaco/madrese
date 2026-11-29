<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * پایه تحصیلی زیر یک مقطع — مثلاً «پایه اول» زیر «ابتدایی».
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('grades', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('educational_level_id');
            $table->string('title', 100);
            $table->string('code', 60);
            $table->unsignedInteger('sort_order')->default(0);
            $table->enum('status', ['active', 'archived'])->default('active');
            $table->timestamps();

            $table->foreign('educational_level_id')
                ->references('id')
                ->on('educational_levels')
                ->onDelete('cascade');

            // کد پایه داخل یک مقطع یکتا است
            $table->unique(['educational_level_id', 'code']);
            $table->index(['educational_level_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('grades');
    }
};
