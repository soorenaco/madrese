<?php

use App\Modules\Curriculum\Controllers\Web\CurriculumController;
use Illuminate\Support\Facades\Route;

/*
 * روابط Web (Inertia) ماژول ساختار آموزشی.
 * middleware web + auth در AppServiceProvider اعمال می‌شود.
 *
 * دسترسی:
 *  - مشاهده (GET /curriculum): ادمین، مدیر مدرسه، معلم
 *  - نوشتن (store/update/destroy): فقط ادمین پلتفرم
 */

Route::middleware(['web', 'auth'])->group(function () {

    // صفحه‌ی پنل ساختار آموزشی (درخت مقطع/پایه/رشته/درس/فصل)
    Route::get('/curriculum', [CurriculumController::class, 'index'])
        ->middleware('role:admin,school_manager,teacher')
        ->name('panel.curriculum.index');

    // ─── نوشتن (فقط ادمین) ───
    Route::middleware('role:admin')->group(function () {
        // مقطع
        Route::post('/curriculum/levels', [CurriculumController::class, 'storeLevel'])->name('panel.curriculum.levels.store');
        Route::put('/curriculum/levels/{level}', [CurriculumController::class, 'updateLevel'])->name('panel.curriculum.levels.update')->whereUuid('level');
        Route::delete('/curriculum/levels/{level}', [CurriculumController::class, 'destroyLevel'])->name('panel.curriculum.levels.destroy')->whereUuid('level');

        // پایه
        Route::post('/curriculum/grades', [CurriculumController::class, 'storeGrade'])->name('panel.curriculum.grades.store');
        Route::put('/curriculum/grades/{grade}', [CurriculumController::class, 'updateGrade'])->name('panel.curriculum.grades.update')->whereUuid('grade');
        Route::delete('/curriculum/grades/{grade}', [CurriculumController::class, 'destroyGrade'])->name('panel.curriculum.grades.destroy')->whereUuid('grade');

        // رشته
        Route::post('/curriculum/fields', [CurriculumController::class, 'storeField'])->name('panel.curriculum.fields.store');
        Route::put('/curriculum/fields/{field}', [CurriculumController::class, 'updateField'])->name('panel.curriculum.fields.update')->whereUuid('field');
        Route::delete('/curriculum/fields/{field}', [CurriculumController::class, 'destroyField'])->name('panel.curriculum.fields.destroy')->whereUuid('field');

        // درس
        Route::post('/curriculum/subjects', [CurriculumController::class, 'storeSubject'])->name('panel.curriculum.subjects.store');
        Route::put('/curriculum/subjects/{subject}', [CurriculumController::class, 'updateSubject'])->name('panel.curriculum.subjects.update')->whereUuid('subject');
        Route::delete('/curriculum/subjects/{subject}', [CurriculumController::class, 'destroySubject'])->name('panel.curriculum.subjects.destroy')->whereUuid('subject');

        // فصل
        Route::post('/curriculum/chapters', [CurriculumController::class, 'storeChapter'])->name('panel.curriculum.chapters.store');
        Route::put('/curriculum/chapters/{chapter}', [CurriculumController::class, 'updateChapter'])->name('panel.curriculum.chapters.update')->whereUuid('chapter');
        Route::delete('/curriculum/chapters/{chapter}', [CurriculumController::class, 'destroyChapter'])->name('panel.curriculum.chapters.destroy')->whereUuid('chapter');
    });
});
