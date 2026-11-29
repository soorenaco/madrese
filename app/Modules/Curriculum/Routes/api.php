<?php

use App\Modules\Curriculum\Controllers\Api\ChapterController;
use App\Modules\Curriculum\Controllers\Api\EducationalLevelController;
use App\Modules\Curriculum\Controllers\Api\FieldController;
use App\Modules\Curriculum\Controllers\Api\GradeController;
use App\Modules\Curriculum\Controllers\Api\SubjectController;
use Illuminate\Support\Facades\Route;

/*
 * روابط API ماژول ساختار آموزشی.
 * پیشوند api/v1 و middleware auth:sanctum در AppServiceProvider اعمال می‌شود.
 *
 * دسترسی:
 *  - مشاهده (index/show): هر کاربر واردشده
 *  - نوشتن (store/update/destroy): فقط ادمین پلتفرم
 */

Route::middleware(['auth:sanctum', 'throttle:api'])->group(function () {

    Route::prefix('curriculum')->group(function () {

        // ─── مقطع ───
        Route::get('/levels', [EducationalLevelController::class, 'index'])->name('api.curriculum.levels.index');
        Route::get('/levels/{level}', [EducationalLevelController::class, 'show'])->name('api.curriculum.levels.show')->whereUuid('level');

        // ─── پایه ───
        Route::get('/grades', [GradeController::class, 'index'])->name('api.curriculum.grades.index');
        Route::get('/grades/{grade}', [GradeController::class, 'show'])->name('api.curriculum.grades.show')->whereUuid('grade');

        // ─── رشته ───
        Route::get('/fields', [FieldController::class, 'index'])->name('api.curriculum.fields.index');
        Route::get('/fields/{field}', [FieldController::class, 'show'])->name('api.curriculum.fields.show')->whereUuid('field');

        // ─── درس ───
        Route::get('/subjects', [SubjectController::class, 'index'])->name('api.curriculum.subjects.index');
        Route::get('/subjects/{subject}', [SubjectController::class, 'show'])->name('api.curriculum.subjects.show')->whereUuid('subject');

        // ─── فصل ───
        Route::get('/chapters', [ChapterController::class, 'index'])->name('api.curriculum.chapters.index');
        Route::get('/chapters/{chapter}', [ChapterController::class, 'show'])->name('api.curriculum.chapters.show')->whereUuid('chapter');

        // ─── نوشتن (فقط ادمین) ───
        Route::middleware('role:admin')->group(function () {
            // مقطع
            Route::post('/levels', [EducationalLevelController::class, 'store'])->name('api.curriculum.levels.store');
            Route::put('/levels/{level}', [EducationalLevelController::class, 'update'])->name('api.curriculum.levels.update')->whereUuid('level');
            Route::delete('/levels/{level}', [EducationalLevelController::class, 'destroy'])->name('api.curriculum.levels.destroy')->whereUuid('level');

            // پایه
            Route::post('/grades', [GradeController::class, 'store'])->name('api.curriculum.grades.store');
            Route::put('/grades/{grade}', [GradeController::class, 'update'])->name('api.curriculum.grades.update')->whereUuid('grade');
            Route::delete('/grades/{grade}', [GradeController::class, 'destroy'])->name('api.curriculum.grades.destroy')->whereUuid('grade');

            // رشته
            Route::post('/fields', [FieldController::class, 'store'])->name('api.curriculum.fields.store');
            Route::put('/fields/{field}', [FieldController::class, 'update'])->name('api.curriculum.fields.update')->whereUuid('field');
            Route::delete('/fields/{field}', [FieldController::class, 'destroy'])->name('api.curriculum.fields.destroy')->whereUuid('field');

            // درس
            Route::post('/subjects', [SubjectController::class, 'store'])->name('api.curriculum.subjects.store');
            Route::put('/subjects/{subject}', [SubjectController::class, 'update'])->name('api.curriculum.subjects.update')->whereUuid('subject');
            Route::delete('/subjects/{subject}', [SubjectController::class, 'destroy'])->name('api.curriculum.subjects.destroy')->whereUuid('subject');

            // فصل
            Route::post('/chapters', [ChapterController::class, 'store'])->name('api.curriculum.chapters.store');
            Route::put('/chapters/{chapter}', [ChapterController::class, 'update'])->name('api.curriculum.chapters.update')->whereUuid('chapter');
            Route::delete('/chapters/{chapter}', [ChapterController::class, 'destroy'])->name('api.curriculum.chapters.destroy')->whereUuid('chapter');
        });
    });
});
