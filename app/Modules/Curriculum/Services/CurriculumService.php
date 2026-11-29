<?php

namespace App\Modules\Curriculum\Services;

use App\Modules\Curriculum\Models\Chapter;
use App\Modules\Curriculum\Models\EducationalLevel;
use App\Modules\Curriculum\Models\Field;
use App\Modules\Curriculum\Models\Grade;
use App\Modules\Curriculum\Models\Subject;
use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * منطق تجاری ماژول ساختار آموزشی:
 *  - CRUD مقطع / پایه / رشته / درس / فصل
 *  - اعمال قانون requires_field: اگر مقطعِ پایه نیازمند رشته باشد، درس باید رشته داشته باشد
 *    و برعکس.
 *  - همخوانی رشته با مقطعِ پایه (رشته باید به همان مقطع پایه تعلق داشته باشد).
 *  - یکتایی (grade_id, field_id, code) در حالت field_id=NULL که در سطح DB تضمین نمی‌شود.
 *  - جلوگیری از حذف موجودیت دارای فرزند (حذف باید از پایین به بالا انجام شود).
 */
class CurriculumService
{
    // ════════════════════════════════════════════════════════════
    //  Educational Levels (مقطع)
    // ════════════════════════════════════════════════════════════

    public function listLevels(array $filters = []): Collection
    {
        return EducationalLevel::query()
            ->when($filters['q'] ?? null, fn (Builder $q, $term) => $q->where(function ($inner) use ($term) {
                $inner->where('title', 'like', "%{$term}%")
                    ->orWhere('code', 'like', "%{$term}%");
            }))
            ->when($filters['status'] ?? null, fn (Builder $q, $status) => $q->where('status', $status))
            ->orderBy('sort_order')
            ->orderBy('title')
            ->get();
    }

    public function createLevel(array $data): EducationalLevel
    {
        return DB::transaction(fn () => EducationalLevel::create([
            'title'          => $data['title'],
            'code'           => $data['code'],
            'requires_field' => $data['requires_field'] ?? false,
            'sort_order'     => $data['sort_order'] ?? 0,
            'status'         => $data['status'] ?? 'active',
        ]));
    }

    public function updateLevel(EducationalLevel $level, array $data): EducationalLevel
    {
        // اگر requires_field از true به false تغییر کند، باید مطمئن شویم رشته/درس‌های
        // وابسته مانده‌اند. برای سادگی، اجازه می‌دهیم ولی در آینده می‌توان محدود کرد.
        $level->fill([
            'title'          => $data['title'] ?? $level->title,
            'code'           => $data['code'] ?? $level->code,
            'requires_field' => array_key_exists('requires_field', $data) ? (bool) $data['requires_field'] : $level->requires_field,
            'sort_order'     => $data['sort_order'] ?? $level->sort_order,
            'status'         => $data['status'] ?? $level->status,
        ])->save();

        return $level->fresh();
    }

    public function deleteLevel(EducationalLevel $level): bool
    {
        if ($level->grades()->exists() || $level->fields()->exists()) {
            throw $this->validationFail('level', 'این مقطع دارای پایه یا رشته است و قابل حذف نیست؛ ابتدا فرزندان را حذف یا بایگانی کنید.');
        }

        return $level->delete();
    }

    // ════════════════════════════════════════════════════════════
    //  Grades (پایه)
    // ════════════════════════════════════════════════════════════

    public function listGrades(array $filters = []): Collection
    {
        return Grade::query()
            ->with('educationalLevel:id,title,code,requires_field')
            ->when($filters['educational_level_id'] ?? null, fn (Builder $q, $id) => $q->where('educational_level_id', $id))
            ->when($filters['q'] ?? null, fn (Builder $q, $term) => $q->where(function ($inner) use ($term) {
                $inner->where('title', 'like', "%{$term}%")
                    ->orWhere('code', 'like', "%{$term}%");
            }))
            ->when($filters['status'] ?? null, fn (Builder $q, $status) => $q->where('status', $status))
            ->orderBy('sort_order')
            ->orderBy('title')
            ->get();
    }

    public function createGrade(array $data): Grade
    {
        $level = EducationalLevel::findOrFail($data['educational_level_id']);

        return DB::transaction(fn () => Grade::create([
            'educational_level_id' => $level->id,
            'title'                => $data['title'],
            'code'                 => $data['code'],
            'sort_order'           => $data['sort_order'] ?? 0,
            'status'               => $data['status'] ?? 'active',
        ]));
    }

    public function updateGrade(Grade $grade, array $data): Grade
    {
        $grade->fill([
            'educational_level_id' => $data['educational_level_id'] ?? $grade->educational_level_id,
            'title'                => $data['title'] ?? $grade->title,
            'code'                 => $data['code'] ?? $grade->code,
            'sort_order'           => $data['sort_order'] ?? $grade->sort_order,
            'status'               => $data['status'] ?? $grade->status,
        ])->save();

        return $grade->fresh(['educationalLevel']);
    }

    public function deleteGrade(Grade $grade): bool
    {
        if ($grade->subjects()->exists()) {
            throw $this->validationFail('grade', 'این پایه دارای درس است و قابل حذف نیست؛ ابتدا درس‌ها را حذف کنید.');
        }

        return $grade->delete();
    }

    // ════════════════════════════════════════════════════════════
    //  Fields (رشته)
    // ════════════════════════════════════════════════════════════

    public function listFields(array $filters = []): Collection
    {
        return Field::query()
            ->with('educationalLevel:id,title,code')
            ->when($filters['educational_level_id'] ?? null, fn (Builder $q, $id) => $q->where('educational_level_id', $id))
            ->when($filters['q'] ?? null, fn (Builder $q, $term) => $q->where(function ($inner) use ($term) {
                $inner->where('title', 'like', "%{$term}%")
                    ->orWhere('code', 'like', "%{$term}%");
            }))
            ->when($filters['status'] ?? null, fn (Builder $q, $status) => $q->where('status', $status))
            ->orderBy('sort_order')
            ->orderBy('title')
            ->get();
    }

    public function createField(array $data): Field
    {
        $level = EducationalLevel::findOrFail($data['educational_level_id']);

        if (! $level->requires_field) {
            throw $this->validationFail('field_id', 'این مقطع نیازمند رشته نیست؛ نمی‌توانید رشته تعریف کنید.');
        }

        return DB::transaction(fn () => Field::create([
            'educational_level_id' => $level->id,
            'title'                => $data['title'],
            'code'                 => $data['code'],
            'sort_order'           => $data['sort_order'] ?? 0,
            'status'               => $data['status'] ?? 'active',
        ]));
    }

    public function updateField(Field $field, array $data): Field
    {
        $field->fill([
            'educational_level_id' => $data['educational_level_id'] ?? $field->educational_level_id,
            'title'                => $data['title'] ?? $field->title,
            'code'                 => $data['code'] ?? $field->code,
            'sort_order'           => $data['sort_order'] ?? $field->sort_order,
            'status'               => $data['status'] ?? $field->status,
        ])->save();

        return $field->fresh(['educationalLevel']);
    }

    public function deleteField(Field $field): bool
    {
        if ($field->subjects()->exists()) {
            throw $this->validationFail('field', 'این رشته دارای درس است و قابل حذف نیست؛ ابتدا درس‌ها را حذف کنید.');
        }

        return $field->delete();
    }

    // ════════════════════════════════════════════════════════════
    //  Subjects (درس)
    // ════════════════════════════════════════════════════════════

    public function listSubjects(array $filters = []): Collection
    {
        return Subject::query()
            ->with(['grade:id,educational_level_id,title,code', 'field:id,title,code'])
            ->when($filters['grade_id'] ?? null, fn (Builder $q, $id) => $q->where('grade_id', $id))
            ->when($filters['field_id'] ?? null, fn (Builder $q, $id) => $q->where('field_id', $id))
            ->when($filters['educational_level_id'] ?? null, function (Builder $q, $id) {
                $q->whereHas('grade', fn (Builder $g) => $g->where('educational_level_id', $id));
            })
            ->when($filters['q'] ?? null, fn (Builder $q, $term) => $q->where(function ($inner) use ($term) {
                $inner->where('title', 'like', "%{$term}%")
                    ->orWhere('code', 'like', "%{$term}%");
            }))
            ->when($filters['status'] ?? null, fn (Builder $q, $status) => $q->where('status', $status))
            ->orderBy('sort_order')
            ->orderBy('title')
            ->get();
    }

    public function createSubject(array $data): Subject
    {
        $grade = Grade::with('educationalLevel')->findOrFail($data['grade_id']);
        $requiresField = $grade->requiresField();
        $fieldId = $data['field_id'] ?? null;

        // اعمال قانون requires_field
        if ($requiresField && $fieldId === null) {
            throw $this->validationFail('field_id', 'این پایه به مقطعی با رشته تعلق دارد؛ انتخاب رشته برای درس الزامی است.');
        }
        if (! $requiresField && $fieldId !== null) {
            throw $this->validationFail('field_id', 'این پایه به مقطعی بدون رشته تعلق دارد؛ نمی‌توانید رشته انتخاب کنید.');
        }

        // همخوانی رشته با مقطعِ پایه
        if ($fieldId !== null) {
            $field = Field::findOrFail($fieldId);
            if ($field->educational_level_id !== $grade->educational_level_id) {
                throw $this->validationFail('field_id', 'رشته باید به همان مقطعِ پایه تعلق داشته باشد.');
            }
        }

        // یکتایی (grade_id, field_id, code) در حالت null — چون DB تضمین نمی‌کند
        $this->assertSubjectCodeUnique($grade->id, $fieldId, $data['code'], ignoreId: null);

        return DB::transaction(fn () => Subject::create([
            'grade_id'   => $grade->id,
            'field_id'   => $fieldId,
            'title'      => $data['title'],
            'code'       => $data['code'],
            'sort_order' => $data['sort_order'] ?? 0,
            'status'     => $data['status'] ?? 'active',
        ])->load(['grade', 'field']));
    }

    public function updateSubject(Subject $subject, array $data): Subject
    {
        $gradeId = $data['grade_id'] ?? $subject->grade_id;
        $grade = Grade::with('educationalLevel')->findOrFail($gradeId);
        $requiresField = $grade->requiresField();

        // اگر field_id کلید وجود دارد (حتی null)، اعمال قانون
        if (array_key_exists('field_id', $data)) {
            $fieldId = $data['field_id'];

            if ($requiresField && $fieldId === null) {
                throw $this->validationFail('field_id', 'این پایه به مقطعی با رشته تعلق دارد؛ انتخاب رشته برای درس الزامی است.');
            }
            if (! $requiresField && $fieldId !== null) {
                throw $this->validationFail('field_id', 'این پایه به مقطعی بدون رشته تعلق دارد؛ نمی‌توانید رشته انتخاب کنید.');
            }

            if ($fieldId !== null) {
                $field = Field::findOrFail($fieldId);
                if ($field->educational_level_id !== $grade->educational_level_id) {
                    throw $this->validationFail('field_id', 'رشته باید به همان مقطعِ پایه تعلق داشته باشد.');
                }
            }
        } else {
            $fieldId = $subject->field_id;
        }

        $newCode = $data['code'] ?? $subject->code;
        $this->assertSubjectCodeUnique($grade->id, $fieldId, $newCode, ignoreId: $subject->id);

        $subject->fill([
            'grade_id'   => $grade->id,
            'field_id'   => $fieldId,
            'title'      => $data['title'] ?? $subject->title,
            'code'       => $newCode,
            'sort_order' => $data['sort_order'] ?? $subject->sort_order,
            'status'     => $data['status'] ?? $subject->status,
        ])->save();

        return $subject->fresh(['grade', 'field']);
    }

    public function deleteSubject(Subject $subject): bool
    {
        if ($subject->chapters()->exists()) {
            throw $this->validationFail('subject', 'این درس دارای فصل است و قابل حذف نیست؛ ابتدا فصل‌ها را حذف کنید.');
        }

        return $subject->delete();
    }

    // ════════════════════════════════════════════════════════════
    //  Chapters (فصل)
    // ════════════════════════════════════════════════════════════

    public function listChapters(array $filters = []): Collection
    {
        return Chapter::query()
            ->with('subject:id,grade_id,field_id,title,code')
            ->when($filters['subject_id'] ?? null, fn (Builder $q, $id) => $q->where('subject_id', $id))
            ->when($filters['q'] ?? null, fn (Builder $q, $term) => $q->where('title', 'like', "%{$term}%"))
            ->when($filters['status'] ?? null, fn (Builder $q, $status) => $q->where('status', $status))
            ->orderBy('subject_id')
            ->orderBy('number')
            ->get();
    }

    public function createChapter(array $data): Chapter
    {
        $subject = Subject::findOrFail($data['subject_id']);

        $this->assertChapterNumberUnique($subject->id, $data['number'], ignoreId: null);

        return DB::transaction(fn () => Chapter::create([
            'subject_id'  => $subject->id,
            'title'       => $data['title'],
            'number'      => $data['number'],
            'description' => $data['description'] ?? null,
            'status'      => $data['status'] ?? 'active',
        ])->load(['subject']));
    }

    public function updateChapter(Chapter $chapter, array $data): Chapter
    {
        $subjectId = $data['subject_id'] ?? $chapter->subject_id;
        $number = $data['number'] ?? $chapter->number;

        $this->assertChapterNumberUnique($subjectId, $number, ignoreId: $chapter->id);

        $chapter->fill([
            'subject_id'  => $subjectId,
            'title'       => $data['title'] ?? $chapter->title,
            'number'      => $number,
            'description' => array_key_exists('description', $data) ? $data['description'] : $chapter->description,
            'status'      => $data['status'] ?? $chapter->status,
        ])->save();

        return $chapter->fresh(['subject']);
    }

    public function deleteChapter(Chapter $chapter): bool
    {
        // فصل پایین‌ترین سطح است؛ ماژول بانک سوال در آینده به آن وابسته می‌شود
        // و حذف آنجا پیش‌گیری خواهد شد.
        return $chapter->delete();
    }

    // ════════════════════════════════════════════════════════════
    //  Helpers
    // ════════════════════════════════════════════════════════════

    /**
     * یکتایی (grade_id, field_id, code) را در سطح application برای حالت field_id=NULL
     * تضمین می‌کند (DB در حالت NULL تضمین نمی‌کند چون NULL != NULL).
     * برای حالت field_id پر شده هم یک چک اضافی است که خطای دوستانه‌تر می‌دهد.
     */
    protected function assertSubjectCodeUnique(string $gradeId, ?string $fieldId, string $code, ?string $ignoreId): void
    {
        $exists = Subject::query()
            ->where('grade_id', $gradeId)
            ->where('field_id', $fieldId) // در Eloquent NULL با = NULL چک نمی‌شود؛ نیاز به whereNull
            ->when($fieldId === null, fn ($q) => $q->whereNull('field_id'))
            ->where('code', $code)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->exists();

        if ($exists) {
            throw $this->validationFail('code', 'درسی با این کد در همین پایه/رشته از قبل وجود دارد.');
        }
    }

    protected function assertChapterNumberUnique(string $subjectId, int $number, ?string $ignoreId): void
    {
        $exists = Chapter::query()
            ->where('subject_id', $subjectId)
            ->where('number', $number)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->exists();

        if ($exists) {
            throw $this->validationFail('number', 'فصلی با این شماره در همین درس از قبل وجود دارد.');
        }
    }

    protected function validationFail(string $key, string $message): ValidationException
    {
        return ValidationException::withMessages([$key => [$message]]);
    }
}
