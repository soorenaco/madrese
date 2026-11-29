<?php

namespace App\Modules\Curriculum\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Modules\Curriculum\Models\Chapter;
use App\Modules\Curriculum\Models\EducationalLevel;
use App\Modules\Curriculum\Models\Field;
use App\Modules\Curriculum\Models\Grade;
use App\Modules\Curriculum\Models\Subject;
use App\Modules\Curriculum\Requests\ChapterRequest;
use App\Modules\Curriculum\Requests\EducationalLevelRequest;
use App\Modules\Curriculum\Requests\FieldRequest;
use App\Modules\Curriculum\Requests\GradeRequest;
use App\Modules\Curriculum\Requests\SubjectRequest;
use App\Modules\Curriculum\Services\CurriculumService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * پنل مدیریت ساختار آموزشی (Inertia).
 * - index: نمایش درختی مقطع → پایه → رشته → درس → فصل
 * - متدهای store/update/destroy برای هر موجودیت، فرم‌ها را به CurriculumService می‌سپارند.
 *
 * دسترسی:
 *  - مشاهده (index): هر کاربر واردشده (در route با role:admin,school_manager,teacher محدود می‌شود)
 *  - نوشتن (store/update/destroy): فقط ادمین پلتفرم (role:admin در route)
 */
class CurriculumController extends Controller
{
    public function __construct(
        protected CurriculumService $service,
    ) {}

    /** صفحه‌ی اصلی پنل ساختار آموزشی — نمایش درختی. */
    public function index(Request $request): Response
    {
        // بارگذاری کامل درخت با یک کوئری دسته‌ای به جای N+1
        $levels = EducationalLevel::query()
            ->with([
                'grades'      => fn ($q) => $q->orderBy('sort_order')->orderBy('title'),
                'fields'      => fn ($q) => $q->orderBy('sort_order')->orderBy('title'),
                'grades.subjects' => fn ($q) => $q->orderBy('sort_order')->orderBy('title'),
                'grades.subjects.chapters' => fn ($q) => $q->orderBy('number'),
            ])
            ->orderBy('sort_order')
            ->orderBy('title')
            ->get();

        // فیلدها برای select در فرم درس
        $fieldsByLevel = Field::query()
            ->orderBy('sort_order')
            ->get(['id', 'educational_level_id', 'title', 'code'])
            ->groupBy('educational_level_id');

        return Inertia::render('Curriculum/Index', [
            'levels'        => $levels,
            'fieldsByLevel' => $fieldsByLevel,
            'filters'       => $request->only(['q']),
        ]);
    }

    // ─── مقطع ───

    public function storeLevel(EducationalLevelRequest $request): RedirectResponse
    {
        return $this->tryCreate(fn () => $this->service->createLevel($request->validated()));
    }

    public function updateLevel(EducationalLevelRequest $request, EducationalLevel $level): RedirectResponse
    {
        return $this->tryUpdate(fn () => $this->service->updateLevel($level, $request->validated()));
    }

    public function destroyLevel(Request $request, EducationalLevel $level): RedirectResponse
    {
        return $this->tryDelete(fn () => $this->service->deleteLevel($level));
    }

    // ─── پایه ───

    public function storeGrade(GradeRequest $request): RedirectResponse
    {
        return $this->tryCreate(fn () => $this->service->createGrade($request->validated()));
    }

    public function updateGrade(GradeRequest $request, Grade $grade): RedirectResponse
    {
        return $this->tryUpdate(fn () => $this->service->updateGrade($grade, $request->validated()));
    }

    public function destroyGrade(Request $request, Grade $grade): RedirectResponse
    {
        return $this->tryDelete(fn () => $this->service->deleteGrade($grade));
    }

    // ─── رشته ───

    public function storeField(FieldRequest $request): RedirectResponse
    {
        return $this->tryCreate(fn () => $this->service->createField($request->validated()));
    }

    public function updateField(FieldRequest $request, Field $field): RedirectResponse
    {
        return $this->tryUpdate(fn () => $this->service->updateField($field, $request->validated()));
    }

    public function destroyField(Request $request, Field $field): RedirectResponse
    {
        return $this->tryDelete(fn () => $this->service->deleteField($field));
    }

    // ─── درس ───

    public function storeSubject(SubjectRequest $request): RedirectResponse
    {
        return $this->tryCreate(fn () => $this->service->createSubject($request->validated()));
    }

    public function updateSubject(SubjectRequest $request, Subject $subject): RedirectResponse
    {
        return $this->tryUpdate(fn () => $this->service->updateSubject($subject, $request->validated()));
    }

    public function destroySubject(Request $request, Subject $subject): RedirectResponse
    {
        return $this->tryDelete(fn () => $this->service->deleteSubject($subject));
    }

    // ─── فصل ───

    public function storeChapter(ChapterRequest $request): RedirectResponse
    {
        return $this->tryCreate(fn () => $this->service->createChapter($request->validated()));
    }

    public function updateChapter(ChapterRequest $request, Chapter $chapter): RedirectResponse
    {
        return $this->tryUpdate(fn () => $this->service->updateChapter($chapter, $request->validated()));
    }

    public function destroyChapter(Request $request, Chapter $chapter): RedirectResponse
    {
        return $this->tryDelete(fn () => $this->service->deleteChapter($chapter));
    }

    // ─── Helpers ───

    protected function tryCreate(callable $fn): RedirectResponse
    {
        try {
            $fn();
            return redirect()
                ->route('panel.curriculum.index')
                ->with('success', 'با موفقیت ثبت شد.');
        } catch (ValidationException $e) {
            return redirect()
                ->route('panel.curriculum.index')
                ->withErrors($e->errors())
                ->withInput();
        }
    }

    protected function tryUpdate(callable $fn): RedirectResponse
    {
        try {
            $fn();
            return redirect()
                ->route('panel.curriculum.index')
                ->with('success', 'تغییرات با موفقیت ذخیره شد.');
        } catch (ValidationException $e) {
            return redirect()
                ->route('panel.curriculum.index')
                ->withErrors($e->errors())
                ->withInput();
        }
    }

    protected function tryDelete(callable $fn): RedirectResponse
    {
        try {
            $fn();
            return redirect()
                ->route('panel.curriculum.index')
                ->with('success', 'با موفقیت حذف شد.');
        } catch (ValidationException $e) {
            return redirect()
                ->route('panel.curriculum.index')
                ->withErrors($e->errors());
        }
    }
}
