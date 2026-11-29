<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * درس زیر یک پایه (و در صورت نیاز، یک رشته).
 *
 * field_id قابل null است:
 *  - اگر پایه به مقطعی با requires_field=false تعلق دارد، field_id همیشه null است.
 *  - اگر requires_field=true باشد، service layer اجبار می‌کند field_id مقدار داشته باشد.
 *
 * یکتایی (grade_id, field_id, code):
 *  - وقتی field_id مقدار دارد، این unique در سطح DB آن را تضمین می‌کند.
 *  - در SQLite و MySQL، چند رکورد با field_id=NULL با هم تداخل نمی‌کنند
 *    (NULL != NULL)، بنابراین یکتایی حالت null در CurriculumService چک می‌شود.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subjects', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('grade_id');
            $table->uuid('field_id')->nullable();
            $table->string('title', 100);
            $table->string('code', 60);
            $table->unsignedInteger('sort_order')->default(0);
            $table->enum('status', ['active', 'archived'])->default('active');
            $table->timestamps();

            $table->foreign('grade_id')
                ->references('id')
                ->on('grades')
                ->onDelete('cascade');

            $table->foreign('field_id')
                ->references('id')
                ->on('fields')
                ->onDelete('cascade');

            // کد درس داخل (پایه + رشته اختیاری) یکتا است.
            // توجه: در حالت field_id=NULL اینتگرity در service چک می‌شود (NULL != NULL).
            $table->unique(['grade_id', 'field_id', 'code']);
            $table->index(['grade_id', 'status']);
            $table->index(['field_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subjects');
    }
};
