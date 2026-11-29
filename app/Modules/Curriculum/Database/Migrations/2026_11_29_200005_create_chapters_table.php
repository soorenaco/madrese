<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * فصل زیر یک درس — مثلاً «فصل اول: مجموعه‌ها» زیر درس ریاضی.
 * number برای ترتیب نمایش و یکتایی داخل درس استفاده می‌شود.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chapters', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('subject_id');
            $table->string('title', 150);
            $table->unsignedSmallInteger('number');
            $table->text('description')->nullable();
            $table->enum('status', ['active', 'archived'])->default('active');
            $table->timestamps();

            $table->foreign('subject_id')
                ->references('id')
                ->on('subjects')
                ->onDelete('cascade');

            // شماره فصل داخل یک درس یکتا است
            $table->unique(['subject_id', 'number']);
            $table->index(['subject_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chapters');
    }
};
