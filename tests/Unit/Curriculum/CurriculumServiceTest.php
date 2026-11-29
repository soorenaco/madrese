<?php

namespace Tests\Unit\Curriculum;

use App\Modules\Auth\Database\Seeders\RoleSeeder;
use App\Modules\Curriculum\Models\Chapter;
use App\Modules\Curriculum\Models\EducationalLevel;
use App\Modules\Curriculum\Models\Field;
use App\Modules\Curriculum\Models\Grade;
use App\Modules\Curriculum\Models\Subject;
use App\Modules\Curriculum\Services\CurriculumService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/**
 * تست‌های Unit ماژول ساختار آموزشی — منطق تجاری CurriculumService.
 *
 * پوشش:
 *  - CRUD پایه‌ی مقطع/پایه/رشته/درس/فصل
 *  - اعمال قانون requires_field هنگام ساخت/ویرایش درس
 *  - همخوانی رشته با مقطعِ پایه
 *  - یکتایی (grade_id, field_id, code) در حالت field_id=NULL
 *  - جلوگیری از حذف موجودیت دارای فرزند
 *  - ممانوع از ساخت رشته برای مقطعِ بدون requires_field
 */
class CurriculumServiceTest extends TestCase
{
    use RefreshDatabase;

    private CurriculumService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->service = app(CurriculumService::class);
    }

    // ───────────── مقطع ─────────────

    public function test_create_level_with_defaults(): void
    {
        $level = $this->service->createLevel(['title' => 'ابتدایی', 'code' => 'primary']);

        $this->assertDatabaseHas('educational_levels', [
            'id'              => $level->id,
            'title'           => 'ابتدایی',
            'code'            => 'primary',
            'requires_field'  => 0,
            'sort_order'      => 0,
            'status'          => 'active',
        ]);
    }

    public function test_update_level_toggles_requires_field(): void
    {
        $level = $this->service->createLevel(['title' => 'دبیرستان', 'code' => 'high', 'requires_field' => false]);

        $updated = $this->service->updateLevel($level, ['requires_field' => true]);

        $this->assertTrue($updated->requires_field);
    }

    public function test_delete_level_blocked_when_has_grades(): void
    {
        $level = $this->service->createLevel(['title' => 'L', 'code' => 'l1']);
        $this->service->createGrade(['educational_level_id' => $level->id, 'title' => 'G', 'code' => 'g1']);

        $this->expectException(ValidationException::class);
        $this->service->deleteLevel($level);
    }

    public function test_delete_level_succeeds_when_empty(): void
    {
        $level = $this->service->createLevel(['title' => 'L', 'code' => 'l1']);

        $this->assertTrue($this->service->deleteLevel($level));
        $this->assertDatabaseMissing('educational_levels', ['id' => $level->id]);
    }

    // ───────────── پایه ─────────────

    public function test_list_grades_filtered_by_level(): void
    {
        $levelA = $this->service->createLevel(['title' => 'A', 'code' => 'a']);
        $levelB = $this->service->createLevel(['title' => 'B', 'code' => 'b']);

        $this->service->createGrade(['educational_level_id' => $levelA->id, 'title' => 'گ۱', 'code' => 'g1']);
        $this->service->createGrade(['educational_level_id' => $levelB->id, 'title' => 'گ۲', 'code' => 'g2']);

        $grades = $this->service->listGrades(['educational_level_id' => $levelA->id]);

        $this->assertCount(1, $grades);
        $this->assertSame('g1', $grades->first()->code);
    }

    public function test_delete_grade_blocked_when_has_subjects(): void
    {
        $level = $this->service->createLevel(['title' => 'L', 'code' => 'l1']);
        $grade = $this->service->createGrade(['educational_level_id' => $level->id, 'title' => 'G', 'code' => 'g1']);
        $this->service->createSubject(['grade_id' => $grade->id, 'title' => 'ریاضی', 'code' => 'math']);

        $this->expectException(ValidationException::class);
        $this->service->deleteGrade($grade);
    }

    // ───────────── رشته ─────────────

    public function test_create_field_blocked_for_level_without_requires_field(): void
    {
        $level = $this->service->createLevel(['title' => 'ابتدایی', 'code' => 'primary', 'requires_field' => false]);

        $this->expectException(ValidationException::class);
        $this->service->createField(['educational_level_id' => $level->id, 'title' => 'رشته', 'code' => 'f1']);
    }

    public function test_create_field_succeeds_for_level_with_requires_field(): void
    {
        $level = $this->service->createLevel(['title' => 'هنرستان', 'code' => 'voc', 'requires_field' => true]);

        $field = $this->service->createField(['educational_level_id' => $level->id, 'title' => 'فنی', 'code' => 'tech']);

        $this->assertDatabaseHas('fields', ['id' => $field->id, 'code' => 'tech']);
    }

    // ───────────── درس — قانون requires_field ─────────────

    public function test_subject_requires_field_when_grade_level_requires_it(): void
    {
        $level = $this->service->createLevel(['title' => 'دبیرستان', 'code' => 'high', 'requires_field' => true]);
        $grade = $this->service->createGrade(['educational_level_id' => $level->id, 'title' => 'دهم', 'code' => 'g10']);

        $this->expectException(ValidationException::class);
        $this->service->createSubject(['grade_id' => $grade->id, 'title' => 'ریاضی', 'code' => 'math', 'field_id' => null]);
    }

    public function test_subject_rejects_field_when_grade_level_does_not_require_it(): void
    {
        $level = $this->service->createLevel(['title' => 'ابتدایی', 'code' => 'primary', 'requires_field' => false]);
        $grade = $this->service->createGrade(['educational_level_id' => $level->id, 'title' => 'اول', 'code' => 'g1']);

        $this->expectException(ValidationException::class);
        $this->service->createSubject(['grade_id' => $grade->id, 'title' => 'ریاضی', 'code' => 'math', 'field_id' => 'some-uuid']);
    }

    public function test_subject_rejects_field_from_different_level(): void
    {
        // دو مقطع دارای رشته
        $levelA = $this->service->createLevel(['title' => 'دبیرستان', 'code' => 'high', 'requires_field' => true]);
        $levelB = $this->service->createLevel(['title' => 'هنرستان', 'code' => 'voc', 'requires_field' => true]);

        $gradeA = $this->service->createGrade(['educational_level_id' => $levelA->id, 'title' => 'دهم', 'code' => 'g10']);
        $fieldB = $this->service->createField(['educational_level_id' => $levelB->id, 'title' => 'فنی', 'code' => 'tech']);

        // درس پایه A با رشته مقطع B → باید reject شود
        $this->expectException(ValidationException::class);
        $this->service->createSubject([
            'grade_id' => $gradeA->id,
            'field_id' => $fieldB->id,
            'title'    => 'ریاضی',
            'code'     => 'math',
        ]);
    }

    public function test_subject_accepts_matching_field(): void
    {
        $level = $this->service->createLevel(['title' => 'دبیرستان', 'code' => 'high', 'requires_field' => true]);
        $grade = $this->service->createGrade(['educational_level_id' => $level->id, 'title' => 'دهم', 'code' => 'g10']);
        $field = $this->service->createField(['educational_level_id' => $level->id, 'title' => 'ریاضی‌فیزیک', 'code' => 'mp']);

        $subject = $this->service->createSubject([
            'grade_id' => $grade->id,
            'field_id' => $field->id,
            'title'    => 'ریاضی',
            'code'     => 'math',
        ]);

        $this->assertSame($field->id, $subject->field_id);
    }

    // ───────────── درس — یکتایی کد در حالت NULL field_id ─────────────

    public function test_subject_code_unique_per_grade_when_no_field(): void
    {
        $level = $this->service->createLevel(['title' => 'ابتدایی', 'code' => 'primary', 'requires_field' => false]);
        $grade = $this->service->createGrade(['educational_level_id' => $level->id, 'title' => 'اول', 'code' => 'g1']);

        $this->service->createSubject(['grade_id' => $grade->id, 'title' => 'ریاضی', 'code' => 'math']);

        // کد تکراری در همان پایه بدون رشته → reject (این یکتایی در سطح DB تضمین نمی‌شود)
        $this->expectException(ValidationException::class);
        $this->service->createSubject(['grade_id' => $grade->id, 'title' => 'ریاضی ۲', 'code' => 'math']);
    }

    public function test_subject_code_can_repeat_across_different_grades(): void
    {
        $level = $this->service->createLevel(['title' => 'ابتدایی', 'code' => 'primary', 'requires_field' => false]);
        $grade1 = $this->service->createGrade(['educational_level_id' => $level->id, 'title' => 'اول', 'code' => 'g1']);
        $grade2 = $this->service->createGrade(['educational_level_id' => $level->id, 'title' => 'دوم', 'code' => 'g2']);

        $s1 = $this->service->createSubject(['grade_id' => $grade1->id, 'title' => 'ریاضی', 'code' => 'math']);
        $s2 = $this->service->createSubject(['grade_id' => $grade2->id, 'title' => 'ریاضی', 'code' => 'math']);

        $this->assertNotSame($s1->id, $s2->id);
    }

    public function test_subject_update_changing_code_to_existing_rejects(): void
    {
        $level = $this->service->createLevel(['title' => 'L', 'code' => 'l', 'requires_field' => false]);
        $grade = $this->service->createGrade(['educational_level_id' => $level->id, 'title' => 'G', 'code' => 'g']);
        $s1 = $this->service->createSubject(['grade_id' => $grade->id, 'title' => 'ریاضی', 'code' => 'math']);
        $s2 = $this->service->createSubject(['grade_id' => $grade->id, 'title' => 'علوم', 'code' => 'science']);

        $this->expectException(ValidationException::class);
        $this->service->updateSubject($s2, ['code' => 'math']);
    }

    public function test_delete_subject_blocked_when_has_chapters(): void
    {
        $level = $this->service->createLevel(['title' => 'L', 'code' => 'l', 'requires_field' => false]);
        $grade = $this->service->createGrade(['educational_level_id' => $level->id, 'title' => 'G', 'code' => 'g']);
        $subject = $this->service->createSubject(['grade_id' => $grade->id, 'title' => 'ریاضی', 'code' => 'math']);
        $this->service->createChapter(['subject_id' => $subject->id, 'title' => 'فصل ۱', 'number' => 1]);

        $this->expectException(ValidationException::class);
        $this->service->deleteSubject($subject);
    }

    // ───────────── فصل ─────────────

    public function test_chapter_number_unique_per_subject(): void
    {
        $level = $this->service->createLevel(['title' => 'L', 'code' => 'l', 'requires_field' => false]);
        $grade = $this->service->createGrade(['educational_level_id' => $level->id, 'title' => 'G', 'code' => 'g']);
        $subject = $this->service->createSubject(['grade_id' => $grade->id, 'title' => 'ریاضی', 'code' => 'math']);

        $this->service->createChapter(['subject_id' => $subject->id, 'title' => 'فصل ۱', 'number' => 1]);

        $this->expectException(ValidationException::class);
        $this->service->createChapter(['subject_id' => $subject->id, 'title' => 'فصل دیگر', 'number' => 1]);
    }

    public function test_chapter_same_number_different_subject_ok(): void
    {
        $level = $this->service->createLevel(['title' => 'L', 'code' => 'l', 'requires_field' => false]);
        $grade = $this->service->createGrade(['educational_level_id' => $level->id, 'title' => 'G', 'code' => 'g']);
        $math = $this->service->createSubject(['grade_id' => $grade->id, 'title' => 'ریاضی', 'code' => 'math']);
        $science = $this->service->createSubject(['grade_id' => $grade->id, 'title' => 'علوم', 'code' => 'sci']);

        $c1 = $this->service->createChapter(['subject_id' => $math->id, 'title' => 'فصل ۱', 'number' => 1]);
        $c2 = $this->service->createChapter(['subject_id' => $science->id, 'title' => 'فصل ۱', 'number' => 1]);

        $this->assertNotSame($c1->id, $c2->id);
    }

    public function test_chapter_delete_cascades_or_removes(): void
    {
        $level = $this->service->createLevel(['title' => 'L', 'code' => 'l', 'requires_field' => false]);
        $grade = $this->service->createGrade(['educational_level_id' => $level->id, 'title' => 'G', 'code' => 'g']);
        $subject = $this->service->createSubject(['grade_id' => $grade->id, 'title' => 'ریاضی', 'code' => 'math']);
        $chapter = $this->service->createChapter(['subject_id' => $subject->id, 'title' => 'فصل ۱', 'number' => 1]);

        $this->assertTrue($this->service->deleteChapter($chapter));
        $this->assertDatabaseMissing('chapters', ['id' => $chapter->id]);
    }

    // ───────────── مدل‌ها و روابط ─────────────

    public function test_grade_requires_field_reflects_level(): void
    {
        $level = EducationalLevel::create(['title' => 'دبیرستان', 'code' => 'high', 'requires_field' => true, 'sort_order' => 1]);
        $grade = Grade::create(['educational_level_id' => $level->id, 'title' => 'دهم', 'code' => 'g10', 'sort_order' => 1]);

        $this->assertTrue($grade->requiresField());

        $level2 = EducationalLevel::create(['title' => 'ابتدایی', 'code' => 'p', 'requires_field' => false, 'sort_order' => 2]);
        $grade2 = Grade::create(['educational_level_id' => $level2->id, 'title' => 'اول', 'code' => 'g1', 'sort_order' => 1]);

        $this->assertFalse($grade2->requiresField());
    }

    public function test_subject_has_field_helper(): void
    {
        $level = EducationalLevel::create(['title' => 'L', 'code' => 'l', 'requires_field' => false, 'sort_order' => 1]);
        $grade = Grade::create(['educational_level_id' => $level->id, 'title' => 'G', 'code' => 'g', 'sort_order' => 1]);
        $subject = Subject::create(['grade_id' => $grade->id, 'field_id' => null, 'title' => 'ریاضی', 'code' => 'math', 'sort_order' => 1]);

        $this->assertFalse($subject->hasField());

        $level2 = EducationalLevel::create(['title' => 'H', 'code' => 'h', 'requires_field' => true, 'sort_order' => 2]);
        $grade2 = Grade::create(['educational_level_id' => $level2->id, 'title' => 'G2', 'code' => 'g2', 'sort_order' => 1]);
        $field = Field::create(['educational_level_id' => $level2->id, 'title' => 'فنی', 'code' => 'tech', 'sort_order' => 1]);
        $subject2 = Subject::create(['grade_id' => $grade2->id, 'field_id' => $field->id, 'title' => 'ریاضی', 'code' => 'math', 'sort_order' => 1]);

        $this->assertTrue($subject2->hasField());
    }
}
